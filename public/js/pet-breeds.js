const breedField = document.querySelector('[data-breed-field]');

if (breedField) {
    const species = document.querySelector('#species');
    const selection = breedField.querySelector('#breed-selection');
    const selectionLabel = breedField.querySelector('label[for="breed-selection"]');
    const searchField = breedField.querySelector('[data-breed-search]');
    const searchInput = searchField.querySelector('input');
    const manualSection = breedField.querySelector('[data-breed-manual]');
    const manualInput = manualSection.querySelector('#breed');
    const manualLabel = manualSection.querySelector('label[for="breed"]');
    const status = breedField.querySelector('#breed-catalogue-status');
    const description = breedField.querySelector('#breed-description');
    const custom = '__custom_breed__';
    const urls = { dog: breedField.dataset.dogUrl, cat: breedField.dataset.catUrl };
    const fallbackBreeds = JSON.parse(breedField.dataset.fallbackBreeds);
    let pending;
    let choseCustom = false;
    let descriptions = new Map();
    let catalogue = [];

    function showFields(dropdownVisible, manualVisible) {
        selection.hidden = !dropdownVisible;
        selection.disabled = !dropdownVisible;
        selectionLabel.hidden = !dropdownVisible;
        searchField.hidden = !dropdownVisible;
        manualSection.hidden = !manualVisible;
        manualInput.required = manualVisible;
        manualLabel.textContent = dropdownVisible ? 'Breed name' : 'Breed';
    }

    function message(text) {
        status.hidden = !text;
        status.textContent = text;
    }

    function showDescription() {
        const text = descriptions.get(selection.value) ?? '';
        description.hidden = !text;
        description.textContent = text;
    }

    function showBreeds() {
        const names = [...new Set([...catalogue, 'Mixed breed', 'Unknown'])];
        const current = manualInput.value.trim();
        const keepManual = choseCustom || document.activeElement === manualInput;
        const match = keepManual ? undefined : names.find((name) => name.toLowerCase() === current.toLowerCase());
        const term = searchInput.value.trim().toLowerCase();
        const matches = names.filter((name) => name.toLowerCase().includes(term));
        const visible = match && !matches.includes(match) ? [match, ...matches] : matches;
        selection.replaceChildren(
            new Option(matches.length ? 'Choose a breed' : 'No breeds match', ''),
            ...visible.map((name) => new Option(name, name)),
            new Option('Enter another breed', custom),
        );
        selection.value = match ?? (keepManual || current ? custom : '');
        if (match) manualInput.value = match;

        showFields(true, selection.value === custom);
        showDescription();
    }

    async function loadBreeds() {
        pending?.abort();
        choseCustom = false;
        searchInput.value = '';
        descriptions.clear();
        showDescription();

        const selectedSpecies = species.value;
        const commonBreeds = fallbackBreeds[selectedSpecies];
        if (!commonBreeds) {
            showFields(false, true);
            message('');
            return;
        }

        catalogue = commonBreeds;
        showBreeds();
        message('Showing common breeds while checking the breed API.');

        const controller = new AbortController();
        pending = controller;

        try {
            const response = await fetch(urls[selectedSpecies], {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok) return;

            const { breeds, source, provider, descriptions: liveDescriptions } = await response.json();
            if (controller.signal.aborted || source !== 'api' || !Array.isArray(breeds) || !breeds.length) return;

            const liveNames = new Set(breeds.map((name) => name.toLowerCase()));
            const availableBreeds = [...breeds, ...commonBreeds.filter((name) => !liveNames.has(name.toLowerCase()))]
                .sort((first, second) => first.localeCompare(second));
            const showLiveBreeds = () => {
                descriptions = new Map(Object.entries(liveDescriptions ?? {}));
                catalogue = availableBreeds;
                showBreeds();
                message(`${breeds.length} breeds from ${provider}, plus common options.`);
            };
            if (document.activeElement === selection) {
                selection.addEventListener('blur', showLiveBreeds, { once: true, signal: controller.signal });
            } else {
                showLiveBreeds();
            }
        } catch {
            // The common breed list is already available.
        } finally {
            if (!controller.signal.aborted && catalogue === commonBreeds) {
                message('Showing common breeds. You can also enter another breed.');
            }
        }
    }

    species.addEventListener('change', () => {
        manualInput.value = '';
        loadBreeds();
    });

    selection.addEventListener('change', () => {
        choseCustom = selection.value === custom;
        manualInput.value = choseCustom ? '' : selection.value;
        showFields(true, choseCustom);
        showDescription();
        if (choseCustom) manualInput.focus();
    });

    searchInput.addEventListener('input', showBreeds);
    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') event.preventDefault();
    });
    loadBreeds();
}
