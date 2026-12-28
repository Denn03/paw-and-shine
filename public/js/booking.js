const booking = document.querySelector('#booking-form');

if (booking) {
    const dateInput = booking.elements.appointment_date;
    const timeInput = booking.elements.start_time;
    const petInput = booking.elements.pet_id;
    const submit = document.querySelector('#book-submit');
    const availability = document.querySelector('#availability-feedback');
    const intervalFeedback = document.querySelector('#interval-feedback');
    const intervalList = document.querySelector('#interval-list');
    const serviceMinutes = document.querySelector('#service-minutes');
    const reservedMinutes = document.querySelector('#reserved-minutes');
    const totalPrice = document.querySelector('#total-price');
    const appointmentTime = document.querySelector('#appointment-time');
    const buffer = Number(booking.dataset.buffer);
    const priceFormat = new Intl.NumberFormat('en', { maximumFractionDigits: 2 });
    let availabilityRequest;
    let intervalRequest;
    let checkTimer;
    let available = false;
    let submitting = false;

    const petSearch = booking.querySelector('[data-pet-search]');
    if (petSearch) {
        const input = petSearch.querySelector('input');
        const feedback = petSearch.querySelector('[data-pet-search-status]');
        const options = [...petInput.options];
        petSearch.hidden = false;
        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            const value = petInput.value;
            const matches = options.filter((option) => option.value && option.textContent.toLowerCase().includes(term));
            const visible = options.filter((option) => !option.value || option.value === value || matches.includes(option));
            petInput.replaceChildren(...visible);
            petInput.value = value;
            feedback.textContent = term && matches.length === 0 ? 'No pets match that search.' : '';
        });
    }

    const serviceSearch = booking.querySelector('[data-service-search]');
    if (serviceSearch) {
        const input = serviceSearch.querySelector('input');
        const feedback = serviceSearch.querySelector('[data-service-search-status]');
        const options = [...booking.querySelectorAll('.service-option')];
        const filter = () => {
            const term = input.value.trim().toLowerCase();
            let matches = 0;
            for (const option of options) {
                const match = option.textContent.toLowerCase().includes(term);
                option.hidden = !match && !option.querySelector('input').checked;
                if (match) matches++;
            }
            feedback.textContent = term && matches === 0 ? 'No services match that search.' : '';
        };
        serviceSearch.hidden = false;
        input.addEventListener('input', filter);
        booking.querySelector('.service-options').addEventListener('change', filter);
    }

    booking.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('#booking-pet-search, #booking-service-search')) event.preventDefault();
    });

    function setAvailability(message, tone = 'neutral') {
        availability.textContent = message;
        availability.dataset.tone = tone;
        available = tone === 'success';
        submit.disabled = !available || !petInput.value || submitting;
    }

    function priceLabel(price) {
        return priceFormat.format(price) + ' MMK';
    }

    async function readResponse(result) {
        if (result.status === 401 || result.status === 419) {
            throw new Error('Your session expired. Reload this page or log in again.');
        }

        if (result.status === 429) {
            throw new Error('Too many checks. Wait a minute, then try again.');
        }

        const isJson = (result.headers.get('content-type') || '').includes('application/json');
        const json = isJson ? await result.json() : null;

        if (result.status === 422 && json?.message) {
            throw new Error(json.message);
        }

        if (!result.ok || !json) {
            throw new Error('The studio could not check the schedule. Please try again.');
        }

        return json;
    }

    function refreshAvailability() {
        clearTimeout(checkTimer);
        availabilityRequest?.abort();
        appointmentTime.textContent = '—';

        const selected = [...booking.querySelectorAll('input[name="service_ids[]"]:checked')];
        const minutes = selected.reduce((sum, input) => sum + Number(input.dataset.minutes), 0);
        const totalMinor = selected.reduce((sum, input) => sum + Number(input.dataset.minor), 0);
        serviceMinutes.textContent = minutes ? minutes + ' min' : '—';
        reservedMinutes.textContent = minutes ? (minutes + buffer) + ' min' : '—';
        totalPrice.textContent = selected.length ? priceLabel(totalMinor / 100) : '—';

        if (!selected.length || !dateInput.value || !timeInput.value) {
            setAvailability(!selected.length ? 'Select at least one service.' : 'Select a date and time to check availability.');
            return;
        }

        setAvailability('Checking availability…');
        const controller = new AbortController();
        availabilityRequest = controller;
        const body = {
            service_ids: selected.map((input) => input.value),
            appointment_date: dateInput.value,
            start_time: timeInput.value,
        };

        checkTimer = setTimeout(async () => {
            try {
                const response = await fetch(booking.dataset.availabilityUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': booking.elements._token.value,
                    },
                    body: JSON.stringify(body),
                    signal: controller.signal,
                });
                const result = await readResponse(response);
                if (controller.signal.aborted) return;

                appointmentTime.textContent = result.start_time.slice(0, 5) + '–' + result.end_time.slice(0, 5);
                serviceMinutes.textContent = result.service_minutes + ' min';
                reservedMinutes.textContent = result.reserved_minutes + ' min';
                totalPrice.textContent = priceLabel(Number(result.total_price));
                setAvailability(result.message, 'success');
            } catch (error) {
                if (!controller.signal.aborted) {
                    const message = error instanceof TypeError ? 'The studio could not be reached. Check your connection and try again.' : error.message;
                    setAvailability(message, 'danger');
                }
            }
        }, 220);
    }

    async function refreshIntervals() {
        intervalRequest?.abort();
        intervalList.replaceChildren();
        intervalList.hidden = true;
        if (!dateInput.value) {
            intervalFeedback.textContent = 'Select a date to see booked times.';
            return;
        }

        intervalFeedback.textContent = 'Loading booked intervals…';
        const controller = new AbortController();
        intervalRequest = controller;
        const url = new URL(booking.dataset.intervalsUrl, window.location.origin);
        url.searchParams.set('appointment_date', dateInput.value);

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: controller.signal,
            });
            const result = await readResponse(response);
            if (controller.signal.aborted) return;

            intervalFeedback.textContent = result.intervals.length ? '' : 'No intervals are booked on this date.';
            for (const interval of result.intervals) {
                const item = document.createElement('li');
                const time = document.createElement('span');
                const badge = document.createElement('span');
                time.textContent = interval.start_time + '–' + interval.end_time;
                badge.textContent = interval.status;
                badge.className = 'status-pill status-pending';
                item.append(time, badge);
                intervalList.append(item);
            }
            intervalList.hidden = !result.intervals.length;
        } catch (error) {
            if (!controller.signal.aborted) {
                intervalFeedback.textContent = error instanceof TypeError
                    ? 'Could not load booked times. Check your connection and try again.'
                    : error.message;
            }
        }
    }

    booking.addEventListener('input', (event) => {
        if (event.target === petInput) {
            submit.disabled = !available || !petInput.value || submitting;
        }

        if (event.target === dateInput) refreshIntervals();
        if (event.target === dateInput || event.target === timeInput || event.target.name === 'service_ids[]') {
            refreshAvailability();
        }
    });

    booking.addEventListener('submit', (event) => {
        if (!available || !petInput.value || submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        submit.disabled = true;
        submit.textContent = 'Booking…';
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            submitting = false;
            submit.textContent = 'Confirm booking';
            refreshAvailability();
            refreshIntervals();
        }
    });

    refreshAvailability();
    refreshIntervals();
}
