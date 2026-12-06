import { useEffect } from 'react';
import { Provider, useSelector } from 'react-redux';
import { resolveTheme } from '@/Store/themeSlice';

function ThemeSynchronizer() {
    const preference = useSelector((state) => state.theme.preference);
    useEffect(() => {
        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const apply = () => {
            const theme = resolveTheme(preference, media.matches);
            document.documentElement.classList.toggle('dark', theme === 'dark');
            document.documentElement.style.colorScheme = theme;
        };
        apply();
        media.addEventListener('change', apply);
        return () => media.removeEventListener('change', apply);
    }, [preference]);
    return null;
}

export default function ThemeProvider({ store, children }) {
    return <Provider store={store}><ThemeSynchronizer />{children}</Provider>;
}
