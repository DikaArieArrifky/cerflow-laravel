const themeSwitch = document.getElementById('theme-toggle');
if (themeSwitch) {
    const root = document.documentElement;
    function syncThemeSwitch() {
        const light = root.dataset.theme === 'light';
        themeSwitch.setAttribute('aria-checked', String(light));
        themeSwitch.title = light ? 'Gunakan mode gelap' : 'Gunakan mode terang';
    }
    syncThemeSwitch();
    themeSwitch.addEventListener('click', () => {
        root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light';
        syncThemeSwitch();
        try { localStorage.setItem('cerflow.theme', root.dataset.theme); } catch {}
        document.dispatchEvent(new Event('cerflow:theme'));
    });
}

const sidebar = document.getElementById('teacher-nav');
if (sidebar) {
    const toggle = document.getElementById('nav-switch');
    const shade = document.getElementById('nav-shade');
    const navHeading = document.getElementById('nav-heading');
    const bar = document.getElementById('teacher-bar');
    const title = document.getElementById('page-heading');
    const intro = document.getElementById('page-intro');
    const narrow = matchMedia('(max-width:899px)');
    sidebar.querySelectorAll('nav a').forEach(link => {
        if (link.classList.contains('bg-indigo-50')) link.setAttribute('aria-current', 'page');
    });
    let compact = location.pathname.endsWith('/studio') || localStorage.getItem('cerflow.compact') === 'yes';
    function updateMenu(open = false) {
        const expanded = narrow.matches ? open : !compact;
        const restoreFocus = sidebar.contains(document.activeElement) || document.activeElement === toggle;
        const toggleHost = narrow.matches && !open ? bar : navHeading;
        if (toggle.parentElement !== toggleHost) toggleHost.prepend(toggle);
        if (expanded) navHeading.append(title);
        else intro.prepend(title);
        sidebar.classList.toggle('compact', !narrow.matches && compact);
        sidebar.classList.toggle('open', open);
        shade.hidden = !open;
        sidebar.nextElementSibling.inert = open;
        toggle.setAttribute('aria-expanded', expanded);
        toggle.setAttribute('aria-label', expanded ? 'Tutup menu' : 'Buka menu');
        if (open || restoreFocus) toggle.focus({ preventScroll: true });
    }
    toggle.onclick = () => {
        if (narrow.matches) return updateMenu(shade.hidden);
        compact = !compact;
        localStorage.setItem('cerflow.compact', compact ? 'yes' : 'no');
        updateMenu();
    };
    shade.onclick = () => { updateMenu(); toggle.focus(); };
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !shade.hidden) shade.click();
    });
    narrow.onchange = () => updateMenu();
    updateMenu();
}

const board = document.querySelector('#svg-canvas + .grid');
if (board) {
    const viewport = board.parentElement;
    const toolbar = document.createElement('div');
    toolbar.className = 'map-tools';
    toolbar.innerHTML = `
        <button type="button" aria-label="Geser ke kiri">&larr;</button>
        <button type="button" aria-label="Perkecil">&minus;</button>
        <button type="button" aria-label="Atur ulang ukuran" data-reset>100%</button>
        <button type="button" aria-label="Perbesar">+</button>
        <button type="button" aria-label="Geser ke kanan">&rarr;</button>`;
    viewport.before(toolbar);
    const [left, minus, reset, plus, right] = toolbar.children;
    let scale = 100;
    function zoom(next) {
        const ratio = next / scale;
        const x = (viewport.scrollLeft + viewport.clientWidth / 2) * ratio;
        const y = (viewport.scrollTop + viewport.clientHeight / 2) * ratio;
        scale = next;
        board.style.zoom = scale / 100;
        reset.textContent = scale + '%';
        minus.disabled = scale <= 40;
        plus.disabled = scale >= 180;
        window.dispatchEvent(new Event('resize'));
        viewport.scrollTo(x - viewport.clientWidth / 2, y - viewport.clientHeight / 2);
    }
    left.onclick = () => viewport.scrollBy(-viewport.clientWidth * .7, 0);
    right.onclick = () => viewport.scrollBy(viewport.clientWidth * .7, 0);
    minus.onclick = () => zoom(scale - 20);
    plus.onclick = () => zoom(scale + 20);
    reset.onclick = () => zoom(100);
    viewport.addEventListener('pointerdown', e => {
        if (e.pointerType !== 'mouse' || e.button || e.target.closest('.card-item,path')) return;
        viewport.setPointerCapture(e.pointerId);
    });
    viewport.addEventListener('pointermove', e => {
        if (e.pointerType === 'mouse' && viewport.hasPointerCapture(e.pointerId) && !viewport.classList.contains('connecting'))
            viewport.scrollBy(-e.movementX, -e.movementY);
    });
    document.querySelectorAll('#view-editor > .sticky button').forEach(button => {
        button.setAttribute('aria-label', button.textContent.trim());
    });
}
