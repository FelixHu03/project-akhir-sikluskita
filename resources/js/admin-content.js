import { onReady, watchFragment } from './realtime';
import { submitAsyncForm } from './async-form';

onReady(() => {
    const manager = document.querySelector('[data-content-manager], [data-payment-manager]');
    if (!manager) return;

    const fragment = manager.querySelector('[data-manager-fragment]');
    const feedback = manager.querySelector('[data-manager-feedback]');
    const refresher = watchFragment(fragment, {
        channel: manager.dataset.channel || 'site.content',
        event: manager.dataset.event || '.content.updated',
        privateChannel: manager.hasAttribute('data-private-channel'),
        resource: manager.dataset.resource || null,
        status: manager.querySelector('[data-realtime-status]'),
        notice: manager.querySelector('[data-update-notice]'),
        deferWhileEditing: true,
    });

    manager.querySelectorAll('dialog[data-open-on-load]').forEach(dialog => dialog.showModal());
    document.addEventListener('payments:refresh', () => void refresher.refresh());

    manager.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-async-form]')) return;
        event.preventDefault();
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;

        try {
            const result = await submitAsyncForm(form);
            if (!result) return;
            feedback.textContent = result.message;
            form.closest('dialog')?.close();
            if (form.hasAttribute('data-reset-on-success')) form.reset();
            await refresher.refresh();
        } catch (error) {
            console.error(error);
        }
    });
});
