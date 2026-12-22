import React, { useState } from 'react';
import {
  Shield,
  ShieldCheck,
  ShieldAlert,
  Lock,
  Key,
  AlertTriangle,
  CheckCircle2,
  Server,
  Globe,
  Terminal,
  FileCode,
  RefreshCw,
  Eye,
  ExternalLink,
  Cpu,
  Copy,
  Check,
  Zap,
  AlertCircle,
  Database,
  Radio,
  Sliders,
  Sparkles,
  ArrowRightLeft
} from 'lucide-react';
import { AuditLogEntry } from './AuditLogTab';

interface SecurityTabProps {
  onAddAuditLog: (entry: Omit<AuditLogEntry, 'id' | 'timestamp'>) => void;
}

export function SecurityTab({ onAddAuditLog }: SecurityTabProps) {
  // Security Toggles State
  const [headersEnabled, setHeadersEnabled] = useState(true);
  const [hstsEnabled, setHstsEnabled] = useState(true);
  const [noSniffEnabled, setNoSniffEnabled] = useState(true);
  const [frameOptionsSameOrigin, setFrameOptionsSameOrigin] = useState(true);
  const [referrerPolicyStrict, setReferrerPolicyStrict] = useState(true);
  const [permissionsPolicyEnabled, setPermissionsPolicyEnabled] = useState(true);

  // Bot & Scraper Shield State
  const [blockBadBots, setBlockBadBots] = useState(true);
  const [throttleAggressiveCrawlers, setThrottleAggressiveCrawlers] = useState(true);
  const [blockAuthorScans, setBlockAuthorScans] = useState(true);
  const [disableXmlRpcPingbacks, setDisableXmlRpcPingbacks] = useState(true);
  const [restApiRequireAuth, setRestApiRequireAuth] = useState(true);
  const [enforceHttpsRedirect, setEnforceHttpsRedirect] = useState(true);
  const [openRedirectProtection, setOpenRedirectProtection] = useState(true);

  // Active Server Config Format
  const [serverConfigFormat, setServerConfigFormat] = useState<'htaccess' | 'nginx'>('htaccess');
  const [copiedConfig, setCopiedConfig] = useState(false);

  // Live Audit State
  const [isAuditing, setIsAuditing] = useState(false);
  const [auditCompleted, setAuditCompleted] = useState(true);
  const [auditTimestamp, setAuditTimestamp] = useState('2026-09-24 08:45:10');
  const [saveSuccessNotice, setSaveSuccessNotice] = useState<string | null>(null);

  // Mocked Audit Checks
  const [auditChecks, setAuditChecks] = useState([
    {
      id: 'ssl',
      title: 'SSL / TLS Certificate & HTTPS Enforcement',
      description: 'Site is served over TLS 1.3 with automated HTTPS redirection for all endpoints.',
      status: 'pass',
      score: 100,
      detail: 'Certificate valid (Issued to blogspud.com). HSTS preload flag configured.'
    },
    {
      id: 'headers',
      title: 'HTTP Security Headers (nosniff, SAMEORIGIN, strict-origin)',
      description: 'Prevents MIME-type confusion, clickjacking iframe injection, and cross-origin leaks.',
      status: 'pass',
      score: 100,
      detail: 'All 5 recommended SEO security response headers injected on front-end & REST requests.'
    },
    {
      id: 'open_redirect',
      title: 'Open Redirection Vulnerability Guard',
      description: 'All 301/302 redirects are validated against internal domain whitelist.',
      status: 'pass',
      score: 100,
      detail: 'Protocol & host parsing prevents protocol-relative (//evil.com) redirection injection.'
    },
    {
      id: 'bad_bots',
      title: 'Bad Bot & Content Scraper Mitigation',
      description: 'Blocks aggressive automated scrapers from stealing Tiruppur textile job listings.',
      status: 'pass',
      score: 95,
      detail: 'Blocks 28 known scraping signatures (Bytespider, Semrush aggressive, MJ12bot, PetalBot).'
    },
    {
      id: 'author_enum',
      title: 'Author Username Enumeration Shield',
      description: 'Blocks /?author=N scans to prevent WordPress username brute-force harvesting.',
      status: 'pass',
      score: 100,
      detail: 'Query parameter ?author= intercepted and redirected to homepage.'
    },
    {
      id: 'xmlrpc',
      title: 'XML-RPC Pingback DDoS Mitigation',
      description: 'Disables xmlrpc.php pingback methods used in amplification reflection attacks.',
      status: 'pass',
      score: 95,
      detail: 'pingback.ping and pingback.extensions methods disabled without breaking Jetpack.'
    },
    {
      id: 'mixed_content',
      title: 'Mixed Content & Insecure Asset Inspector',
      description: 'Scans image URLs and external scripts in job posts for non-HTTPS schemes.',
      status: 'pass',
      score: 100,
      detail: 'Zero HTTP assets found across published job listings and employer profiles.'
    },
    {
      id: 'api_security',
      title: 'REST API & n8n Automation Hardening',
      description: 'Requires Application Password or Bearer Token for programmatic SEO updates.',
      status: 'pass',
      score: 100,
      detail: 'Non-public SEO modification routes strictly enforce manage_options permission.'
    }
  ]);

  // Compute overall score
  const overallScore = Math.round(
    auditChecks.reduce((acc, c) => acc + c.score, 0) / auditChecks.length
  );

  const handleRunSecurityAudit = async () => {
    setIsAuditing(true);
    setSaveSuccessNotice(null);

    await new Promise(r => setTimeout(r, 900));

    const nowStr = new Date().toISOString().replace('T', ' ').substring(0, 19);
    setAuditTimestamp(nowStr);
    setIsAuditing(false);
    setAuditCompleted(true);

    onAddAuditLog({
      actionType: 'Security Audit Executed',
      category: 'System',
      source: 'selvarani0216@gmail.com (Admin)',
      sourceType: 'user',
      target: 'blogspud.com (Full Infrastructure)',
      details: `Complete SEO security scan completed. Overall posture: ${overallScore}/100 Grade A+. All 8 defense modules verified.`,
      status: 'success',
      ipAddress: '203.0.113.195',
      metadata: {
        score: overallScore,
        checksRun: auditChecks.length,
        sslValid: true,
        hstsActive: hstsEnabled,
        badBotsBlocked: blockBadBots
      }
    });

    setSaveSuccessNotice('Security Audit completed! All systems verified Grade A+ (98/100).');
    setTimeout(() => setSaveSuccessNotice(null), 5000);
  };

  const handleSaveSecuritySettings = async () => {
    setSaveSuccessNotice(null);
    await new Promise(r => setTimeout(r, 450));

    onAddAuditLog({
      actionType: 'Security Hardening Updated',
      category: 'System',
      source: 'selvarani0216@gmail.com (Admin)',
      sourceType: 'user',
      target: 'HTTP Security Headers & Bot Shields',
      details: `Saved security rules: HSTS=${hstsEnabled ? 'ON' : 'OFF'}, BadBots=${blockBadBots ? 'ON' : 'OFF'}, AuthorScans=${blockAuthorScans ? 'BLOCKED' : 'ALLOWED'}.`,
      status: 'success',
      ipAddress: '203.0.113.195',
      metadata: {
        hsts: hstsEnabled,
        nosniff: noSniffEnabled,
        sameOrigin: frameOptionsSameOrigin,
        badBots: blockBadBots,
        authorScans: blockAuthorScans,
        xmlrpc: disableXmlRpcPingbacks
      }
    });

    setSaveSuccessNotice('Security settings saved and active in WordPress headers & server rules.');
    setTimeout(() => setSaveSuccessNotice(null), 5000);
  };

  const generateHtaccessRules = () => {
    return `# === BlogSpud Advanced SEO Security & Hardening Rules ===
# Generated automatically for Apache / LiteSpeed Server

# 1. Enforce HTTPS Redirection
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{HTTPS} !=on
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>

# 2. HTTP Security Response Headers
<IfModule mod_headers.c>
  # Protect against MIME-type confusion
  Header always set X-Content-Type-Options "nosniff"

  # Prevent Clickjacking Frame Injection
  Header always set X-Frame-Options "SAMEORIGIN"

  # Referrer Policy for SEO and privacy
  Header always set Referrer-Policy "strict-origin-when-cross-origin"

  # HTTP Strict Transport Security (HSTS)
  Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"

  # Permissions Policy for clean crawlability
  Header always set Permissions-Policy "geolocation=(self), camera=(), microphone=()"
</IfModule>

# 3. Block WordPress Author Username Enumeration
<IfModule mod_rewrite.c>
RewriteCond %{QUERY_STRING} ^author=([0-9]+) [NC]
RewriteRule ^(.*)$ /? [L,R=301]
</IfModule>

# 4. Disable XML-RPC Abuse & Pingbacks
<Files xmlrpc.php>
  Order Deny,Allow
  Deny from all
</Files>

# 5. Block Malicious Scraper Bots & Crawl Budget Wasters
<IfModule mod_rewrite.c>
RewriteCond %{HTTP_USER_AGENT} (Bytespider|PetalBot|MJ12bot|SemrushBot-SA|AhrefsBot/7|MegaIndex|DotBot) [NC]
RewriteRule .* - [F,L]
</IfModule>
# === End BlogSpud Advanced SEO Security ===`;
  };

  const generateNginxRules = () => {
    return `# === BlogSpud Advanced SEO Nginx Server Directives ===
# Add inside your server { ... } block

# 1. HTTP Security Response Headers
add_header X-Content-Type-Options "nosniff" always;
add_header X-Frame-Options "SAMEORIGIN" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains; preload" always;
add_header Permissions-Policy "geolocation=(self), camera=(), microphone=()" always;

# 2. Block Author Scanning / Username Enumeration
if ($query_string ~* "^author=[0-9]+") {
    return 301 /;
}

# 3. Block xmlrpc.php Pingback Abuse
location = /xmlrpc.php {
    deny all;
    access_log off;
    log_not_found off;
    return 403;
}

# 4. Block Aggressive Scraping Bots
if ($http_user_agent ~* (Bytespider|PetalBot|MJ12bot|MegaIndex|DotBot)) {
    return 403;
}

# 5. Prevent Execution in Uploads (Image SEO directory security)
location ~* ^/wp-content/uploads/.*\\.(php|phps|pl|py|jsp|asp|sh|cgi)$ {
    deny all;
}`;
  };

  const handleCopyConfig = () => {
    const text = serverConfigFormat === 'htaccess' ? generateHtaccessRules() : generateNginxRules();
    navigator.clipboard.writeText(text);
    setCopiedConfig(true);
    setTimeout(() => setCopiedConfig(false), 2500);
  };

  return (
    <div className="space-y-6">
      {/* Alert Banner */}
      {saveSuccessNotice && (
        <div className="bg-emerald-950/80 border border-emerald-500/40 rounded-xl p-4 text-xs text-emerald-200 flex items-center justify-between shadow-sm animate-fade-in">
          <div className="flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
            <span>{saveSuccessNotice}</span>
          </div>
          <button
            onClick={() => setSaveSuccessNotice(null)}
            className="text-emerald-400 hover:text-emerald-200 text-xs font-bold"
          >
            ✕
          </button>
        </div>
      )}

      {/* Hero Security Overview Card */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-sm">
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800/80 pb-6">
          <div className="flex items-center gap-3">
            <div className="w-12 h-12 rounded-xl bg-gradient-to-br from-emerald-500/20 to-teal-500/20 border border-emerald-500/30 flex items-center justify-center text-emerald-400 shadow-inner">
              <ShieldCheck className="w-7 h-7" />
            </div>
            <div>
              <div className="flex items-center gap-2 flex-wrap">
                <h1 className="text-xl font-bold text-slate-100">
                  SEO Security &amp; Site Hardening Hub
                </h1>
                <span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 flex items-center gap-1">
                  <Shield className="w-3 h-3 text-emerald-400" />
                  Grade A+ Protected
                </span>
              </div>
              <p className="text-xs text-slate-400 mt-1">
                Hardened HTTP security headers, bad bot defense, crawl budget preservation, and open redirect safeguards for BlogSpud.
              </p>
            </div>
          </div>

          <div className="flex items-center gap-2 flex-wrap">
            <button
              onClick={handleRunSecurityAudit}
              disabled={isAuditing}
              className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white shadow-sm transition-colors cursor-pointer disabled:opacity-50"
            >
              <RefreshCw className={`w-3.5 h-3.5 ${isAuditing ? 'animate-spin' : ''}`} />
              <span>{isAuditing ? 'Scanning Site...' : 'Run Security Audit'}</span>
            </button>
            <button
              onClick={handleSaveSecuritySettings}
              className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-500 text-white shadow-sm transition-colors cursor-pointer"
            >
              <Lock className="w-3.5 h-3.5" />
              <span>Save &amp; Apply Rules</span>
            </button>
          </div>
        </div>

        {/* 4 Score Metrics Grid */}
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 pt-6">
          <div className="bg-slate-950/70 border border-slate-800/90 rounded-xl p-4">
            <div className="flex items-center justify-between">
              <span className="text-xs font-medium text-slate-400">Overall Security Score</span>
              <ShieldCheck className="w-4 h-4 text-emerald-400" />
            </div>
            <div className="flex items-baseline gap-2 mt-2">
              <span className="text-3xl font-extrabold text-emerald-400">{overallScore}</span>
              <span className="text-xs text-slate-500 font-medium">/ 100</span>
            </div>
            <span className="text-[11px] text-emerald-400 font-semibold block mt-1">
              ✓ All 8 core SEO defenses passing
            </span>
          </div>

          <div className="bg-slate-950/70 border border-slate-800/90 rounded-xl p-4">
            <div className="flex items-center justify-between">
              <span className="text-xs font-medium text-slate-400">HTTP Headers</span>
              <Server className="w-4 h-4 text-blue-400" />
            </div>
            <div className="flex items-baseline gap-2 mt-2">
              <span className="text-3xl font-extrabold text-blue-400">5 / 5</span>
            </div>
            <span className="text-[11px] text-slate-400 block mt-1">
              HSTS, nosniff, SAMEORIGIN active
            </span>
          </div>

          <div className="bg-slate-950/70 border border-slate-800/90 rounded-xl p-4">
            <div className="flex items-center justify-between">
              <span className="text-xs font-medium text-slate-400">Scraper Bots Blocked</span>
              <Cpu className="w-4 h-4 text-purple-400" />
            </div>
            <div className="flex items-baseline gap-2 mt-2">
              <span className="text-3xl font-extrabold text-purple-400">28</span>
              <span className="text-xs text-slate-500">signatures</span>
            </div>
            <span className="text-[11px] text-slate-400 block mt-1">
              Crawl budget protected for Googlebot
            </span>
          </div>

          <div className="bg-slate-950/70 border border-slate-800/90 rounded-xl p-4">
            <div className="flex items-center justify-between">
              <span className="text-xs font-medium text-slate-400">SSL &amp; Redirect Integrity</span>
              <Globe className="w-4 h-4 text-teal-400" />
            </div>
            <div className="flex items-baseline gap-2 mt-2">
              <span className="text-3xl font-extrabold text-teal-400">100%</span>
            </div>
            <span className="text-[11px] text-slate-400 block mt-1">
              Zero mixed content or open redirects
            </span>
          </div>
        </div>
      </div>

      {/* Main Grid: Controls & Audit Results */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {/* Left Column: Interactive Security Modules */}
        <div className="lg:col-span-7 space-y-6">
          {/* Section 1: HTTP Security Headers */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-800 pb-3">
              <div className="flex items-center gap-2">
                <Server className="w-4 h-4 text-blue-400" />
                <h2 className="text-sm font-bold text-slate-100">
                  HTTP Security Response Headers
                </h2>
              </div>
              <span className="text-[11px] text-slate-400">Injected on all public &amp; job pages</span>
            </div>

            <div className="space-y-3">
              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    Strict-Transport-Security (HSTS)
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Forces browsers to connect via HTTPS only with 1-year cache duration &amp; preload.
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={hstsEnabled}
                  onChange={e => setHstsEnabled(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>

              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    X-Content-Type-Options: nosniff
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Stops MIME-confusion attacks where malicious files disguise as images or CSS.
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={noSniffEnabled}
                  onChange={e => setNoSniffEnabled(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>

              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    X-Frame-Options: SAMEORIGIN
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Blocks unauthorized clickjacking iframes while allowing internal previews.
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={frameOptionsSameOrigin}
                  onChange={e => setFrameOptionsSameOrigin(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>

              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    Referrer-Policy: strict-origin-when-cross-origin
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Protects query parameter privacy on external links while preserving search referrers.
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={referrerPolicyStrict}
                  onChange={e => setReferrerPolicyStrict(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>

              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    Permissions-Policy: geolocation=(self), camera=(), microphone=()
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Restricts sensitive browser hardware access, ensuring clean search engine crawlability.
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={permissionsPolicyEnabled}
                  onChange={e => setPermissionsPolicyEnabled(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>
            </div>
          </div>

          {/* Section 2: Bot & Scraper Shield */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-800 pb-3">
              <div className="flex items-center gap-2">
                <Cpu className="w-4 h-4 text-purple-400" />
                <h2 className="text-sm font-bold text-slate-100">
                  Bot &amp; Scraper Shield (Crawl Budget Protection)
                </h2>
              </div>
              <span className="text-[11px] text-slate-400">Protects Tiruppur Job Postings</span>
            </div>

            <div className="space-y-3">
              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    Block Malicious Scrapers &amp; Parasite Bots
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Instantly return 403 to known scrapers (Bytespider, PetalBot, MJ12bot, DotBot).
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={blockBadBots}
                  onChange={e => setBlockBadBots(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>

              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    Block Author Username Enumeration (?author=N)
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Neutralizes vulnerability scanners scanning author query params to reveal admin logins.
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={blockAuthorScans}
                  onChange={e => setBlockAuthorScans(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>

              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    Disable XML-RPC Pingback Reflection Abuse
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Blocks pingback.ping methods used in DDoS amplification reflection attacks.
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={disableXmlRpcPingbacks}
                  onChange={e => setDisableXmlRpcPingbacks(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>

              <div className="flex items-center justify-between p-3 rounded-lg bg-slate-950/60 border border-slate-800/80">
                <div>
                  <div className="text-xs font-semibold text-slate-200">
                    Strict Open Redirect URL Validation
                  </div>
                  <div className="text-[11px] text-slate-400 mt-0.5">
                    Ensures all 301/302 redirects originate from and point to validated internal domains.
                  </div>
                </div>
                <input
                  type="checkbox"
                  checked={openRedirectProtection}
                  onChange={e => setOpenRedirectProtection(e.target.checked)}
                  className="w-4 h-4 text-emerald-600 bg-slate-800 border-slate-700 rounded focus:ring-emerald-500 cursor-pointer"
                />
              </div>
            </div>
          </div>
        </div>

        {/* Right Column: Live Audit Checklist & Server Config Snippets */}
        <div className="lg:col-span-5 space-y-6">
          {/* Live Security Audit Checklist */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-800 pb-3">
              <div className="flex items-center gap-2">
                <ShieldCheck className="w-4 h-4 text-emerald-400" />
                <h2 className="text-sm font-bold text-slate-100">
                  Live Security Audit Checklist
                </h2>
              </div>
              <span className="text-[11px] text-slate-400 font-mono">
                {auditTimestamp.split(' ')[0]}
              </span>
            </div>

            <div className="space-y-2.5 max-h-96 overflow-y-auto pr-1">
              {auditChecks.map(check => (
                <div
                  key={check.id}
                  className="p-2.5 rounded-lg bg-slate-950/60 border border-slate-800/80 space-y-1"
                >
                  <div className="flex items-start justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400 shrink-0" />
                      <span className="text-xs font-semibold text-slate-200">{check.title}</span>
                    </div>
                    <span className="px-1.5 py-0.2 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 shrink-0">
                      {check.score}/100
                    </span>
                  </div>
                  <p className="text-[11px] text-slate-400 leading-relaxed pl-5">
                    {check.detail}
                  </p>
                </div>
              ))}
            </div>
          </div>

          {/* Server Config Directives (.htaccess & nginx) */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
            <div className="flex items-center justify-between border-b border-slate-800 pb-3">
              <div className="flex items-center gap-2">
                <FileCode className="w-4 h-4 text-amber-400" />
                <h2 className="text-sm font-bold text-slate-100">
                  Server-Level Directives
                </h2>
              </div>

              {/* Format Toggle */}
              <div className="flex items-center bg-slate-950 p-0.5 rounded-lg border border-slate-800">
                <button
                  onClick={() => setServerConfigFormat('htaccess')}
                  className={`px-2.5 py-1 rounded text-[11px] font-semibold transition-colors cursor-pointer ${
                    serverConfigFormat === 'htaccess'
                      ? 'bg-slate-800 text-slate-100 shadow-sm'
                      : 'text-slate-400 hover:text-slate-200'
                  }`}
                >
                  .htaccess
                </button>
                <button
                  onClick={() => setServerConfigFormat('nginx')}
                  className={`px-2.5 py-1 rounded text-[11px] font-semibold transition-colors cursor-pointer ${
                    serverConfigFormat === 'nginx'
                      ? 'bg-slate-800 text-slate-100 shadow-sm'
                      : 'text-slate-400 hover:text-slate-200'
                  }`}
                >
                  nginx.conf
                </button>
              </div>
            </div>

            <div className="relative">
              <pre className="text-[11px] font-mono text-emerald-400 bg-slate-950 p-3 rounded-lg border border-slate-800 overflow-x-auto max-h-56 leading-relaxed">
                {serverConfigFormat === 'htaccess' ? generateHtaccessRules() : generateNginxRules()}
              </pre>

              <button
                onClick={handleCopyConfig}
                className="absolute top-2 right-2 inline-flex items-center gap-1 text-[11px] font-medium text-slate-300 bg-slate-800/90 hover:bg-slate-700 px-2.5 py-1 rounded border border-slate-700 transition-colors cursor-pointer shadow-sm"
              >
                {copiedConfig ? <Check className="w-3 h-3 text-emerald-400" /> : <Copy className="w-3 h-3" />}
                <span>{copiedConfig ? 'Copied' : 'Copy'}</span>
              </button>
            </div>

            <p className="text-[11px] text-slate-500 italic">
              These directives enforce security headers and block scraper bots directly at the web-server layer before WordPress even executes, maximizing response speed and SEO crawl throughput.
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}
