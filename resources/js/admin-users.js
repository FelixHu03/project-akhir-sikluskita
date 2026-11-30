import { onReady, watchFragment } from './realtime';
import { submitAsyncForm } from './async-form';

onReady(() => {
    const container = document.getElementById('admin-users-content');
    if (!container) return;

    const modal = document.getElementById('confirm-account-modal');
    const submitButton = document.getElementById('confirm-account-submit');
    const feedback = document.getElementById('users-feedback');
    let selectedForm = null;
    let confirmedForm = null;

    const refresher = watchFragment(container, {
        channel: 'admin.dashboard',
        event: '.users.updated',
        privateChannel: true,
        status: document.getElementById('users-realtime-status'),
        notice: document.getElementById('users-update-notice'),
        deferWhileEditing: true,
    });

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !container.contains(form) || form.method === 'dialog') return;
        event.preventDefault();

        if (form.matches('[data-confirm-account]') && confirmedForm !== form) {
            selectedForm = form;
            const approve = form.dataset.confirmAccount === 'approve';
            document.getElementById('confirm-account-name').textContent = form.dataset.userName;
            document.getElementById('confirm-account-title').textContent = approve ? 'Approve Account?' : 'Reject Account?';
            document.getElementById('confirm-account-description').textContent = approve
                ? 'Are you sure you want to approve this user account?'
                : 'Are you sure you want to reject this user account?';
            submitButton.textContent = approve ? 'Yes, Approve' : 'Yes, Reject';
            const icon = document.getElementById('confirm-account-icon');
            icon.classList.toggle('bg-green-100', approve);
            icon.classList.toggle('text-green-600', approve);
            icon.classList.toggle('bg-red-100', !approve);
            icon.classList.toggle('text-red-600', !approve);
            document.getElementById('confirm-approve-icon').classList.toggle('hidden', !approve);
            document.getElementById('confirm-reject-icon').classList.toggle('hidden', approve);
            submitButton.classList.toggle('bg-[#005322]', approve);
            submitButton.classList.toggle('hover:bg-green-800', approve);
            submitButton.classList.toggle('bg-red-600', !approve);
            submitButton.classList.toggle('hover:bg-red-700', !approve);
            modal.showModal();
            return;
        }

        try {
            const result = await submitAsyncForm(form);
            if (!result) return;
            feedback.textContent = result.message;
            container.querySelectorAll('dialog[open]').forEach(dialog => dialog.close());
            await refresher.refresh();
        } catch (error) {
            console.error(error);
        }
    });

    submitButton.addEventListener('click', () => {
        const form = selectedForm;
        if (!form?.isConnected) return;
        confirmedForm = form;
        selectedForm = null;
        modal.close();
        form.requestSubmit();
        confirmedForm = null;
    });

    ['confirm-account-cancel', 'confirm-account-close'].forEach(id => {
        document.getElementById(id).addEventListener('click', () => {
            selectedForm = null;
            modal.close();
        });
    });
    modal.addEventListener('cancel', () => { selectedForm = null; });
});
