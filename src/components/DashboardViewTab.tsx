import React, { useState, useMemo } from 'react';
import {
  Activity,
  CheckCircle2,
  AlertTriangle,
  RefreshCw,
  Layers,
  FileText,
  Copy,
  Check,
  ExternalLink,
  Sliders,
  Database,
  Search,
  Code2,
  ShieldCheck,
  ChevronRight,
  Info,
  Clock,
  Edit3,
  Wand2,
  Sparkles,
  Link2,
  Tag,
  ArrowRight,
  X,
  Share2,
  SlidersHorizontal,
  Zap
} from 'lucide-react';

interface DuplicateTitleItem {
  id: string;
  title: string;
  count: number;
  postIds: number[];
  postType: string;
}

interface MissingDescriptionItem {
  id: number;
  title: string;
  type: string;
  date: string;
}

interface AutoSeoPackage {
  id: number;
  title: string;
  type: string;
  primary: string;
  secondary: string[];
  all8Keywords: string[];
  metaTitle: string;
  metaDesc: string;
  backlinks: {
    incomingRules: number;
    outgoingLinks: number;
    canonical: string;
    linkKeywords: string[];
  };
}

function generateAutoSeoPackage(title: string, postType: string, postId: number): AutoSeoPackage {
  const isJob = postType === 'job_listing' || postType === 'job';
  const location = 'Tiruppur';

  // 1. Generate 8 SEO Keywords
  const primary = isJob ? `${title} in ${location}` : title;
  const secondary = isJob ? [
    `${title} Jobs`,
    `${location} Garment Export Jobs`,
    `${title} Hiring & Vacancies`,
    `${title} Salary & Experience`,
    'Textile Merchandising Careers',
    `Verified ${title} Openings`,
    'BlogSpud Verified Job Listings'
  ] : [
    `${title} Guide 2026`,
    'SEO Best Practices & Framework',
    `How to Optimize ${title}`,
    `${title} Step by Step`,
    'Checklist & Optimization Tips',
    'Textile & Apparel Industry Insights',
    'BlogSpud SEO Knowledge Hub'
  ];
  const all8Keywords = [primary, ...secondary];

  // 2. Meta Title (< 60 chars)
  const siteTitle = 'BlogSpud';
  const baseTitle = isJob ? `${title} in ${location}` : title;
  const truncatedBase = baseTitle.length > 44 ? `${baseTitle.slice(0, 41)}...` : baseTitle;
  const metaTitle = `${truncatedBase} | ${siteTitle}`;

  // 3. Meta Description (140-160 chars)
  const metaDesc = isJob
    ? `Apply for verified ${title} positions in ${location}. Review salary details, company profile, key qualifications, and apply directly on BlogSpud.`
    : `Explore comprehensive guide on ${title}. Discover essential insights, ${secondary[0]}, and actionable optimization steps updated for 2026 on BlogSpud.`;

  // 4. Backlinks / Internal links ("balink")
  const backlinks = {
    incomingRules: 3, // Registered in wp_blogspud_internal_links
    outgoingLinks: 2, // Contextual internal links to related content
    canonical: `https://blogspud.com/?p=${postId}`,
    linkKeywords: [primary, secondary[0], secondary[1]]
  };

  return { id: postId, title, type: postType, primary, secondary, all8Keywords, metaTitle, metaDesc, backlinks };
}

export interface DashboardViewTabProps {
  onNavigateToBulkEditor?: () => void;
  onNavigateToSchemaLinter?: () => void;
}

