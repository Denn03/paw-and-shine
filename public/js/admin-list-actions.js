const adminList = document.querySelector('[data-ajax-filter]');

if (adminList) {
    const actionMessage = adminList.querySelector('[data-filter-message]');
    const status = adminList.querySelector('[data-customer-status]');
    status?.addEventListener('change', () => status.form.requestSubmit());

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (event.defaultPrevented || !form.matches('[data-list-action]')) return;
        event.preventDefault();
        if (form.hasAttribute('aria-busy')) return;

        const data = new FormData(form);
        const button = form.querySelector('button[type="submit"]');
        form.setAttribute('aria-busy', 'true');
        button.disabled = true;
        actionMessage.classList.remove('text-danger');
        actionMessage.textContent = form.dataset.listAction;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: data,
            });
            if (response.status === 422) {
                const { errors } = await response.json();
                actionMessage.classList.add('text-danger');
                actionMessage.textContent = Object.values(errors ?? {}).flat().join(' ') || 'Check the selected record.';
                return;
            }
            if (!response.ok) throw new Error('List action failed');

            const { message } = await response.json();
            adminList.dispatchEvent(new CustomEvent('refresh-results', { detail: { message } }));
        } catch {
            actionMessage.classList.add('text-danger');
            actionMessage.textContent = 'Could not confirm the update. Check the list before trying again.';
        } finally {
            form.removeAttribute('aria-busy');
            button.disabled = false;
        }
    });
}
