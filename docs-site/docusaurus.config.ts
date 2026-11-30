import type { Config } from '@docusaurus/types';
import type * as Preset from '@docusaurus/preset-classic';
import type * as OpenApiPlugin from 'docusaurus-plugin-openapi-docs';
import { themes as prismThemes } from 'prism-react-renderer';

// developers.wfskills.com: a static site, no session. Keys and usage live in the dashboard at myhomet.com.
const config: Config = {
  title: 'Hometown Estimate API',
  tagline: 'Hours, rate and a price range for home-service jobs, from a description or a photo.',
  favicon: 'img/favicon.png',
  url: 'https://developers.wfskills.com',
  baseUrl: '/',
  trailingSlash: false,
  onBrokenLinks: 'throw',
  onBrokenAnchors: 'throw',
  onDuplicateRoutes: 'throw',
  markdown: { hooks: { onBrokenMarkdownLinks: 'throw' } },
  i18n: {
    defaultLocale: 'en',
    locales: ['en', 'es'],
    localeConfigs: { en: { label: 'English', htmlLang: 'en' }, es: { label: 'Español', htmlLang: 'es' } },
  },
  clientModules: ['./src/clientModules/openapiLabels.ts'],
  presets: [
    [
      'classic',
      {
        docs: {
          routeBasePath: 'docs',
          sidebarPath: './sidebars.ts',
          showLastUpdateTime: true,
        },
        blog: {
          routeBasePath: 'changelog',
          path: 'blog',
          blogTitle: 'Changelog',
          blogDescription: 'Every change to the Estimate API, by version date.',
          blogSidebarTitle: 'All changes',
          blogSidebarCount: 'ALL',
          showReadingTime: false,
          onUntruncatedBlogPosts: 'ignore',
        },
        theme: { customCss: './src/css/custom.css' },
      } satisfies Preset.Options,
    ],
  ],
  plugins: [
    // The reference is its own docs instance, so only its pages load the OpenAPI theme.
    [
      '@docusaurus/plugin-content-docs',
      {
        id: 'reference',
        path: 'reference',
        routeBasePath: 'docs/reference',
        sidebarPath: './sidebars-reference.ts',
        docItemComponent: '@theme/ApiItem',
      },
    ],
    [
      'docusaurus-plugin-openapi-docs',
      {
        id: 'api',
        docsPluginId: 'reference',
        config: {
          v1: {
            specPath: 'openapi.json',
            outputDir: 'reference',
            sidebarOptions: { groupPathsBy: 'tag', categoryLinkSource: 'tag' },
            hideSendButton: true,
          } satisfies OpenApiPlugin.Options,
        },
      },
    ],
  ],
  themes: [
    'docusaurus-theme-openapi-docs',
    [
      '@easyops-cn/docusaurus-search-local',
      { hashed: true, language: ['en', 'es'], docsRouteBasePath: 'docs', blogRouteBasePath: 'changelog', indexBlog: true },
    ],
  ],
  themeConfig: {
    colorMode: { respectPrefersColorScheme: true },
    navbar: {
      title: 'Estimate API',
      logo: { alt: 'Hometown Workforce', src: 'img/logo.png', srcDark: 'img/logo-dark.png' },
      items: [
        { type: 'docSidebar', sidebarId: 'guides', position: 'left', label: 'Guides' },
        { type: 'docSidebar', docsPluginId: 'reference', sidebarId: 'reference', position: 'left', label: 'API reference' },
        { to: '/docs/errors', label: 'Errors', position: 'left' },
        { to: 'pathname:///reference-try/', label: 'Try it', position: 'left' },
        { to: '/changelog', label: 'Changelog', position: 'left' },
        { type: 'localeDropdown', position: 'right' },
        { href: 'https://myhomet.com/portal/developer', label: 'Dashboard', position: 'right' },
      ],
    },
    footer: {
      style: 'dark',
      links: [
        { title: 'Start', items: [{ label: 'Quickstart', to: '/docs/quickstart' }, { label: 'Sandbox', to: '/docs/sandbox' }] },
        { title: 'Reference', items: [{ label: 'API reference', to: '/docs/reference/hometown-workforce-estimate-api' }, { label: 'OpenAPI contract', href: 'https://api.wfskills.com/openapi/v1.json' }] },
        { title: 'Help', items: [{ label: 'Report a problem', href: 'mailto:support@hometownworkforce.com' }] },
      ],
      copyright: `Hometown Workforce`,
    },
    // The reference shows the samples of scripts/docs/code-samples.mjs, not ones built in the browser.
    api: { hideGeneratedSnippets: true },
    // The same request in the four languages the guides use, curl first.
    languageTabs: [
      { highlight: 'bash', language: 'curl', logoClass: 'curl' },
      { highlight: 'javascript', language: 'nodejs', logoClass: 'nodejs', variant: 'native' },
      { highlight: 'php', language: 'php', logoClass: 'php', variant: 'curl' },
      { highlight: 'python', language: 'python', logoClass: 'python', variant: 'requests' },
    ],
    prism: { theme: prismThemes.github, darkTheme: prismThemes.dracula, additionalLanguages: ['php', 'bash', 'json'] },
  } satisfies Preset.ThemeConfig,
};

export default config;
