const filterPanel = document.querySelector('[data-ajax-filter]');

if (filterPanel) {
    const filterForm = filterPanel.querySelector('form');
    const filterMessage = filterPanel.querySelector('[data-filter-message]');
    const clearFilters = filterPanel.querySelector('[data-ajax-clear]');
    const receivedTotal = filterPanel.querySelector('strong[data-received-total]');
    const filterFields = [...filterForm.elements].filter((field) => field.name);
    const singleDay = filterForm.elements.namedItem('date');
    const rangeStart = filterForm.elements.namedItem('from');
    const rangeEnd = filterForm.elements.namedItem('to');
    let results = filterPanel.querySelector('[data-ajax-results]');
    let pendingFilter;

    async function loadResults(url, { pushHistory = true, restoreFields = false, feedback = '' } = {}) {
        pendingFilter?.request.abort();
        const request = new AbortController();
        pendingFilter = { request, url, pushHistory, restoreFields };

        results.setAttribute('aria-busy', 'true');
        filterMessage.classList.remove('text-danger');
        filterMessage.textContent = 'Loading results…';

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Page-Fragment': 'filter-results' },
                cache: 'no-store',
                signal: request.signal,
            });
            if (response.status === 422) {
                const { errors } = await response.json();
                if (request.signal.aborted) return;
                filterMessage.classList.add('text-danger');
                filterMessage.textContent = Object.values(errors ?? {}).flat().join(' ') || 'Check the filter values.';
                return;
            }
            if (!response.ok) throw new Error('Filter request failed');

            const html = await response.text();
            if (request.signal.aborted) return;
            const nextResults = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-ajax-results]');
            if (!nextResults) throw new Error('Filter response missing results');

            if (feedback && url.href === location.href) {
                for (const field of nextResults.querySelectorAll('[data-saved-value]')) {
                    const previous = document.getElementById(field.id);
                    if (previous && previous.value !== previous.dataset.savedValue) field.value = previous.value;
                }
            }
            const focusWasInResults = results.contains(document.activeElement);
            results.replaceWith(nextResults);
            results = nextResults;
            if (receivedTotal) receivedTotal.textContent = nextResults.dataset.receivedTotal;
            if (focusWasInResults) {
                results.tabIndex = -1;
                results.focus();
            }

            const hasFilters = filterFields.some((field) => url.searchParams.get(field.name)?.trim());
            if (restoreFields) {
                for (const field of filterFields) {
                    field.value = url.searchParams.get(field.name) ?? (hasFilters ? '' : (field.dataset.defaultValue ?? ''));
                }
            }
            const focusWasOnClear = document.activeElement === clearFilters;
            clearFilters.hidden = !hasFilters;
            if (focusWasOnClear && clearFilters.hidden) filterFields[0]?.focus();

            if (pushHistory && url.href !== location.href) history.pushState(null, '', url);
            const total = Number(results.dataset.total);
            const resultsMessage = results.dataset.feedback ?? `${total} ${total === 1 ? 'result' : 'results'}`;
            filterMessage.textContent = feedback ? `${feedback} ${resultsMessage}` : resultsMessage;
        } catch {
            if (request.signal.aborted) return;
            filterMessage.classList.add('text-danger');
            filterMessage.textContent = feedback ? `${feedback} Could not refresh the results.` : 'Could not load the results. Try again.';
        } finally {
            if (pendingFilter?.request === request) {
                results.removeAttribute('aria-busy');
                pendingFilter = undefined;
            }
        }
    }

    if (singleDay && rangeStart && rangeEnd) {
        filterForm.addEventListener('change', (event) => {
            const field = event.target;
            if (!field.value) return;

            if (field === singleDay) {
                rangeStart.value = '';
                rangeEnd.value = '';
            } else if (field === rangeStart || field === rangeEnd) {
                singleDay.value = '';
            }
        });
    }

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const url = new URL(filterForm.action);
        for (const [name, value] of new FormData(filterForm)) {
            if (value.trim()) url.searchParams.append(name, value.trim());
        }
        loadResults(url);
    });

    filterPanel.addEventListener('refresh-results', (event) => {
        loadResults(pendingFilter?.url ?? new URL(location.href), {
            pushHistory: pendingFilter?.pushHistory ?? false,
            restoreFields: pendingFilter?.restoreFields ?? false,
            feedback: event.detail.message,
        });
    });

    filterPanel.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
        const link = event.target.closest('[data-ajax-clear], [data-ajax-results] .pagination-wrap a[href]');
        if (!link) return;

        event.preventDefault();
        loadResults(new URL(link.href), { restoreFields: true });
    });

    window.addEventListener('popstate', () => {
        loadResults(new URL(location.href), { pushHistory: false, restoreFields: true });
    });
}
