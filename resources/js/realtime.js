import Echo from './echo';
import { createFragmentRefresher } from './fragment-refresh';

export function onReady(callback) {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback, { once: true });
    } else {
        callback();
    }
}

export function watchFragment(container, {
    channel,
    event,
    privateChannel = false,
    resource = null,
    status = null,
    notice = null,
    deferWhileEditing = false,
    onBeforeReplace,
    onChange,
    onSuccess,
} = {}) {
    const refresher = createFragmentRefresher(container, {
        canRefresh: () => !deferWhileEditing || !document.querySelector('dialog[open], [data-gateway-busy="true"]'),
        onDeferred: () => notice?.classList.remove('hidden'),
        onBeforeReplace,
        onChange,
        onSuccess: () => {
            notice?.classList.add('hidden');
            onSuccess?.();
        },
        onError: error => {
            if (status) status.textContent = error.message;
            console.error(error);
        },
    });

    const subscription = privateChannel ? Echo.private(channel) : Echo.channel(channel);

    subscription
        .listen(event, data => {
            if (!resource || data.resource === resource) void refresher.refresh();
        })
        .subscribed(() => {
            if (status) status.textContent = 'Real-time aktif';
            void refresher.refresh();
        })
        .error(error => {
            if (status) status.textContent = 'Real-time terputus. Pemeriksaan otomatis setiap 30 detik.';
            console.error('Channel subscription failed:', error);
        });

    Echo.connector.pusher.connection.bind('state_change', ({ current }) => {
        if (status && current !== 'connected') {
            status.textContent = 'Menghubungkan ulang. Pemeriksaan otomatis setiap 30 detik.';
        }
    });

    // This also catches missed events and announcements whose publication time has arrived.
    setInterval(() => {
        if (!document.hidden) void refresher.refresh();
    }, 30000);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) void refresher.refresh();
    });
    window.addEventListener('online', () => void refresher.refresh());
    document.addEventListener('close', () => refresher.resume(), true);

    return refresher;
}
