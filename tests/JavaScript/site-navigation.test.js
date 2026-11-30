import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mountSiteNavigation } from '../../resources/js/site-navigation.js';

class Control {
    constructor() {
        this.handlers = new Map();
        this.attributes = new Map([['aria-expanded', 'false']]);
        this.classes = new Set(['hidden']);
        this.classList = { toggle: (name, enabled) => enabled ? this.classes.add(name) : this.classes.delete(name) };
        this.focused = false;
    }
    addEventListener(name, handler) {
        if (!this.handlers.has(name)) this.handlers.set(name, []);
        this.handlers.get(name).push(handler);
    }
    emit(name, values = {}) {
        this.handlers.get(name)?.forEach(handler => handler({ target: this, stopPropagation() {}, ...values }));
    }
    getAttribute(name) { return this.attributes.get(name); }
    setAttribute(name, value) { this.attributes.set(name, value); }
    contains(target) { return target === this; }
    closest() { return null; }
    focus() { this.focused = true; }
}

function mount(authenticated = false) {
    const root = new Control();
    const media = new Control();
    const controls = Object.fromEntries(['menuToggle', 'navbarMenu', ...(authenticated ? ['profileToggle', 'profileMenu', 'profileDropdown'] : [])].map(id => [id, new Control()]));
    root.getElementById = id => controls[id] || null;
    mountSiteNavigation(root, { matchMedia: () => media });
    return { root, media, ...controls };
}

test('the mobile menu updates visibility and accessible labels on each toggle', () => {
    const { menuToggle, navbarMenu } = mount();
    menuToggle.emit('click');
    assert.equal(menuToggle.getAttribute('aria-expanded'), 'true');
    assert.equal(menuToggle.getAttribute('aria-label'), 'Tutup menu navigasi');
    assert.equal(navbarMenu.classes.has('hidden'), false);
    menuToggle.emit('click');
    assert.equal(navbarMenu.classes.has('hidden'), true);
    assert.equal(menuToggle.getAttribute('aria-expanded'), 'false');
});

test('escape closes the mobile menu and restores keyboard focus', () => {
    const { root, menuToggle, navbarMenu } = mount();
    menuToggle.emit('click');
    root.emit('keydown', { key: 'Escape' });
    assert.equal(navbarMenu.classes.has('hidden'), true);
    assert.equal(menuToggle.focused, true);
});

test('escape closes an account dropdown before dismissing the navigation', () => {
    const { root, profileToggle, profileMenu, menuToggle } = mount(true);
    menuToggle.emit('click');
    profileToggle.emit('click');
    root.emit('keydown', { key: 'Escape' });
    assert.equal(profileMenu.classes.has('hidden'), true);
    assert.equal(profileToggle.focused, true);
    assert.equal(menuToggle.getAttribute('aria-expanded'), 'true');
});

test('outside clicks and viewport changes dismiss open menus', () => {
    const { root, media, menuToggle, navbarMenu, profileToggle, profileMenu } = mount(true);
    menuToggle.emit('click');
    profileToggle.emit('click');
    root.emit('click');
    assert.equal(navbarMenu.classes.has('hidden'), true);
    assert.equal(profileMenu.classes.has('hidden'), true);
    menuToggle.emit('click');
    profileToggle.emit('click');
    media.emit('change');
    assert.equal(navbarMenu.classes.has('hidden'), true);
    assert.equal(profileMenu.classes.has('hidden'), true);
});

test('pages without the public navigation can load without errors', () => {
    assert.doesNotThrow(() => mountSiteNavigation({ getElementById: () => null }, {}));
});
