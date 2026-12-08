import { useDispatch } from 'react-redux';
import { toggleTheme } from '@/Store/themeSlice';

export default function ThemeToggle() {
    const dispatch = useDispatch();
    return <button type="button" className="theme-toggle" aria-label="Toggle light and dark appearance" title="Toggle light and dark appearance" onClick={() => dispatch(toggleTheme(window.matchMedia('(prefers-color-scheme: dark)').matches))}><i className="pi pi-sun theme-sun" aria-hidden="true" /><i className="pi pi-moon theme-moon" aria-hidden="true" /><span className="theme-toggle-thumb" aria-hidden="true" /></button>;
}
