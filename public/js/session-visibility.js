const SessionVisibility = (() => {
    const warning = document.getElementById('visibility-warning');
    const notice = document.getElementById('visibility-notice');
    let active = null;
    let leaving = false;

    function persist(session) {
        sessionStorage.setItem(session.key, JSON.stringify(session.state));
    }

    async function send(session) {
        const queue = session.state.pending;
        while (queue.length) {
            await ApiClient.request('/api/logs', {
                method: 'POST',
                keepalive: true,
                signal: AbortSignal.timeout(5000),
                body: { session_id: session.id, action_type: 'page_hidden', action_data: queue[0] }
            });
            queue.shift();
            if (active === session) persist(session);
        }
    }

    function flush() {
        const session = active;
        if (!session || !session.state.pending.length) return;
        session.sending ??= send(session)
            .catch(error => console.warn('Log halaman belum terkirim', error))
            .finally(() => { session.sending = null; });
        return session.sending;
    }

    function changed() {
        if (!active || leaving) return;
        const state = active.state;
        if (document.hidden) {
            state.since ??= Date.now();
            persist(active);
            return;
        }
        if (state.since === null) return;
        const start = state.since;
        const duration = Date.now() - start;
        state.since = null;
        if (duration >= 3000) {
            state.count++;
            state.pending.push({ hidden_at_ms: start, duration_ms: duration });
            document.getElementById('visibility-message').textContent =
                'Kejadian ke-' + state.count + '. Halaman tersembunyi selama ' +
                Math.floor(duration / 1000) + ' detik. ' +
                (state.count >= 3 ? 'Sesi ini ditandai untuk ditinjau dosen. Nilai Anda tidak berubah.'
                    : 'Tetap di halaman ini. Mulai kejadian ketiga, sesi ditandai untuk ditinjau dosen.');
            if (!warning.open) warning.showModal();
        }
        persist(active);
        flush();
    }

    function start(id) {
        if (!id) return;
        const key = 'cer_visibility_' + id;
        const state = JSON.parse(sessionStorage.getItem(key)) ?? { since: null, count: 0, pending: [] };
        active = { id, key, state };
        notice.hidden = false;
        changed();
        flush();
    }

    function stop() {
        if (active) sessionStorage.removeItem(active.key);
        active = null;
        notice.hidden = true;
        warning.close();
    }

    // Navigation can emit visibilitychange after pagehide, including on a slow reload.
    window.addEventListener('pagehide', () => { leaving = true; });
    window.addEventListener('pageshow', () => {
        leaving = false;
        changed();
    });
    document.addEventListener('visibilitychange', changed);
    window.addEventListener('online', flush);
    return { start, stop, flush };
})();
