const appointmentForm = document.querySelector('[data-appointment-update]');

if (appointmentForm) {
    const appointmentMessage = appointmentForm.querySelector('[data-appointment-message]');
    const appointmentBadge = document.querySelector('[data-appointment-status]');
    const paymentBadge = document.querySelector('[data-appointment-payment-status]');
    const paymentMethod = document.querySelector('[data-appointment-payment-method]');
    const paymentDate = document.querySelector('[data-appointment-payment-date]');

    function setBadge(badge, value) {
        badge.className = `status-pill status-${value}`;
        badge.textContent = value.charAt(0).toUpperCase() + value.slice(1).replaceAll('_', ' ');
    }

    appointmentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (appointmentForm.hasAttribute('aria-busy')) return;

        const data = new FormData(appointmentForm);
        const controls = appointmentForm.querySelectorAll('button:enabled, select:enabled, textarea:enabled, input[type="date"]:enabled');
        const focusedControl = document.activeElement;
        appointmentForm.setAttribute('aria-busy', 'true');
        appointmentMessage.classList.remove('text-danger', 'text-success');
        appointmentMessage.textContent = 'Saving appointment…';
        for (const control of controls) {
            control.removeAttribute('aria-invalid');
            control.disabled = true;
        }

        try {
            const response = await fetch(appointmentForm.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: data,
            });
            if (response.status === 422) {
                const { errors } = await response.json();
                for (const name of Object.keys(errors ?? {})) {
                    appointmentForm.elements.namedItem(name)?.setAttribute('aria-invalid', 'true');
                }
                appointmentMessage.textContent = Object.values(errors ?? {}).flat().join(' ') || 'Check the appointment details.';
                appointmentMessage.classList.add('text-danger');
                return;
            }
            if (!response.ok) throw new Error('Appointment update failed');

            const update = await response.json();
            setBadge(appointmentBadge, update.status);
            setBadge(paymentBadge, update.payment_status);
            paymentMethod.textContent = update.payment_method_label;
            paymentDate.textContent = update.payment_received_on_label ?? '—';
            appointmentForm.elements.namedItem('payment_received_on').value = update.payment_received_on ?? '';
            appointmentMessage.classList.add('text-success');
            appointmentMessage.textContent = update.message;
        } catch {
            appointmentMessage.classList.add('text-danger');
            appointmentMessage.textContent = 'Could not confirm the update. Check the appointment before trying again.';
        } finally {
            for (const control of controls) control.disabled = false;
            appointmentForm.removeAttribute('aria-busy');
            if ([...controls].includes(focusedControl) && document.activeElement === document.body) focusedControl.focus();
        }
    });
}
