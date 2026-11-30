export function createFragmentRefresher(container, {
    url = () => container.dataset.url || window.location.href,
    canRefresh = () => true,
    onDeferred = () => {},
    onBeforeReplace = () => {},
    onChange = () => {},
    onSuccess = () => {},
    onError = error => console.error('Automatic update failed:', error),
    fetcher = (...args) => fetch(...args),
} = {}) {
    let refreshing = false;
    let pending = false;
    let stopped = false;
    let lastHtml = container.innerHTML;

    async function refresh() {
        if (stopped) return;
        pending = true;

        if (!canRefresh()) {
            onDeferred();
            return;
        }

        if (refreshing) return;
        refreshing = true;
        pending = false;

        try {
            const requestedUrl = url();
            const response = await fetcher(requestedUrl, {
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
                credentials: 'same-origin',
                redirect: 'error',
                signal: AbortSignal.timeout(15000),
            });

            if (!response.ok || response.redirected) {
                if ([401, 403, 419].includes(response.status)) stopped = true;
                throw new Error('Data tidak dapat diperbarui. Periksa koneksi atau masuk kembali.');
            }

            const html = await response.text();
            const updated = new DOMParser().parseFromString(html, 'text/html').getElementById(container.id);

            if (!updated) throw new Error('Bagian halaman yang diperbarui tidak ditemukan.');
            if (stopped) return;
            if (requestedUrl !== url()) {
                pending = true;
                return;
            }

            if (!canRefresh()) {
                pending = true;
                onDeferred();
                return;
            }

            if (lastHtml !== updated.innerHTML) {
                onBeforeReplace();
                container.innerHTML = updated.innerHTML;
                lastHtml = updated.innerHTML;
                onChange();
            }

            onSuccess();
        } catch (error) {
            onError(error);
        } finally {
            refreshing = false;
            if (pending && canRefresh() && !stopped) void refresh();
        }
    }

    return {
        refresh,
        resume() {
            if (pending) void refresh();
        },
        stop() {
            stopped = true;
        },
    };
}
