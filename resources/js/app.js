import './echo';
import './admin-users';
import './account-notifications';
import './admin';
import './admin-content';
import './public-content';
import './midtrans';
import { mountProductCheckout } from './product-checkout';
import { mountSiteNavigation } from './site-navigation';

document.addEventListener('DOMContentLoaded', () => {
    mountSiteNavigation();
    document.querySelectorAll('[data-product-checkout]').forEach(mountProductCheckout);
});
