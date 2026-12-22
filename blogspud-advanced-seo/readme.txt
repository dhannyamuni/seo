=== BlogSpud Advanced SEO Pro ===
Contributors: blogspud
Tags: seo, job posting schema, xml sitemap, redirects, 404 monitor, rank math alternative, superio, wp job board pro, n8n
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Professional, secure, clean-room WordPress SEO suite engineered specifically for BlogSpud.com, WP Job Board Pro, Superio theme, WooCommerce, and modern job portal automation.

== Description ==

BlogSpud Advanced SEO Pro is an enterprise-grade WordPress SEO system crafted from the ground up to deliver cutting-edge SEO performance without bloated code or proprietary dependencies. It provides complete metadata management, Schema.org JobPosting integration, multi-keyword scoring, XML sitemaps, 404 & redirect monitoring, internal link automation, and secure n8n REST endpoints.

= Highlights =
* **WP Job Board Pro & Superio Optimized**: Automatic extraction of job titles, companies, locations, salary brackets, and employment types with 0-effort Schema.org `JobPosting` output.
* **Strict Security-First Architecture**: 100% nonce verification, capability checks (`manage_options`), SQL query preparation via `$wpdb->prepare()`, strict input sanitization, and output escaping.
* **Focus Keyword & Content Analysis**: Evaluates keyword presence in Title, URL, First 10%, Headings, Alt Text, and Content, alongside readability and link health.
* **Intelligent XML Sitemaps**: High-performance segmented sitemaps (`post`, `page`, `job`, `category`, `location`, `image`) with automatic exclusion of `noindex` content.
* **Safe Redirect Manager & 404 Monitor**: Prevents redirect chains, circular loops, and open redirect vulnerabilities. Supports 301, 302, 307, 308 with hit counters.
* **Automated Internal Linking Engine**: Custom keyword-to-target URL rules with self-linking prevention and anchor diversity safeguards.
* **n8n & Headless Automation Ready**: Secure, authenticated REST API endpoints supporting Application Passwords for auto-publishing pipelines.
* **No False Guarantees**: Realistic SEO recommendations; zero misleading ranking claims.

== Installation ==

1. Upload the `blogspud-advanced-seo` folder to the `/wp-content/plugins/` directory, or install the ZIP file via `Plugins > Add New > Upload Plugin`.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to **BlogSpud SEO** in your WordPress admin menu to configure Titles, Job Schema, Sitemaps, and Redirections.
4. If using automated publishing via n8n, authenticate requests using WordPress Application Passwords to `/wp-json/blogspud-seo/v1/job-seo`.

== Frequently Asked Questions ==

= Does this plugin copy or depend on Rank Math? =
No. This is a 100% clean-room, original implementation created specifically for BlogSpud.com using standard WordPress Core APIs, Schema.org specifications, and secure modern PHP standards.

= Is it compatible with WP Job Board Pro and the Superio theme? =
Yes! It automatically detects job custom post types (`job_listing`, `job`, `superio_job`), taxonomies (`job_category`, `job_location`), and pulls metadata directly from WP Job Board Pro and CMB2 meta keys.

= Does it conflict with other SEO plugins? =
BlogSpud Advanced SEO Pro includes an automated conflict detector that alerts administrators if Rank Math, Yoast SEO, or AIOSEO are simultaneously active.
