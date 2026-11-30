export async function runMidtransPayment(form, {
    loadSnap,
    fetcher = (...args) => fetch(...args),
    onRefresh = () => document.dispatchEvent(new CustomEvent('payments:refresh')),
} = {}) {
    if (form.dataset.paying === 'true') return;
    const manager = form.closest('[data-payment-manager]');
    const feedback = form.querySelector('[data-midtrans-feedback]');
    const sharedFeedback = manager?.querySelector('[data-manager-feedback]');
    const button = form.querySelector('button');
    form.dataset.paying = 'true';
    if (manager) manager.dataset.gatewayBusy = 'true';
    button.disabled = true;
    feedback.textContent = 'Menyiapkan pembayaran Midtrans...';
    let completed = false;

    function release() {
        delete form.dataset.paying;
        if (manager) delete manager.dataset.gatewayBusy;
        button.disabled = false;
    }

    async function post(url) {
        const response = await fetcher(url, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            redirect: 'error',
        });
        const data = response.headers.get('content-type')?.includes('application/json') ? await response.json() : {};
        if (!response.ok) {
            throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : data.message || 'Pembayaran belum dapat diproses. Coba lagi.');
        }
        return data;
    }

    async function reconcile() {
        if (completed) return;
        completed = true;
        // A browser callback is only a request to check the authoritative server status.
        feedback.textContent = 'Memeriksa status langsung ke Midtrans...';
        try {
            const result = await post(form.dataset.syncUrl);
            if (sharedFeedback) sharedFeedback.textContent = result.message;
        } catch (error) {
            if (sharedFeedback) sharedFeedback.textContent = error.message;
        } finally {
            release();
            onRefresh();
        }
    }

    try {
        const snap = await loadSnap(form);
        const data = await post(form.action);
        if (typeof data.token !== 'string' || !data.token) throw new Error('Token pembayaran tidak valid.');
        feedback.textContent = 'Selesaikan pembayaran pada jendela Midtrans.';
        snap.pay(data.token, {
            onSuccess: reconcile,
            onPending: reconcile,
            onError: reconcile,
            onClose: reconcile,
        });
    } catch (error) {
        feedback.textContent = error.message;
        release();
        onRefresh();
    }
}
