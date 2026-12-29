const adminEditor = document.querySelector('[data-admin-dialog]');

if (adminEditor) {
    const editorTitle = adminEditor.querySelector('h2');
    const editorContent = adminEditor.querySelector('[data-editor-content]');
    const editorMessage = adminEditor.querySelector('[data-editor-message]');
    const closeEditor = adminEditor.querySelector('[data-editor-close]');
    let openRequest;
    let editorLink;
    let saving = false;

    function showEditorMessage(text, error = false) {
        editorMessage.textContent = text;
        editorMessage.classList.toggle('text-danger', error);
    }

    document.addEventListener('click', async (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
        const link = event.target.closest('[data-open-editor]');
        if (!link || typeof adminEditor.showModal !== 'function') return;
        event.preventDefault();

        editorLink = link;
        editorTitle.textContent = link.getAttribute('aria-label') ?? link.textContent.trim();
        editorContent.replaceChildren();
        showEditorMessage('Loading…');
        adminEditor.showModal();
        const request = new AbortController();
        openRequest = request;

        try {
            const response = await fetch(link.href, {
                headers: { Accept: 'application/json', 'X-Page-Fragment': 'admin-editor' },
                cache: 'no-store',
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Editor request failed');
            const html = await response.text();
            if (request.signal.aborted) return;
            const form = new DOMParser().parseFromString(html, 'text/html').querySelector('form[data-admin-editor]');
            if (!form) throw new Error('Editor form missing');
            editorContent.replaceChildren(form);
            editorTitle.textContent = form.dataset.adminEditor;
            showEditorMessage('');
            adminEditor.scrollTop = 0;
            form.querySelector('input:not([type="hidden"]), textarea, select')?.focus({ preventScroll: true });
        } catch {
            if (!request.signal.aborted) showEditorMessage('Could not load this form. Close it and try again.', true);
        }
    });

    closeEditor.addEventListener('click', () => adminEditor.close());
    adminEditor.addEventListener('cancel', (event) => {
        if (saving) event.preventDefault();
    });
    adminEditor.addEventListener('close', () => {
        openRequest?.abort();
        editorContent.replaceChildren();
        if (editorLink?.isConnected) editorLink.focus();
    });

    adminEditor.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('[data-admin-editor]')) return;
        event.preventDefault();
        if (saving) return;

        const data = new FormData(form);
        const controls = [...form.elements].filter((control) => !control.disabled);
        for (const control of controls) {
            control.removeAttribute('aria-invalid');
            control.disabled = true;
        }
        saving = true;
        closeEditor.disabled = true;
        showEditorMessage('Saving…');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: data,
            });
            if (response.status === 422) {
                const { errors } = await response.json();
                for (const control of controls) {
                    if (errors?.[control.name]) control.setAttribute('aria-invalid', 'true');
                }
                showEditorMessage(Object.values(errors ?? {}).flat().join(' ') || 'Check the form details.', true);
                return;
            }
            if (!response.ok) throw new Error('Editor save failed');

            const { message } = await response.json();
            adminEditor.close();
            document.querySelector('[data-ajax-filter]')?.dispatchEvent(new CustomEvent('refresh-results', { detail: { message } }));
        } catch {
            showEditorMessage('Could not confirm the save. Check the record before trying again.', true);
        } finally {
            saving = false;
            closeEditor.disabled = false;
            for (const control of controls) control.disabled = false;
            if (adminEditor.open) form.querySelector('[aria-invalid="true"]:not([type="hidden"])')?.focus();
        }
    });
}
