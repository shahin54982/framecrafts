(function () {
    'use strict';
    const config = window.FCCConfig || {};
    let activeModal = null;
    let savedOverflow = '';
    let backgroundState = [];
    let activeLightbox = null;
    let activeProfile = null;
    const requestId = () => window.crypto?.randomUUID?.() || `${Date.now()}-${Math.random().toString(36).slice(2)}-${Math.random().toString(36).slice(2)}`;
    const verificationStates = new WeakMap();
    let turnstileAPI = null;
    function loadTurnstile() {
        if (window.turnstile?.render) return Promise.resolve(window.turnstile);
        if (turnstileAPI) return turnstileAPI;
        turnstileAPI = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
            script.async = true;
            const timeout = setTimeout(() => fail(), 12000);
            function fail() {
                clearTimeout(timeout); script.remove(); turnstileAPI = null;
                reject(new Error('Could not load security verification. Please check your connection and try again.'));
            }
            script.onerror = fail;
            script.onload = () => {
                if (!window.turnstile?.render) { fail(); return; }
                clearTimeout(timeout); resolve(window.turnstile);
            };
            document.head.append(script);
        });
        return turnstileAPI;
    }
    async function prepareVerification(form, policy) {
        let state = verificationStates.get(form);
        if (!policy.enabled) {
            if (state?.widgetId !== undefined && window.turnstile) window.turnstile.remove(state.widgetId);
            verificationStates.delete(form);
            form.querySelector('.fcc-turnstile-wrap')?.remove();
            return null;
        }
        if (state && state.siteKey === policy.siteKey) {
            if (state.pending) await state.pending;
            return state;
        }
        if (state?.widgetId !== undefined && window.turnstile) window.turnstile.remove(state.widgetId);
        let wrapper = form.querySelector('.fcc-turnstile-wrap');
        if (!wrapper) {
            wrapper = document.createElement('div'); wrapper.className = 'fcc-turnstile-wrap';
            form.querySelector('[type="submit"]').before(wrapper);
        }
        wrapper.replaceChildren();
        const container = document.createElement('div'); container.setAttribute('data-fcc-turnstile', ''); container.dataset.siteKey = policy.siteKey;
        const help = document.createElement('p'); help.className = 'fcc-turnstile-help'; help.setAttribute('aria-live', 'polite');
        wrapper.append(container, help); help.textContent = 'Loading security verification…';
        state = {siteKey: policy.siteKey, token: '', widgetId: undefined, pending: null};
        verificationStates.set(form, state);
        state.pending = (async () => {
            try {
                const api = await loadTurnstile();
                if (!container.isConnected || verificationStates.get(form) !== state || form.closest('[hidden]')) {
                    if (verificationStates.get(form) === state) verificationStates.delete(form);
                    return;
                }
                state.widgetId = api.render(container, {
                    sitekey: policy.siteKey, action: `fcc_${form.dataset.fccForm}`, theme: 'light',
                    size: wrapper.clientWidth < 300 ? 'compact' : 'flexible',
                    'response-field': false, 'refresh-expired': 'auto',
                    callback: token => { state.token = token; help.textContent = ''; },
                    'expired-callback': () => { state.token = ''; help.textContent = 'Verification expired. Please verify again.'; },
                    'error-callback': () => { state.token = ''; help.textContent = 'Security verification could not complete. Please retry or reload the page.'; return true; },
                    'timeout-callback': () => { state.token = ''; help.textContent = 'Verification timed out. Please verify again.'; }
                });
                help.textContent = '';
            } catch (error) {
                if (verificationStates.get(form) === state) verificationStates.delete(form);
                help.textContent = error.message;
                throw error;
            } finally { state.pending = null; }
        })();
        await state.pending;
        return state;
    }
    function startVerification(form) {
        const container = form.querySelector('[data-fcc-turnstile]');
        if (!container || form.closest('[hidden]')) return;
        prepareVerification(form, {enabled: true, siteKey: container.dataset.siteKey}).catch(() => {});
    }
    function resetVerification(form) {
        const state = verificationStates.get(form);
        if (state?.widgetId !== undefined && window.turnstile) {
            state.token = '';
            try { window.turnstile.reset(state.widgetId); } catch (_) { verificationStates.delete(form); }
        }
    }
    function closeModal() {
        if (!activeModal) return;
        const {modal, opener} = activeModal;
        modal.hidden = true;
        backgroundState.forEach(([element, value]) => { element.inert = value; });
        backgroundState = [];
        document.body.style.overflow = savedOverflow;
        activeModal = null;
        opener?.focus();
    }
    function openModal(root, id, opener) {
        const modal = root.querySelector('.modal-overlay');
        if (!modal) return;
        closeLightbox();
        closeProfile();
        if (activeModal) closeModal();
        modal.querySelector('select[name="job_id"]').value = id;
        const status = modal.querySelector('.form-status'); status.textContent = ''; status.classList.remove('fcc-error');
        savedOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        modal.hidden = false;
        // Preserve Elementor styling by keeping the modal in its widget. Make every
        // sibling on the ancestor path inert while the dialog is open.
        let branch = modal;
        while (branch.parentElement && branch !== document.body) {
            Array.from(branch.parentElement.children).filter(el => el !== branch && el instanceof HTMLElement).forEach(el => {
                backgroundState.push([el, el.inert]); el.inert = true;
            });
            branch = branch.parentElement;
        }
        activeModal = {modal, opener};
        modal.querySelector('input[name="name"]').focus();
        startVerification(modal.querySelector('[data-fcc-form]'));
    }
    function closeLightbox() {
        if (!activeLightbox) return;
        const current = activeLightbox;
        activeLightbox = null;
        current.dialog.close();
        current.dialog.remove();
        document.body.style.overflow = current.overflow;
        if (current.opener.isConnected) current.opener.focus();
    }
    function showLightboxImage(index) {
        if (!activeLightbox) return;
        const current = activeLightbox;
        current.index = (index + current.links.length) % current.links.length;
        const link = current.links[current.index];
        const thumbnail = link.querySelector('img');
        current.image.alt = thumbnail?.alt || '';
        current.caption.textContent = link.dataset.fccCaption || '';
        current.caption.hidden = !current.caption.textContent;
        current.counter.textContent = `Image ${current.index + 1} of ${current.links.length}`;
        current.status.textContent = 'Loading image…';
        current.image.hidden = true;
        current.image.onload = () => {
            if (activeLightbox !== current) return;
            current.image.hidden = false; current.status.textContent = '';
        };
        current.image.onerror = () => {
            if (activeLightbox !== current) return;
            current.status.textContent = 'This image could not be loaded. Please try another image.';
        };
        current.image.src = link.href;
    }
    function openLightbox(root, opener) {
        closeModal(); closeLightbox(); closeProfile();
        const links = [...root.querySelectorAll('[data-fcc-lightbox]')].filter(link => !link.closest('[hidden]'));
        const dialog = document.createElement('dialog');
        dialog.className = 'fcc fcc-lightbox';
        dialog.setAttribute('aria-label', 'Image gallery');
        dialog.innerHTML = '<button type="button" class="fcc-lightbox-close" aria-label="Close image gallery">×</button><p class="fcc-lightbox-counter" aria-live="polite" aria-atomic="true"></p><button type="button" class="fcc-lightbox-prev" aria-label="Previous image">‹</button><div class="fcc-lightbox-stage"><figure><img class="fcc-lightbox-image" alt=""><figcaption></figcaption></figure><p class="fcc-lightbox-status" role="status"></p></div><button type="button" class="fcc-lightbox-next" aria-label="Next image">›</button>';
        document.body.append(dialog);
        activeLightbox = {
            dialog, links, opener, index: links.indexOf(opener), overflow: document.body.style.overflow,
            image: dialog.querySelector('img'), caption: dialog.querySelector('figcaption'),
            counter: dialog.querySelector('.fcc-lightbox-counter'), status: dialog.querySelector('.fcc-lightbox-status')
        };
        dialog.querySelector('.fcc-lightbox-prev').hidden = links.length < 2;
        dialog.querySelector('.fcc-lightbox-next').hidden = links.length < 2;
        dialog.addEventListener('cancel', event => { event.preventDefault(); closeLightbox(); });
        dialog.addEventListener('click', event => {
            if (event.target.closest('.fcc-lightbox-close') || event.target === dialog || event.target.classList.contains('fcc-lightbox-stage')) closeLightbox();
            else if (event.target.closest('.fcc-lightbox-prev')) showLightboxImage(activeLightbox.index - 1);
            else if (event.target.closest('.fcc-lightbox-next')) showLightboxImage(activeLightbox.index + 1);
        });
        let touch = null;
        dialog.addEventListener('pointerdown', event => {
            if (event.pointerType === 'touch' && event.isPrimary && event.target.closest('.fcc-lightbox-stage')) touch = {x: event.clientX, y: event.clientY};
        });
        dialog.addEventListener('pointercancel', () => { touch = null; });
        dialog.addEventListener('pointerup', event => {
            if (!touch || !activeLightbox) return;
            const dx = event.clientX - touch.x; const dy = event.clientY - touch.y;
            touch = null;
            if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) showLightboxImage(activeLightbox.index + (dx < 0 ? 1 : -1));
        });
        document.body.style.overflow = 'hidden';
        dialog.showModal();
        showLightboxImage(activeLightbox.index);
        dialog.querySelector('.fcc-lightbox-close').focus();
    }
    function closeProfile() {
        if (!activeProfile) return;
        const current = activeProfile; activeProfile = null;
        current.dialog.close(); current.dialog.remove();
        document.body.style.overflow = current.overflow;
        if (current.opener.isConnected) current.opener.focus();
    }
    function openProfile(root, opener) {
        const template = root.querySelector(`template[id="${opener.dataset.fccTeam}"]`);
        if (!(template instanceof HTMLTemplateElement)) return;
        closeModal(); closeLightbox(); closeProfile();
        const dialog = document.createElement('dialog');
        dialog.className = 'fcc fcc-team-dialog';
        dialog.innerHTML = '<button type="button" class="fcc-team-close" aria-label="Close team profile">×</button>';
        dialog.append(template.content.cloneNode(true));
        const title = dialog.querySelector('.fcc-team-profile-title');
        title.id = `${opener.dataset.fccTeam}-title`;
        dialog.setAttribute('aria-labelledby', title.id);
        const styles = getComputedStyle(root);
        ['--primary-dark','--primary-blue','--text-main','--text-muted','--border-light','--radius','--fcc-profile-width'].forEach(name => {
            const value = styles.getPropertyValue(name); if (value) dialog.style.setProperty(name, value);
        });
        dialog.style.fontFamily = styles.fontFamily;
        document.body.append(dialog);
        activeProfile = {dialog, opener, overflow: document.body.style.overflow};
        dialog.addEventListener('cancel', event => { event.preventDefault(); closeProfile(); });
        dialog.addEventListener('click', event => {
            if (event.target.closest('.fcc-team-close')) { closeProfile(); return; }
            if (event.target === dialog) {
                const bounds = dialog.getBoundingClientRect();
                if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) closeProfile();
            }
        });
        document.body.style.overflow = 'hidden';
        dialog.showModal(); dialog.querySelector('.fcc-team-close').focus();
    }
    async function submit(form) {
        if (form.dataset.fccForm === 'application') {
            const link = form.querySelector('[name="cv"]'), upload = form.querySelector('[name="cv_file"]'), file = upload?.files?.[0];
            link?.setCustomValidity(''); upload?.setCustomValidity('');
            if (!link?.value.trim() && !file) link?.setCustomValidity('Provide a CV / portfolio link or upload a PDF.');
            if (file && (file.size > 2 * 1024 * 1024 || !/\.pdf$/i.test(file.name) || (file.type && file.type !== 'application/pdf'))) upload.setCustomValidity('Choose a PDF file up to 2 MB.');
        }
        if (form.dataset.busy === 'true' || !form.reportValidity()) return;
        const status = form.querySelector('.form-status');
        const button = form.querySelector('[type="submit"]');
        const label = button.textContent;
        form.dataset.busy = 'true'; form.setAttribute('aria-busy', 'true'); button.disabled = true; button.textContent = 'Submitting…';
        status.textContent = ''; status.classList.remove('fcc-error');
        let tokenSent = false;
        try {
            if (!config.ajax) throw new Error('The form is not configured. Please contact the site administrator.');
            const tokenResponse = await fetch(config.ajax, {method: 'POST', credentials: 'same-origin', body: new URLSearchParams({action: 'fcc_form_token'})});
            const token = await tokenResponse.json();
            if (!token.success || !token.data?.nonce) throw new Error('Could not initialise the form. Please try again.');
            const verification = await prepareVerification(form, token.data.turnstile || {enabled: false});
            if (verification && !verification.token) throw new Error('Please complete the security verification before submitting.');
            const body = new FormData(form);
            body.set('action', 'fcc_submit'); body.set('nonce', token.data.nonce);
            form.dataset.requestId ||= requestId();
            body.set('request_id', form.dataset.requestId);
            if (verification) { body.set('turnstile_token', verification.token); tokenSent = true; }
            const response = await fetch(config.ajax, {method: 'POST', credentials: 'same-origin', body});
            const result = await response.json();
            if (!result.success) {
                // A validation failure has not saved a record. Let corrected data
                // use a new request ID; keep IDs on network/server errors for retries.
                if (response.status === 422) delete form.dataset.requestId;
                throw new Error(result.data?.message || 'Unable to submit. Please try again.');
            }
            status.textContent = result.data.message;
            const job = form.querySelector('[name="job_id"]')?.value;
            form.reset();
            if (job) form.querySelector('[name="job_id"]').value = job;
            delete form.dataset.requestId;
        } catch (error) {
            status.textContent = error.message || 'Connection failed. Please try again.'; status.classList.add('fcc-error');
        } finally {
            if (tokenSent) resetVerification(form);
            form.dataset.busy = 'false'; form.removeAttribute('aria-busy'); button.disabled = false; button.textContent = label; status.focus();
        }
    }
    function initEventSlider(root) {
        const slider = root.querySelector('[data-fcc-slider]');
        if (!slider || slider.dataset.ready) return;
        slider.dataset.ready = 'true';
        const slides = [...slider.querySelectorAll('[data-fcc-slide]')];
        if (slides.length < 2) return;
        const dots = [...slider.querySelectorAll('[data-fcc-slide-to]')];
        const play = slider.querySelector('[data-fcc-slide-play]');
        const status = slider.querySelector('[data-fcc-slide-status]');
        const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)');
        let index = 0, hovering = false, timer = null, touch = null;
        let paused = slider.dataset.autoplay !== 'yes' || !!reduced?.matches || !!window.elementorFrontend?.isEditMode?.();
        function show(next, announce = false) {
            index = (next + slides.length) % slides.length;
            slides.forEach((slide, position) => { slide.hidden = position !== index; });
            dots.forEach((dot, position) => dot.setAttribute('aria-current', String(position === index)));
            if (announce) status.textContent = `Event ${index + 1} of ${slides.length}`;
        }
        function sync() {
            clearInterval(timer); timer = null;
            if (!slider.isConnected) { document.removeEventListener('visibilitychange', sync); return; }
            play.textContent = paused ? 'Play' : 'Pause';
            play.setAttribute('aria-label', paused ? 'Start automatic slides' : 'Pause automatic slides');
            if (!paused && !hovering && !document.hidden) timer = setInterval(() => {
                if (!slider.isConnected) { clearInterval(timer); return; }
                show(index + 1);
            }, Math.max(3, Math.min(30, Number(slider.dataset.interval) || 5)) * 1000);
        }
        slider.addEventListener('click', event => {
            const dot = event.target.closest('[data-fcc-slide-to]');
            if (event.target.closest('[data-fcc-slide-play]')) { paused = !paused; sync(); }
            else if (dot || event.target.closest('[data-fcc-slide-prev], [data-fcc-slide-next]')) {
                paused = true; sync(); show(dot ? Number(dot.dataset.fccSlideTo) : index + (event.target.closest('[data-fcc-slide-prev]') ? -1 : 1), true);
            }
        });
        slider.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key) || event.target.matches('input,textarea,select')) return;
            event.preventDefault(); paused = true; sync();
            show(event.key === 'Home' ? 0 : event.key === 'End' ? slides.length - 1 : index + (event.key === 'ArrowLeft' ? -1 : 1), true);
        });
        slider.addEventListener('focusin', event => { if (!event.target.closest('[data-fcc-slide-play]')) { paused = true; sync(); } });
        slider.addEventListener('mouseenter', () => { hovering = true; sync(); });
        slider.addEventListener('mouseleave', () => { hovering = false; sync(); });
        slider.addEventListener('pointerdown', event => { if (event.pointerType === 'touch' && event.isPrimary) touch = {x: event.clientX, y: event.clientY}; });
        slider.addEventListener('pointercancel', () => { touch = null; });
        slider.addEventListener('pointerup', event => {
            if (!touch) return;
            const dx = event.clientX - touch.x, dy = event.clientY - touch.y; touch = null;
            if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) { paused = true; sync(); show(index + (dx < 0 ? 1 : -1), true); }
        });
        document.addEventListener('visibilitychange', sync);
        reduced?.addEventListener?.('change', event => { if (event.matches) { paused = true; sync(); } });
        show(0); sync();
    }
    function init(scope = document) {
        const roots = [...scope.querySelectorAll('[data-fcc-widget]')];
        if (scope.matches?.('[data-fcc-widget]')) roots.unshift(scope);
        roots.forEach(root => {
            if (root.dataset.fccReady) return;
            root.dataset.fccReady = 'true';
            initEventSlider(root);
            root.addEventListener('click', event => {
                const member = event.target.closest('[data-fcc-team]');
                if (member && typeof HTMLDialogElement !== 'undefined') { openProfile(root, member); return; }
                const galleryImage = event.target.closest('[data-fcc-lightbox]');
                if (galleryImage && typeof HTMLDialogElement !== 'undefined') {
                    event.preventDefault(); event.stopPropagation(); openLightbox(root, galleryImage); return;
                }
                const filter = event.target.closest('[data-fcc-filter]');
                if (filter) {
                    root.querySelectorAll('[data-fcc-filter]').forEach(button => { const on = button === filter; button.classList.toggle('active', on); button.setAttribute('aria-pressed', String(on)); });
                    root.querySelectorAll('[data-fcc-card]').forEach(card => { card.hidden = filter.dataset.fccFilter !== 'all' && !card.dataset.fccCategories.split(' ').includes(filter.dataset.fccFilter); });
                }
                const details = event.target.closest('[data-fcc-details]');
                if (details) {
                    const card = details.closest('.job-card'); const panel = card.querySelector('.job-details'); const expanded = details.getAttribute('aria-expanded') !== 'true';
                    panel.hidden = !expanded; card.classList.toggle('open', expanded); details.setAttribute('aria-expanded', String(expanded)); details.textContent = expanded ? details.dataset.closeLabel : details.dataset.openLabel;
                }
                const apply = event.target.closest('[data-fcc-apply]');
                if (apply) openModal(root, apply.dataset.fccApply, apply);
                if (event.target.closest('[data-fcc-close]') || event.target.classList.contains('modal-overlay')) closeModal();
            });
            root.querySelectorAll('[data-fcc-form]').forEach(form => {
                form.addEventListener('input', event => {
                    if (['cv', 'cv_file'].includes(event.target.name)) { form.querySelector('[name="cv"]')?.setCustomValidity(''); form.querySelector('[name="cv_file"]')?.setCustomValidity(''); }
                });
                form.addEventListener('change', event => {
                    if (event.target.name === 'cv_file') { form.querySelector('[name="cv"]')?.setCustomValidity(''); event.target.setCustomValidity(''); }
                });
                form.addEventListener('submit', event => { event.preventDefault(); submit(form); });
                startVerification(form);
            });
        });
    }
    document.addEventListener('keydown', event => {
        if (activeProfile) {
            if (event.key === 'Escape') { event.preventDefault(); closeProfile(); }
            return;
        }
        if (activeLightbox) {
            if (event.key === 'Escape') { event.preventDefault(); closeLightbox(); }
            else if (event.key === 'ArrowLeft') { event.preventDefault(); showLightboxImage(activeLightbox.index - 1); }
            else if (event.key === 'ArrowRight') { event.preventDefault(); showLightboxImage(activeLightbox.index + 1); }
            return;
        }
        if (!activeModal) return;
        if (event.key === 'Escape') { event.preventDefault(); closeModal(); }
        if (event.key === 'Tab') {
            const focusable = [...activeModal.modal.querySelectorAll('button:not([disabled]), input:not([type="hidden"]):not([tabindex="-1"]), select, textarea, a[href]')].filter(el => el.getClientRects().length);
            const first = focusable[0]; const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    function boot() {
        init();
        if (window.elementorFrontend?.hooks) window.elementorFrontend.hooks.addAction('frontend/element_ready/global', $scope => init($scope[0]));
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
    if (window.jQuery) window.jQuery(window).on('elementor/frontend/init', boot);
})();
document.addEventListener('click', event => {
    const link = event.target.closest?.('a[data-fcc-interest]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const target = document.getElementById(link.hash.slice(1));
    const select = target?.matches('[data-fcc-investor]') ? target.querySelector('select[name="interest"]') : null;
    if (!select || !Array.from(select.options).some(option => option.value === link.dataset.fccInterest)) return;
    select.value = link.dataset.fccInterest;
    select.dispatchEvent(new Event('change', { bubbles: true }));
    select.focus({ preventScroll: true });
});
