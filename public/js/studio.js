const menuToggle = document.querySelector('.menu-toggle');
const navigation = menuToggle && document.getElementById(menuToggle.getAttribute('aria-controls'));
if (navigation) {
    menuToggle.hidden = false;
    navigation.classList.add('is-collapsible');
}

menuToggle?.addEventListener('click', () => {
    const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
    menuToggle.setAttribute('aria-expanded', String(!expanded));
    navigation.classList.toggle('is-open', !expanded);
});

navigation?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
        menuToggle.click();
        menuToggle.focus();
    }
});

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
