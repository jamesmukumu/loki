import ContactSection from '@/Components/ContactSection';
import PartnersSection from '@/Components/PartnersSection';
import ScrollToTop from '@/Components/ScrollToTop';
import SiteFooter from '@/Components/SiteFooter';
import SiteNavbar from '@/Components/SiteNavbar';

export default function MarketingLayout({ children }) {
    return <div className="marketing-shell min-h-screen bg-white text-slate-950"><SiteNavbar /><main>{children}<PartnersSection /></main><ContactSection /><SiteFooter /><ScrollToTop /></div>;
}
