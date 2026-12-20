(() => {
    const button = document.querySelector('.menu-toggle');
    const navigation = document.querySelector('#site-navigation');

    if (!button || !navigation) {
        return;
    }

    button.addEventListener('click', () => {
        const isExpanded = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!isExpanded));
        navigation.classList.toggle('is-open', !isExpanded);
    });

    navigation.addEventListener('click', (event) => {
        if (event.target instanceof HTMLAnchorElement) {
            button.setAttribute('aria-expanded', 'false');
            navigation.classList.remove('is-open');
        }
    });
})();
