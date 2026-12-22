# BlogSpud Advanced SEO Pro

Repository for the **BlogSpud Advanced SEO Pro** WordPress plugin (`v2.0.0`) together with its interactive React admin preview and packager app tailored for **blogspud.com** (Superio theme + WP Job Board Pro).

## Repository Layout

```text
.
├── blogspud-advanced-seo/      # Production WordPress plugin (PHP 7.4–8.3+, WP 6.0+)
│   ├── blogspud-advanced-seo.php
│   ├── admin/                  # Admin controller, views (view-dashboard.php, view-sitemaps.php, ...), assets
│   ├── includes/               # Core engines: JobPosting schema, sitemaps, conflict detector, 404 monitor, redirects
│   ├── frontend/css/           # Lightweight breadcrumb & internal-link styles
│   └── languages/              # Gettext POT template (ready for Tamil ta_IN and other locales)
├── src/                        # React + Vite admin preview UI, schema tester, sitemap simulator, and ZIP downloader
│   ├── App.tsx
│   ├── components/
│   ├── pluginData.ts
│   └── realPluginContents.ts   # Auto-generated map of plugin files from scripts/build-plugin-zip.js
├── scripts/
│   └── build-plugin-zip.js     # Packages blogspud-advanced-seo/ -> public/blogspud-advanced-seo.zip
├── public/
│   └── blogspud-advanced-seo.zip   # Single clean installable WordPress plugin ZIP
├── firebase-applet-config.json # Public Firebase web client configuration (no private server keys)
├── package.json
└── vite.config.ts
```

## Prerequisites

- **Node.js 18+** (or **Bun**) for the preview app and ZIP build script
- **PHP 7.4+** (recommended PHP 8.1–8.3) for running `php -l` syntax checks locally and hosting in WordPress
- **WordPress 6.0+** (tested with Superio theme and WP Job Board Pro)

## Development & Build Instructions

Install dependencies:

```bash
npm install
# or: bun install
```

Build the WordPress plugin ZIP (and regenerate `src/realPluginContents.ts`):

```bash
node scripts/build-plugin-zip.js
```

This reads the plugin version directly from `blogspud-advanced-seo/blogspud-advanced-seo.php` and writes a single archive at `public/blogspud-advanced-seo.zip`.

Lint PHP syntax locally (requires PHP CLI):

```bash
find blogspud-advanced-seo -name '*.php' -exec php -l {} +
```

Build the React preview web app:

```bash
npm run build
```

## WordPress Deployment Steps

1. Run `node scripts/build-plugin-zip.js` (or download `public/blogspud-advanced-seo.zip` from the preview app).
2. In WordPress Admin (`https://blogspud.com/wp-admin`), go to **Plugins → Add New Plugin → Upload Plugin**.
3. Upload `blogspud-advanced-seo.zip`, click **Install Now**, and **Activate Plugin**.
4. Visit **Settings → Permalinks** and click **Save Changes** once to flush rewrite rules for XML sitemaps (`/sitemap_index.xml`, `/job_listing-sitemap.xml`).
5. **Rank Math Free Compatibility:** If Rank Math SEO (`seo-by-rank-math`) is also active, BlogSpud Advanced SEO Pro automatically detects it and defaults to *Superio & Schema Enhanced Mode* (suppressing duplicate titles, meta descriptions, canonicals, OpenGraph, and overlapping core schema while retaining `JobPosting`, Employer, Candidate, and GEO hub schema). For standalone operation with zero overlap, deactivate Rank Math Free under **Plugins → Installed Plugins**.

## Localization (Tamil `ta_IN` & Other Languages)

Translation strings are maintained in `blogspud-advanced-seo/languages/blogspud-advanced-seo.pot` (`Text Domain: blogspud-advanced-seo`). To add Tamil support:

1. Open `blogspud-advanced-seo.pot` in Poedit (or run `msginit --input=blogspud-advanced-seo.pot --locale=ta_IN --output=blogspud-advanced-seo-ta_IN.po`).
2. Translate strings and compile to `blogspud-advanced-seo-ta_IN.mo` inside `blogspud-advanced-seo/languages/`.
3. Rebuild the plugin ZIP with `node scripts/build-plugin-zip.js`.