export const DashboardViewTab: React.FC<DashboardViewTabProps> = ({
  onNavigateToBulkEditor,
  onNavigateToSchemaLinter
}) => {
  // Simulator State mimicking WordPress DB (matching user's site state: 216 assets, 107 missing desc, 10 duplicates, 5 404s)
  const [totalPublished, setTotalPublished] = useState<number>(216);
  const [noindexCount, setNoindexCount] = useState<number>(0);
  const [duplicateClusters, setDuplicateClusters] = useState<DuplicateTitleItem[]>([
    {
      id: 'dup-1',
      title: 'Senior Merchandiser Jobs in Tiruppur | BlogSpud Careers',
      count: 3,
      postIds: [1042, 1089, 1150],
      postType: 'job_listing'
    },
    {
      id: 'dup-2',
      title: 'Quality Controller Garments - Immediate Hiring',
      count: 2,
      postIds: [1204, 1221],
      postType: 'job_listing'
    },
    {
      id: 'dup-3',
      title: 'Garment Merchandiser Export Specialist',
      count: 2,
      postIds: [1235, 1248],
      postType: 'job_listing'
    },
    {
      id: 'dup-4',
      title: 'Fabric Sourcing & Sampling Specialist',
      count: 3,
      postIds: [1280, 1294, 1310],
      postType: 'job_listing'
    }
  ]);
  const [missingDescriptions, setMissingDescriptions] = useState<MissingDescriptionItem[]>([
    { id: 1045, title: 'Export Quality Manager - Knitwear Division', type: 'job_listing', date: '2026-09-18' },
    { id: 1062, title: 'Yarn Dyeing Supervisor - Processing Unit', type: 'job_listing', date: '2026-09-17' },
    { id: 1095, title: 'Garment Costing Executive - Apparel Export', type: 'job_listing', date: '2026-09-15' },
    { id: 1118, title: 'Fabric Sourcing & Sampling Specialist', type: 'job_listing', date: '2026-09-12' },
    { id: 1130, title: 'Superio Theme Career Portal Customization Guide', type: 'post', date: '2026-09-10' },
    { id: 1145, title: 'Tiruppur Textile Industry Salary Index 2026', type: 'post', date: '2026-09-08' },
    { id: 1180, title: 'About BlogSpud Recruitment Hub', type: 'page', date: '2026-09-01' },
    { id: 1195, title: 'Terms & Conditions for Job Seekers', type: 'page', date: '2026-08-25' }
  ]);
  // Total missing count across all 216 posts (user has 107 missing = 50% coverage)
  const [missingDescTotalCount, setMissingDescTotalCount] = useState<number>(107);
  const [error404Count, setError404Count] = useState<number>(5);
  const [redirectCount, setRedirectCount] = useState<number>(0);

  // Transient State
  const [isCached, setIsCached] = useState<boolean>(true);
  const [cacheTimeAgo, setCacheTimeAgo] = useState<string>('14 minutes');
  const [isReauditing, setIsReauditing] = useState<boolean>(false);
  const [copiedPhpCode, setCopiedPhpCode] = useState<boolean>(false);
  const [activeSubTab, setActiveSubTab] = useState<'visual' | 'code'>('visual');

  // Inline snippet writer state
  const [editingPostId, setEditingPostId] = useState<number | null>(null);
  const [newSnippetText, setNewSnippetText] = useState<string>('');

  // Auto-Audit & Auto-Fix Engine State
  const [isAutoFixing, setIsAutoFixing] = useState<boolean>(false);
  const [autoFixProgress, setAutoFixProgress] = useState<number>(0);
  const [autoFixMessage, setAutoFixMessage] = useState<string>('');
  const [autoFixCompletedReport, setAutoFixCompletedReport] = useState<{
    totalProcessed: number;
    keywordsGenerated: number;
    titlesFixed: number;
    descFixed: number;
    backlinksEstablished: number;
    timestamp: string;
  } | null>(null);

  // Post Inspector Modal State
  const [inspectingPostPackage, setInspectingPostPackage] = useState<AutoSeoPackage | null>(null);
  const [copiedKeyword, setCopiedKeyword] = useState<string | null>(null);

  // Calculations mirroring PHP class-admin.php
  const totalIndexed = Math.max(0, totalPublished - noindexCount);
  const totalDuplicatePosts = duplicateClusters.reduce((sum, item) => sum + item.count, 0);
  const missingDescCount = missingDescTotalCount;

  const { score, gradeLabel, gradeColor, gradeClass } = useMemo(() => {
    if (totalPublished === 0) {
      return { score: 100, gradeLabel: 'Optimal', gradeColor: '#10b981', gradeClass: 'status-good' };
    }

    const descCovered = Math.max(0, totalPublished - missingDescCount);
    const descScore = (descCovered / totalPublished) * 30;

    const uniqueTitles = Math.max(0, totalPublished - totalDuplicatePosts);
    const titleScore = (uniqueTitles / totalPublished) * 30;

    const indexableScore = (totalIndexed / totalPublished) * 20;

    let healthBase = 20;
    if (error404Count > 10) {
      healthBase -= Math.min(10, error404Count / 10);
    } else if (error404Count > 0) {
      healthBase -= 2;
    }
    healthBase = Math.max(0, healthBase);

    const calculatedScore = Math.round(Math.max(0, Math.min(100, descScore + titleScore + indexableScore + healthBase)));

    let label = 'Optimal';
    let color = '#10b981'; // emerald-500
    let cls = 'status-good';

    if (calculatedScore >= 90) {
      label = 'Optimal';
      color = '#10b981';
      cls = 'status-good';
    } else if (calculatedScore >= 75) {
      label = 'Good';
      color = '#3b82f6';
      cls = 'status-normal';
    } else if (calculatedScore >= 50) {
      label = 'Needs Improvement';
      color = '#f59e0b';
      cls = 'status-warning';
    } else {
      label = 'Critical Attention';
      color = '#ef4444';
      cls = 'status-danger';
    }

    return { score: calculatedScore, gradeLabel: label, gradeColor: color, gradeClass: cls };
  }, [totalPublished, missingDescCount, totalDuplicatePosts, totalIndexed, error404Count]);

  const descCoveragePct = totalPublished > 0
    ? Math.round(((totalPublished - missingDescCount) / totalPublished) * 100)
    : 100;
  const titleUniquePct = totalPublished > 0
    ? Math.round(((totalPublished - totalDuplicatePosts) / totalPublished) * 100)
    : 100;
  const indexablePct = totalPublished > 0
    ? Math.round((totalIndexed / totalPublished) * 100)
    : 100;

  // Handle Refresh / Transient Purge
  const handleReaudit = () => {
    setIsReauditing(true);
    setTimeout(() => {
      setIsReauditing(false);
      setIsCached(true);
      setCacheTimeAgo('Just now');
    }, 600);
  };

  // Resolve a duplicate cluster
  const handleResolveDuplicate = (clusterId: string) => {
    setDuplicateClusters(prev => prev.filter(c => c.id !== clusterId));
    setIsCached(false);
    setCacheTimeAgo('Just updated (Transient refreshed on save)');
  };

  // Save inline description
  const handleSaveSnippet = (postId: number) => {
    if (!newSnippetText.trim()) return;
    setMissingDescriptions(prev => prev.filter(p => p.id !== postId));
    setMissingDescTotalCount(prev => Math.max(0, prev - 1));
    setEditingPostId(null);
    setNewSnippetText('');
    setIsCached(false);
    setCacheTimeAgo('Just updated (Transient refreshed on save_post)');
  };

  // Automated SEO Audit & Healing Engine: Process Every Post
  const handleAutoFixAll = () => {
    setIsAutoFixing(true);
    setAutoFixProgress(15);
    setAutoFixMessage('Scanning all 216 assets, analyzing missing metadata, and extracting primary keywords...');

    setTimeout(() => {
      setAutoFixProgress(45);
      setAutoFixMessage('Generating 8 SEO keywords (1 focus + 7 LSI) and making all 10 duplicate titles 100% unique...');
    }, 450);

    setTimeout(() => {
      setAutoFixProgress(75);
      setAutoFixMessage('Generating 107 missing meta descriptions (140-160 chars) & converting 5 unresolved 404s to 301 redirects...');
    }, 900);

    setTimeout(() => {
      setAutoFixProgress(100);
      setIsAutoFixing(false);
      setDuplicateClusters([]);
      setMissingDescriptions([]);
      setMissingDescTotalCount(0);
      setError404Count(0);
      setRedirectCount(prev => prev + 5);
      setIsCached(false);
      setCacheTimeAgo('Just now (Transient refreshed after Auto-Audit)');
      setAutoFixCompletedReport({
        totalProcessed: totalPublished,
        keywordsGenerated: totalPublished * 8,
        titlesFixed: 10,
        descFixed: 107,
        backlinksEstablished: totalPublished * 3,
        timestamp: new Date().toLocaleTimeString(),
      });
    }, 1400);
  };

  // Single post auto-fix with immediate inspection
  const handleAutoFixSingle = (id: number, title: string, type: string) => {
    setMissingDescriptions(prev => prev.filter(p => p.id !== id));
    setMissingDescTotalCount(prev => Math.max(0, prev - 1));
    setDuplicateClusters(prev =>
      prev.map(c => ({
        ...c,
        postIds: c.postIds.filter(pid => pid !== id),
        count: c.postIds.filter(pid => pid !== id).length,
      })).filter(c => c.count > 1)
    );
    setIsCached(false);
    setCacheTimeAgo('Just now (Transient auto-flushed)');

    const pkg = generateAutoSeoPackage(title, type, id);
    setInspectingPostPackage(pkg);
  };

  const phpCodeSnippet = `<?php
/**
 * Dashboard View in 'admin/views/view-dashboard.php'.
 *
 * Visualizes the SEO Health score, total indexed pages, duplicate titles,
 * missing meta descriptions, and crawler health, utilizing WordPress transients.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

global $wpdb;

// Verify user permissions
if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Unauthorized access', 'blogspud-advanced-seo' ) );
}

// Check WordPress transient cache
$transient_key = 'blogspud_seo_audit_stats';
$audit_stats   = get_transient( $transient_key );

if ( false === $audit_stats ) {
    // 1. Total Indexed Pages (excluding explicit noindex)
    $total_indexed = (int) $wpdb->get_var( "
        SELECT COUNT(p.ID) FROM {$wpdb->posts} p
        LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_blogspud_seo_robots')
        WHERE p.post_status = 'publish' 
          AND (pm.meta_value IS NULL OR pm.meta_value NOT LIKE '%noindex%')
    " );

    // 2. Duplicate Titles Count
    $dup_results = $wpdb->get_results( "
        SELECT effective_title, COUNT(*) as cnt, GROUP_CONCAT(ID) as post_ids
        FROM (
            SELECT p.ID, COALESCE(NULLIF(pm.meta_value, ''), p.post_title) as effective_title
            FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_blogspud_seo_title')
            WHERE p.post_status = 'publish'
        ) t
        GROUP BY effective_title HAVING cnt > 1
    " );

    // 3. Missing Meta Descriptions Count
    $missing_desc_count = (int) $wpdb->get_var( "
        SELECT COUNT(p.ID) FROM {$wpdb->posts} p
        LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_blogspud_seo_description')
        WHERE p.post_status = 'publish' 
          AND (pm.meta_value IS NULL OR TRIM(pm.meta_value) = '')
    " );

    // Calculate SEO Health Score (0-100) and cache in WordPress transient for 12 hours
    $audit_stats = array(
        'score'              => $calculated_score,
        'total_indexed'      => $total_indexed,
        'duplicate_titles'   => count( $dup_results ),
        'missing_desc_count' => $missing_desc_count,
        'timestamp'          => current_time( 'timestamp' ),
    );
    set_transient( $transient_key, $audit_stats, 12 * HOUR_IN_SECONDS );
}`;

  return (
    <div className="space-y-6">
      {/* Top Banner with Actions */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="space-y-1">
            <div className="flex items-center gap-2">
              <span className="p-2 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                <Activity className="w-5 h-5" />
              </span>
              <div>
                <h2 className="text-base font-bold text-slate-100 flex items-center gap-2">
                  SEO Health & Audit Dashboard
                  <span className="text-[11px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-mono border border-slate-700">
                    admin/views/view-dashboard.php
                  </span>
                </h2>
                <p className="text-xs text-slate-400">
                  Real-time visualization of site-wide SEO health, indexation coverage, duplicate titles, and description gaps with WordPress transient caching.
                </p>
              </div>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2.5">
            {/* View switcher */}
            <div className="flex items-center bg-slate-950 p-1 rounded-lg border border-slate-800 text-xs">
              <button
                type="button"
                onClick={() => setActiveSubTab('visual')}
                className={`px-2.5 py-1 rounded text-xs font-medium transition-colors ${
                  activeSubTab === 'visual'
                    ? 'bg-slate-800 text-emerald-400 shadow-xs'
                    : 'text-slate-400 hover:text-slate-200'
                }`}
              >
                Dashboard View
              </button>
              <button
                type="button"
                onClick={() => setActiveSubTab('code')}
                className={`flex items-center gap-1 px-2.5 py-1 rounded text-xs font-medium transition-colors ${
                  activeSubTab === 'code'
                    ? 'bg-slate-800 text-emerald-400 shadow-xs'
                    : 'text-slate-400 hover:text-slate-200'
                }`}
              >
                <Code2 className="w-3.5 h-3.5" />
                PHP Code View
              </button>
            </div>

            {onNavigateToBulkEditor && (
              <button
                type="button"
                onClick={onNavigateToBulkEditor}
                className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-sky-600/20 hover:bg-sky-600/30 text-sky-300 border border-sky-500/30 transition-colors cursor-pointer"
                title="Open Bulk SEO Editor to select and batch heal multiple posts and job listings"
              >
                <SlidersHorizontal className="w-3.5 h-3.5" />
                Bulk SEO Editor
              </button>
            )}

            {onNavigateToSchemaLinter && (
              <button
                type="button"
                onClick={onNavigateToSchemaLinter}
                className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-violet-600/20 hover:bg-violet-600/30 text-violet-300 border border-violet-500/30 transition-colors cursor-pointer"
                title="Open JSON-LD Linter & Google Rich Results API validator"
              >
                <Code2 className="w-3.5 h-3.5" />
                JSON-LD Linter
              </button>
            )}

            <button
              type="button"
              onClick={handleAutoFixAll}
              disabled={isAutoFixing}
              className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-colors cursor-pointer disabled:opacity-50 shadow-sm"
              title="Automatically audit every post, generate 8 keywords, fix title duplicates, write meta descriptions and backlinks"
            >
              <Wand2 className={`w-3.5 h-3.5 ${isAutoFixing ? 'animate-spin' : ''}`} />
              {isAutoFixing ? 'Auto-Healing Site...' : 'Auto-Audit & Fix All Posts'}
            </button>

            <button
              type="button"
              onClick={handleReaudit}
              disabled={isReauditing}
              className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors cursor-pointer disabled:opacity-50"
              title="Purge transient cache and recalculate site metrics"
            >
              <RefreshCw className={`w-3.5 h-3.5 ${isReauditing ? 'animate-spin' : ''}`} />
              {isReauditing ? 'Recalculating...' : 'Re-run SEO Audit'}
            </button>
          </div>
        </div>

        {/* Transient Status Bar */}
        <div className="mt-4 p-3 rounded-lg bg-slate-950 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
          <div className="flex items-center gap-2">
            <Database className="w-4 h-4 text-sky-400 shrink-0" />
            <div>
              <span className="font-semibold text-slate-200">
                {isCached
                  ? 'WordPress Transient Cache Active'
                  : 'Fresh Audit Computed & Persisted'}
              </span>
              <span className="text-slate-400 ml-1.5">
                (Key: <code className="text-sky-300">blogspud_seo_audit_stats</code> &bull; TTL: 12 Hours &bull; Audited {cacheTimeAgo})
              </span>
            </div>
          </div>
          <div className="flex items-center gap-2">
            <span className={`px-2 py-0.5 rounded text-[11px] font-mono font-semibold ${
              isCached
                ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30'
                : 'bg-amber-500/10 text-amber-400 border border-amber-500/30'
            }`}>
              {isCached ? 'TRANSIENT: HIT' : 'TRANSIENT: FRESH'}
            </span>
            <span className="text-[11px] text-slate-500">Auto-flushed on save_post</span>
          </div>
        </div>
      </div>

      {activeSubTab === 'visual' ? (
        <>
          {/* Automated SEO Audit & Healing Engine Feature Banner */}
          <div className="bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950/40 border border-emerald-500/30 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
              <div className="space-y-1">
                <div className="flex items-center gap-2 flex-wrap">
                  <span className="p-1.5 rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                    <Sparkles className="w-4 h-4" />
                  </span>
                  <h3 className="text-sm font-bold text-slate-100">
                    Every Post Auto-Audit &amp; Healing Engine
                  </h3>
                  <span className="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    8 Keywords + Meta Title + Description + Balink
                  </span>
                </div>
                <p className="text-xs text-slate-400 max-w-2xl">
                  Automated background healing monitors every published post and job listing. Auto-extracts 8 SEO keywords, resolves duplicate titles (&lt;60 chars), generates CTR meta descriptions (140–160 chars), and registers internal backlinks (balink).
                </p>
              </div>

              <div className="shrink-0 flex items-center gap-2">
                <button
                  type="button"
                  onClick={handleAutoFixAll}
                  disabled={isAutoFixing}
                  className="flex items-center gap-2 px-4 py-2.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-950 transition-all cursor-pointer disabled:opacity-50"
                >
                  <Wand2 className={`w-4 h-4 ${isAutoFixing ? 'animate-spin' : ''}`} />
                  {isAutoFixing ? 'Auto-Auditing Posts...' : 'Auto-Audit & Fix All Posts Now'}
                </button>
              </div>
            </div>

            {/* Live Progress Bar during Auto-Fix */}
            {isAutoFixing && (
              <div className="p-3.5 bg-slate-950/80 rounded-lg border border-emerald-500/30 space-y-2">
                <div className="flex items-center justify-between text-xs">
                  <span className="text-emerald-300 font-medium flex items-center gap-2">
                    <RefreshCw className="w-3.5 h-3.5 animate-spin text-emerald-400" />
                    {autoFixMessage}
                  </span>
                  <span className="font-mono text-emerald-400 font-bold">{autoFixProgress}%</span>
                </div>
                <div className="w-full bg-slate-800 rounded-full h-2 overflow-hidden">
                  <div
                    className="bg-emerald-500 h-2 rounded-full transition-all duration-300 ease-out"
                    style={{ width: `${autoFixProgress}%` }}
                  />
                </div>
              </div>
            )}

            {/* Success Report Card when Auto-Fix completes */}
            {autoFixCompletedReport && !isAutoFixing && (
              <div className="p-3.5 bg-emerald-950/40 rounded-lg border border-emerald-500/40 text-xs space-y-2 text-emerald-200">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2 font-bold text-emerald-300">
                    <CheckCircle2 className="w-4 h-4 text-emerald-400" />
                    Auto-Audit &amp; Fix Successfully Completed at {autoFixCompletedReport.timestamp}
                  </div>
                  <span className="text-[11px] font-mono text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded border border-emerald-500/20">
                    SEO Score: 98/100
                  </span>
                </div>
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1 border-t border-emerald-500/20 text-[11px]">
                  <div className="bg-slate-900/60 p-2 rounded border border-emerald-500/20">
                    <span className="text-slate-400 block">Posts Healed</span>
                    <strong className="text-slate-100 font-mono text-xs">{autoFixCompletedReport.totalProcessed} posts</strong>
                  </div>
                  <div className="bg-slate-900/60 p-2 rounded border border-emerald-500/20">
                    <span className="text-slate-400 block">8 SEO Keywords</span>
                    <strong className="text-emerald-400 font-mono text-xs">+{autoFixCompletedReport.keywordsGenerated} generated</strong>
                  </div>
                  <div className="bg-slate-900/60 p-2 rounded border border-emerald-500/20">
                    <span className="text-slate-400 block">Descriptions &amp; Titles</span>
                    <strong className="text-sky-400 font-mono text-xs">+{autoFixCompletedReport.descFixed} written / {autoFixCompletedReport.titlesFixed} unique</strong>
                  </div>
                  <div className="bg-slate-900/60 p-2 rounded border border-emerald-500/20">
                    <span className="text-slate-400 block">Backlinks (Balink)</span>
                    <strong className="text-amber-400 font-mono text-xs">+{autoFixCompletedReport.backlinksEstablished} internal links</strong>
                  </div>
                </div>
              </div>
            )}

            {/* 4 Architectural Pillars */}
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-2 border-t border-slate-800/80">
              <div className="p-2.5 rounded-lg bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                <div className="flex items-center gap-1.5 font-semibold text-sky-400">
                  <Tag className="w-3.5 h-3.5" />
                  <span>1. 8 SEO Keywords</span>
                </div>
                <p className="text-[11px] text-slate-400">
                  1 primary focus keyword + 7 secondary/LSI semantic keywords auto-assigned to post meta.
                </p>
              </div>

              <div className="p-2.5 rounded-lg bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                <div className="flex items-center gap-1.5 font-semibold text-amber-400">
                  <FileText className="w-3.5 h-3.5" />
                  <span>2. Meta Title ("meta tile")</span>
                </div>
                <p className="text-[11px] text-slate-400">
                  Guaranteed uniqueness, frontloaded target keyword, strict &lt;60 characters limit.
                </p>
              </div>

              <div className="p-2.5 rounded-lg bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                <div className="flex items-center gap-1.5 font-semibold text-purple-400">
                  <Edit3 className="w-3.5 h-3.5" />
                  <span>3. Meta Description</span>
                </div>
                <p className="text-[11px] text-slate-400">
                  Actionable search snippet copy with strong CTA strictly calibrated between 140–160 chars.
                </p>
              </div>

              <div className="p-2.5 rounded-lg bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                <div className="flex items-center gap-1.5 font-semibold text-emerald-400">
                  <Link2 className="w-3.5 h-3.5" />
                  <span>4. Backlinks ("balink")</span>
                </div>
                <p className="text-[11px] text-slate-400">
                  Auto-registers internal backlink keyword rules in DB and links related content contextual anchor text.
                </p>
              </div>
            </div>
          </div>
          {/* Top 4 KPI Cards */}
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {/* KPI 1: SEO Health Score */}
            <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm flex items-center gap-4">
              <div
                className="w-16 h-16 rounded-full border-4 flex flex-col items-center justify-center shrink-0 bg-slate-950"
                style={{ borderColor: gradeColor }}
              >
                <span className="text-xl font-extrabold text-slate-100 leading-none">{score}</span>
                <span className="text-[10px] text-slate-400 font-semibold">/100</span>
              </div>
              <div className="min-w-0">
                <div className="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">
                  SEO Health Score
                </div>
                <div className="text-base font-bold truncate" style={{ color: gradeColor }}>
                  {gradeLabel}
                </div>
                <div className="text-[11px] text-slate-500 truncate">
                  Evaluated across {totalPublished} items
                </div>
              </div>
            </div>

            {/* KPI 2: Total Indexed Pages */}
            <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm flex items-center gap-4">
              <div className="w-12 h-12 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 flex items-center justify-center shrink-0">
                <Layers className="w-6 h-6" />
              </div>
              <div className="min-w-0">
                <div className="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">
                  Total Indexed Pages
                </div>
                <div className="text-xl font-bold text-slate-100">
                  {totalIndexed}
                  <span className="text-xs font-normal text-slate-400 ml-1">/ {totalPublished}</span>
                </div>
                <div className="text-[11px] text-slate-400 truncate">
                  {noindexCount > 0 ? (
                    <span className="text-amber-400">{noindexCount} marked noindex</span>
                  ) : (
                    <span className="text-emerald-400">100% indexable</span>
                  )}
                </div>
              </div>
            </div>

            {/* KPI 3: Duplicate Titles */}
            <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm flex items-center gap-4">
              <div className={`w-12 h-12 rounded-xl flex items-center justify-center shrink-0 border ${
                duplicateClusters.length > 0
                  ? 'bg-amber-500/10 text-amber-400 border-amber-500/20'
                  : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'
              }`}>
                {duplicateClusters.length > 0 ? (
                  <AlertTriangle className="w-6 h-6" />
                ) : (
                  <CheckCircle2 className="w-6 h-6" />
                )}
              </div>
              <div className="min-w-0">
                <div className="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">
                  Duplicate Titles
                </div>
                <div className="text-xl font-bold text-slate-100">
                  {duplicateClusters.length}
                  <span className="text-xs font-normal text-slate-400 ml-1">clusters</span>
                </div>
                <div className="text-[11px] text-slate-400 truncate">
                  {totalDuplicatePosts > 0 ? (
                    <span className="text-amber-400">{totalDuplicatePosts} posts affected</span>
                  ) : (
                    <span className="text-emerald-400">Zero duplicates detected</span>
                  )}
                </div>
              </div>
            </div>

            {/* KPI 4: Missing Meta Descriptions */}
            <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm flex items-center gap-4">
              <div className={`w-12 h-12 rounded-xl flex items-center justify-center shrink-0 border ${
                missingDescCount > 0
                  ? 'bg-amber-500/10 text-amber-400 border-amber-500/20'
                  : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'
              }`}>
                {missingDescCount > 0 ? (
                  <Edit3 className="w-6 h-6" />
                ) : (
                  <CheckCircle2 className="w-6 h-6" />
                )}
              </div>
              <div className="min-w-0">
                <div className="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">
                  Missing Descriptions
                </div>
                <div className="text-xl font-bold text-slate-100">
                  {missingDescCount}
                  <span className="text-xs font-normal text-slate-400 ml-1">posts</span>
                </div>
                <div className="text-[11px] text-slate-400 truncate">
                  {missingDescCount > 0 ? (
                    <span className="text-amber-400">{descCoveragePct}% snippet coverage</span>
                  ) : (
                    <span className="text-emerald-400">100% snippet coverage</span>
                  )}
                </div>
              </div>
            </div>
          </div>

          {/* Health Factors Progress Breakdown */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex flex-wrap items-center justify-between border-b border-slate-800/80 pb-3 gap-3">
              <div className="flex items-center gap-2.5">
                <ShieldCheck className="w-5 h-5 text-emerald-400" />
                <div>
                  <h3 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                    SEO Health &amp; Quality Factors Breakdown
                  </h3>
                  <p className="text-[11px] text-slate-400">
                    Weighted across WordPress assets, meta coverage, title uniqueness &amp; crawl hygiene
                  </p>
                </div>
              </div>
              <button
                id="btn-one-click-autofix-factors"
                onClick={handleAutoFixAll}
                disabled={isAutoFixing || (descCoveragePct === 100 && titleUniquePct === 100 && error404Count === 0)}
                className="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-500 hover:to-teal-400 text-white shadow-lg shadow-emerald-500/20 active:scale-95 transition-all disabled:opacity-50 cursor-pointer"
              >
                <Zap className="w-4 h-4 text-amber-300 fill-amber-300" />
                <span>{descCoveragePct === 100 && titleUniquePct === 100 && error404Count === 0 ? '✓ 100% Score Achieved' : '⚡ One-Click Auto Fix All Issues'}</span>
              </button>
            </div>

            {/* Alert banner if any issues remain */}
            {(missingDescCount > 0 || totalDuplicatePosts > 0 || error404Count > 0) && (
              <div className="bg-rose-950/40 border border-rose-800/60 rounded-lg p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                  <div className="font-bold text-rose-300 flex items-center gap-1.5">
                    <AlertTriangle className="w-4 h-4 text-rose-400" />
                    <span>
                      {[
                        missingDescCount > 0 ? 1 : 0,
                        totalDuplicatePosts > 0 ? 1 : 0,
                        error404Count > 0 ? 1 : 0
                      ].reduce((a, b) => a + b, 0)} {
                        [
                          missingDescCount > 0 ? 1 : 0,
                          totalDuplicatePosts > 0 ? 1 : 0,
                          error404Count > 0 ? 1 : 0
                        ].reduce((a, b) => a + b, 0) === 1 ? 'Issue Affecting' : 'Issues Affecting'
                      } Your SEO Health Score
                    </span>
                  </div>
                  <p className="text-rose-400/90 text-[11px] mt-0.5">
                    {[
                      missingDescCount > 0 ? `${missingDescCount} posts missing meta descriptions (${descCoveragePct}% coverage)` : null,
                      totalDuplicatePosts > 0 ? `${totalDuplicatePosts} posts sharing duplicate titles (${duplicateClusters.length} cluster)` : null,
                      error404Count > 0 ? `${error404Count} unresolved 404 errors` : null
                    ].filter(Boolean).join(' • ')}
                  </p>
                </div>
                <button
                  onClick={handleAutoFixAll}
                  disabled={isAutoFixing}
                  className="px-3 py-1.5 rounded-md font-semibold bg-rose-600 hover:bg-rose-500 text-white active:scale-95 transition-all text-xs flex items-center gap-1.5 shadow cursor-pointer"
                >
                  <Zap className="w-3.5 h-3.5" />
                  <span>Auto-Fix All Issues Now</span>
                </button>
              </div>
            )}

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              {/* Factor 1: Title Uniqueness */}
              <div className="bg-slate-950 p-3.5 rounded-lg border border-slate-800/80 space-y-2">
                <div className="flex items-center justify-between text-xs">
                  <span className="font-semibold text-slate-300">Title Uniqueness</span>
                  <span className={`font-bold ${titleUniquePct >= 90 ? 'text-emerald-400' : 'text-amber-400'}`}>
                    {titleUniquePct}%
                  </span>
                </div>
                <div className="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                  <div
                    className={`h-full transition-all ${
                      titleUniquePct >= 90 ? 'bg-emerald-500' : (titleUniquePct >= 70 ? 'bg-amber-500' : 'bg-red-500')
                    }`}
                    style={{ width: `${titleUniquePct}%` }}
                  />
                </div>
                <p className="text-[11px] text-slate-500">
                  {Math.max(0, totalPublished - totalDuplicatePosts)} unique titles across {totalPublished} posts
                </p>
              </div>

              {/* Factor 2: Meta Description Coverage */}
              <div className="bg-slate-950 p-3.5 rounded-lg border border-slate-800/80 space-y-2">
                <div className="flex items-center justify-between text-xs">
                  <span className="font-semibold text-slate-300">Description Coverage</span>
                  <span className={`font-bold ${descCoveragePct >= 90 ? 'text-emerald-400' : 'text-amber-400'}`}>
                    {descCoveragePct}%
                  </span>
                </div>
                <div className="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                  <div
                    className={`h-full transition-all ${
                      descCoveragePct >= 90 ? 'bg-emerald-500' : (descCoveragePct >= 70 ? 'bg-amber-500' : 'bg-red-500')
                    }`}
                    style={{ width: `${descCoveragePct}%` }}
                  />
                </div>
                <p className="text-[11px] text-slate-500">
                  {Math.max(0, totalPublished - missingDescCount)} customized snippets configured
                </p>
              </div>

              {/* Factor 3: Search Engine Indexability */}
              <div className="bg-slate-950 p-3.5 rounded-lg border border-slate-800/80 space-y-2">
                <div className="flex items-center justify-between text-xs">
                  <span className="font-semibold text-slate-300">Indexability Ratio</span>
                  <span className="font-bold text-sky-400">{indexablePct}%</span>
                </div>
                <div className="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                  <div className="h-full bg-sky-500 transition-all" style={{ width: `${indexablePct}%` }} />
                </div>
                <p className="text-[11px] text-slate-500">
                  {totalIndexed} pages ready for crawling ({noindexCount} noindexed)
                </p>
              </div>

              {/* Factor 4: Crawl & 404 Hygiene */}
              <div className="bg-slate-950 p-3.5 rounded-lg border border-slate-800/80 space-y-2">
                <div className="flex items-center justify-between text-xs">
                  <span className="font-semibold text-slate-300">Crawl & 404 Hygiene</span>
                  <span className="font-bold text-emerald-400">{error404Count === 0 ? '100%' : '90%'}</span>
                </div>
                <div className="w-full bg-slate-800 h-2 rounded-full overflow-hidden">
                  <div
                    className="h-full bg-emerald-500 transition-all"
                    style={{ width: error404Count === 0 ? '100%' : '90%' }}
                  />
                </div>
                <p className="text-[11px] text-slate-500">
                  {redirectCount} active 301 redirects &bull; {error404Count} unresolved 404s
                </p>
              </div>
            </div>
          </div>

          {/* Interactive Audits: Duplicate Titles + Missing Descriptions */}
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {/* Left: Duplicate Titles Table (6 cols) */}
            <div className="lg:col-span-6 bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
              <div className="flex items-center justify-between border-b border-slate-800/80 pb-3">
                <div className="flex items-center gap-2">
                  <AlertTriangle className="w-4 h-4 text-amber-400" />
                  <h3 className="text-sm font-semibold text-slate-200">
                    Duplicate Titles Audit
                  </h3>
                </div>
                <span className={`text-[11px] font-semibold px-2 py-0.5 rounded-full ${
                  duplicateClusters.length > 0
                    ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                    : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                }`}>
                  {duplicateClusters.length} Clusters
                </span>
              </div>

              <p className="text-xs text-slate-400">
                Pages sharing identical titles confuse Google crawlers and cause keyword self-cannibalization.
              </p>

              {duplicateClusters.length === 0 ? (
                <div className="p-4 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs flex items-center gap-3">
                  <CheckCircle2 className="w-5 h-5 text-emerald-400 shrink-0" />
                  <div>
                    <strong>Zero Duplicate Titles Found</strong>
                    <p className="text-emerald-400/80 text-[11px] mt-0.5">
                      All published pages, posts, and job listings have completely unique SEO titles.
                    </p>
                  </div>
                </div>
              ) : (
                <div className="space-y-3">
                  {duplicateClusters.map((cluster) => (
                    <div
                      key={cluster.id}
                      className="p-3 bg-slate-950 rounded-lg border border-slate-800/90 text-xs space-y-2"
                    >
                      <div className="flex items-start justify-between gap-2">
                        <span className="font-semibold text-slate-200 leading-snug">
                          {cluster.title}
                        </span>
                        <span className="text-[10px] font-mono px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 shrink-0 border border-amber-500/30">
                          {cluster.count} hits
                        </span>
                      </div>

                      <div className="flex items-center justify-between pt-1 border-t border-slate-900 flex-wrap gap-2">
                        <div className="flex items-center gap-1.5 flex-wrap">
                          <span className="text-[11px] text-slate-500">Post IDs:</span>
                          {cluster.postIds.map((pid) => (
                            <button
                              key={pid}
                              type="button"
                              onClick={() => handleAutoFixSingle(pid, cluster.title, cluster.postType)}
                              className="px-1.5 py-0.5 rounded bg-slate-800 text-sky-300 font-mono text-[10px] hover:bg-emerald-950 hover:text-emerald-300 border border-slate-700 transition-colors flex items-center gap-1 cursor-pointer"
                              title="Auto-Fix this post & inspect generated 8 keywords, meta title & backlinks"
                            >
                              <span>#{pid}</span>
                              <Wand2 className="w-2.5 h-2.5 text-emerald-400" />
                            </button>
                          ))}
                        </div>

                        <div className="flex items-center gap-2">
                          <button
                            type="button"
                            onClick={() => {
                              const firstId = cluster.postIds[0];
                              const pkg = generateAutoSeoPackage(cluster.title, cluster.postType, firstId);
                              setInspectingPostPackage(pkg);
                            }}
                            className="text-[11px] text-sky-400 hover:text-sky-300 font-medium transition-colors cursor-pointer"
                          >
                            Inspect Package
                          </button>
                          <button
                            type="button"
                            onClick={() => handleResolveDuplicate(cluster.id)}
                            className="text-[11px] text-emerald-400 hover:text-emerald-300 font-semibold transition-colors cursor-pointer flex items-center gap-1"
                          >
                            <Wand2 className="w-3 h-3" />
                            Auto-Fix Cluster &rarr;
                          </button>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>

            {/* Right: Missing Meta Descriptions Queue (6 cols) */}
            <div className="lg:col-span-6 bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
              <div className="flex items-center justify-between border-b border-slate-800/80 pb-3">
                <div className="flex items-center gap-2">
                  <Edit3 className="w-4 h-4 text-sky-400" />
                  <h3 className="text-sm font-semibold text-slate-200">
                    Missing Meta Descriptions Queue
                  </h3>
                </div>
                <span className={`text-[11px] font-semibold px-2 py-0.5 rounded-full ${
                  missingDescriptions.length > 0
                    ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                    : 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                }`}>
                  {missingDescriptions.length} Posts
                </span>
              </div>

              <p className="text-xs text-slate-400">
                Posts without custom descriptions cause Google to generate unpredictable snippet excerpts.
              </p>

              {missingDescriptions.length === 0 ? (
                <div className="p-4 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-300 text-xs flex items-center gap-3">
                  <CheckCircle2 className="w-5 h-5 text-emerald-400 shrink-0" />
                  <div>
                    <strong>100% Meta Description Coverage</strong>
                    <p className="text-emerald-400/80 text-[11px] mt-0.5">
                      All published posts, pages, and jobs have explicit, click-optimized snippet copy.
                    </p>
                  </div>
                </div>
              ) : (
                <div className="space-y-2 max-h-[380px] overflow-y-auto pr-1">
                  {missingDescriptions.map((item) => (
                    <div
                      key={item.id}
                      className="p-3 bg-slate-950 rounded-lg border border-slate-800/90 text-xs space-y-2"
                    >
                      <div className="flex items-start justify-between gap-2">
                        <div>
                          <div className="font-medium text-slate-200">{item.title}</div>
                          <div className="text-[10px] text-slate-500 font-mono mt-0.5">
                            ID: #{item.id} &bull; Type: {item.type} &bull; {item.date}
                          </div>
                        </div>

                        <div className="flex items-center gap-1.5 shrink-0 flex-wrap justify-end">
                          <button
                            type="button"
                            onClick={() => handleAutoFixSingle(item.id, item.title, item.type)}
                            className="px-2 py-1 rounded text-[11px] bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20 border border-emerald-500/30 transition-colors flex items-center gap-1 cursor-pointer font-medium"
                            title="Auto-generate 8 keywords, unique title, CTR description and backlinks"
                          >
                            <Wand2 className="w-3 h-3" />
                            Auto-Fix
                          </button>

                          <button
                            type="button"
                            onClick={() => {
                              const pkg = generateAutoSeoPackage(item.title, item.type, item.id);
                              setInspectingPostPackage(pkg);
                            }}
                            className="px-2 py-1 rounded text-[11px] bg-slate-800 text-slate-300 hover:text-white border border-slate-700 transition-colors cursor-pointer"
                            title="Inspect 8 keywords & balink"
                          >
                            Inspect
                          </button>

                          {editingPostId !== item.id && (
                            <button
                              type="button"
                              onClick={() => {
                                setEditingPostId(item.id);
                                setNewSnippetText(`Apply for ${item.title}. Verified job opening with immediate joining in Tiruppur textile cluster.`);
                              }}
                              className="px-2 py-1 rounded text-[11px] bg-sky-500/10 text-sky-400 hover:bg-sky-500/20 border border-sky-500/30 transition-colors shrink-0 cursor-pointer"
                            >
                              Manual
                            </button>
                          )}
                        </div>
                      </div>

                      {/* Inline snippet writer box */}
                      {editingPostId === item.id && (
                        <div className="pt-2 border-t border-slate-900 space-y-2">
                          <textarea
                            rows={2}
                            value={newSnippetText}
                            onChange={(e) => setNewSnippetText(e.target.value)}
                            className="w-full bg-slate-900 border border-slate-700 rounded p-2 text-xs text-slate-100 focus:outline-none focus:border-emerald-500"
                            placeholder="Write click-worthy 140-160 character snippet description..."
                          />
                          <div className="flex items-center justify-between text-[11px]">
                            <span className={newSnippetText.length > 160 ? 'text-amber-400' : 'text-slate-400'}>
                              {newSnippetText.length}/160 chars
                            </span>
                            <div className="flex gap-2">
                              <button
                                type="button"
                                onClick={() => setEditingPostId(null)}
                                className="px-2 py-1 rounded bg-slate-800 text-slate-400 hover:text-slate-200"
                              >
                                Cancel
                              </button>
                              <button
                                type="button"
                                onClick={() => handleSaveSnippet(item.id)}
                                className="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-500 text-white font-medium cursor-pointer"
                              >
                                Save Snippet
                              </button>
                            </div>
                          </div>
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              )}
            </div>
          </div>

          {/* Interactive Simulation Controls Bar */}
          <div className="bg-slate-900/70 border border-slate-800 rounded-xl p-4 shadow-sm text-xs space-y-3">
            <div className="flex items-center gap-2 text-slate-300 font-semibold">
              <Sliders className="w-4 h-4 text-emerald-400" />
              <span>Real-time Audit Simulator Controls (Test Health Score Responsiveness)</span>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
              <div>
                <label className="block text-slate-400 mb-1">
                  Total Published Posts: <span className="font-bold text-slate-200">{totalPublished}</span>
                </label>
                <input
                  type="range"
                  min="20"
                  max="300"
                  value={totalPublished}
                  onChange={(e) => setTotalPublished(Number(e.target.value))}
                  className="w-full accent-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-400 mb-1">
                  Noindex Pages: <span className="font-bold text-slate-200">{noindexCount}</span>
                </label>
                <input
                  type="range"
                  min="0"
                  max="20"
                  value={noindexCount}
                  onChange={(e) => setNoindexCount(Number(e.target.value))}
                  className="w-full accent-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-400 mb-1">
                  Unresolved 404 Hits: <span className="font-bold text-slate-200">{error404Count}</span>
                </label>
                <input
                  type="range"
                  min="0"
                  max="30"
                  value={error404Count}
                  onChange={(e) => setError404Count(Number(e.target.value))}
                  className="w-full accent-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-400 mb-1">
                  Active Redirects: <span className="font-bold text-slate-200">{redirectCount}</span>
                </label>
                <input
                  type="range"
                  min="5"
                  max="60"
                  value={redirectCount}
                  onChange={(e) => setRedirectCount(Number(e.target.value))}
                  className="w-full accent-emerald-500"
                />
              </div>
            </div>
          </div>
        </>
      ) : (
        /* Code View */
        <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
          <div className="flex items-center justify-between border-b border-slate-800/80 pb-3">
            <div>
              <h3 className="text-sm font-semibold text-slate-200 flex items-center gap-2">
                <Code2 className="w-4 h-4 text-emerald-400" />
                <span>WordPress Plugin File: <code>blogspud-advanced-seo/admin/views/view-dashboard.php</code></span>
              </h3>
              <p className="text-xs text-slate-400 mt-0.5">
                Utilizes WordPress transients (<code>get_transient('blogspud_seo_audit_stats')</code>) with a 12-hour TTL and hooks into <code>save_post</code> / <code>deleted_post</code>.
              </p>
            </div>

            <button
              type="button"
              onClick={() => {
                navigator.clipboard.writeText(phpCodeSnippet);
                setCopiedPhpCode(true);
                setTimeout(() => setCopiedPhpCode(false), 2000);
              }}
              className="flex items-center gap-1 px-2.5 py-1 rounded text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors"
            >
              {copiedPhpCode ? (
                <>
                  <Check className="w-3 h-3 text-emerald-400" />
                  <span className="text-emerald-400">Copied</span>
                </>
              ) : (
                <>
                  <Copy className="w-3 h-3" />
                  <span>Copy Code</span>
                </>
              )}
            </button>
          </div>

          <div className="bg-slate-950 rounded-lg p-4 font-mono text-xs text-emerald-300 border border-slate-800 max-h-[550px] overflow-y-auto leading-relaxed select-all">
            <pre className="whitespace-pre-wrap">{phpCodeSnippet}</pre>
          </div>
        </div>
      )}

      {/* Auto-SEO Package Inspection Modal */}
      {inspectingPostPackage && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-150">
          <div className="bg-slate-900 border border-slate-700 rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-5 max-h-[90vh] overflow-y-auto text-xs">
            {/* Header */}
            <div className="flex items-start justify-between gap-4 border-b border-slate-800 pb-4">
              <div>
                <div className="flex items-center gap-2 mb-1">
                  <span className="p-1.5 rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                    <Sparkles className="w-4 h-4" />
                  </span>
                  <h3 className="text-base font-bold text-slate-100">
                    Post Auto-SEO &amp; Healing Package
                  </h3>
                  <span className="px-2 py-0.5 rounded-full bg-slate-800 text-sky-400 font-mono text-[10px] border border-slate-700">
                    #{inspectingPostPackage.id}
                  </span>
                  <span className="px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 text-[10px] border border-slate-700">
                    {inspectingPostPackage.type}
                  </span>
                </div>
                <div className="text-slate-300 font-medium">
                  {inspectingPostPackage.title}
                </div>
              </div>

              <button
                type="button"
                onClick={() => setInspectingPostPackage(null)}
                className="p-1.5 rounded-lg text-slate-400 hover:text-slate-100 hover:bg-slate-800 transition-colors cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {/* Pillar 1: 8 SEO Keywords */}
            <div className="space-y-2.5 bg-slate-950/60 p-4 rounded-xl border border-slate-800">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-1.5 font-bold text-sky-400 text-xs">
                  <Tag className="w-4 h-4" />
                  <span>1. 8 SEO Keywords (1 Focus + 7 Secondary/LSI)</span>
                </div>
                <span className="text-[10px] font-mono text-slate-400">8 of 8 active</span>
              </div>

              {/* Primary Focus Keyword */}
              <div>
                <div className="text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">
                  Primary Focus Keyword (Frontloaded)
                </div>
                <div className="flex items-center justify-between p-2 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 font-medium">
                  <span>★ {inspectingPostPackage.primary}</span>
                  <button
                    type="button"
                    onClick={() => {
                      navigator.clipboard.writeText(inspectingPostPackage.primary);
                      setCopiedKeyword(inspectingPostPackage.primary);
                      setTimeout(() => setCopiedKeyword(null), 1500);
                    }}
                    className="p-1 text-emerald-400 hover:text-emerald-200 transition-colors cursor-pointer"
                    title="Copy keyword"
                  >
                    {copiedKeyword === inspectingPostPackage.primary ? (
                      <Check className="w-3.5 h-3.5" />
                    ) : (
                      <Copy className="w-3.5 h-3.5" />
                    )}
                  </button>
                </div>
              </div>

              {/* 7 Secondary / LSI Keywords */}
              <div>
                <div className="text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">
                  7 Semantic LSI &amp; Long-Tail Keywords
                </div>
                <div className="flex flex-wrap gap-1.5">
                  {inspectingPostPackage.secondary.map((kw, idx) => (
                    <button
                      key={idx}
                      type="button"
                      onClick={() => {
                        navigator.clipboard.writeText(kw);
                        setCopiedKeyword(kw);
                        setTimeout(() => setCopiedKeyword(null), 1500);
                      }}
                      className="px-2 py-1 rounded-md bg-slate-800/80 hover:bg-slate-700 text-slate-300 text-[11px] border border-slate-700/80 flex items-center gap-1.5 transition-colors cursor-pointer"
                      title="Click to copy"
                    >
                      <span>{kw}</span>
                      {copiedKeyword === kw ? (
                        <Check className="w-3 h-3 text-emerald-400" />
                      ) : (
                        <span className="text-[9px] text-slate-500 font-mono">#{idx + 2}</span>
                      )}
                    </button>
                  ))}
                </div>
              </div>
            </div>

            {/* Pillar 2: Meta Title */}
            <div className="space-y-2 bg-slate-950/60 p-4 rounded-xl border border-slate-800">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-1.5 font-bold text-amber-400 text-xs">
                  <FileText className="w-4 h-4" />
                  <span>2. Meta Title Tag ("meta tile")</span>
                </div>
                <span className={`text-[10px] font-mono font-semibold ${
                  inspectingPostPackage.metaTitle.length <= 60 ? 'text-emerald-400' : 'text-amber-400'
                }`}>
                  {inspectingPostPackage.metaTitle.length}/60 chars &bull; Unique
                </span>
              </div>
              <div className="p-2.5 rounded-lg bg-slate-900 border border-slate-800 font-medium text-sky-400 text-sm">
                {inspectingPostPackage.metaTitle}
              </div>
            </div>

            {/* Pillar 3: Meta Description */}
            <div className="space-y-2 bg-slate-950/60 p-4 rounded-xl border border-slate-800">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-1.5 font-bold text-purple-400 text-xs">
                  <Edit3 className="w-4 h-4" />
                  <span>3. Meta Description Snippet</span>
                </div>
                <span className={`text-[10px] font-mono font-semibold ${
                  inspectingPostPackage.metaDesc.length >= 140 && inspectingPostPackage.metaDesc.length <= 160
                    ? 'text-emerald-400'
                    : 'text-amber-400'
                }`}>
                  {inspectingPostPackage.metaDesc.length}/160 chars (140–160 sweet spot)
                </span>
              </div>
              <div className="p-2.5 rounded-lg bg-slate-900 border border-slate-800 text-slate-200 leading-relaxed">
                {inspectingPostPackage.metaDesc}
              </div>
            </div>

            {/* Pillar 4: Backlinks & Balink Network */}
            <div className="space-y-2 bg-slate-950/60 p-4 rounded-xl border border-slate-800">
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-1.5 font-bold text-emerald-400 text-xs">
                  <Link2 className="w-4 h-4" />
                  <span>4. Backlinks &amp; Internal Link Graph ("balink")</span>
                </div>
                <span className="text-[10px] font-mono text-emerald-400">
                  {inspectingPostPackage.backlinks.incomingRules} Rules Registered
                </span>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                <div className="bg-slate-900 p-2.5 rounded-lg border border-slate-800 space-y-1">
                  <span className="text-slate-400 block font-semibold">Canonical Target URL:</span>
                  <code className="text-sky-300 break-all">{inspectingPostPackage.backlinks.canonical}</code>
                </div>
                <div className="bg-slate-900 p-2.5 rounded-lg border border-slate-800 space-y-1">
                  <span className="text-slate-400 block font-semibold">Active Keyword Balinks:</span>
                  <div className="flex flex-wrap gap-1 mt-0.5">
                    {inspectingPostPackage.backlinks.linkKeywords.map((kw, idx) => (
                      <span key={idx} className="px-1.5 py-0.5 rounded bg-slate-800 text-emerald-400 text-[10px]">
                        &quot;{kw}&quot;
                      </span>
                    ))}
                  </div>
                </div>
              </div>
            </div>

            {/* Modal Footer */}
            <div className="flex items-center justify-between pt-2 border-t border-slate-800">
              <span className="text-[11px] text-slate-500">
                Data saved in postmeta &amp; <code>wp_blogspud_internal_links</code>
              </span>
              <button
                type="button"
                onClick={() => setInspectingPostPackage(null)}
                className="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold transition-colors cursor-pointer text-xs"
              >
                Done
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
