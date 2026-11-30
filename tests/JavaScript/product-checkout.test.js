import { test } from 'node:test';
import assert from 'node:assert/strict';
import { productOrderSummary, mountProductCheckout } from '../../resources/js/product-checkout.js';

test('pcs checkout previews pieces and the exact total', () => {
    assert.deepEqual(productOrderSummary(15000, 3, 'pcs', 10), { pieces: 3, total: 45000, valid: true });
});

test('dozen checkout previews twelve pieces per unit without changing the per-dozen price', () => {
    assert.deepEqual(productOrderSummary(180000, 2, 'lusin', 24), { pieces: 24, total: 360000, valid: true });
});

test('insufficient stock invalid quantities and gateway total limits are rejected in previews', () => {
    assert.equal(productOrderSummary(180000, 2, 'lusin', 23).valid, false);
    assert.equal(productOrderSummary(15000, 1.5, 'pcs', 100).valid, false);
    assert.equal(productOrderSummary(15000, 0, 'pcs', 100).valid, false);
    assert.equal(productOrderSummary(1, 1, 'pcs', 100).valid, false);
    assert.equal(productOrderSummary(1000000000, 2, 'pcs', 100).valid, false);
    assert.equal(productOrderSummary(15000, 1, 'kg', 100).valid, false);
});

test('checkout controls update the total and maximum quantity for each sale unit', () => {
    const handlers = {};
    const unit = {
        value: 'pcs', selectedOptions: [{ dataset: { price: '15000' } }],
        addEventListener: (name, callback) => { handlers[name] = callback; },
    };
    const quantity = { value: '2', addEventListener: (name, callback) => { handlers[name] = callback; } };
    const output = { textContent: '' };
    mountProductCheckout({
        dataset: { stock: '25' },
        querySelector: selector => selector.includes('unit') ? unit : selector.includes('quantity') ? quantity : output,
    });
    assert.equal(quantity.max, '25');
    assert.match(output.textContent, /2 pcs/);
    unit.value = 'lusin';
    unit.selectedOptions = [{ dataset: { price: '180000' } }];
    handlers.change();
    assert.equal(quantity.max, '2');
    assert.match(output.textContent, /24 pcs/);
    quantity.value = '3';
    handlers.input();
    assert.match(output.textContent, /Periksa jumlah/);
});
