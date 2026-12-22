# BlogSpud Advanced SEO Pro — Installation & Setup Guide

This guide details how to install, configure, and operate **BlogSpud Advanced SEO Pro** on BlogSpud.com or any WordPress production server running Superio theme and WP Job Board Pro.

---

## 1. System Requirements

* **WordPress**: 6.2 or higher (tested up to 6.7)
* **PHP**: 8.1 or higher (PHP 8.2 / 8.3 recommended)
* **MySQL**: 5.7+ or MariaDB 10.3+
* **Recommended Extensions**: `curl`, `json`, `mbstring`, `dom`, `libxml`

---

## 2. Standard Installation

### Method A: Direct ZIP Upload (Recommended)
1. In the AI Studio workbench, click **"Download Plugin (ZIP)"** to generate `blogspud-advanced-seo.zip`.
2. Log in to your WordPress administrator dashboard (`https://blogspud.com/wp-admin`).
3. Navigate to **Plugins → Add New → Upload Plugin**.
4. Choose `blogspud-advanced-seo.zip` and click **Install Now**.
5. Once uploaded, click **Activate Plugin**.

### Method B: SFTP / Git Deployment
1. Upload the entire `blogspud-advanced-seo/` directory into:
   `/wp-content/plugins/blogspud-advanced-seo/`
2. Ensure directory permissions are set to `755` and files to `644`.
3. In WordPress admin, go to **Plugins → Installed Plugins** and click **Activate**.

---

## 3. Initial Configuration Walkthrough

Upon activation, visit **WordPress Admin → BlogSpud SEO**:

### Step 1: General & Job SEO Template Setup
* **Job Title Pattern**: `%title% Jobs in %location% | BlogSpud`
* **Job Meta Description Pattern**: `Apply for %title% jobs in %location%. View salary, experience, company details and apply now on BlogSpud.`
* Ensure **Auto-Job SEO** is enabled to process new listings created via WP Job Board Pro or n8n.

### Step 2: Schema.org Settings
* Under **Schema**, verify Organization Name (`BlogSpud`), Primary URL (`https://blogspud.com`), and upload your high-resolution logo.
* Set JobPosting Default Valid Through duration (e.g. 60 days).
* Enable BreadcrumbList schema.

### Step 3: XML Sitemaps
* Check that **Enable XML Sitemaps** is toggled ON.
* Your sitemap index will be accessible at:
  `https://blogspud.com/sitemap_index.xml`
* Ensure the rewrite rules flush automatically. If you encounter a 404, go to **Settings → Permalinks** and click **Save Changes**.

### Step 4: Redirections & 404 Monitoring
* Enable **404 Monitor** to capture missing URLs.
* Configure log retention (default 30 days) to keep database tables lean.

---

## 4. Automation & n8n Integration

BlogSpud publishes automated jobs. To send automated SEO updates:
1. In WordPress admin, navigate to **Users → Profile** and generate an **Application Password** named `n8n-seo-worker`.
2. Send an authenticated HTTP POST request to:
   `POST https://blogspud.com/wp-json/blogspud-seo/v1/job-seo`
3. Headers:
   `Authorization: Basic <base64(username:app_password)>`
   `Content-Type: application/json`
4. Request Body:
   ```json
   {
     "post_id": 4821,
     "seo_title": "Garment Merchandiser Jobs in Tiruppur | BlogSpud",
     "meta_description": "Apply for Garment Merchandiser jobs in Tiruppur. Competitive salary, top textile brand.",
     "focus_keyword": "Garment Jobs in Tiruppur",
     "secondary_keywords": ["Tiruppur Textile Jobs", "Garment Merchandiser"],
     "schema_type": "JobPosting"
   }
   ```
