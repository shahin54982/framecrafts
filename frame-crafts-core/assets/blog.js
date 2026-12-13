(function () {
    'use strict';
    const initialized = new WeakSet();
    function boot(scope) {
        (scope || document).querySelectorAll('[data-ith-blog]').forEach(root => {
            if (initialized.has(root)) return;
            initialized.add(root);
            const results = root.querySelector('[data-ith-results]');
            const pagination = root.querySelector('[data-ith-pagination]');
            const status = root.querySelector('.ith-blog-status');
            const strings = window.FCCBlogStrings || {};
            let busy = false;
            root.addEventListener('click', async event => {
                const link = event.target.closest('[data-ith-category], [data-ith-page]');
                if (!link || link.closest('[data-ith-blog]') !== root || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                if (busy) return;
                const filter = link.hasAttribute('data-ith-category');
                const category = filter ? link.dataset.ithCategory : root.dataset.category;
                const page = filter ? 1 : Number(link.dataset.ithPage);
                const append = !filter && link.classList.contains('ith-blog-load-more');
                const request = new FormData();
                request.append('action', 'fcc_blog_fetch');
                request.append('config', root.dataset.config);
                request.append('signature', root.dataset.signature);
                request.append('widget', root.dataset.id);
                request.append('page', String(page));
                request.append('category', category || '0');
                request.append('base_url', window.location.href.split('#')[0]);
                busy = true; root.setAttribute('aria-busy', 'true');
                status.textContent = strings.loading || 'Loading posts…';
                const controller = new AbortController();
                const timer = window.setTimeout(() => controller.abort(), 20000);
                try {
                    const response = await fetch(root.dataset.endpoint, {method: 'POST', body: request, credentials: 'same-origin', signal: controller.signal});
                    const data = await response.json();
                    if (!response.ok || !data.success || typeof data.data?.html !== 'string' || typeof data.data?.pagination !== 'string') throw new Error(data.data?.message || strings.error || 'Unable to load posts. Try again.');
                    if (!root.isConnected) return;
                    const focusedPagination = pagination.contains(document.activeElement);
                    // HTML is rendered and escaped by the same signed, public-post-only PHP renderer as the initial page.
                    if (append) results.insertAdjacentHTML('beforeend', data.data.html);
                    else results.innerHTML = data.data.html;
                    pagination.innerHTML = data.data.pagination;
                    root.dataset.category = category || '0';
                    root.querySelectorAll('[data-ith-category]').forEach(item => {
                        if (item.dataset.ithCategory === root.dataset.category) item.setAttribute('aria-current', 'true');
                        else item.removeAttribute('aria-current');
                    });
                    status.textContent = (strings.loaded || '%d posts found.').replace('%d', String(data.data.total));
                    if (focusedPagination) {
                        if (append) (pagination.querySelector('a') || root).focus({preventScroll: true});
                        else root.focus({preventScroll: true});
                    }
                } catch (error) {
                    status.textContent = error.name === 'AbortError' ? (strings.error || 'Unable to load posts. Try again.') : error.message;
                } finally {
                    window.clearTimeout(timer); busy = false; root.removeAttribute('aria-busy');
                }
            });
        });
    }
    function editorHook() {
        if (window.elementorFrontend?.hooks) window.elementorFrontend.hooks.addAction('frontend/element_ready/fcc-blog-posts.default', scope => boot(scope[0] || scope));
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => boot(document)); else boot(document);
    editorHook();
    if (window.jQuery) window.jQuery(window).on('elementor/frontend/init', editorHook);
})();
