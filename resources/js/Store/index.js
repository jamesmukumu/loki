import { configureStore } from '@reduxjs/toolkit';
import { persistReducer, persistStore, FLUSH, REHYDRATE, PAUSE, PERSIST, PURGE, REGISTER } from 'redux-persist';
import themeReducer, { normalizePreference } from './themeSlice.js';
import { createCookieStorage } from './cookieStorage.js';

export function createAppStore(preference = 'system', browser = false) {
    const reducer = browser ? persistReducer({ key: 'theme', storage: createCookieStorage(), whitelist: ['preference'] }, themeReducer) : themeReducer;
    const store = configureStore({
        reducer: { theme: reducer },
        preloadedState: { theme: { preference: normalizePreference(preference) } },
        middleware: (getDefaultMiddleware) => getDefaultMiddleware({ serializableCheck: { ignoredActions: [FLUSH, REHYDRATE, PAUSE, PERSIST, PURGE, REGISTER] } }),
    });
    return { store, persistor: browser ? persistStore(store) : null };
}
