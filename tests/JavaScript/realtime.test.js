import { afterEach, beforeEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { createFragmentRefresher } from '../../resources/js/fragment-refresh.js';
import { mountCarousel } from '../../resources/js/carousel.js';

const originalParser = globalThis.DOMParser;
const originalWindow = globalThis.window;
const originalDocument = globalThis.document;

beforeEach(() => {
    globalThis.DOMParser = class {
        parseFromString(html) {
            const fragments = JSON.parse(html);
            return { getElementById: id => fragments[id] ? { innerHTML: fragments[id] } : null };
        }
    };
    globalThis.window = { matchMedia: () => ({ matches: false }) };
    globalThis.document = new EventTarget();
    document.hidden = false;
    document.activeElement = null;
});

afterEach(() => {
    globalThis.DOMParser = originalParser;
    globalThis.window = originalWindow;
    globalThis.document = originalDocument;
});

function response(html, status = 200) {
    return { ok: status === 200, status, redirected: false, text: async () => html };
}

function container() {
    return { id: 'users', dataset: { url: '/admin/users?status=pending&page=2' }, innerHTML: 'old' };
}

test('refreshing replaces only the target fragment and preserves the current filtered URL', async () => {
    const element = container();
    let calls = 0;
    const refresher = createFragmentRefresher(element, {
        fetcher: async (url, options) => {
            assert.equal(url, '/admin/users?status=pending&page=2');
            assert.equal(options.cache, 'no-store');
            assert.equal(options.redirect, 'error');
            assert.equal(options.credentials, 'same-origin');
            return response('{"users":"new user"}');
        },
        onChange: () => { calls++; },
    });
    await refresher.refresh();
    assert.equal(element.innerHTML, 'new user');
    assert.equal(calls, 1);
});

test('events received during an open edit dialog wait until the dialog closes', async () => {
    const element = container();
    let dialogOpen = true;
    let requests = 0;
    let deferred = 0;
    const refresher = createFragmentRefresher(element, {
        canRefresh: () => !dialogOpen,
        onDeferred: () => { deferred++; },
        fetcher: async () => { requests++; return response('{"users":"new"}'); },
    });
    await refresher.refresh();
    assert.equal(requests, 0);
    assert.equal(deferred, 1);
    assert.equal(element.innerHTML, 'old');
    dialogOpen = false;
    await refresher.refresh();
    assert.equal(element.innerHTML, 'new');
});

test('a dialog opened during a request prevents replacement until a fresh request can be made', async () => {
    const element = container();
    let dialogOpen = false;
    let complete;
    const refresher = createFragmentRefresher(element, {
        canRefresh: () => !dialogOpen,
        fetcher: () => new Promise(resolve => { complete = resolve; }),
    });
    const refresh = refresher.refresh();
    dialogOpen = true;
    complete(response('{"users":"stale"}'));
    await refresh;
    assert.equal(element.innerHTML, 'old');
});

test('overlapping events are coalesced and never overwrite the newest response out of order', async () => {
    const element = container();
    const completions = [];
    let active = 0;
    let maximumActive = 0;
    const refresher = createFragmentRefresher(element, {
        fetcher: () => {
            active++;
            maximumActive = Math.max(maximumActive, active);
            return new Promise(resolve => completions.push(value => {
                active--;
                resolve(response(value));
            }));
        },
    });

    const first = refresher.refresh();
    await refresher.refresh();
    await refresher.refresh();
    assert.equal(completions.length, 1);
    completions[0]('{"users":"first"}');
    await first;
    assert.equal(completions.length, 2);
    completions[1]('{"users":"latest"}');
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(element.innerHTML, 'latest');
    assert.equal(maximumActive, 1);
});

test('unchanged server markup does not replace a running carousel or its current slide', async () => {
    const element = container();
    let replacements = 0;
    const refresher = createFragmentRefresher(element, {
        fetcher: async () => response('{"users":"slide markup"}'),
        onChange: () => { replacements++; },
    });
    await refresher.refresh();
    element.innerHTML = 'slide markup after animation changed its classes';
    await refresher.refresh();
    assert.equal(replacements, 1);
    assert.equal(element.innerHTML, 'slide markup after animation changed its classes');
});

test('an old search response cannot replace results after the query URL changes', async () => {
    const element = container();
    const completions = [];
    const urls = [];
    let replacements = 0;
    const refresher = createFragmentRefresher(element, {
        fetcher: url => {
            urls.push(url);
            return new Promise(resolve => completions.push(value => resolve(response(value))));
        },
        onChange: () => { replacements++; },
    });
    const first = refresher.refresh();
    element.dataset.url = '/product?search=new-keyword';
    await refresher.refresh();
    completions[0]('{"users":"stale search"}');
    await first;
    assert.equal(element.innerHTML, 'old');
    assert.equal(replacements, 0);
    assert.equal(urls[1], '/product?search=new-keyword');
    completions[1]('{"users":"latest search"}');
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(element.innerHTML, 'latest search');
    assert.equal(replacements, 1);
});

test('failed requests and missing fragments leave the current content intact and can retry', async () => {
    const element = container();
    let calls = 0;
    let failures = 0;
    const refresher = createFragmentRefresher(element, {
        fetcher: async () => {
            calls++;
            if (calls === 1) throw new Error('offline');
            return response(calls === 2 ? '{}' : '{"users":"recovered"}');
        },
        onError: () => { failures++; },
    });
    await refresher.refresh();
    await refresher.refresh();
    assert.equal(element.innerHTML, 'old');
    assert.equal(failures, 2);
    await refresher.refresh();
    assert.equal(element.innerHTML, 'recovered');
});

test('access revocation stops further refresh requests without inserting an error page', async () => {
    const element = container();
    let calls = 0;
    const refresher = createFragmentRefresher(element, {
        fetcher: async () => { calls++; return response('{"users":"forbidden"}', 403); },
        onError: () => {},
    });
    await refresher.refresh();
    await refresher.refresh();
    assert.equal(calls, 1);
    assert.equal(element.innerHTML, 'old');
});

class Element extends EventTarget {
    constructor() {
        super();
        this.classes = new Set();
        this.attributes = {};
        this.classList = { toggle: (name, active) => active ? this.classes.add(name) : this.classes.delete(name) };
        this.hovered = false;
    }
    setAttribute(key, value) { this.attributes[key] = value; }
    matches() { return this.hovered; }
    contains(element) { return element === this; }
}

function carouselFixture(count) {
    const carousel = new Element();
    const slides = Array.from({ length: count }, () => new Element());
    const indicators = count > 1 ? slides.map(() => new Element()) : [];
    const next = count > 1 ? new Element() : null;
    const previous = count > 1 ? new Element() : null;
    carousel.querySelectorAll = selector => selector === '.carousel-slide' ? slides : indicators;
    carousel.querySelector = selector => selector === '#carouselNext' ? next : previous;
    return { container: { querySelector: () => carousel }, carousel, slides, indicators, next, previous };
}

function mockIntervals(context) {
    const timers = new Map();
    let nextId = 0;
    context.mock.method(globalThis, 'setInterval', callback => {
        timers.set(++nextId, callback);
        return nextId;
    });
    context.mock.method(globalThis, 'clearInterval', id => timers.delete(id));
    return timers;
}

test('empty and single-slide carousels do not throw or start unnecessary timers', context => {
    const timers = mockIntervals(context);
    mountCarousel({ querySelector: () => null })();
    const fixture = carouselFixture(1);
    const cleanup = mountCarousel(fixture.container);
    assert.equal(timers.size, 0);
    assert.equal(fixture.slides[0].inert, false);
    assert.equal(fixture.slides[0].attributes['aria-hidden'], 'false');
    cleanup();
});

test('carousel controls activate linked slides and cleanup removes timers before remounting', context => {
    const timers = mockIntervals(context);
    const fixture = carouselFixture(2);
    const cleanup = mountCarousel(fixture.container);
    assert.equal(timers.size, 1);
    fixture.next.dispatchEvent(new Event('click'));
    assert.equal(fixture.slides[0].inert, true);
    assert.equal(fixture.slides[1].inert, false);
    assert.equal(fixture.slides[1].attributes['aria-hidden'], 'false');
    assert.equal(fixture.slides[1].classes.has('pointer-events-none'), false);
    assert.equal(fixture.indicators[1].attributes['aria-current'], 'true');
    assert.equal(timers.size, 1);
    cleanup();
    assert.equal(timers.size, 0);
    fixture.previous.dispatchEvent(new Event('click'));
    assert.equal(fixture.slides[1].inert, false);
});

test('autoplay pauses on hover and visibility changes', context => {
    const timers = mockIntervals(context);
    const fixture = carouselFixture(2);
    const cleanup = mountCarousel(fixture.container);
    fixture.carousel.hovered = true;
    fixture.carousel.dispatchEvent(new Event('mouseenter'));
    assert.equal(timers.size, 0);
    fixture.carousel.hovered = false;
    fixture.carousel.dispatchEvent(new Event('mouseleave'));
    assert.equal(timers.size, 1);
    document.hidden = true;
    document.dispatchEvent(new Event('visibilitychange'));
    assert.equal(timers.size, 0);
    cleanup();
});

test('reduced-motion visitors can navigate manually without autoplay', context => {
    const timers = mockIntervals(context);
    window.matchMedia = () => ({ matches: true });
    const fixture = carouselFixture(2);
    const cleanup = mountCarousel(fixture.container);
    fixture.next.dispatchEvent(new Event('click'));
    assert.equal(fixture.slides[1].inert, false);
    assert.equal(timers.size, 0);
    cleanup();
});
