import { defineConfig, type HeadConfig } from 'vitepress';
import { createRatConfig } from '@rat.md/vitepress-theme/config';
import composer from '../composer.json' with { type: 'json' };

const base = process.env.DOCS_BASE || '/laravel-translatable/';
const canonical = new URL(process.env.DOCS_CANONICAL || process.env.DOCS_SITE_URL || base, 'https://docs.rat.md');
// Both public hosts share the same paths. Only docs.rat.md should be indexed.
if (canonical.hostname === 'ratmd.github.io') canonical.hostname = 'docs.rat.md';
if (!canonical.pathname.endsWith('/')) canonical.pathname += '/';

const analytics: HeadConfig[] = process.env.NODE_ENV === 'production' ? [
    ['script', {
        defer: 'defer',
        src: 'https://sys.pytes.net/script.js',
        'data-website-id': '4919e1a6-ff21-4f34-b878-014aa91fad01',
        'data-domains': 'docs.rat.md,ratmd.github.io',
    }],
] : [];

const theme = createRatConfig({
    project: 'laravel-translatable',
    title: 'Laravel Translatable',
    packageName: composer.name,
    version: composer.version,
    description: 'Translate Eloquent attributes and query models by locale.',
    base,
    selector: {
        label: 'Translatable',
        mark: '/',
        footerLinks: [{ label: 'All projects', href: 'https://rat.md/projects' }],
    },
    projects: [
        {
            id: 'laravel-translatable',
            label: 'Laravel Translatable',
            description: 'Translate Eloquent attributes and query models by locale.',
            href: '/',
        },
        {
            id: 'laravel-easybill-sdk',
            label: 'Laravel easybill SDK',
            description: 'Manage customers, invoices and documents with the easybill API.',
            href: '/laravel-easybill-sdk/',
        },
        {
            id: 'laravel-ebay-sdk',
            label: 'Laravel eBay SDK',
            description: 'Integrate eBay REST and Trading APIs with Laravel.',
            href: '/laravel-ebay-sdk/',
        },
    ],
    // The theme injects the global catalog and a root link on subpaths.
    // Keep the configured Laravel menu without disabling version discovery.
    vitePlugins: [{
        name: 'laravel-project-menu',
        enforce: 'pre',
        transform(source, id) {
            if (!id.endsWith('/@rat.md/vitepress-theme/theme/components/DocsHeader.vue')) return;
            return source
                // Sibling sites share an origin, but each has its own VitePress router and base.
                .replace('withBase(project.href)', 'project.href')
                .replace('<SiteHeaderSelector v-if="selector" v-bind="selector" />',
                    '<div class="vp-raw contents"><SiteHeaderSelector v-if="selector" v-bind="selector" /></div>')
                .replace(/void fetch\('\/projects\.json'\)[\s\S]*?\.catch\(\(\) => \{\}\);/, '')
                .replace(/^ +\.\.\.\(root !== .*'All documentation'.*$/m, '');
        },
    }],
    navigation: [
        { label: 'Guide', href: '/guide/start.html', activeMatch: '/guide/' },
        { label: 'References', href: '/reference/overview.html', activeMatch: '/reference/' },
        { label: 'Changelog', href: '/changelog/overview.html', activeMatch: '/changelog/' },
    ],
    socials: [
        { label: 'Laravel Translatable on Packagist', image: '/brand-laravel.svg', colour: '#ff2d20', href: 'https://packagist.org/packages/' + composer.name },
        { label: 'GitHub', icon: 'github', colour: '#0969da', href: 'https://github.com/RatMD/laravel-translatable' },
    ],
    sidebar: [
        {
            text: 'Guide',
            items: [
                { text: 'Getting Started', link: '/guide/start.html' },
                { text: 'Usage', link: '/guide/usage.html' },
                { text: 'Configuration', link: '/guide/configuration.html' },
                { text: 'Upgrade to 0.2.0', link: '/guide/upgrade.html' },
            ],
        },
        {
            text: 'References',
            items: [
                { text: 'Overview', link: '/reference/overview.html' },
                { text: 'Locales', link: '/reference/locales.html' },
                { text: 'Translations', link: '/reference/translations.html' },
                { text: 'Query Scopes', link: '/reference/queries.html' },
                { text: 'Eager Loading & Cache', link: '/reference/loading.html' },
            ],
        },
        {
            text: 'Changelog',
            items: [{ text: 'Package Changes', link: '/changelog/overview.html' }],
        },
    ],
});

theme.themeConfig!.rat.footer.socials = theme.themeConfig!.rat.socials;

export default defineConfig({
    ...theme,
    head: [...(theme.head ?? []), ...analytics],
    cleanUrls: false,
    srcDir: "docs",
    sitemap: {
        hostname: canonical.origin,
        transformItems: items => items.map(item => ({ ...item, url: new URL(item.url, canonical).href })),
        lastmodDateOnly: true
    },
    lastUpdated: true,
    transformHead(ctx) {
        if (ctx.page === '404.md' || base.endsWith('/~next/')) return [['meta', { name: 'robots', content: 'noindex' }]];
        const path = ctx.page.replace(/(^|\/)index\.md$/, '$1').replace(/\.md$/, '.html');
        const url = new URL(path, canonical).href;
        const { siteData, pageData } = ctx;
        const title = pageData.title && pageData.title !== siteData.title
            ? `${pageData.title} | ${siteData.title}`
            : siteData.title;
        const description = pageData.description || siteData.description;
        const image = new URL('social/laravel-translatable-', canonical).href;
        const alt = `${siteData.title} — ${composer.name}`;
        return [
            ['link', { rel: 'canonical', href: url }],
            ['meta', { property: 'og:type', content: 'website' }],
            ['meta', { property: 'og:site_name', content: siteData.title }],
            ['meta', { property: 'og:title', content: title }],
            ['meta', { property: 'og:description', content: description }],
            ['meta', { property: 'og:url', content: url }],
            ['meta', { property: 'og:image', content: `${image}og-1200x630.jpg` }],
            ['meta', { property: 'og:image:type', content: 'image/jpeg' }],
            ['meta', { property: 'og:image:width', content: '1200' }],
            ['meta', { property: 'og:image:height', content: '630' }],
            ['meta', { property: 'og:image:alt', content: alt }],
            ['meta', { name: 'twitter:card', content: 'summary_large_image' }],
            ['meta', { name: 'twitter:title', content: title }],
            ['meta', { name: 'twitter:description', content: description }],
            ['meta', { name: 'twitter:image', content: `${image}twitter-1200x600.jpg` }],
            ['meta', { name: 'twitter:image:alt', content: alt }],
        ];
    },
    transformPageData(pageData) {
        const section = pageData.relativePath.split('/')[0];
        pageData.frontmatter.pageHeader ??= {
            eyebrow: section === 'guide' ? 'Guide' : section === 'changelog' ? 'Changelog' : 'References',
        };
    },
});
