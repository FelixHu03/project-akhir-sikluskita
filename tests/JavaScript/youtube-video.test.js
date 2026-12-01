import { test } from 'node:test';
import assert from 'node:assert/strict';
import { buildYouTubeEmbedUrl, mountYouTubeVideo } from '../../resources/js/youtube-video.js';

function fixture(videoId = 'PAjSFFkFxyQ') {
    let click;
    const created = [];
    const trigger = { addEventListener: (name, handler) => { assert.equal(name, 'click'); click = handler; } };
    const container = {
        dataset: { youtubeVideo: videoId, videoTitle: 'Video pemilahan sampah' },
        querySelector: () => trigger,
        ownerDocument: {
            createElement(tag) {
                assert.equal(tag, 'iframe');
                const frame = {
                    attributes: new Map(), focused: false,
                    setAttribute(name, value) { this.attributes.set(name, value); },
                    focus() { this.focused = true; },
                };
                created.push(frame);
                return frame;
            },
        },
        replaceChildren(frame) { this.frame = frame; },
    };
    mountYouTubeVideo(container);
    return {
        container, created,
        click(values = {}) {
            const event = { prevented: false, button: 0, preventDefault() { this.prevented = true; }, ...values };
            click?.(event);
            return event;
        },
    };
}

test('video embeds use the privacy enhanced host with autoplay disabled', () => {
    const url = new URL(buildYouTubeEmbedUrl('PAjSFFkFxyQ'));
    assert.equal(url.origin, 'https://www.youtube-nocookie.com');
    assert.equal(url.pathname, '/embed/PAjSFFkFxyQ');
    assert.equal(url.searchParams.get('autoplay'), '0');
    assert.equal(url.searchParams.get('playsinline'), '1');
});

test('the YouTube player is not created before a deliberate click', () => {
    const { created, container } = fixture();
    assert.equal(created.length, 0);
    assert.equal(container.frame, undefined);
});

test('clicking the preview creates one titled fullscreen player and transfers keyboard focus', () => {
    const mounted = fixture();
    const event = mounted.click();
    const frame = mounted.created[0];
    assert.equal(event.prevented, true);
    assert.equal(frame.attributes.get('src'), buildYouTubeEmbedUrl('PAjSFFkFxyQ'));
    assert.equal(frame.attributes.get('title'), 'Video pemilahan sampah');
    assert.equal(frame.attributes.get('referrerpolicy'), 'strict-origin-when-cross-origin');
    assert.equal(frame.attributes.has('allowfullscreen'), true);
    assert.equal(frame.attributes.get('allow').includes('autoplay'), false);
    assert.equal(frame.focused, true);
    mounted.click();
    assert.equal(mounted.created.length, 1);
});

test('modified clicks retain the normal YouTube link behavior', () => {
    for (const values of [{ ctrlKey: true }, { metaKey: true }, { shiftKey: true }, { altKey: true }, { button: 1 }]) {
        const mounted = fixture();
        assert.equal(mounted.click(values).prevented, false);
        assert.equal(mounted.created.length, 0);
    }
});

test('invalid video identifiers cannot create arbitrary iframe destinations', () => {
    for (const id of ['https://example.com', 'javascript:alert(1)', 'PAjSFFkFxyQ/evil', '', undefined]) {
        assert.throws(() => buildYouTubeEmbedUrl(id), TypeError);
    }
    const mounted = fixture('invalid');
    assert.equal(mounted.click().prevented, false);
    assert.equal(mounted.created.length, 0);
});

test('a missing preview link does not break the rest of the page', () => {
    assert.doesNotThrow(() => mountYouTubeVideo({ querySelector: () => null }));
});
