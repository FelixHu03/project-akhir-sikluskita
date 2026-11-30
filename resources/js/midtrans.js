import { onReady } from './realtime';
import { runMidtransPayment } from './midtrans-payment';

let snapPromise = null;

function loadSnap(form) {
    if (window.snap) return Promise.resolve(window.snap);
    if (!snapPromise) {
        snapPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = form.dataset.snapUrl;
            script.dataset.clientKey = form.dataset.clientKey;
            script.onload = () => {
                if (window.snap) resolve(window.snap);
                else {
                    snapPromise = null;
                    script.remove();
                    reject(new Error('Midtrans Snap belum tersedia. Muat ulang halaman atau coba lagi.'));
                }
            };
            script.onerror = () => {
                snapPromise = null;
                script.remove();
                reject(new Error('Script Midtrans tidak dapat dimuat. Periksa koneksi internet.'));
            };
            document.head.append(script);
        });
    }
    return snapPromise;
}

onReady(() => {
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-midtrans-form]')) return;
        event.preventDefault();
        void runMidtransPayment(form, { loadSnap });
    });
    const form = document.querySelector('[data-midtrans-form][data-auto-pay]');
    if (form) {
        delete form.dataset.autoPay;
        form.requestSubmit();
    }
});
