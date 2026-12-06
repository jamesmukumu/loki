import ContactSection from '@/Components/ContactSection';
import ScrollToTop from '@/Components/ScrollToTop';
import SiteFooter from '@/Components/SiteFooter';
import SiteNavbar from '@/Components/SiteNavbar';

export default function MarketingLayout({ children }) {
    return <div className="min-h-screen bg-white text-slate-950"><SiteNavbar /><main>{children}</main><ContactSection /><SiteFooter /><ScrollToTop /></div>;
}
