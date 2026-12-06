import { createSlice } from '@reduxjs/toolkit';

export const normalizePreference = (value) => ['light', 'dark', 'system'].includes(value) ? value : 'system';
export const resolveTheme = (preference, prefersDark) => preference === 'system' ? (prefersDark ? 'dark' : 'light') : preference;

const themeSlice = createSlice({
    name: 'theme',
    initialState: { preference: 'system' },
    reducers: {
        setTheme(state, action) { state.preference = normalizePreference(action.payload); },
        toggleTheme(state, action) {
            state.preference = resolveTheme(state.preference, action.payload === true) === 'dark' ? 'light' : 'dark';
        },
    },
});

export const { setTheme, toggleTheme } = themeSlice.actions;
export default themeSlice.reducer;
