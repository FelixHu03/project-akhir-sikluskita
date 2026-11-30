import { beforeEach, afterEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { buildProductUrl, mountProductSearch } from '../../resources/js/product-catalog.js';

const originalWindow = globalThis.window;
const originalDocument = globalThis.document;
const originalOption = globalThis.Option;

class Control {
    constructor(value = '') {
        this.value = value;
        this.handlers = new Map();
    }
    addEventListener(type, handler, options = {}) {
        if (!this.handlers.has(type)) this.handlers.set(type, new Set());
        this.handlers.get(type).add(handler);
        options.signal?.addEventListener('abort', () => this.handlers.get(type).delete(handler), { once: true });
    }
    emit(type, values = {}) {
        const event = {
            target: this, prevented: false,
            preventDefault() { this.prevented = true; },
            ...values,
        };
        this.handlers.get(type)?.forEach(handler => handler(event));
        return event;
    }
}

let controls;
let fragment;
let requests;
let history;
let details;
let template;

beforeEach(() => {
    globalThis.window = new Control();
    window.location = new URL('http://localhost/product?search=plastik&category=Home&page=2');
    history = [];
    window.history = Object.fromEntries(['pushState', 'replaceState'].map(method => [method, (_, __, url) => {
        history.push({ method, url });
        window.location = new URL(url);
    }]));
    controls = {
        productFilterForm: new Control(),
        productSearch: new Control('plastik'),
        productCategory: new Control('Home'),
        resetProductFilter: new Control(),
        productSearchStatus: { textContent: '' },
    };
    controls.productCategory.options = [{ value: '' }, { value: 'Home' }];
    controls.productCategory.add = option => controls.productCategory.options.push(option);
    globalThis.Option = class { constructor(text, value) { this.text = text; this.value = value; } };
    globalThis.document = { getElementById: id => controls[id] };
    details = [{ dataset: { productDetail: '1' }, open: true }];
    template = { innerHTML: 'new category options' };
    fragment = new Control();
    fragment.dataset = { url: window.location.href };
    fragment.querySelector = () => template;
    fragment.querySelectorAll = selector => selector.includes('[open]') ? details.filter(detail => detail.open) : details;
    requests = [];
});

afterEach(() => {
    globalThis.window = originalWindow;
    globalThis.document = originalDocument;
    globalThis.Option = originalOption;
});

function mount() {
    return mountProductSearch(fragment, async () => { requests.push(fragment.dataset.url); });
}

test('search URLs encode keywords safely combine categories and reset pagination', () => {
    const url = buildProductUrl('https://example.com/product?page=5&utm_source=test', {
        search: '  plastik & paving  ', category: 'Home & Living',
    });
    assert.equal(url.searchParams.get('search'), 'plastik & paving');
    assert.equal(url.searchParams.get('category'), 'Home & Living');
    assert.equal(url.searchParams.has('page'), false);
    assert.equal(url.searchParams.get('utm_source'), 'test');
    assert.equal(url.hash, '#product-catalog');
});

test('reset URLs remove both search and category parameters', () => {
    const url = buildProductUrl('https://example.com/product?search=old&category=Home&page=4');
    assert.equal(url.search, '');
});

test('pagination keeps active filters while page one remains canonical', () => {
    const url = buildProductUrl('https://example.com/product', { search: 'paving', category: 'Building', page: '3' });
    assert.equal(url.searchParams.get('page'), '3');
    assert.equal(buildProductUrl(url.href, { search: 'paving', page: '1' }).searchParams.has('page'), false);
});

test('the search button requests server results without reloading or losing category selection', () => {
    const mounted = mount();
    controls.productSearch.value = 'celengan';
    const event = controls.productFilterForm.emit('submit');
    assert.equal(event.prevented, true);
    assert.equal(requests.length, 1);
    const url = new URL(requests[0]);
    assert.equal(url.searchParams.get('search'), 'celengan');
    assert.equal(url.searchParams.get('category'), 'Home');
    assert.equal(url.searchParams.has('page'), false);
    assert.equal(url.hash, '');
    assert.equal(history[0].method, 'replaceState');
    mounted.destroy();
});

test('typing is debounced so only the newest keyword is requested', context => {
    const timers = new Map();
    let nextId = 0;
    context.mock.method(globalThis, 'setTimeout', (callback, delay) => {
        assert.equal(delay, 300);
        timers.set(++nextId, callback);
        return nextId;
    });
    context.mock.method(globalThis, 'clearTimeout', id => timers.delete(id));
    const mounted = mount();
    controls.productSearch.value = 'pa';
    controls.productSearch.emit('input');
    controls.productSearch.value = 'paving';
    controls.productSearch.emit('input');
    assert.equal(timers.size, 1);
    assert.equal(requests.length, 0);
    [...timers.values()][0]();
    assert.equal(new URL(requests[0]).searchParams.get('search'), 'paving');
    mounted.destroy();
});

test('changing category and resetting filters both request fresh server results', () => {
    const mounted = mount();
    controls.productCategory.value = 'Kerajinan';
    controls.productCategory.emit('change');
    assert.equal(new URL(requests[0]).searchParams.get('category'), 'Kerajinan');
    controls.resetProductFilter.emit('click');
    assert.equal(controls.productSearch.value, '');
    assert.equal(controls.productCategory.value, '');
    assert.equal(new URL(requests[1]).search, '');
    mounted.destroy();
});

test('live updates retain typed keywords selected categories and expanded product details', () => {
    const mounted = mount();
    controls.productSearch.value = 'still typing';
    mounted.beforeReplace();
    details = [{ dataset: { productDetail: '1' }, open: false }, { dataset: { productDetail: '2' }, open: false }];
    mounted.afterReplace();
    assert.equal(controls.productSearch.value, 'still typing');
    assert.equal(controls.productCategory.value, 'Home');
    assert.equal(controls.productCategory.innerHTML, template.innerHTML);
    assert.equal(details[0].open, true);
    assert.equal(details[1].open, false);
    mounted.onSuccess();
    assert.equal(controls.productSearchStatus.textContent, '');
    mounted.destroy();
});

test('back and forward navigation restores URL filters and searches again', () => {
    const mounted = mount();
    window.location = new URL('http://localhost/product?search=botol&category=Baru&page=3');
    window.emit('popstate');
    assert.equal(controls.productSearch.value, 'botol');
    assert.equal(controls.productCategory.value, 'Baru');
    assert.equal(controls.productCategory.options.some(option => option.value === 'Baru'), true);
    assert.equal(new URL(requests[0]).searchParams.get('page'), '3');
    mounted.destroy();
});

test('pagination is intercepted only for normal same-origin clicks', () => {
    const mounted = mount();
    const link = { href: 'http://localhost/product?search=plastik&category=Home&page=3', closest: () => null };
    const target = { closest: () => link };
    fragment.emit('click', { target, ctrlKey: true });
    assert.equal(requests.length, 0);
    const event = fragment.emit('click', { target, button: 0 });
    assert.equal(event.prevented, true);
    assert.equal(new URL(requests[0]).searchParams.get('page'), '3');
    assert.equal(history[0].method, 'pushState');
    mounted.destroy();
});
