(function () {
    'use strict';
    const composer = document.querySelector('[data-fcc-mail-composer]');
    if (!composer) return;
    const subject = composer.querySelector('[data-fcc-mail-subject]');
    const message = composer.querySelector('[data-fcc-mail-message]');
    const button = composer.querySelector('[data-fcc-mail-send]');
    const clear = composer.querySelector('[data-fcc-mail-clear]');
    const status = composer.querySelector('[data-fcc-mail-status]');
    const history = document.getElementById('fcc-mail-history-content');
    let busy = false, request = null;
    function announce(text, error = false) {
        status.textContent = text; status.style.color = error ? '#b32d2e' : ''; status.focus();
    }
    async function api(action, data = {}) {
        if (!window.FCCEmail?.ajax) throw new Error('Email is not configured. Reload this page.');
        const response = await fetch(window.FCCEmail.ajax, {method: 'POST', credentials: 'same-origin', body: new URLSearchParams({action, entry: composer.dataset.entry, nonce: composer.dataset.nonce, ...data})});
        const result = await response.json();
        if (!result.success) throw new Error(result.data?.message || 'The request could not be completed. Please try again.');
        return result.data;
    }
    button.addEventListener('click', async event => {
        event.preventDefault();
        if (busy || button.disabled) return;
        subject.setCustomValidity(subject.value.trim() ? '' : 'Enter an email subject.');
        message.setCustomValidity(message.value.trim() ? '' : 'Enter your message.');
        if (!subject.reportValidity() || !message.reportValidity()) return;
        busy = true; button.disabled = true; clear.disabled = true; composer.setAttribute('aria-busy', 'true');
        button.textContent = 'Sending…'; status.textContent = '';
        request ||= window.crypto?.randomUUID?.() || `${Date.now()}-${Math.random().toString(36).slice(2)}-${Math.random().toString(36).slice(2)}`;
        try {
            const result = await api('fcc_send_entry_email', {subject: subject.value, message: message.value, request_id: request});
            if (history) history.innerHTML = result.history;
            if (result.mail.status !== 'pending') request = null;
            if (result.mail.status === 'accepted') {
                message.value = ''; subject.value = subject.dataset.default;
                const workflow = document.getElementById('fcc-entry-status'); if (workflow && result.entry_status) workflow.value = result.entry_status;
            }
            announce(result.message, result.mail.status === 'failed');
        } catch (error) {
            // Keep both draft and request ID: a lost response may follow a successful send.
            announce((error.message || 'Connection failed.') + ' Your draft is kept. Check history before retrying.', true);
        } finally {
            busy = false; button.disabled = false; clear.disabled = false; button.textContent = 'Send Email'; composer.removeAttribute('aria-busy');
        }
    });
    clear.addEventListener('click', event => {
        event.preventDefault(); if (busy) return;
        subject.value = subject.dataset.default; message.value = ''; request = null;
        subject.setCustomValidity(''); message.setCustomValidity(''); status.textContent = ''; message.focus();
    });
    subject.addEventListener('input', () => subject.setCustomValidity(''));
    subject.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); message.focus(); } });
    message.addEventListener('input', () => message.setCustomValidity(''));
    history?.addEventListener('click', async event => {
        const page = event.target.closest('[data-fcc-mail-page]');
        if (!page || busy) return;
        event.preventDefault(); page.disabled = true;
        try { const result = await api('fcc_entry_email_history', {page: page.dataset.fccMailPage}); history.innerHTML = result.history; }
        catch (error) { announce(error.message || 'Could not load history.', true); page.disabled = false; }
    });
})();
