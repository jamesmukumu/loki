import { normalizePreference } from './themeSlice.js';

// Redux Persist's payload stays internal; the cookie is a validated plain preference.
export function createCookieStorage(getDocument = () => document, isSecure = () => location.protocol === 'https:') {
    return {
        async getItem() {
            try {
                const entry = getDocument().cookie.split('; ').find((item) => item.startsWith('loki-theme='));
                if (!entry) return null;
                return JSON.stringify({ preference: JSON.stringify(normalizePreference(decodeURIComponent(entry.split('=')[1]))) });
            } catch { return null; }
        },
        async setItem(key, value) {
            try {
                const preference = normalizePreference(JSON.parse(JSON.parse(value).preference));
                getDocument().cookie = `loki-theme=${preference}; Max-Age=31536000; Path=/; SameSite=Lax${isSecure() ? '; Secure' : ''}`;
            } catch { /* Keep the in-memory theme usable when cookies are blocked. */ }
        },
        async removeItem() {
            try { getDocument().cookie = 'loki-theme=; Max-Age=0; Path=/; SameSite=Lax'; } catch { /* Cookies may be blocked. */ }
        },
    };
}
