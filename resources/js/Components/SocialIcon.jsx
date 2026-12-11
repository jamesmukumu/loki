import facebook from 'primeicons/raw-svg/facebook.svg';
import instagram from 'primeicons/raw-svg/instagram.svg';
import youtube from 'primeicons/raw-svg/youtube.svg';
import linkedin from 'primeicons/raw-svg/linkedin.svg';
import tiktok from 'primeicons/raw-svg/tiktok.svg';
import whatsapp from 'primeicons/raw-svg/whatsapp.svg';
import telegram from 'primeicons/raw-svg/telegram.svg';
import github from 'primeicons/raw-svg/github.svg';
import website from 'primeicons/raw-svg/globe.svg';

const icons = { facebook, instagram, youtube, linkedin, tiktok, whatsapp, telegram, github, website };

export default function SocialIcon({ name, className = '' }) {
    if (name === 'x') return <svg className={className} width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.6 5.5 22H2.3l7.2-8.4L1.8 2h6.5l4.5 6.7L18.9 2Zm-1.1 18h1.7L7.3 3.9H5.5L17.8 20Z" /></svg>;
    const url = icons[name] || website;
    return <span aria-hidden="true" className={className} style={{ display: 'inline-block', flexShrink: 0, width: 22, height: 22, backgroundColor: 'currentColor', mask: `url("${url}") center / contain no-repeat`, WebkitMask: `url("${url}") center / contain no-repeat` }} />;
}
