export async function submitAsyncForm(form) {
    if (form.dataset.submitting === 'true') return null;
    form.dataset.submitting = 'true';

    const feedback = form.querySelector('[data-form-feedback]');
    const buttons = [...form.querySelectorAll('button:not([type="button"])')];
    const disabledStates = buttons.map(button => button.disabled);
    buttons.forEach(button => { button.disabled = true; });
    if (feedback) feedback.textContent = 'Menyimpan...';

    try {
        const response = await fetch(form.action, {
            method: form.method,
            body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            redirect: 'error',
        });

        if (!response.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Respons server tidak valid. Silakan masuk kembali atau coba lagi.');
        }

        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : data.message || 'Perubahan gagal disimpan.');
        }

        if (feedback) feedback.textContent = '';
        return data;
    } catch (error) {
        if (feedback) {
            feedback.textContent = error.message;
            feedback.classList.add('text-red-700');
        }
        throw error;
    } finally {
        delete form.dataset.submitting;
        buttons.forEach((button, index) => { button.disabled = disabledStates[index]; });
    }
}
