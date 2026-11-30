import { afterEach, beforeEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { runMidtransPayment } from '../../resources/js/midtrans-payment.js';

const originalFormData = globalThis.FormData;
beforeEach(() => {
    globalThis.FormData = class {
        constructor(form) { this.form = form; }
    };
});
afterEach(() => { globalThis.FormData = originalFormData; });

function fixture() {
    const feedback = { textContent: '' };
    const sharedFeedback = { textContent: '' };
    const button = { disabled: false };
    const manager = { dataset: {}, querySelector: () => sharedFeedback };
    const form = {
        dataset: { syncUrl: '/payments/1/midtrans/sync' },
        action: '/payments/1/midtrans/token',
        closest: () => manager,
        querySelector: selector => selector === 'button' ? button : feedback,
    };
    return { form, manager, button, feedback, sharedFeedback };
}

function response(data, ok = true) {
    return { ok, headers: { get: () => 'application/json' }, json: async () => data };
}

test('a success callback never grants service locally and always checks server status', async () => {
    const { form, manager, button, sharedFeedback } = fixture();
    let callbacks;
    const urls = [];
    let refreshes = 0;
    await runMidtransPayment(form, {
        loadSnap: async () => ({ pay: (token, options) => { assert.equal(token, 'token'); callbacks = options; } }),
        fetcher: async (url, options) => {
            urls.push(url);
            assert.equal(options.method, 'POST');
            assert.equal(options.redirect, 'error');
            return response(url.endsWith('/token') ? { token: 'token' } : { status: 'pending', message: 'Menunggu konfirmasi server.' });
        },
        onRefresh: () => { refreshes++; },
    });
    assert.equal(button.disabled, true);
    assert.equal(manager.dataset.gatewayBusy, 'true');
    await callbacks.onSuccess({ transaction_status: 'settlement', status_code: '200' });
    assert.deepEqual(urls, ['/payments/1/midtrans/token', '/payments/1/midtrans/sync']);
    assert.equal(sharedFeedback.textContent, 'Menunggu konfirmasi server.');
    assert.equal(button.disabled, false);
    assert.equal(manager.dataset.gatewayBusy, undefined);
    assert.equal(refreshes, 1);
});

test('duplicate snap callbacks reconcile only once', async () => {
    const { form } = fixture();
    let callbacks;
    let requests = 0;
    await runMidtransPayment(form, {
        loadSnap: async () => ({ pay: (_, options) => { callbacks = options; } }),
        fetcher: async () => { requests++; return response({ token: 'token', message: 'Checked' }); },
        onRefresh: () => {},
    });
    await callbacks.onPending();
    await callbacks.onClose();
    await callbacks.onSuccess();
    assert.equal(requests, 2);
});

test('closing snap still reconciles but never assumes the customer paid', async () => {
    const { form, sharedFeedback } = fixture();
    let callbacks;
    await runMidtransPayment(form, {
        loadSnap: async () => ({ pay: (_, options) => { callbacks = options; } }),
        fetcher: async url => response(url.endsWith('/token') ? { token: 'token' } : { status: 'unpaid', message: 'Belum dibayar' }),
        onRefresh: () => {},
    });
    await callbacks.onClose();
    assert.equal(sharedFeedback.textContent, 'Belum dibayar');
});

test('token failures release the page and do not open a payment window', async () => {
    const { form, manager, button, feedback } = fixture();
    let opened = false;
    await runMidtransPayment(form, {
        loadSnap: async () => ({ pay: () => { opened = true; } }),
        fetcher: async () => response({ errors: { midtrans: ['Token could not be created'] } }, false),
        onRefresh: () => {},
    });
    assert.equal(opened, false);
    assert.equal(button.disabled, false);
    assert.equal(manager.dataset.gatewayBusy, undefined);
    assert.equal(feedback.textContent, 'Token could not be created');
});

test('unavailable snap scripts do not create remote payment requests', async () => {
    const { form, feedback } = fixture();
    let requests = 0;
    await runMidtransPayment(form, {
        loadSnap: async () => { throw new Error('Script unavailable'); },
        fetcher: async () => { requests++; return response({}); },
        onRefresh: () => {},
    });
    assert.equal(requests, 0);
    assert.equal(feedback.textContent, 'Script unavailable');
});

test('double clicks cannot create competing payment sessions', async () => {
    const { form } = fixture();
    let resolveSnap;
    let requests = 0;
    let callbacks;
    const options = {
        loadSnap: () => new Promise(resolve => { resolveSnap = resolve; }),
        fetcher: async () => { requests++; return response({ token: 'token', message: 'Checked' }); },
        onRefresh: () => {},
    };
    const first = runMidtransPayment(form, options);
    await runMidtransPayment(form, options);
    resolveSnap({ pay: (_, value) => { callbacks = value; } });
    await first;
    assert.equal(requests, 1);
    await callbacks.onClose();
});
