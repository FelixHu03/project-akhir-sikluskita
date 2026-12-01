export function buildYouTubeEmbedUrl(videoId) {
    if (!/^[a-zA-Z0-9_-]{11}$/.test(videoId)) {
        throw new TypeError('ID video YouTube tidak valid.');
    }
    return `https://www.youtube-nocookie.com/embed/${videoId}?autoplay=0&rel=0&playsinline=1`;
}

export function mountYouTubeVideo(container) {
    const trigger = container.querySelector('[data-video-trigger]');
    if (!trigger) return;
    let embedUrl;
    try {
        embedUrl = buildYouTubeEmbedUrl(container.dataset.youtubeVideo);
    } catch {
        return;
    }
    let mounted = false;
    trigger.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0) return;
        event.preventDefault();
        if (mounted) return;

        const frame = container.ownerDocument.createElement('iframe');
        frame.setAttribute('src', embedUrl);
        frame.setAttribute('title', container.dataset.videoTitle || 'Video edukasi pemilahan sampah');
        frame.setAttribute('allow', 'accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen');
        frame.setAttribute('allowfullscreen', '');
        frame.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        frame.setAttribute('tabindex', '0');
        frame.className = 'sk-video-player';
        container.replaceChildren(frame);
        mounted = true;
        frame.focus();
    });
}
