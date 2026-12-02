import './echo';
import './admin-users';
import './account-notifications';
import './admin';
import './admin-content';
import './public-content';
import './midtrans';
import './announcement-media';
import { mountProductCheckout } from './product-checkout';
import { mountSiteNavigation } from './site-navigation';
import { mountYouTubeVideo } from './youtube-video';

document.addEventListener('DOMContentLoaded', () => {
    mountSiteNavigation();
    document.querySelectorAll('[data-product-checkout]').forEach(mountProductCheckout);
    document.querySelectorAll('[data-youtube-video]').forEach(mountYouTubeVideo);
});
