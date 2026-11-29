(() => {
    const sideNav = document.querySelector('#modern-side-navigation');
    const toggle = document.querySelector('[data-modern-side-nav-toggle]');
    const backdrop = document.querySelector('[data-modern-side-nav-backdrop]');

    if (!sideNav || !toggle || !backdrop) {
        return;
    }

    const compactLayout = window.matchMedia('(max-width: 900px)');
    const links = Array.from(sideNav.querySelectorAll('a[href]'));
    let isOpen = !compactLayout.matches;

    const setOpen = (open) => {
        isOpen = open;
        document.body.classList.toggle('modern-side-nav-collapsed', !open);
        document.body.classList.toggle('modern-side-nav-open', open && compactLayout.matches);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Collapse navigation' : 'Expand navigation');
        toggle.querySelector('span').textContent = open ? '<' : '>';
        sideNav.setAttribute('aria-hidden', String(!open));
        sideNav.inert = !open;
        backdrop.hidden = !(open && compactLayout.matches);
    };

    toggle.addEventListener('click', () => {
        const opening = !isOpen;
        setOpen(opening);
        if (opening && links.length > 0) {
            window.setTimeout(() => links[0].focus(), 0);
        }
    });
    backdrop.addEventListener('click', () => {
        setOpen(false);
        toggle.focus();
    });

    document.addEventListener('keydown', (event) => {
        if (!isOpen || !compactLayout.matches) {
            return;
        }

        if (event.key === 'Escape') {
            setOpen(false);
            toggle.focus();
            return;
        }

        if (event.key !== 'Tab' || links.length === 0) {
            return;
        }

        const focusableItems = [toggle, ...links];
        const focusedIndex = focusableItems.indexOf(document.activeElement);
        if (focusedIndex < 0) {
            return;
        }

        if (event.shiftKey && focusedIndex === 0) {
            event.preventDefault();
            focusableItems[focusableItems.length - 1].focus();
        } else if (!event.shiftKey && focusedIndex === focusableItems.length - 1) {
            event.preventDefault();
            focusableItems[0].focus();
        }
    });

    setOpen(isOpen);
    compactLayout.addEventListener('change', (event) => setOpen(!event.matches));
})();
