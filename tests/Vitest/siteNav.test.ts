import { describe, it, expect, afterEach } from 'vitest';
import { readSiteNav, visibleLinks } from '@/lib/siteNav';

/** "Real work" in the menu opened a page that said "No finished jobs published yet." */
describe('the site menu and the wall of finished work', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    const links = [{ href: '/about' }, { href: '/work' }, { href: '/pricing' }];

    it('leaves the wall out until the server says it has work on it', () => {
        document.body.innerHTML = `<div id="site-header" data-auth-nav='{"authenticated":false,"show_work":false}'></div>`;
        expect(visibleLinks(links, readSiteNav()).map((l) => l.href)).toEqual(['/about', '/pricing']);
    });

    it('links it once it does', () => {
        document.body.innerHTML = `<div id="web-app" data-auth-nav='{"authenticated":true,"show_work":true}'></div>`;
        expect(visibleLinks(links, readSiteNav()).map((l) => l.href)).toEqual(['/about', '/work', '/pricing']);
    });

    it('reads a page with nothing on it as a stranger with no wall', () => {
        expect(readSiteNav()).toEqual({ authenticated: false });
        expect(visibleLinks(links, readSiteNav())).toHaveLength(2);
    });
});
