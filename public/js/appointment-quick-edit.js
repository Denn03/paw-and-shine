const appointmentList = document.querySelector('[data-ajax-filter]');

if (appointmentList) {
    let savingRows = 0;
    let refreshMessage;

    appointmentList.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('[data-quick-appointment]')) return;
        event.preventDefault();
        if (form.hasAttribute('aria-busy')) return;

        const fields = [...form.elements].filter((control) => control.hasAttribute('data-saved-value'));
        const feedback = form.closest('tr').nextElementSibling;
        const message = feedback.querySelector('[data-quick-message]');
        const showMessage = (text, error = false) => {
            feedback.hidden = false;
            message.textContent = text;
            message.classList.toggle('text-danger', error);
        };

        const changed = fields.filter((field) => field.value !== field.dataset.savedValue);
        if (!changed.length) {
            showMessage('Choose a change before saving.');
            return;
        }

        const data = new FormData(form);
        for (const field of fields) {
            if (!changed.includes(field)) data.delete(field.name);
            field.removeAttribute('aria-invalid');
        }

        const button = form.querySelector('button[type="submit"]');
        const focused = document.activeElement;
        form.setAttribute('aria-busy', 'true');
        button.disabled = true;
        for (const field of fields) field.disabled = true;
        savingRows++;
        showMessage('Saving appointment…');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: data,
            });
            if (response.status === 422) {
                const { errors } = await response.json();
                for (const name of Object.keys(errors ?? {})) form.elements.namedItem(name)?.setAttribute('aria-invalid', 'true');
                showMessage(Object.values(errors ?? {}).flat().join(' ') || 'Check the appointment details.', true);
                return;
            }
            if (!response.ok) throw new Error('Appointment save failed');

            const saved = await response.json();
            for (const field of fields) {
                field.value = saved[field.name];
                field.dataset.savedValue = field.value;
            }
            showMessage(saved.message);

            refreshMessage = saved.message;
        } catch {
            showMessage('Could not confirm the update. Check the appointment before trying again.', true);
        } finally {
            button.disabled = false;
            for (const field of fields) field.disabled = false;
            form.removeAttribute('aria-busy');
            if ((focused === button || fields.includes(focused)) && document.activeElement === document.body) focused.focus();
            savingRows--;
            if (savingRows === 0 && refreshMessage) {
                appointmentList.dispatchEvent(new CustomEvent('refresh-results', { detail: { message: refreshMessage } }));
                refreshMessage = undefined;
            }
        }
    });
}
