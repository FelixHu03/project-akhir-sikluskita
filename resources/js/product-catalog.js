export function buildProductUrl(currentUrl, { search = '', category = '', page = null } = {}) {
    const url = new URL(currentUrl);
    const keyword = search.trim();
    if (keyword) url.searchParams.set('search', keyword);
    else url.searchParams.delete('search');
    if (category) url.searchParams.set('category', category);
    else url.searchParams.delete('category');
    url.searchParams.delete('page');
    if (page && Number(page) > 1) url.searchParams.set('page', String(page));
    url.hash = 'product-catalog';
    return url;
}

export function mountProductSearch(container, refresh) {
    const form = document.getElementById('productFilterForm');
    const search = document.getElementById('productSearch');
    const category = document.getElementById('productCategory');
    const reset = document.getElementById('resetProductFilter');
    const status = document.getElementById('productSearchStatus');
    if (!form || !search || !category || !reset) return null;
    const controller = new AbortController();
    const options = { signal: controller.signal };
    let timer = null;
    let openDetails = [];

    function setCategory(value) {
        if (value && ![...category.options].some(option => option.value === value)) {
            category.add(new Option(value, value));
        }
        category.value = value;
    }

    function navigate(url, push = false) {
        clearTimeout(timer);
        const endpoint = new URL(url);
        endpoint.hash = '';
        container.dataset.url = endpoint.href;
        window.history[push ? 'pushState' : 'replaceState']({}, '', url.href);
        if (status) status.textContent = 'Mencari produk...';
        void refresh();
    }

    function filter() {
        navigate(buildProductUrl(window.location.href, { search: search.value, category: category.value }));
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        filter();
    }, options);
    search.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(filter, 300);
    }, options);
    category.addEventListener('change', filter, options);
    reset.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        search.value = '';
        category.value = '';
        filter();
    }, options);
    container.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0) return;
        const link = event.target.closest('[data-product-pagination] a, #productEmpty a');
        if (!link) return;
        const url = new URL(link.href);
        if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) return;
        event.preventDefault();
        if (link.closest('#productEmpty')) {
            search.value = '';
            category.value = '';
        }
        navigate(buildProductUrl(url.href, {
            search: search.value, category: category.value, page: url.searchParams.get('page'),
        }), true);
    }, options);
    window.addEventListener('popstate', () => {
        clearTimeout(timer);
        const url = new URL(window.location.href);
        search.value = url.searchParams.get('search') || '';
        setCategory(url.searchParams.get('category') || '');
        url.hash = '';
        container.dataset.url = url.href;
        void refresh();
    }, options);

    return {
        beforeReplace() {
            openDetails = [...container.querySelectorAll('[data-product-detail][open]')].map(detail => detail.dataset.productDetail);
        },
        afterReplace() {
            const template = container.querySelector('[data-product-categories]');
            if (template) {
                const selected = category.value;
                category.innerHTML = template.innerHTML;
                setCategory(selected);
            }
            container.querySelectorAll('[data-product-detail]').forEach(detail => {
                detail.open = openDetails.includes(detail.dataset.productDetail);
            });
        },
        onSuccess() {
            if (status) status.textContent = '';
        },
        destroy() {
            clearTimeout(timer);
            controller.abort();
        },
    };
}
