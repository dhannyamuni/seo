# BlogSpud Advanced SEO Pro — Quality Assurance & Testing Checklist

Use this checklist to verify compliance before deploying updates to production BlogSpud instances.

---

## 1. Security & Permissions Verification
- [ ] Attempt accessing `/wp-admin/admin.php?page=blogspud-seo` without logging in (must redirect to login).
- [ ] Attempt submitting form data without nonce or with altered nonce (must return 403 Forbidden).
- [ ] Test saving an SEO Title containing `<script>alert(1)</script>` (must be sanitized or escaped cleanly).
- [ ] Test creating a redirect to `javascript:alert(1)` (must be rejected by safe redirect validator).
- [ ] Test SQL injection payloads in 404 search and redirect search (must return safe escaped results).
- [ ] Attempt unauthenticated POST to `/wp-json/blogspud-seo/v1/job-seo` (must return 401 Unauthorized).
- [ ] Attempt POST to `/wp-json/blogspud-seo/v1/job-seo` with low-privilege Subscriber account (must return 403 Forbidden).

---

## 2. Job SEO & WP Job Board Pro Engine
- [ ] Create a test job in WP Job Board Pro: Title "Garment Quality Controller", Location "Tiruppur", Company "ABC Garments".
- [ ] Verify generated Title matches template: `Garment Quality Controller Jobs in Tiruppur | BlogSpud`.
- [ ] Verify generated Description contains title, location, and application notice.
- [ ] Inspect source code of single job post: Schema.org `JobPosting` JSON-LD must be present and valid.
- [ ] Verify Schema validator: check `datePosted`, `validThrough`, `hiringOrganization`, `jobLocation`.
- [ ] Verify missing salary: ensure no fabricated salary figures are injected when salary is omitted.
- [ ] Expired job behavior: mark job as expired, verify schema updates to validThrough in the past and robots tag obeys settings.

---

## 3. XML Sitemaps
- [ ] Visit `/sitemap_index.xml` — returns valid XML response with `application/xml` header.
- [ ] Inspect sub-sitemaps: `job-sitemap.xml`, `post-sitemap.xml`, `category-sitemap.xml`.
- [ ] Verify that a post set to `noindex` is automatically omitted from the sitemap.
- [ ] Verify image sitemap tags (`<image:image>`, `<image:loc>`) are well-formed.

---

## 4. Redirects & 404 Monitor
- [ ] Create a 301 redirect from `/old-garment-jobs/` to `/jobs-in-tiruppur/`.
- [ ] Visit `/old-garment-jobs/` — verify 301 header and browser redirection.
- [ ] Test circular loop prevention: set redirect A -> B and then B -> A. System must alert and prevent circular loop.
- [ ] Visit a non-existent URL: verify it appears in **404 Monitor** table with timestamp and hit count.
- [ ] Click **Create Redirect** from 404 Monitor entry: verify form pre-fills source URL.

---

## 5. Performance & Resource Footprint
- [ ] Frontend query count check: no queries to redirects table if request is a regular page hit (use caching/transients).
- [ ] Background tasks: Broken link checks run in scheduled WP-Cron batches (max 20 URLs per batch).
- [ ] No admin scripts or styles loaded on the public frontend.
