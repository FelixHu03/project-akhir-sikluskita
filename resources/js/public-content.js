import { onReady, watchFragment } from './realtime';
import { mountCarousel } from './carousel';
import { mountProductSearch } from './product-catalog';
import { mountYouTubeVideo } from './youtube-video';

onReady(() => {
    document.querySelectorAll('[data-public-content]').forEach(container => {
        let cleanup = container.dataset.resource === 'sliders' ? mountCarousel(container) : () => {};
        let productSearch = null;

        const refresher = watchFragment(container, {
            channel: 'site.content',
            event: '.content.updated',
            resource: container.dataset.resource,
            status: container.dataset.resource === 'products' ? document.getElementById('productSearchStatus') : null,
            onBeforeReplace: () => {
                cleanup();
                productSearch?.beforeReplace();
            },
            onChange: () => {
                if (container.dataset.resource === 'sliders') cleanup = mountCarousel(container);
                // Pengumuman baru dari pembaruan realtime perlu pemutar YouTube-nya dipasang ulang
                container.querySelectorAll('[data-youtube-video]').forEach(mountYouTubeVideo);
                productSearch?.afterReplace();
            },
            onSuccess: () => productSearch?.onSuccess(),
        });
        if (container.dataset.resource === 'products') productSearch = mountProductSearch(container, () => refresher.refresh());
    });
});
