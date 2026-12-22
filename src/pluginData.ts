/**
 * Plugin files registry for the interactive code explorer and 1-click ZIP generator.
 */

export interface PluginFile {
  path: string;
  name: string;
  category: 'core' | 'includes' | 'admin' | 'views' | 'frontend' | 'docs';
  description: string;
  language: 'php' | 'css' | 'javascript' | 'markdown' | 'text';
}

export const PLUGIN_METADATA = {
  name: 'BlogSpud Advanced SEO Pro',
  slug: 'blogspud-advanced-seo',
  version: '2.0.0',
  author: 'BlogSpud Engineering Team',
  website: 'https://blogspud.com',
  textDomain: 'blogspud-advanced-seo',
  phpNamespace: 'BlogSpud\\AdvancedSEO',
  minPhp: '7.4',
  minWp: '6.0',
};

export const PLUGIN_FILES_LIST: PluginFile[] = [
  {
    path: 'blogspud-advanced-seo.php',
    name: 'blogspud-advanced-seo.php',
    category: 'core',
    description: 'Main plugin bootstrap, PSR-4 autoloader, activation & deactivation hooks, cron scheduler',
    language: 'php'
  },
  {
    path: 'uninstall.php',
    name: 'uninstall.php',
    category: 'core',
    description: 'Secure uninstaller respecting preservation settings, purging custom DB tables and transients',
    language: 'php'
  },
  {
    path: 'includes/class-security.php',
    name: 'class-security.php',
    category: 'includes',
    description: 'Capability checks (manage_options), nonce verification, SQL injection and XSS defenses',
    language: 'php'
  },
  {
    path: 'includes/class-database.php',
    name: 'class-database.php',
    category: 'includes',
    description: 'dbDelta custom tables: blogspud_redirects, blogspud_404, blogspud_seo_logs, blogspud_rankings',
    language: 'php'
  },
  {
    path: 'includes/class-settings.php',
    name: 'class-settings.php',
    category: 'includes',
    description: 'Centralized options manager with sanitization, type-casting, and default values',
    language: 'php'
  },
  {
    path: 'includes/class-seo-meta.php',
    name: 'class-seo-meta.php',
    category: 'includes',
    description: 'Title tag generation, meta descriptions, canonical URLs, robots indexing tags, and variable replacement',
    language: 'php'
  },
  {
    path: 'includes/class-auto-audit-fixer.php',
    name: 'class-auto-audit-fixer.php',
    category: 'includes',
    description: 'Every post auto-audit and healing engine: 8 SEO keywords, unique meta title (<60 chars), meta description (140-160 chars), and backlinks (balink) internal link engine',
    language: 'php'
  },
  {
    path: 'includes/class-job-schema.php',
    name: 'class-job-schema.php',
    category: 'includes',
    description: 'Schema.org JobPosting generator, WP Job Board Pro detector, validThrough expiry handler, salary formatting',
    language: 'php'
  },
  {
    path: 'includes/class-employer-schema.php',
    name: 'class-employer-schema.php',
    category: 'includes',
    description: 'Schema.org Organization & HiringOrganization generator for company brand pages, factory addresses & active jobs',
    language: 'php'
  },
  {
    path: 'includes/class-candidate-schema.php',
    name: 'class-candidate-schema.php',
    category: 'includes',
    description: 'Schema.org Person & ProfilePage generator for candidates, employees, resume profiles & garment talent',
    language: 'php'
  },
  {
    path: 'includes/class-schema.php',
    name: 'class-schema.php',
    category: 'includes',
    description: 'Master JSON-LD Graph controller: WebSite, Organization, BreadcrumbList, JobPosting, Article',
    language: 'php'
  },
  {
    path: 'includes/class-keyword-analyzer.php',
    name: 'class-keyword-analyzer.php',
    category: 'includes',
    description: 'Focus & secondary keyword density calculator, title prominence, URL inclusion, heading checks',
    language: 'php'
  },
  {
    path: 'includes/class-content-analysis.php',
    name: 'class-content-analysis.php',
    category: 'includes',
    description: '0-100 SEO health scoring engine, Flesch-Kincaid readability, paragraph length, link counts',
    language: 'php'
  },
  {
    path: 'includes/class-sitemap.php',
    name: 'class-sitemap.php',
    category: 'includes',
    description: 'XML Sitemap Index & sub-sitemaps (post, page, job, location, category, image), noindex exclusion',
    language: 'php'
  },
  {
    path: 'includes/class-redirects.php',
    name: 'class-redirects.php',
    category: 'includes',
    description: '301, 302, 307, 308 redirection engine, wildcard support, circular loop detection, hit counters',
    language: 'php'
  },
  {
    path: 'includes/class-monitor-404.php',
    name: 'class-monitor-404.php',
    category: 'includes',
    description: '404 error logger, hit counter, referrer tracker, 1-click convert-to-redirect, automated pruning',
    language: 'php'
  },
  {
    path: 'includes/class-404-monitor.php',
    name: 'class-404-monitor.php',
    category: 'includes',
    description: '404 error monitor backward-compatibility wrapper',
    language: 'php'
  },
  {
    path: 'includes/class-internal-links.php',
    name: 'class-internal-links.php',
    category: 'includes',
    description: 'Automated keyword-to-link replacement, self-linking prevention, anchor variation safeguards',
    language: 'php'
  },
  {
    path: 'includes/class-broken-links.php',
    name: 'class-broken-links.php',
    category: 'includes',
    description: 'Batched WP-Cron background scanner for broken internal and external links',
    language: 'php'
  },
  {
    path: 'includes/class-orphan-pages.php',
    name: 'class-orphan-pages.php',
    category: 'includes',
    description: 'Orphan content detector: identifies published jobs and posts lacking inbound internal links',
    language: 'php'
  },
  {
    path: 'includes/class-image-seo.php',
    name: 'class-image-seo.php',
    category: 'includes',
    description: 'Automatic alt text generation for job thumbnails without overwriting existing manual descriptions',
    language: 'php'
  },
  {
    path: 'includes/class-opengraph.php',
    name: 'class-opengraph.php',
    category: 'includes',
    description: 'Open Graph (og:title, og:image, og:type) and Twitter Summary Large Image social cards',
    language: 'php'
  },
  {
    path: 'includes/class-breadcrumbs.php',
    name: 'class-breadcrumbs.php',
    category: 'includes',
    description: 'SEO breadcrumb trail generator with [blogspud_breadcrumbs] shortcode & Elementor integration',
    language: 'php'
  },
  {
    path: 'includes/class-local-seo.php',
    name: 'class-local-seo.php',
    category: 'includes',
    description: 'Tiruppur LocalBusiness / EmploymentAgency structured data with geocoordinates and hours',
    language: 'php'
  },
  {
    path: 'includes/class-search-console.php',
    name: 'class-search-console.php',
    category: 'includes',
    description: 'Google Search Console OAuth framework, performance metrics caching, disconnect controls',
    language: 'php'
  },
  {
    path: 'includes/class-analytics.php',
    name: 'class-analytics.php',
    category: 'includes',
    description: 'Google Analytics 4 (GA4) integration with admin exclusion and privacy-first consent awareness',
    language: 'php'
  },
  {
    path: 'includes/class-rank-tracker.php',
    name: 'class-rank-tracker.php',
    category: 'includes',
    description: 'Keyword rank tracking engine with historical positions, device filters, and disclaimers',
    language: 'php'
  },
  {
    path: 'includes/class-rest-api.php',
    name: 'class-rest-api.php',
    category: 'includes',
    description: 'Secure REST API endpoint /wp-json/blogspud-seo/v1/job-seo for n8n automated job publishing',
    language: 'php'
  },
  {
    path: 'includes/class-conflict-detector.php',
    name: 'class-conflict-detector.php',
    category: 'includes',
    description: 'Advisory detector for competing SEO suites (Rank Math, Yoast, AIOSEO, SEOPress)',
    language: 'php'
  },
  {
    path: 'includes/class-plugin.php',
    name: 'class-plugin.php',
    category: 'includes',
    description: 'Main coordinator singleton, automated Job SEO on save_post, daily maintenance cron',
    language: 'php'
  },
  {
    path: 'admin/class-admin.php',
    name: 'class-admin.php',
    category: 'admin',
    description: 'WordPress admin menus, post metabox, live Google SERP preview, AJAX action handlers',
    language: 'php'
  },
  {
    path: 'admin/views/class-admin.php',
    name: 'class-admin.php (Dashboard View)',
    category: 'views',
    description: 'Main enterprise SEO health dashboard view: score calculation, total indexed pages, duplicate titles audit, missing meta descriptions queue, and transient performance caching',
    language: 'php'
  },
  {
    path: 'admin/views/view-dashboard.php',
    name: 'view-dashboard.php',
    category: 'views',
    description: 'Admin dashboard view with SEO health cards, quick checklist, and recent audit logs',
    language: 'php'
  },
  {
    path: 'admin/views/view-titles-meta.php',
    name: 'view-titles-meta.php',
    category: 'views',
    description: 'Titles & meta template editor with dynamic variable cheatsheet',
    language: 'php'
  },
  {
    path: 'admin/views/view-job-schema.php',
    name: 'view-job-schema.php',
    category: 'views',
    description: 'WP Job Board Pro schema settings, employer fallback, expiry action configuration',
    language: 'php'
  },
  {
    path: 'admin/views/view-sitemaps.php',
    name: 'view-sitemaps.php',
    category: 'views',
    description: 'XML Sitemaps settings tab: post type toggles, entries limit, image tags, and manual Rebuild Sitemap action via secured REST API',
    language: 'php'
  },
  {
    path: 'admin/views/view-redirects.php',
    name: 'view-redirects.php',
    category: 'views',
    description: '301/302 Redirects manager and 404 monitor with 1-click conversion',
    language: 'php'
  },
  {
    path: 'admin/views/view-rank-tracker.php',
    name: 'view-rank-tracker.php',
    category: 'views',
    description: 'Organic search keyword ranking monitor with device and country filters',
    language: 'php'
  },
  {
    path: 'admin/views/view-local-seo.php',
    name: 'view-local-seo.php',
    category: 'views',
    description: 'Local SEO & Organization schema settings tab: business identity, logo, address, phone, social profiles, and live JSON-LD preview',
    language: 'php'
  },
  {
    path: 'admin/views/view-tools.php',
    name: 'view-tools.php',
    category: 'views',
    description: 'Emergency recovery tools: re-run migrations, flush transients, factory reset',
    language: 'php'
  },
  {
    path: 'admin/views/view-settings.php',
    name: 'view-settings.php',
    category: 'views',
    description: 'Global settings: Local SEO, GA4, n8n REST API toggle, image alt automation',
    language: 'php'
  },
  {
    path: 'admin/css/admin.css',
    name: 'admin.css',
    category: 'admin',
    description: 'Admin panel styling, SERP snippet box, metric grid, form controls, responsive layout',
    language: 'css'
  },
  {
    path: 'admin/js/admin.js',
    name: 'admin.js',
    category: 'admin',
    description: 'Admin interactive scripts: live SERP updating, character counters, AJAX submissions',
    language: 'javascript'
  },
  {
    path: 'frontend/css/frontend.css',
    name: 'frontend.css',
    category: 'frontend',
    description: 'Frontend styling for breadcrumbs trail and internal link hover effects',
    language: 'css'
  },
  {
    path: 'frontend/js/frontend.js',
    name: 'frontend.js',
    category: 'frontend',
    description: 'Frontend passive scripts for user experience enhancement',
    language: 'javascript'
  },
  {
    path: 'readme.txt',
    name: 'readme.txt',
    category: 'docs',
    description: 'Official WordPress.org standard plugin readme with changelog and FAQ',
    language: 'text'
  },
  {
    path: 'INSTALLATION.md',
    name: 'INSTALLATION.md',
    category: 'docs',
    description: 'Production deployment guide for BlogSpud.com, WP Job Board Pro, and Superio theme',
    language: 'markdown'
  },
  {
    path: 'SECURITY.md',
    name: 'SECURITY.md',
    category: 'docs',
    description: 'Security architecture audit: capability checks, nonces, prepared SQL, safe redirects',
    language: 'markdown'
  },
  {
    path: 'TESTING-CHECKLIST.md',
    name: 'TESTING-CHECKLIST.md',
    category: 'docs',
    description: 'Comprehensive QA testing matrix covering all 42 functional criteria',
    language: 'markdown'
  }
];
