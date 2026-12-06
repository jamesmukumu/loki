import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createAppStore } from '../resources/js/Store/index.js';
import { toggleTheme, setTheme, resolveTheme } from '../resources/js/Store/themeSlice.js';
import { createCookieStorage } from '../resources/js/Store/cookieStorage.js';

test('SSR stores are isolated and theme actions resolve system preferences', () => {
    const first = createAppStore('dark').store;
    const second = createAppStore('light').store;
    first.dispatch(toggleTheme(false));
    assert.equal(first.getState().theme.preference, 'light');
    first.dispatch(setTheme('system'));
    first.dispatch(toggleTheme(true));
    assert.equal(first.getState().theme.preference, 'light');
    first.dispatch(setTheme('invalid'));
    assert.equal(first.getState().theme.preference, 'system');
    assert.equal(second.getState().theme.preference, 'light');
    assert.equal(resolveTheme('system', true), 'dark');
});

test('persister translates Redux payloads into a plain secure cookie', async () => {
    const doc = { cookie: '' };
    const storage = createCookieStorage(() => doc, () => true);
    assert.equal(await storage.getItem(), null);
    await storage.setItem('persist:theme', JSON.stringify({ preference: JSON.stringify('dark') }));
    assert.match(doc.cookie, /^loki-theme=dark;/);
    assert.match(doc.cookie, /SameSite=Lax; Secure/);
    assert.equal(JSON.parse(JSON.parse(await storage.getItem()).preference), 'dark');
    doc.cookie = 'loki-theme=invalid';
    assert.equal(JSON.parse(JSON.parse(await storage.getItem()).preference), 'system');
    await storage.removeItem();
    assert.match(doc.cookie, /Max-Age=0/);
});

test('blocked cookie access does not prevent in-memory theme switching', async () => {
    const storage = createCookieStorage(() => { throw new Error('blocked'); });
    assert.equal(await storage.getItem(), null);
    await storage.setItem('persist:theme', '{}');
    await storage.removeItem();
    const { store } = createAppStore('light');
    store.dispatch(toggleTheme(false));
    assert.equal(store.getState().theme.preference, 'dark');
});

test('Redux Persist restores the cookie and persists subsequent changes', async () => {
    globalThis.document = { cookie: 'loki-theme=dark' };
    globalThis.location = { protocol: 'https:' };
    const { store, persistor } = createAppStore('dark', true);
    try {
        if (!persistor.getState().bootstrapped) {
            await new Promise((resolve) => {
                const unsubscribe = persistor.subscribe(() => {
                    if (persistor.getState().bootstrapped) { unsubscribe(); resolve(); }
                });
            });
        }
        assert.equal(store.getState().theme.preference, 'dark');
        store.dispatch(toggleTheme(false));
        await persistor.flush();
        assert.match(document.cookie, /^loki-theme=light;/);
    } finally {
        persistor.pause();
        delete globalThis.document;
        delete globalThis.location;
    }
});
