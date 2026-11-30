export function productOrderSummary(price, quantity, unit, stock) {
    const pieces = quantity * (unit === 'lusin' ? 12 : 1);
    const total = price * quantity;
    return {
        pieces, total,
        valid: ['pcs', 'lusin'].includes(unit) && Number.isSafeInteger(price) && price > 0
            && Number.isInteger(stock) && stock >= 0 && Number.isInteger(quantity) && quantity >= 1 && quantity <= 10000
            && pieces <= stock && Number.isSafeInteger(total) && total >= 1000 && total <= 1000000000,
    };
}

export function mountProductCheckout(form) {
    const unit = form.querySelector('[name="unit"]');
    const quantity = form.querySelector('[name="quantity"]');
    const output = form.querySelector('[data-order-total]');
    function update() {
        const price = Number(unit.selectedOptions[0].dataset.price);
        const stock = Number(form.dataset.stock);
        quantity.max = String(Math.min(10000, Math.floor(stock / (unit.value === 'lusin' ? 12 : 1))));
        const summary = productOrderSummary(price, Number(quantity.value), unit.value, stock);
        output.textContent = `${summary.pieces} pcs · Total barang Rp ${summary.total.toLocaleString('id-ID')}`
            + (summary.valid ? '' : ' — Periksa jumlah, stok, dan total minimal Rp1.000.');
    }
    unit.addEventListener('change', update);
    quantity.addEventListener('input', update);
    update();
}
