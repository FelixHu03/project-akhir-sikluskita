import './echo';

function initializeAccountNotifications() {

    const container = document.getElementById(
        'account-notifications'
    );

    if (!container || !window.Echo) {
        return;
    }

    const userId = container.dataset.userId;

    let requestNumber = 0;

    // Mengambil notifikasi terbaru
    async function refreshNotifications() {

        const currentRequest = ++requestNumber;

        try {

            const response = await fetch(container.dataset.url, {
                headers: {
                    'Accept': 'application/json',
                },
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error('Failed to load account notifications');
            }

            const html = await response.text();

            if (currentRequest === requestNumber) {
                container.innerHTML = html;
            }

        } catch (error) {

            console.error(error);

        }
    }

    // Mendengarkan private channel User
    window.Echo.private(`account.${userId}`)

        .subscribed(() => {

            console.log('Account notification channel connected');

            refreshNotifications();

        })

        .listen('.account.updated', () => {

            console.log('Account status updated');

            refreshNotifications();

        })

        .error((error) => {

            console.error(
                'Account notification channel error',
                error
            );

        });

}

if (document.readyState === 'loading') {

    document.addEventListener(
        'DOMContentLoaded',
        initializeAccountNotifications
    );

} else {

    initializeAccountNotifications();

}
