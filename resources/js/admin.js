import './echo';

function initializeAdminDashboard() {

    const statistics = document.getElementById('admin-statistics');
    const status = document.getElementById('realtime-status');
    const dot = document.getElementById('realtime-dot');
    const alertBox = document.getElementById('admin-alert');

    // Hanya dijalankan pada dashboard admin
    if (!statistics || !status || !dot) {
        return;
    }

    console.log('Admin JS berhasil dimuat');

    // Periksa Laravel Echo
    if (!window.Echo) {
        status.textContent = 'Laravel Echo unavailable';
        return;
    }

    let alertTimer;

    // Koneksi WebSocket
    const connection = window.Echo.connector.pusher.connection;

    function updateConnectionStatus(state) {

        const connected = state === 'connected';

        status.textContent = connected
            ? 'WebSocket connected'
            : 'WebSocket: ' + state;

        dot.classList.toggle('bg-green-500', connected);
        dot.classList.toggle('bg-gray-400', !connected);

        status.classList.toggle('text-green-600', connected);
        status.classList.toggle('text-gray-500', !connected);
    }

    // Periksa status koneksi saat halaman dibuka
    updateConnectionStatus(connection.state);

    // Pantau perubahan koneksi
    connection.bind('state_change', ({ current }) => {

        updateConnectionStatus(current);

    });

    // Mengambil statistik terbaru dari server
    async function refreshStatistics() {

        try {

            const response = await fetch(statistics.dataset.url, {
                headers: {
                    'Accept': 'application/json',
                },
                cache: 'no-store',
            });

            if (!response.ok) {
                throw new Error('Failed to load statistics');
            }

            const data = await response.json();

            Object.entries(data).forEach(([key, value]) => {

                const element = document.getElementById(key);

                if (element) {
                    element.textContent =
                        Number(value).toLocaleString('id-ID');
                }

            });

            return true;

        } catch (error) {

            console.error(error);
            return false;

        }
    }

    // Mendengarkan private channel admin
    window.Echo.private('admin.dashboard')

        .subscribed(() => {

            console.log('Admin private channel connected');

            refreshStatistics();

        })

        .error((error) => {

            status.textContent = 'Channel authorization failed';

            dot.classList.remove('bg-green-500');
            dot.classList.add('bg-gray-400');

            console.error(error);

        })

        .listen('.users.updated', async () => {

            console.log('User statistics event received');

            const updated = await refreshStatistics();

            if (!updated || !alertBox) {
                return;
            }

            alertBox.textContent =
                'User statistics have been updated.';

            alertBox.classList.remove('hidden');

            clearTimeout(alertTimer);

            alertTimer = setTimeout(() => {

                alertBox.classList.add('hidden');

            }, 5000);

        });

}

// Menjalankan script setelah HTML tersedia
if (document.readyState === 'loading') {

    document.addEventListener(
        'DOMContentLoaded',
        initializeAdminDashboard
    );

} else {

    initializeAdminDashboard();

}
