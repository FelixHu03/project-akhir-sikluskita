export function mountSiteNavigation(root = document, viewport = window) {
    const menuToggle = root.getElementById('menuToggle');
    const menu = root.getElementById('navbarMenu');
    const profileToggle = root.getElementById('profileToggle');
    const profile = root.getElementById('profileMenu');
    const profileDropdown = root.getElementById('profileDropdown');
    if (!menuToggle && !profileToggle) return;

    function setMenu(open, restoreFocus = false) {
        if (!menu || !menuToggle) return;
        menu.classList.toggle('hidden', !open);
        menu.classList.toggle('flex', open);
        menuToggle.setAttribute('aria-expanded', String(open));
        menuToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        menuToggle.textContent = open ? '×' : '☰';
        if (restoreFocus) menuToggle.focus();
    }

    function setProfile(open, restoreFocus = false) {
        if (!profile || !profileToggle) return;
        profile.classList.toggle('hidden', !open);
        profileToggle.setAttribute('aria-expanded', String(open));
        if (restoreFocus) profileToggle.focus();
    }

    menuToggle?.addEventListener('click', () => {
        setMenu(menuToggle.getAttribute('aria-expanded') !== 'true');
    });
    profileToggle?.addEventListener('click', event => {
        event.stopPropagation();
        setProfile(profileToggle.getAttribute('aria-expanded') !== 'true');
    });
    menu?.addEventListener('click', event => {
        if (event.target.closest('nav a')) setMenu(false);
    });
    root.addEventListener('click', event => {
        if (!profileDropdown?.contains(event.target)) setProfile(false);
        if (!menu?.contains(event.target) && !menuToggle?.contains(event.target)) setMenu(false);
    });
    root.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (profileToggle?.getAttribute('aria-expanded') === 'true') {
            setProfile(false, true);
        } else if (menuToggle?.getAttribute('aria-expanded') === 'true') {
            setMenu(false, true);
        }
    });
    viewport.matchMedia('(min-width: 1024px)').addEventListener('change', () => {
        setProfile(false);
        setMenu(false);
    });
}
