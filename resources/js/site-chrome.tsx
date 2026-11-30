import { createRoot } from 'react-dom/client';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';

// The header and footer of the React site, on the pages the server renders
// (web/layouts/site.blade.php), so the site has one of each.
const header = document.getElementById('site-header');
if (header) {
    createRoot(header).render(<GlassNavbar />);
}

const footer = document.getElementById('site-footer');
if (footer) createRoot(footer).render(<FooterExtended />);
