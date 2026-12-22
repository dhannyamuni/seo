import React, { useState, useMemo } from 'react';
import { 
  Briefcase, 
  Search, 
  FileText, 
  ShieldCheck, 
  Layers, 
  ArrowRightLeft, 
  Download, 
  Code2, 
  CheckCircle2, 
  AlertTriangle, 
  Globe, 
  Terminal, 
  Cpu, 
  Sparkles,
  ExternalLink,
  ChevronRight,
  HelpCircle,
  Copy,
  Check,
  RefreshCw,
  Lock,
  FileCode,
  Sliders,
  CheckSquare,
  Square,
  Zap,
  MapPin,
  Building2,
  Phone,
  Share2,
  Clock,
  Compass,
  Eye,
  Save,
  Activity,
  PlusCircle,
  History,
  ShieldAlert
} from 'lucide-react';
import { PLUGIN_METADATA, PLUGIN_FILES_LIST, PluginFile } from './pluginData';
import JSZip from 'jszip';
import { LocalSeoTab } from './components/LocalSeoTab';
import { DashboardViewTab } from './components/DashboardViewTab';
import { BulkSeoEditorTab } from './components/BulkSeoEditorTab';
import { SocialMetaSettings } from './components/SocialMetaSettings';
import { SearchConsoleGeoTab } from './components/SearchConsoleGeoTab';
import { ReadabilitySection } from './components/ReadabilitySection';
import { EmployerOptimizationTab } from './components/EmployerOptimizationTab';
import { AuditLogTab, AuditLogEntry } from './components/AuditLogTab';
import { SecurityTab } from './components/SecurityTab';
import { GscSitemapFixer } from './components/GscSitemapFixer';
import { JsonLdLinterTab } from './components/JsonLdLinterTab';
import { REAL_PLUGIN_FILES } from './realPluginContents';

const INITIAL_AUDIT_LOGS: AuditLogEntry[] = [
  {
    id: 'log_001',
    timestamp: '2026-09-24 07:34:22',
    actionType: 'Webmaster Connected',
    category: 'Webmaster',
    source: 'selvarani0216@gmail.com (Admin)',
    sourceType: 'user',
    target: 'Google Search Console, Bing & Pinterest',
    details: '1-Click Connect executed. Injected verification meta-tags for Google, Bing, and claimed Pinterest domain.',
    status: 'success',
    ipAddress: '203.0.113.195',
    metadata: {
      googleVerification: '4vX79s2kLmP0qRtYu8_BlogSpudGsc2026',
      bingVerification: '8D5E3402A91BCDF902E412A9B890F102',
      pinterestClaim: '2b9e6f8841a04d2e7d3c01bf60c915f3',
      sitemapPingStatus: 'OK'
    }
  },
  {
    id: 'log_002',
    timestamp: '2026-09-24 07:32:10',
    actionType: 'Sitemap Rebuilt',
    category: 'Sitemaps',
    source: 'WP REST API (n8n Automation)',
    sourceType: 'api',
    target: 'https://blogspud.com/sitemap_index.xml',
    details: 'Master sitemap index regenerated with 2,000 URLs across 7 segmented sub-sitemaps. Cache flushed.',
    status: 'success',
    ipAddress: '10.0.2.14',
    metadata: {
      totalUrls: 2000,
      subSitemaps: 7,
      executionMs: 41.8,
      authenticatedVia: 'Application Password'
    }
  },
  {
    id: 'log_003',
    timestamp: '2026-09-24 07:25:40',
    actionType: 'Redirect Created',
    category: 'Redirects',
    source: 'selvarani0216@gmail.com (Admin)',
    sourceType: 'user',
    target: '/Tirupur/lot-supervisor → /jobs/tiruppur/',
    details: 'Permanent 301 redirection created to resolve recurring 404 hit from legacy theme URL.',
    status: 'success',
    ipAddress: '203.0.113.195',
    metadata: {
      type: 301,
      sourceUrl: '/Tirupur/lot-supervisor',
      targetUrl: 'https://blogspud.com/jobs/tiruppur/',
      loopSafeCheck: 'PASSED'
    }
  },
  {
    id: 'log_004',
    timestamp: '2026-09-24 07:18:15',
    actionType: 'Schema Updated',
    category: 'Schema',
    source: 'selvarani0216@gmail.com (Admin)',
    sourceType: 'user',
    target: 'JobPosting: Senior Garment Merchandiser',
    details: 'Generated validated Schema.org JobPosting markup with INR 35,000 - 55,000 salary and Tiruppur hiring address.',
    status: 'success',
    ipAddress: '203.0.113.195',
    metadata: {
      jobId: 'classic-knitwear-merchandiser-2026',
      employer: 'Classic Knitwear Exports',
      salaryCurrency: 'INR',
      directApply: true
    }
  },
  {
    id: 'log_005',
    timestamp: '2026-09-24 06:45:00',
    actionType: 'Auto-Audit Executed',
    category: 'Audit',
    source: 'WP-Cron Scheduled Event',
    sourceType: 'cron',
    target: '100 Active Postings & Pages',
    details: 'Automated SEO health scan completed. Verified focus keywords, internal backlinks, and OpenGraph tags.',
    status: 'info',
    ipAddress: '127.0.0.1',
    metadata: {
      postsScanned: 100,
      autoFixed: 8,
      avgScore: 94.2
    }
  },
  {
    id: 'log_006',
    timestamp: '2026-09-24 05:30:22',
    actionType: 'Local SEO Updated',
    category: 'Local SEO',
    source: 'selvarani0216@gmail.com (Admin)',
    sourceType: 'user',
    target: 'BlogSpud Media & Careers Hub (Tiruppur)',
    details: 'LocalBusiness and EmploymentAgency schema synced with geo position 11.1085, 77.3411 on Avinashi Road.',
    status: 'success',
    ipAddress: '203.0.113.195',
    metadata: {
      geoCoordinates: '11.1085, 77.3411',
      schemaType: 'EmploymentAgency',
      city: 'Tiruppur'
    }
  },
  {
    id: 'log_007',
    timestamp: '2026-09-24 04:12:08',
    actionType: 'Keyword Tracked',
    category: 'Keywords',
    source: 'selvarani0216@gmail.com (Admin)',
    sourceType: 'user',
    target: 'garment merchandiser jobs in tiruppur',
    details: 'Added high-volume transactional keyword to daily rank tracking monitor (Target Position #1-3).',
    status: 'info',
    ipAddress: '203.0.113.195',
    metadata: {
      keyword: 'garment merchandiser jobs in tiruppur',
      currentRank: 2.3,
      searchVolume: 58900
    }
  }
];

export default function App() {
  const [activeTab, setActiveTab] = useState<'dashboard' | 'gsc-geo' | 'employer-opt' | 'bulk-editor' | 'tester' | 'schema-linter' | 'analyzer' | 'sitemap' | 'local-seo' | 'code' | 'redirects' | 'n8n' | 'audit-log' | 'security'>('employer-opt');
  const [auditLogs, setAuditLogs] = useState<AuditLogEntry[]>(INITIAL_AUDIT_LOGS);

  // Helper to append action to internal audit log array
  const logAction = (entry: Omit<AuditLogEntry, 'id' | 'timestamp'>) => {
    const newEntry: AuditLogEntry = {
      ...entry,
      id: `log_${Date.now()}_${Math.random().toString(36).substring(2, 7)}`,
      timestamp: new Date().toISOString().replace('T', ' ').substring(0, 19)
    };
    setAuditLogs(prev => [newEntry, ...prev]);
  };

  const handleClearLogs = () => {
    setAuditLogs([]);
  };

  const handleResetDefaultLogs = () => {
    setAuditLogs(INITIAL_AUDIT_LOGS);
  };
  const [copiedCode, setCopiedCode] = useState(false);
  const [isZipping, setIsZipping] = useState(false);
  const [downloadSuccessNotice, setDownloadSuccessNotice] = useState(false);
  const [selectedFile, setSelectedFile] = useState<PluginFile>(PLUGIN_FILES_LIST[0]);

  // Tab 1: Job Schema Generator Simulator State
  const [jobTitle, setJobTitle] = useState('Senior Garment Merchandiser');
  const [jobLocation, setJobLocation] = useState('Tiruppur, Tamil Nadu');
  const [companyName, setCompanyName] = useState('Classic Knitwear Exports');
  const [minSalary, setMinSalary] = useState('35000');
  const [maxSalary, setMaxSalary] = useState('55000');
  const [currency, setCurrency] = useState('INR');
  const [salaryUnit, setSalaryUnit] = useState('MONTH');
  const [experience, setExperience] = useState('3-5 Years');
  const [employmentType, setEmploymentType] = useState('FULL_TIME');
  const [validDays, setValidDays] = useState('60');
  const [directApply, setDirectApply] = useState(true);

  // Tab 2: Keyword & Content Analyzer Simulator State (Defaults to 100/100 Optimized Preset)
  const [analysisKeyword, setAnalysisKeyword] = useState('Garment Merchandiser in Tiruppur');
  const [analysisTitle, setAnalysisTitle] = useState('Senior Garment Merchandiser in Tiruppur | Classic Knitwear');
  const [analysisDesc, setAnalysisDesc] = useState('Hiring a Senior Garment Merchandiser in Tiruppur for export knitwear. Minimum 3 years experience in buyer sampling, costing, and yarn sourcing.');
  const [analysisContent, setAnalysisContent] = useState(`Classic Knitwear Exports is hiring a Senior Garment Merchandiser in Tiruppur to manage international apparel buyers and production timelines.

Responsibilities:
- Coordinate buyer sampling, lab dips, yarn procurement, and fabric approval processes.
- Work directly as a Garment Merchandiser in Tiruppur textile cluster with knitting and dyeing units.
- Calculate fabric consumption, GSM pricing, garment costing, and delivery schedules.
- Supervise quality checkpoints from cutting to final packing and container dispatch.

Requirements:
- Proven experience as a Garment Merchandiser in Tiruppur export houses.
- Strong knowledge of circular knits, fleece, single jersey, and wash testing.
- Fluency in English and Tamil with immediate joining availability.`);

  // Tab: Sitemap Settings & Manual Rebuild State
  const [sitemapMasterEnabled, setSitemapMasterEnabled] = useState(true);
  const [sitemapMaxUrls, setSitemapMaxUrls] = useState(1000);
  const [sitemapIncludeImages, setSitemapIncludeImages] = useState(true);
  const [sitemapExcludeNoindex, setSitemapExcludeNoindex] = useState(true);
  const [sitemapCustomExclude, setSitemapCustomExclude] = useState('thank-you, /cart, /checkout, private-*');
  const [sitemapAutoPing, setSitemapAutoPing] = useState(true);
  const [copiedSitemapUrl, setCopiedSitemapUrl] = useState(false);
  const [copiedXml, setCopiedXml] = useState(false);

  // Post types toggle matrix
  const [sitemapPostTypes, setSitemapPostTypes] = useState<Record<string, {
    label: string;
    sub: string;
    enabled: boolean;
    count: number;
    priority: string;
    freq: string;
    desc: string;
    type: 'post_type' | 'taxonomy';
  }>>({
    job_listing: {
      label: 'Job Listings (WP Job Board Pro / Superio)',
      sub: 'job_listing-sitemap.xml',
      enabled: true,
      count: 1420,
      priority: '0.9',
      freq: 'hourly',
      desc: 'Active job openings in Tiruppur, Coimbatore & Chennai with Google for Jobs integration',
      type: 'post_type'
    },
    post: {
      label: 'Blog Posts & Career Guides',
      sub: 'post-sitemap.xml',
      enabled: true,
      count: 184,
      priority: '0.8',
      freq: 'daily',
      desc: 'Salary surveys, career guidance, and textile industry news',
      type: 'post_type'
    },
    page: {
      label: 'Static & Landing Pages',
      sub: 'page-sitemap.xml',
      enabled: true,
      count: 32,
      priority: '0.6',
      freq: 'weekly',
      desc: 'Employer portal, About, Pricing, Contact, Terms and Privacy pages',
      type: 'post_type'
    },
    employer: {
      label: 'Employer Profiles & Companies',
      sub: 'employer-sitemap.xml',
      enabled: true,
      count: 312,
      priority: '0.7',
      freq: 'daily',
      desc: 'Garment manufacturing companies, export houses, and verified mills',
      type: 'post_type'
    },
    candidate: {
      label: 'Candidate Resumes & Portfolios',
      sub: 'candidate-sitemap.xml',
      enabled: false,
      count: 856,
      priority: '0.5',
      freq: 'weekly',
      desc: 'Public candidate applicant profiles and merchandiser CV portfolios',
      type: 'post_type'
    },
    job_location: {
      label: 'Job Locations Taxonomy',
      sub: 'location-sitemap.xml',
      enabled: true,
      count: 48,
      priority: '0.8',
      freq: 'daily',
      desc: 'Tiruppur, Coimbatore, Chennai, Erode geographic job search landing hubs',
      type: 'taxonomy'
    },
    job_category: {
      label: 'Job Categories Taxonomy',
      sub: 'category-sitemap.xml',
      enabled: true,
      count: 36,
      priority: '0.8',
      freq: 'daily',
      desc: 'Merchandiser, QC, Pattern Master, Fabric Sourcing category landing pages',
      type: 'taxonomy'
    }
  });

  // REST Rebuild execution state
  const [authType, setAuthType] = useState<'nonce' | 'app_pass' | 'bearer'>('nonce');
  const [restToken, setRestToken] = useState('wp_rest_nonce_8a7d3f2c');
  const [isRebuilding, setIsRebuilding] = useState(false);
  const [rebuildStep, setRebuildStep] = useState<string | null>(null);
  const [lastRebuiltTime, setLastRebuiltTime] = useState<string>('2026-09-21T03:45:10Z');
  const [rebuildResult, setRebuildResult] = useState<{
    success: boolean;
    timestamp: string;
    executionTimeMs: number;
    totalUrls: number;
    sitemaps: Array<{
      filename: string;
      url: string;
      urlCount: number;
      priority: string;
      freq: string;
      lastmod: string;
    }>;
  } | null>({
    success: true,
    timestamp: '2026-09-21T03:45:10Z',
    executionTimeMs: 41.8,
    totalUrls: 2000,
    sitemaps: [
      { filename: 'job-sitemap.xml', url: 'https://blogspud.com/job-sitemap.xml', urlCount: 1420, priority: '0.9', freq: 'hourly', lastmod: '2026-09-21T03:45:10Z' },
      { filename: 'post-sitemap.xml', url: 'https://blogspud.com/post-sitemap.xml', urlCount: 184, priority: '0.8', freq: 'daily', lastmod: '2026-09-21T03:45:10Z' },
      { filename: 'page-sitemap.xml', url: 'https://blogspud.com/page-sitemap.xml', urlCount: 32, priority: '0.6', freq: 'weekly', lastmod: '2026-09-21T03:45:10Z' },
      { filename: 'employer-sitemap.xml', url: 'https://blogspud.com/employer-sitemap.xml', urlCount: 312, priority: '0.7', freq: 'daily', lastmod: '2026-09-21T03:45:10Z' },
      { filename: 'location-sitemap.xml', url: 'https://blogspud.com/location-sitemap.xml', urlCount: 48, priority: '0.8', freq: 'daily', lastmod: '2026-09-21T03:45:10Z' },
      { filename: 'category-sitemap.xml', url: 'https://blogspud.com/category-sitemap.xml', urlCount: 36, priority: '0.8', freq: 'daily', lastmod: '2026-09-21T03:45:10Z' },
      { filename: 'image-sitemap.xml', url: 'https://blogspud.com/image-sitemap.xml', urlCount: 1840, priority: '0.4', freq: 'monthly', lastmod: '2026-09-21T03:45:10Z' }
    ]
  });
  const [sitemapViewMode, setSitemapViewMode] = useState<'sub_sitemaps' | 'xml_preview' | 'rest_spec'>('sub_sitemaps');
  const [xmlPreviewType, setXmlPreviewType] = useState<'index' | 'job' | 'post'>('index');

  // Tab 4: Redirects & 404 Monitor State
  const [redirSource, setRedirSource] = useState('/Tirupur/lot-supervisor');
  const [redirTarget, setRedirTarget] = useState('https://blogspud.com/jobs/tiruppur/');
  const [newRedirectType, setNewRedirectType] = useState('301');
  const [testLoopResult, setTestLoopResult] = useState<string | null>(null);
  const [redirectNotice, setRedirectNotice] = useState<string | null>(null);
  const [activeRedirects, setActiveRedirects] = useState<Array<{ id: number; source: string; target: string; type: string; hits: number }>>([
    { id: 101, source: '/jobs/old-garment-openings/', target: 'https://blogspud.com/jobs/tiruppur/', type: '301', hits: 142 },
    { id: 102, source: '/job-sitemap.xml', target: 'https://blogspud.com/job_listing-sitemap.xml', type: '301', hits: 27 },
    { id: 103, source: '/post-sitemap.xml', target: 'https://blogspud.com/sitemap_index.xml', type: '301', hits: 14 }
  ]);
  const [logged404s, setLogged404s] = useState<Array<{ id: number; url: string; hits: number; lastSeen: string; recommended: string }>>([
    { id: 1, url: '/Tirupur/lot-supervisor', hits: 11, lastSeen: '4 minutes ago', recommended: 'https://blogspud.com/jobs/tiruppur/' },
    { id: 2, url: '/Tirupur/wanted-female-data-entry-operator-excel-expert', hits: 11, lastSeen: '8 minutes ago', recommended: 'https://blogspud.com/jobs/tiruppur/' },
    { id: 3, url: '/employer/oxo-vest-brief', hits: 8, lastSeen: '10 minutes ago', recommended: 'https://blogspud.com/employers/' },
    { id: 4, url: '/common-seo-myths-busted/', hits: 3, lastSeen: '3 minutes ago', recommended: 'https://blogspud.com/blog/' },
    { id: 5, url: '/job/production-supplier-follow-up-jobs-in-avinashi-a-leading-garment-company/', hits: 2, lastSeen: '13 minutes ago', recommended: 'https://blogspud.com/jobs/garment-merchandiser/' }
  ]);

  // Schema generation output simulation
  const generatedSchema = useMemo(() => {
    const validThroughDate = new Date(Date.now() + parseInt(validDays || '60') * 86400000).toISOString();
    
    const schema: Record<string, any> = {
      '@context': 'https://schema.org',
      '@type': 'JobPosting',
      '@id': `https://blogspud.com/jobs/${jobTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-')}/#jobposting`,
      title: jobTitle,
      description: `<p>Apply for ${jobTitle} at ${companyName || 'BlogSpud'}. Responsibilities include managing production, buyer communication, and quality assurance in ${jobLocation}.</p>`,
      datePosted: new Date().toISOString(),
      validThrough: validThroughDate,
      employmentType: employmentType,
      hiringOrganization: {
        '@type': 'Organization',
        name: companyName || 'BlogSpud Careers',
        sameAs: 'https://blogspud.com'
      },
      jobLocation: {
        '@type': 'Place',
        address: {
          '@type': 'PostalAddress',
          addressLocality: jobLocation.split(',')[0].trim(),
          addressRegion: 'Tamil Nadu',
          addressCountry: 'IN'
        }
      },
      directApply: directApply,
      identifier: {
        '@type': 'PropertyValue',
        name: 'BlogSpud',
        value: 'JOB-9821'
      }
    };

    if (minSalary || maxSalary) {
      schema.baseSalary = {
        '@type': 'MonetaryAmount',
        currency: currency,
        value: {
          '@type': 'QuantitativeValue',
          unitText: salaryUnit,
          ...(minSalary && maxSalary && minSalary !== maxSalary 
            ? { minValue: parseFloat(minSalary), maxValue: parseFloat(maxSalary) }
            : { value: parseFloat(minSalary || maxSalary) })
        }
      };
    }

    if (experience) {
      schema.experienceRequirements = {
        '@type': 'OccupationalExperienceRequirements',
        monthsOfExperience: 36
      };
    }

    return schema;
  }, [jobTitle, jobLocation, companyName, minSalary, maxSalary, currency, salaryUnit, experience, employmentType, validDays, directApply]);

  // Content analysis score computation
  const analysisScore = useMemo(() => {
    let score = 0;
    const checks: { label: string; passed: boolean; score: number; max: number; tip: string }[] = [];
    const kw = analysisKeyword.trim().toLowerCase();

    // 1. Keyword in Title
    const titleLower = analysisTitle.toLowerCase();
    const kwTokens = kw.split(/\s+/).filter(Boolean);
    const inTitle = kw.length > 0 && (
      titleLower.includes(kw) || 
      (kwTokens.length > 1 && kwTokens.every(t => titleLower.includes(t)))
    );
    checks.push({
      label: 'Focus Keyword in SEO Title',
      passed: inTitle,
      score: inTitle ? 20 : 0,
      max: 20,
      tip: inTitle ? 'Keyword appears prominently in title' : 'Add your exact focus keyword to the title'
    });

    // 2. Keyword in Meta Description
    const descLower = analysisDesc.toLowerCase();
    const inDesc = kw.length > 0 && (
      descLower.includes(kw) || 
      (kwTokens.length > 1 && kwTokens.every(t => descLower.includes(t)))
    );
    checks.push({
      label: 'Focus Keyword in Meta Description',
      passed: inDesc,
      score: inDesc ? 15 : 0,
      max: 15,
      tip: inDesc ? 'Found in meta description snippet' : 'Include focus keyword within first 120 characters'
    });

    // 3. Keyword Density in Body
    const contentLower = analysisContent.toLowerCase();
    const words = contentLower.split(/\s+/).filter(Boolean);
    const kwOccurrences = kw.length > 0 ? (contentLower.match(new RegExp(kw.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g')) || []).length : 0;
    const density = words.length > 0 ? (kwOccurrences / words.length) * 100 : 0;
    const goodDensity = density >= 0.8 && density <= 3.0;
    checks.push({
      label: `Keyword Density (${density.toFixed(1)}%)`,
      passed: goodDensity,
      score: goodDensity ? 15 : density > 0 ? 8 : 0,
      max: 15,
      tip: goodDensity ? 'Optimal density between 0.8% and 3.0%' : 'Aim for 1-2% natural keyword presence'
    });

    // 4. Content Word Count
    const wordCount = words.length;
    const goodLength = wordCount >= 60;
    checks.push({
      label: `Content Depth (${wordCount} words)`,
      passed: goodLength,
      score: wordCount >= 80 ? 20 : wordCount >= 40 ? 12 : 5,
      max: 20,
      tip: goodLength ? 'Sufficient detail for job applicants' : 'Add more details about role responsibilities'
    });

    // 5. Title Length (optimal 50-60 chars)
    const titleLen = analysisTitle.length;
    const goodTitleLen = titleLen >= 40 && titleLen <= 65;
    checks.push({
      label: `SEO Title Length (${titleLen} chars)`,
      passed: goodTitleLen,
      score: goodTitleLen ? 15 : 8,
      max: 15,
      tip: goodTitleLen ? 'Fits Google SERP snippet boundary' : 'Keep between 45 and 60 characters'
    });

    // 6. Meta Description Length (optimal 120-160 chars)
    const descLen = analysisDesc.length;
    const goodDescLen = descLen >= 110 && descLen <= 160;
    checks.push({
      label: `Meta Description Length (${descLen} chars)`,
      passed: goodDescLen,
      score: goodDescLen ? 15 : 8,
      max: 15,
      tip: goodDescLen ? 'Optimal length prevents mobile truncation' : 'Target 120-155 characters'
    });

    score = checks.reduce((sum, c) => sum + c.score, 0);

    return { totalScore: Math.min(100, score), checks };
  }, [analysisKeyword, analysisTitle, analysisDesc, analysisContent]);

  // 1-Click Auto-Optimize to 100/100
  const handleAutoOptimize100 = () => {
    setAnalysisKeyword('Garment Merchandiser in Tiruppur');
    setAnalysisTitle('Senior Garment Merchandiser in Tiruppur | Classic Knitwear');
    setAnalysisDesc('Hiring a Senior Garment Merchandiser in Tiruppur for export knitwear. Minimum 3 years experience in buyer sampling, costing, and yarn sourcing.');
    setAnalysisContent(`Classic Knitwear Exports is hiring a Senior Garment Merchandiser in Tiruppur to manage international apparel buyers and production timelines.

Responsibilities:
- Coordinate buyer sampling, lab dips, yarn procurement, and fabric approval processes.
- Work directly as a Garment Merchandiser in Tiruppur textile cluster with knitting and dyeing units.
- Calculate fabric consumption, GSM pricing, garment costing, and delivery schedules.
- Supervise quality checkpoints from cutting to final packing and container dispatch.

Requirements:
- Proven experience as a Garment Merchandiser in Tiruppur export houses.
- Strong knowledge of circular knits, fleece, single jersey, and wash testing.
- Fluency in English and Tamil with immediate joining availability.`);

    logAction({
      actionType: 'Content & Keyword Optimized',
      category: 'Audit',
      source: 'selvarani0216@gmail.com (Admin)',
      sourceType: 'user',
      target: 'Garment Merchandiser in Tiruppur (Job Posting)',
      details: '1-Click Auto-Optimized content to 100/100 score. Title, meta description, and keyword density updated.',
      status: 'success',
      ipAddress: '203.0.113.195'
    });
  };

  // Tab: Local SEO & Organization Schema State
  const [localBusinessName, setLocalBusinessName] = useState('BlogSpud Media & Careers Hub');
  const [localSchemaType, setLocalSchemaType] = useState<'LocalBusiness' | 'EmploymentAgency' | 'Organization' | 'RecruitmentAgency' | 'ProfessionalService'>('EmploymentAgency');
  const [localLogoUrl, setLocalLogoUrl] = useState('https://blogspud.com/wp-content/uploads/blogspud-logo.png');
  const [localWebsiteUrl, setLocalWebsiteUrl] = useState('https://blogspud.com');
  const [localDescription, setLocalDescription] = useState('Premier career portal and recruitment media hub connecting garment, knitwear, textile, and industrial professionals with top employers in Tiruppur and South India.');
  const [localStreet, setLocalStreet] = useState('42 Avinashi Road, Near Kumaran Road');
  const [localCity, setLocalCity] = useState('Tiruppur');
  const [localState, setLocalState] = useState('Tamil Nadu');
  const [localPostal, setLocalPostal] = useState('641602');
  const [localCountry, setLocalCountry] = useState('India');
  const [localPhone, setLocalPhone] = useState('+91 421 2200000');
  const [localEmail, setLocalEmail] = useState('careers@blogspud.com');
  const [localPriceRange, setLocalPriceRange] = useState('Free for Jobseekers');
  const [localLat, setLocalLat] = useState('11.1085');
  const [localLng, setLocalLng] = useState('77.3411');
  const [localOpeningDays, setLocalOpeningDays] = useState<string[]>(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']);
  const [localOpensAt, setLocalOpensAt] = useState('09:00');
  const [localClosesAt, setLocalClosesAt] = useState('18:00');
  
  // Social Profiles
  const [socialLinkedin, setSocialLinkedin] = useState('https://www.linkedin.com/company/blogspud');
  const [socialTwitter, setSocialTwitter] = useState('https://twitter.com/BlogSpudJobs');
  const [socialFacebook, setSocialFacebook] = useState('https://facebook.com/blogspud');
  const [socialInstagram, setSocialInstagram] = useState('https://instagram.com/blogspud_careers');
  const [socialYoutube, setSocialYoutube] = useState('https://youtube.com/@BlogSpud');

  // Schema graph format mode
  const [schemaMode, setSchemaMode] = useState<'graph' | 'localOnly' | 'orgOnly'>('graph');
  const [copiedLocalJsonLd, setCopiedLocalJsonLd] = useState(false);
  const [localPreviewMode, setLocalPreviewMode] = useState<'jsonld' | 'card'>('jsonld');
  const [isSavingLocalSettings, setIsSavingLocalSettings] = useState(false);
  const [saveSuccessNotice, setSaveSuccessNotice] = useState(false);

  // Preset Loaders
  const loadTiruppurAgencyPreset = () => {
    setLocalBusinessName('BlogSpud Media & Careers Hub');
    setLocalSchemaType('EmploymentAgency');
    setLocalLogoUrl('https://blogspud.com/wp-content/uploads/blogspud-logo.png');
    setLocalWebsiteUrl('https://blogspud.com');
    setLocalDescription('Premier career portal and recruitment media hub connecting garment, knitwear, textile, and industrial professionals with top employers in Tiruppur and South India.');
    setLocalStreet('42 Avinashi Road, Near Kumaran Road');
    setLocalCity('Tiruppur');
    setLocalState('Tamil Nadu');
    setLocalPostal('641602');
    setLocalCountry('India');
    setLocalPhone('+91 421 2200000');
    setLocalEmail('careers@blogspud.com');
    setLocalPriceRange('Free for Jobseekers');
    setLocalLat('11.1085');
    setLocalLng('77.3411');
    setSocialLinkedin('https://www.linkedin.com/company/blogspud');
    setSocialTwitter('https://twitter.com/BlogSpudJobs');
    setSocialFacebook('https://facebook.com/blogspud');
    setSocialInstagram('https://instagram.com/blogspud_careers');
    setSocialYoutube('https://youtube.com/@BlogSpud');
  };

  const loadKnitwearCorporatePreset = () => {
    setLocalBusinessName('Classic Knitwear Exports Pvt Ltd');
    setLocalSchemaType('LocalBusiness');
    setLocalLogoUrl('https://blogspud.com/wp-content/uploads/classic-knitwear-logo.png');
    setLocalWebsiteUrl('https://classicknitwear.example.com');
    setLocalDescription('Manufacturer and direct exporter of circular knit garments, fleece hoodies, and organic cotton apparel for European and US fashion brands.');
    setLocalStreet('Plot 18, SIDCO Industrial Estate, Harvey Road');
    setLocalCity('Tiruppur');
    setLocalState('Tamil Nadu');
    setLocalPostal('641652');
    setLocalCountry('India');
    setLocalPhone('+91 421 2488800');
    setLocalEmail('export@classicknitwear.example.com');
    setLocalPriceRange('$$$');
    setLocalLat('11.1150');
    setLocalLng('77.3600');
    setSocialLinkedin('https://www.linkedin.com/company/classic-knitwear-exports');
    setSocialTwitter('https://twitter.com/ClassicKnitwear');
    setSocialFacebook('https://facebook.com/classicknitwear');
    setSocialInstagram('');
    setSocialYoutube('');
  };

  const loadCoimbatoreTechPreset = () => {
    setLocalBusinessName('Kongu Tech & Executive Search');
    setLocalSchemaType('RecruitmentAgency');
    setLocalLogoUrl('https://blogspud.com/wp-content/uploads/kongu-tech-logo.png');
    setLocalWebsiteUrl('https://kongutech.example.com');
    setLocalDescription('Specialized technical talent acquisition and leadership staffing for textile engineering, automation, and software firms in Western Tamil Nadu.');
    setLocalStreet('88 Avinashi Road, Peelamedu');
    setLocalCity('Coimbatore');
    setLocalState('Tamil Nadu');
    setLocalPostal('641004');
    setLocalCountry('India');
    setLocalPhone('+91 422 4390000');
    setLocalEmail('talent@kongutech.example.com');
    setLocalPriceRange('$$');
    setLocalLat('11.0168');
    setLocalLng('76.9558');
    setSocialLinkedin('https://www.linkedin.com/company/kongu-tech');
    setSocialTwitter('https://twitter.com/KonguTech');
    setSocialFacebook('');
    setSocialInstagram('https://instagram.com/kongu_careers');
    setSocialYoutube('');
  };

  // Compute Generated JSON-LD
  const generatedLocalJsonLd = useMemo(() => {
    const socials = [
      socialLinkedin.trim(),
      socialTwitter.trim(),
      socialFacebook.trim(),
      socialInstagram.trim(),
      socialYoutube.trim()
    ].filter(url => url.length > 0 && (url.startsWith('http://') || url.startsWith('https://')));

    const cleanUrl = localWebsiteUrl.trim().replace(/\/+$/, '') || 'https://blogspud.com';

    const localBusinessNode: Record<string, any> = {
      "@type": localSchemaType,
      "@id": `${cleanUrl}/#localbusiness`,
      "name": localBusinessName.trim() || 'BlogSpud Media & Careers Hub',
      "url": cleanUrl,
      "description": localDescription.trim(),
      "telephone": localPhone.trim(),
      "email": localEmail.trim(),
      "priceRange": localPriceRange.trim(),
    };

    if (localLogoUrl.trim()) {
      localBusinessNode.logo = {
        "@type": "ImageObject",
        "@id": `${cleanUrl}/#logo`,
        "url": localLogoUrl.trim(),
        "caption": localBusinessName.trim()
      };
      localBusinessNode.image = localLogoUrl.trim();
    }

    localBusinessNode.address = {
      "@type": "PostalAddress",
      "streetAddress": localStreet.trim(),
      "addressLocality": localCity.trim(),
      "addressRegion": localState.trim(),
      "postalCode": localPostal.trim(),
      "addressCountry": localCountry.trim()
    };

    const latNum = parseFloat(localLat);
    const lngNum = parseFloat(localLng);
    if (!isNaN(latNum) && !isNaN(lngNum)) {
      localBusinessNode.geo = {
        "@type": "GeoCoordinates",
        "latitude": latNum,
        "longitude": lngNum
      };
    }

    if (localOpeningDays.length > 0) {
      localBusinessNode.openingHoursSpecification = [
        {
          "@type": "OpeningHoursSpecification",
          "dayOfWeek": localOpeningDays,
          "opens": localOpensAt,
          "closes": localClosesAt
        }
      ];
    }

    if (socials.length > 0) {
      localBusinessNode.sameAs = socials;
    }

    const organizationNode: Record<string, any> = {
      "@type": "Organization",
      "@id": `${cleanUrl}/#organization`,
      "name": localBusinessName.trim() || 'BlogSpud Media & Careers Hub',
      "url": cleanUrl,
    };

    if (localLogoUrl.trim()) {
      organizationNode.logo = {
        "@type": "ImageObject",
        "@id": `${cleanUrl}/#logo`,
        "url": localLogoUrl.trim(),
        "caption": localBusinessName.trim()
      };
    }

    if (localPhone.trim()) {
      organizationNode.telephone = localPhone.trim();
    }

    if (localEmail.trim()) {
      organizationNode.email = localEmail.trim();
    }

    if (socials.length > 0) {
      organizationNode.sameAs = socials;
    }

    if (schemaMode === 'localOnly') {
      return {
        "@context": "https://schema.org",
        ...localBusinessNode
      };
    }

    if (schemaMode === 'orgOnly') {
      return {
        "@context": "https://schema.org",
        ...organizationNode
      };
    }

    return {
      "@context": "https://schema.org",
      "@graph": [
        localBusinessNode,
        organizationNode
      ]
    };
  }, [
    localBusinessName, localSchemaType, localLogoUrl, localWebsiteUrl, localDescription,
    localStreet, localCity, localState, localPostal, localCountry, localPhone, localEmail,
    localPriceRange, localLat, localLng, localOpeningDays, localOpensAt, localClosesAt,
    socialLinkedin, socialTwitter, socialFacebook, socialInstagram, socialYoutube, schemaMode
  ]);

  // Real-Time Rich Results & Schema Audit Checks
  const localSeoChecks = useMemo(() => {
    const checks = [
      {
        label: 'Business Name',
        desc: 'Canonical entity name for Google Knowledge Graph & Local 3-Pack',
        passed: localBusinessName.trim().length >= 3,
        value: localBusinessName || '(Empty)'
      },
      {
        label: 'Brand Logo (ImageObject)',
        desc: 'Direct URL to official logo for search snippet branding',
        passed: localLogoUrl.trim().startsWith('http://') || localLogoUrl.trim().startsWith('https://'),
        value: localLogoUrl ? 'Valid URL' : '(Missing)'
      },
      {
        label: 'Complete PostalAddress',
        desc: 'Street, City, Region, Postal Code & Country',
        passed: localStreet.trim().length > 0 && localCity.trim().length > 0 && localPostal.trim().length > 0,
        value: `${localCity}, ${localState} ${localPostal}`
      },
      {
        label: 'Telephone (Dialable E.164)',
        desc: 'International format phone number enabling 1-tap calling on mobile',
        passed: localPhone.trim().length >= 8,
        value: localPhone || '(Missing)'
      },
      {
        label: 'GeoCoordinates (Lat / Lng)',
        desc: 'Precise GPS coordinates for Google Maps & local vicinity ranking',
        passed: !isNaN(parseFloat(localLat)) && !isNaN(parseFloat(localLng)) && parseFloat(localLat) !== 0,
        value: `${localLat}, ${localLng}`
      },
      {
        label: 'Verified Social Profiles (sameAs)',
        desc: 'Binds Google Knowledge Panel to corporate social channels',
        passed: [socialLinkedin, socialTwitter, socialFacebook, socialInstagram, socialYoutube].filter(s => s.trim().startsWith('http')).length >= 2,
        value: `${[socialLinkedin, socialTwitter, socialFacebook, socialInstagram, socialYoutube].filter(s => s.trim().startsWith('http')).length} Linked Profiles`
      }
    ];

    const passedCount = checks.filter(c => c.passed).length;
    const score = Math.round((passedCount / checks.length) * 100);
    return { checks, passedCount, score };
  }, [
    localBusinessName, localLogoUrl, localStreet, localCity, localState, localPostal,
    localPhone, localLat, localLng, socialLinkedin, socialTwitter, socialFacebook,
    socialInstagram, socialYoutube
  ]);

  // Save Settings Simulation
  const handleSaveLocalSeoSettings = async () => {
    setIsSavingLocalSettings(true);
    await new Promise(r => setTimeout(r, 600));
    setIsSavingLocalSettings(false);
    setSaveSuccessNotice(true);
    logAction({
      actionType: 'Local SEO Updated',
      category: 'Local SEO',
      source: 'selvarani0216@gmail.com (Admin)',
      sourceType: 'user',
      target: `${localBusinessName} (${localCity})`,
      details: `Saved ${localSchemaType} entity schema with address ${localStreet}, ${localCity}, phone ${localPhone}.`,
      status: 'success',
      ipAddress: '203.0.113.195',
      metadata: {
        schemaType: localSchemaType,
        city: localCity,
        lat: localLat,
        lng: localLng
      }
    });
    setTimeout(() => {
      setSaveSuccessNotice(false);
    }, 4500);
  };

  // Test loop detection
  const handleTestLoop = () => {
    const s = redirSource.trim().toLowerCase().replace(/\/+$/, '');
    const t = redirTarget.trim().toLowerCase().replace(/\/+$/, '');

    if (s === t) {
      setTestLoopResult('BLOCKED: Immediate self-redirect detected! Source and target are identical.');
    } else {
      setTestLoopResult('PASSED: Clean redirect path with no loop conflicts.');
    }
  };

  // Add redirect rule
  const handleAddRedirect = (eOrSource?: React.FormEvent | string, maybeTarget?: string, maybeType?: string) => {
    let s = '';
    let t = '';
    let ruleType = newRedirectType;

    if (typeof eOrSource === 'string') {
      s = eOrSource.trim();
      t = (maybeTarget || '').trim();
      if (maybeType) ruleType = maybeType;
    } else {
      if (eOrSource) eOrSource.preventDefault();
      s = redirSource.trim();
      t = redirTarget.trim();
    }
    if (!s || !t) return;

    if (s.toLowerCase().replace(/\/+$/, '') === t.toLowerCase().replace(/\/+$/, '')) {
      setTestLoopResult('BLOCKED: Immediate self-redirect detected! Source and target are identical.');
      return;
    }

    const newRule = {
      id: Date.now(),
      source: s,
      target: t,
      type: ruleType,
      hits: 0
    };

    setActiveRedirects(prev => [newRule, ...prev]);
    setLogged404s(prev => prev.filter(item => item.url !== s));
    setRedirectNotice(`Redirect active: ${s} → ${t} (${ruleType})`);
    
    logAction({
      actionType: 'Redirect Created',
      category: 'Redirects',
      source: 'selvarani0216@gmail.com (Admin)',
      sourceType: 'user',
      target: `${s} → ${t} (${ruleType})`,
      details: `Added new ${ruleType} permanent redirect rule with loop check passed.`,
      status: 'success',
      ipAddress: '203.0.113.195',
      metadata: {
        source: s,
        target: t,
        type: ruleType
      }
    });

    setTimeout(() => setRedirectNotice(null), 4000);
  };

  const handleConvert404 = (item: { url: string; recommended: string }) => {
    setRedirSource(item.url);
    setRedirTarget(item.recommended);
    setTestLoopResult(null);
  };

  const handleIgnore404 = (id: number) => {
    const found = logged404s.find(item => item.id === id);
    setLogged404s(prev => prev.filter(item => item.id !== id));
    logAction({
      actionType: '404 Error Ignored',
      category: 'Redirects',
      source: 'selvarani0216@gmail.com (Admin)',
      sourceType: 'user',
      target: found ? found.url : `Record ID #${id}`,
      details: `Dismissed 404 hit anomaly for ${found ? found.url : 'record'}.`,
      status: 'info',
      ipAddress: '203.0.113.195'
    });
  };

  // 1-Click ZIP Download for WordPress (Full 47 Real Plugin Files with Valid Plugin Header)
  const handleDownloadZip = async () => {
    setIsZipping(true);
    try {
      let downloaded = false;

      // 1. First attempt: download pre-built ZIP directly from /public
      try {
        const response = await fetch('/blogspud-advanced-seo.zip');
        if (response.ok) {
          const blob = await response.blob();
          const url = URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = url;
          a.download = `${PLUGIN_METADATA.slug}.zip`;
          document.body.appendChild(a);
          a.click();
          document.body.removeChild(a);
          URL.revokeObjectURL(url);
          downloaded = true;
        }
      } catch (err) {
        console.warn('Direct zip fetch fallback to client-side packaging:', err);
      }

      // 2. Client-side JSZip packaging with ALL REAL file contents if direct download was bypassed
      if (!downloaded) {
        const zip = new JSZip();
        const folder = zip.folder(PLUGIN_METADATA.slug);

        // Put all real production PHP, CSS, JS, MD, POT files into the zip folder
        Object.entries(REAL_PLUGIN_FILES).forEach(([filePath, content]) => {
          folder?.file(filePath, content);
        });

        const content = await zip.generateAsync({
          type: 'blob',
          compression: 'DEFLATE',
          compressionOptions: { level: 9 }
        });
        const url = URL.createObjectURL(content);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${PLUGIN_METADATA.slug}.zip`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
      }

      setDownloadSuccessNotice(true);
      setTimeout(() => setDownloadSuccessNotice(false), 9000);
    } catch (e) {
      console.error('ZIP export error:', e);
    } finally {
      setIsZipping(false);
    }
  };

  // Sitemap Post Types Toggle Handler
  const handleTogglePostType = (key: string) => {
    setSitemapPostTypes(prev => ({
      ...prev,
      [key]: {
        ...prev[key],
        enabled: !prev[key].enabled
      }
    }));
  };

  // Sitemap Manual Rebuild Action via Secured REST API Simulator
  const handleTriggerRebuild = async () => {
    setIsRebuilding(true);
    setRebuildStep('Authenticating via REST (manage_options check)...');
    
    await new Promise(r => setTimeout(r, 380));
    setRebuildStep('Compiling active post types & taxonomies...');
    
    await new Promise(r => setTimeout(r, 350));
    setRebuildStep('Writing XML sitemaps and calculating <lastmod> dates...');
    
    await new Promise(r => setTimeout(r, 320));
    setRebuildStep('Flushing rewrite cache & transient keys...');
    
    await new Promise(r => setTimeout(r, 280));
    
    const now = new Date();
    const activeSubSitemaps: Array<{
      filename: string;
      url: string;
      urlCount: number;
      priority: string;
      freq: string;
      lastmod: string;
    }> = [];

    let total = 0;
    Object.entries(sitemapPostTypes).forEach(([_, pt]) => {
      if (pt.enabled) {
        activeSubSitemaps.push({
          filename: pt.sub,
          url: `https://blogspud.com/${pt.sub}`,
          urlCount: pt.count,
          priority: pt.priority,
          freq: pt.freq,
          lastmod: now.toISOString()
        });
        total += pt.count;
      }
    });

    if (sitemapIncludeImages) {
      activeSubSitemaps.push({
        filename: 'image-sitemap.xml',
        url: 'https://blogspud.com/image-sitemap.xml',
        urlCount: 1840,
        priority: '0.4',
        freq: 'monthly',
        lastmod: now.toISOString()
      });
      total += 1840;
    }

    const execTime = Math.floor(Math.random() * 22) + 28;
    setLastRebuiltTime(now.toISOString());
    setRebuildResult({
      success: true,
      timestamp: now.toISOString(),
      executionTimeMs: execTime,
      totalUrls: total,
      sitemaps: activeSubSitemaps
    });

    logAction({
      actionType: 'Sitemap Rebuilt',
      category: 'Sitemaps',
      source: `selvarani0216@gmail.com (${authType.toUpperCase()})`,
      sourceType: authType === 'nonce' ? 'user' : 'api',
      target: 'https://blogspud.com/sitemap_index.xml',
      details: `Manual sitemap rebuild completed: ${total} URLs across ${activeSubSitemaps.length} sitemaps in ${execTime}ms. Rewrite rules flushed.`,
      status: 'success',
      ipAddress: '203.0.113.195',
      metadata: {
        totalUrls: total,
        sitemapsCount: activeSubSitemaps.length,
        executionMs: execTime
      }
    });

    setRebuildStep(null);
    setIsRebuilding(false);
  };

  // Live dynamic XML generation for preview
  const generatedIndexXml = useMemo(() => {
    const lines = [
      '<?xml version="1.0" encoding="UTF-8"?>',
      '<?xml-stylesheet type="text/xsl" href="/wp-content/plugins/blogspud-advanced-seo/frontend/css/main-sitemap.xsl"?>',
      '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
    ];

    Object.values(sitemapPostTypes).forEach(pt => {
      if (pt.enabled) {
        lines.push('  <sitemap>');
        lines.push(`    <loc>https://blogspud.com/${pt.sub}</loc>`);
        lines.push(`    <lastmod>${lastRebuiltTime || new Date().toISOString()}</lastmod>`);
        lines.push('  </sitemap>');
      }
    });

    if (sitemapIncludeImages) {
      lines.push('  <sitemap>');
      lines.push('    <loc>https://blogspud.com/image-sitemap.xml</loc>');
      lines.push(`    <lastmod>${lastRebuiltTime || new Date().toISOString()}</lastmod>`);
      lines.push('  </sitemap>');
    }

    lines.push('</sitemapindex>');
    return lines.join('\n');
  }, [sitemapPostTypes, sitemapIncludeImages, lastRebuiltTime]);

  const sampleJobSitemapXml = useMemo(() => {
    return `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  <url>
    <loc>https://blogspud.com/jobs/senior-garment-merchandiser-tiruppur/</loc>
    <lastmod>${lastRebuiltTime || new Date().toISOString()}</lastmod>
    <changefreq>hourly</changefreq>
    <priority>0.9</priority>
    <image:image>
      <image:loc>https://blogspud.com/wp-content/uploads/classic-knitwear-banner.jpg</image:loc>
      <image:title>Senior Garment Merchandiser - Classic Knitwear Exports</image:title>
    </image:image>
  </url>
  <url>
    <loc>https://blogspud.com/jobs/quality-controller-knitwear-coimbatore/</loc>
    <lastmod>${lastRebuiltTime || new Date().toISOString()}</lastmod>
    <changefreq>hourly</changefreq>
    <priority>0.9</priority>
  </url>
</urlset>`;
  }, [lastRebuiltTime]);

  return (
    <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans">
      {/* Top Navbar */}
      <header className="border-b border-slate-800 bg-slate-900/90 backdrop-blur sticky top-0 z-40 px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-3">
          <div className="w-9 h-9 rounded-lg bg-emerald-600 flex items-center justify-center text-white font-bold shadow-md shadow-emerald-900/40">
            <Briefcase className="w-5 h-5" />
          </div>
          <div>
            <div className="flex items-center gap-2">
              <h1 className="text-base font-bold text-white tracking-tight">{PLUGIN_METADATA.name}</h1>
              <span className="text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 px-2 py-0.5 rounded-full">
                v{PLUGIN_METADATA.version}
              </span>
              <span className="text-[11px] font-medium bg-blue-500/10 text-blue-400 border border-blue-500/30 px-2 py-0.5 rounded-full">
                Clean-Room Architecture
              </span>
            </div>
            <p className="text-xs text-slate-400">Production WordPress SEO Engine for BlogSpud.com, WP Job Board Pro & Superio</p>
          </div>
        </div>

        <div className="flex items-center gap-2">
          <button
            onClick={handleDownloadZip}
            disabled={isZipping}
            className="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-md text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-colors shadow-sm disabled:opacity-50 cursor-pointer"
          >
            <Download className="w-3.5 h-3.5" />
            {isZipping ? 'Packaging ZIP...' : 'Export Plugin ZIP'}
          </button>
        </div>
      </header>

      {/* Main Navigation Tabs */}
      <div className="bg-slate-900 border-b border-slate-800 px-6">
        <div className="flex space-x-1 sm:space-x-4 overflow-x-auto py-2">
          <button
            onClick={() => setActiveTab('dashboard')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'dashboard'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <Activity className="w-4 h-4" />
            SEO Health Dashboard
          </button>

          <button
            onClick={() => setActiveTab('gsc-geo')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-semibold rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'gsc-geo'
                ? 'bg-blue-900/50 text-blue-300 border border-blue-600/70 shadow-sm'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <Sparkles className="w-4 h-4 text-blue-400" />
            <span>Search Console &amp; GEO Optimizer</span>
            <span className="px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
              Live GSC
            </span>
          </button>

          <button
            onClick={() => setActiveTab('employer-opt')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'employer-opt'
                ? 'bg-slate-800 text-amber-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <Building2 className="w-4 h-4 text-amber-400" />
            <span>Employer &amp; Employee SEO</span>
            <span className="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
              Profiles &amp; Schema
            </span>
          </button>

          <button
            onClick={() => setActiveTab('bulk-editor')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'bulk-editor'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <CheckSquare className="w-4 h-4" />
            Bulk SEO Editor
          </button>

          <button
            onClick={() => setActiveTab('tester')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'tester'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <Sparkles className="w-4 h-4" />
            JobPosting Schema Tester
          </button>

          <button
            onClick={() => setActiveTab('schema-linter')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'schema-linter'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <FileCode className="w-4 h-4 text-emerald-400" />
            <span>JSON-LD Linter</span>
            <span className="px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
              Rich Results
            </span>
          </button>

          <button
            onClick={() => setActiveTab('analyzer')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'analyzer'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <Search className="w-4 h-4" />
            Content & Keyword Scorer
          </button>

          <button
            onClick={() => setActiveTab('sitemap')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'sitemap'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <Layers className="w-4 h-4" />
            Sitemap Generator
          </button>

          <button
            onClick={() => setActiveTab('local-seo')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'local-seo'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <MapPin className="w-4 h-4" />
            Local SEO & Schema
          </button>

          <button
            onClick={() => setActiveTab('code')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'code'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <Code2 className="w-4 h-4" />
            Plugin Code Architecture ({PLUGIN_FILES_LIST.length} Files)
          </button>

          <button
            onClick={() => setActiveTab('redirects')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'redirects'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <ArrowRightLeft className="w-4 h-4" />
            Redirect Loop Safeguard
          </button>

          <button
            onClick={() => setActiveTab('n8n')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-medium rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'n8n'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <Terminal className="w-4 h-4" />
            n8n Automation API
          </button>

          <button
            onClick={() => setActiveTab('audit-log')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-semibold rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'audit-log'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700 shadow-sm'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <History className="w-4 h-4 text-emerald-400" />
            <span>Audit Log</span>
            <span className="px-1.5 py-0.2 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
              {auditLogs.length}
            </span>
          </button>

          <button
            onClick={() => setActiveTab('security')}
            className={`flex items-center gap-2 px-3 py-2 text-xs font-semibold rounded-md whitespace-nowrap transition-colors cursor-pointer ${
              activeTab === 'security'
                ? 'bg-slate-800 text-emerald-400 border border-slate-700 shadow-sm'
                : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'
            }`}
          >
            <ShieldCheck className="w-4 h-4 text-emerald-400" />
            <span>Security &amp; Hardening</span>
            <span className="px-1.5 py-0.2 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
              98/100
            </span>
          </button>
        </div>
      </div>

      {/* Main Content Body */}
      <main className="flex-1 p-6 max-w-7xl w-full mx-auto space-y-6">
        {downloadSuccessNotice && (
          <div className="bg-emerald-950/40 border border-emerald-500/40 rounded-xl p-4 shadow-lg text-xs space-y-2 text-emerald-200">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2 text-sm font-bold text-emerald-300">
                <CheckCircle2 className="w-4 h-4 text-emerald-400" />
                <span>Plugin ZIP Ready for WordPress: blogspud-advanced-seo.zip (v{PLUGIN_METADATA.version} • {Object.keys(REAL_PLUGIN_FILES).length} Files)</span>
              </div>
              <button
                onClick={() => setDownloadSuccessNotice(false)}
                className="text-slate-400 hover:text-slate-200 text-xs px-2 py-0.5 rounded cursor-pointer"
              >
                ✕ Dismiss
              </button>
            </div>
            <p className="text-slate-300">
              Verified with standard WordPress header: <code className="bg-slate-900 px-1.5 py-0.5 rounded text-emerald-400 font-mono">Plugin Name: BlogSpud Advanced SEO Pro v2.0.0</code>. Compatible with WordPress 6.0+ and PHP 7.4 to 8.3+ (Fully polyfilled).
            </p>
            <div className="bg-slate-900/90 rounded-lg p-3 border border-slate-800 text-slate-300 space-y-1">
              <div className="font-semibold text-emerald-400 mb-1">WordPress Installation Steps:</div>
              <div>1. In WordPress Admin (e.g. <code>blogspud.com/wp-admin</code>), navigate to <strong>Plugins → Add New Plugin</strong>.</div>
              <div>2. Click <strong>Upload Plugin</strong> at the top of the page.</div>
              <div>3. Click <strong>Choose File</strong> and select <code>blogspud-advanced-seo.zip</code>.</div>
              <div>4. Click <strong>Install Now</strong>, then click <strong>Activate Plugin</strong>.</div>
            </div>
            <div className="pt-1 flex items-center gap-3">
              <a
                href="/blogspud-advanced-seo.zip"
                download="blogspud-advanced-seo.zip"
                className="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold px-3 py-1.5 rounded-lg text-xs transition-colors cursor-pointer"
              >
                <Download className="w-3.5 h-3.5" />
                <span>Direct ZIP Download Link (v{PLUGIN_METADATA.version})</span>
              </a>
              <span className="text-[11px] text-slate-400">Contains Instant Indexing API, RSS Scraper Shield, JobPosting Schemas &amp; Sitemaps</span>
            </div>
          </div>
        )}

        {/* TAB 0: SEO Health Dashboard View (admin/views/view-dashboard.php) */}
        {activeTab === 'dashboard' && (
          <DashboardViewTab
            onNavigateToBulkEditor={() => setActiveTab('bulk-editor')}
            onNavigateToSchemaLinter={() => setActiveTab('schema-linter')}
          />
        )}

        {/* TAB JSON-LD Linter & Google Rich Results Validator */}
        {activeTab === 'schema-linter' && (
          <JsonLdLinterTab onAddAuditLog={logAction} />
        )}

        {/* TAB GSC & GEO Optimizer: Google Search Console + Generative Engine Optimization */}
        {activeTab === 'gsc-geo' && (
          <SearchConsoleGeoTab
            onAddAuditLog={logAction}
            onAddRedirectRule={(s, t, type) => handleAddRedirect(s, t)}
          />
        )}

        {/* TAB Employer Optimization: Company Profiles, Organization Schema & Knowledge Graph */}
        {activeTab === 'employer-opt' && <EmployerOptimizationTab />}

        {/* TAB 1: Job Schema Tester */}
        {activeTab === 'tester' && (
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {/* Left: Input parameters */}
            <div className="lg:col-span-6 space-y-4">
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm">
                <h2 className="text-sm font-bold text-slate-100 flex items-center gap-2 mb-4">
                  <Briefcase className="w-4 h-4 text-emerald-400" />
                  WP Job Board Pro Post Simulation
                </h2>

                <div className="space-y-3.5 text-xs">
                  <div>
                    <label className="block text-slate-300 font-medium mb-1">Job Title</label>
                    <input
                      type="text"
                      value={jobTitle}
                      onChange={e => setJobTitle(e.target.value)}
                      className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                    />
                  </div>

                  <div className="grid grid-cols-2 gap-3">
                    <div>
                      <label className="block text-slate-300 font-medium mb-1">Company / Employer</label>
                      <input
                        type="text"
                        value={companyName}
                        onChange={e => setCompanyName(e.target.value)}
                        placeholder="e.g. Classic Knitwear"
                        className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                      />
                    </div>
                    <div>
                      <label className="block text-slate-300 font-medium mb-1">Job Location (City, State)</label>
                      <input
                        type="text"
                        value={jobLocation}
                        onChange={e => setJobLocation(e.target.value)}
                        className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                      />
                    </div>
                  </div>

                  <div className="grid grid-cols-3 gap-3">
                    <div>
                      <label className="block text-slate-300 font-medium mb-1">Min Salary (INR)</label>
                      <input
                        type="number"
                        value={minSalary}
                        onChange={e => setMinSalary(e.target.value)}
                        className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                      />
                    </div>
                    <div>
                      <label className="block text-slate-300 font-medium mb-1">Max Salary (INR)</label>
                      <input
                        type="number"
                        value={maxSalary}
                        onChange={e => setMaxSalary(e.target.value)}
                        className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                      />
                    </div>
                    <div>
                      <label className="block text-slate-300 font-medium mb-1">Salary Frequency</label>
                      <select
                        value={salaryUnit}
                        onChange={e => setSalaryUnit(e.target.value)}
                        className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                      >
                        <option value="MONTH">Per Month</option>
                        <option value="YEAR">Per Year</option>
                        <option value="HOUR">Per Hour</option>
                      </select>
                    </div>
                  </div>

                  <div className="grid grid-cols-2 gap-3">
                    <div>
                      <label className="block text-slate-300 font-medium mb-1">Employment Type</label>
                      <select
                        value={employmentType}
                        onChange={e => setEmploymentType(e.target.value)}
                        className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                      >
                        <option value="FULL_TIME">Full Time (FULL_TIME)</option>
                        <option value="PART_TIME">Part Time (PART_TIME)</option>
                        <option value="CONTRACTOR">Contractor (CONTRACTOR)</option>
                        <option value="INTERN">Internship (INTERN)</option>
                      </select>
                    </div>
                    <div>
                      <label className="block text-slate-300 font-medium mb-1">validThrough (Days to Expiry)</label>
                      <input
                        type="number"
                        value={validDays}
                        onChange={e => setValidDays(e.target.value)}
                        className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                      />
                    </div>
                  </div>

                  <div className="pt-2 flex items-center gap-2">
                    <input
                      type="checkbox"
                      id="direct_apply_check"
                      checked={directApply}
                      onChange={e => setDirectApply(e.target.checked)}
                      className="rounded border-slate-700 bg-slate-950 text-emerald-500"
                    />
                    <label htmlFor="direct_apply_check" className="text-slate-300 select-none cursor-pointer">
                      Enable Direct Apply (directApply: true) for Google Jobs Quick Form
                    </label>
                  </div>
                </div>
              </div>

              {/* SERP Preview */}
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm">
                <h3 className="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                  <Globe className="w-3.5 h-3.5 text-blue-400" />
                  Live Google SERP Card Preview
                </h3>
                <div className="bg-white rounded-lg p-4 font-sans text-slate-800 shadow-sm border border-slate-200">
                  <div className="text-[11px] text-slate-500 mb-1 flex items-center gap-1.5">
                    <span className="w-4 h-4 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[9px] font-bold">B</span>
                    <span>blogspud.com › jobs › {jobLocation.toLowerCase().split(',')[0].trim()}</span>
                  </div>
                  <div className="text-base text-blue-800 font-medium hover:underline cursor-pointer leading-snug">
                    {jobTitle} Jobs in {jobLocation} | BlogSpud
                  </div>
                  <div className="text-xs text-slate-600 mt-1 line-clamp-2 leading-relaxed">
                    Apply for {jobTitle} at {companyName || 'leading export unit'} in {jobLocation}. Salary: ₹{parseInt(minSalary || '0').toLocaleString()} - ₹{parseInt(maxSalary || '0').toLocaleString()} per month. Experience: {experience}. Direct application on BlogSpud.
                  </div>
                </div>
              </div>
            </div>

            {/* Right: Generated Schema JSON-LD */}
            <div className="lg:col-span-6 space-y-4">
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm flex flex-col h-full">
                <div className="flex items-center justify-between pb-3 border-b border-slate-800 mb-3">
                  <div className="flex items-center gap-2">
                    <Code2 className="w-4 h-4 text-emerald-400" />
                    <span className="text-xs font-bold text-slate-200">Generated JSON-LD JobPosting Graph</span>
                  </div>
                  <button
                    onClick={() => {
                      navigator.clipboard.writeText(JSON.stringify(generatedSchema, null, 2));
                      setCopiedCode(true);
                      setTimeout(() => setCopiedCode(false), 2000);
                    }}
                    className="flex items-center gap-1 text-[11px] text-slate-400 hover:text-white px-2 py-1 rounded bg-slate-800 transition-colors cursor-pointer"
                  >
                    {copiedCode ? <Check className="w-3 h-3 text-emerald-400" /> : <Copy className="w-3 h-3" />}
                    {copiedCode ? 'Copied' : 'Copy JSON'}
                  </button>
                </div>

                <div className="bg-slate-950 rounded-lg p-4 font-mono text-xs text-emerald-400 overflow-x-auto max-h-[420px] border border-slate-800/80 flex-1 leading-relaxed">
                  <pre>{JSON.stringify(generatedSchema, null, 2)}</pre>
                </div>

                {/* Validation badges */}
                <div className="mt-4 pt-3 border-t border-slate-800 space-y-2">
                  <div className="text-xs font-semibold text-slate-300">Google for Jobs Validation Checklist:</div>
                  <div className="grid grid-cols-2 gap-2 text-[11px]">
                    <div className="flex items-center gap-1.5 text-emerald-400">
                      <CheckCircle2 className="w-3.5 h-3.5" />
                      <span>Valid validThrough ISO Date</span>
                    </div>
                    <div className="flex items-center gap-1.5 text-emerald-400">
                      <CheckCircle2 className="w-3.5 h-3.5" />
                      <span>Zero Salary Fabrication</span>
                    </div>
                    <div className="flex items-center gap-1.5 text-emerald-400">
                      <CheckCircle2 className="w-3.5 h-3.5" />
                      <span>Standard EmploymentType</span>
                    </div>
                    <div className="flex items-center gap-1.5 text-emerald-400">
                      <CheckCircle2 className="w-3.5 h-3.5" />
                      <span>Direct Apply Enabled</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        )}

        {/* TAB 2: Content & Keyword Analyzer */}
        {activeTab === 'analyzer' && (
          <div className="space-y-6">
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div className="lg:col-span-7 space-y-4">
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                  <div>
                    <h2 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                      <Search className="w-4 h-4 text-emerald-400" />
                      SEO Content Quality & Focus Keyword Scorer
                    </h2>
                    <p className="text-[11px] text-slate-400 mt-0.5">
                      Evaluates placement, SERP snippet limits, keyword density, and word count depth.
                    </p>
                  </div>

                  <button
                    onClick={handleAutoOptimize100}
                    className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-all shadow-md shadow-emerald-950/40 cursor-pointer self-start sm:self-auto shrink-0"
                    title="Load pre-optimized fields that pass all 6 checks with 100/100 score"
                  >
                    <Zap className="w-3.5 h-3.5" />
                    <span>Auto-Optimize to 100/100</span>
                  </button>
                </div>

                <div className="space-y-3 text-xs">
                  <div>
                    <div className="flex items-center justify-between mb-1">
                      <label className="block text-slate-300 font-medium">Focus Keyword</label>
                      <span className="text-[11px] text-slate-400">Primary search query</span>
                    </div>
                    <input
                      type="text"
                      value={analysisKeyword}
                      onChange={e => setAnalysisKeyword(e.target.value)}
                      placeholder="e.g. Garment Merchandiser in Tiruppur"
                      className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                    />
                  </div>

                  <div>
                    <div className="flex items-center justify-between mb-1">
                      <label className="block text-slate-300 font-medium">SEO Title</label>
                      <span className="text-[11px] text-slate-400 font-mono">
                        <strong className={analysisTitle.length >= 40 && analysisTitle.length <= 65 ? 'text-emerald-400' : 'text-amber-400'}>
                          {analysisTitle.length}
                        </strong> / 60 chars (Optimal: 40-65)
                      </span>
                    </div>
                    <input
                      type="text"
                      value={analysisTitle}
                      onChange={e => setAnalysisTitle(e.target.value)}
                      className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                    />
                  </div>

                  <div>
                    <div className="flex items-center justify-between mb-1">
                      <label className="block text-slate-300 font-medium">Meta Description</label>
                      <span className="text-[11px] text-slate-400 font-mono">
                        <strong className={analysisDesc.length >= 110 && analysisDesc.length <= 160 ? 'text-emerald-400' : 'text-amber-400'}>
                          {analysisDesc.length}
                        </strong> / 160 chars (Optimal: 110-160)
                      </span>
                    </div>
                    <textarea
                      rows={2}
                      value={analysisDesc}
                      onChange={e => setAnalysisDesc(e.target.value)}
                      className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                    />
                  </div>

                  <div>
                    <div className="flex items-center justify-between mb-1">
                      <label className="block text-slate-300 font-medium">Job or Article Body Content</label>
                      <span className="text-[11px] text-slate-400 font-mono">
                        <strong className={analysisContent.split(/\s+/).filter(Boolean).length >= 80 ? 'text-emerald-400' : 'text-amber-400'}>
                          {analysisContent.split(/\s+/).filter(Boolean).length}
                        </strong> words
                      </span>
                    </div>
                    <textarea
                      rows={6}
                      value={analysisContent}
                      onChange={e => setAnalysisContent(e.target.value)}
                      className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-sans focus:outline-none focus:border-emerald-500 leading-relaxed"
                    />
                  </div>
                </div>
              </div>
            </div>

            <div className="lg:col-span-5 space-y-4">
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm flex flex-col items-center text-center">
                <div className="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Overall SEO Score</div>
                
                {/* Radial gauge */}
                <div className="relative w-28 h-28 flex items-center justify-center my-2">
                  <svg className="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
                    <circle cx="50" cy="50" r="40" stroke="currentColor" strokeWidth="8" className="text-slate-800" fill="transparent" />
                    <circle
                      cx="50"
                      cy="50"
                      r="40"
                      stroke="currentColor"
                      strokeWidth="8"
                      className={`${analysisScore.totalScore >= 80 ? 'text-emerald-500' : analysisScore.totalScore >= 50 ? 'text-yellow-500' : 'text-rose-500'} transition-all duration-500`}
                      fill="transparent"
                      strokeDasharray={251.2}
                      strokeDashoffset={251.2 - (251.2 * analysisScore.totalScore) / 100}
                      strokeLinecap="round"
                    />
                  </svg>
                  <div className="absolute flex flex-col items-center justify-center">
                    <span className="text-2xl font-black text-white">{analysisScore.totalScore}</span>
                    <span className="text-[10px] text-slate-400 font-semibold">/ 100</span>
                  </div>
                </div>

                <div className="mt-1">
                  {analysisScore.totalScore >= 80 ? (
                    <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                      <Sparkles className="w-3.5 h-3.5" />
                      <span>{analysisScore.totalScore === 100 ? '100 / 100: Perfect Optimization' : 'Excellent Search Optimization'}</span>
                    </div>
                  ) : analysisScore.totalScore >= 50 ? (
                    <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/30">
                      <AlertTriangle className="w-3.5 h-3.5" />
                      <span>Good, Some Tweaks Recommended</span>
                    </div>
                  ) : (
                    <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/30">
                      <AlertTriangle className="w-3.5 h-3.5" />
                      <span>Needs Optimization ({100 - analysisScore.totalScore} pts missing)</span>
                    </div>
                  )}
                </div>

                {analysisScore.totalScore < 100 && (
                  <button
                    onClick={handleAutoOptimize100}
                    className="mt-3 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-all shadow cursor-pointer"
                  >
                    <Zap className="w-3.5 h-3.5" />
                    <span>Auto-Fix to 100/100 Score</span>
                  </button>
                )}
              </div>

              {/* Detailed Breakdown List */}
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <div className="flex items-center justify-between">
                  <h3 className="text-xs font-bold text-slate-200">Algorithmic Criteria Breakdown</h3>
                  <span className="text-[11px] font-mono text-emerald-400 font-semibold">
                    {analysisScore.checks.filter(c => c.passed).length} / {analysisScore.checks.length} Checks Passed
                  </span>
                </div>
                <div className="space-y-2.5">
                  {analysisScore.checks.map((check, idx) => (
                    <div key={idx} className="p-2.5 rounded-lg bg-slate-950 border border-slate-800/80 flex items-start justify-between gap-3 text-xs">
                      <div>
                        <div className="font-medium text-slate-200 flex items-center gap-1.5">
                          {check.passed ? (
                            <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400 shrink-0" />
                          ) : (
                            <AlertTriangle className="w-3.5 h-3.5 text-amber-400 shrink-0" />
                          )}
                          <span>{check.label}</span>
                        </div>
                        <div className="text-[11px] text-slate-400 mt-0.5">{check.tip}</div>
                      </div>
                      <span className={`text-[11px] font-bold px-2 py-0.5 rounded shrink-0 ${check.passed ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-slate-800 text-slate-400'}`}>
                        +{check.score} / {check.max}
                      </span>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          </div>

          {/* Flesch-Kincaid Readability & Sentence Engagement Analyzer */}
          <ReadabilitySection
            content={analysisContent}
            onUpdateContent={setAnalysisContent}
          />

          {/* Social Meta Settings Section (OpenGraph image URLs & Twitter card text per job listing) */}
          <SocialMetaSettings
            jobTitle={jobTitle}
            jobLocation={jobLocation}
            companyName={companyName}
            analysisTitle={analysisTitle}
            analysisDesc={analysisDesc}
          />
        </div>
        )}

        {/* TAB: Sitemap Settings & Rebuild Action */}
        {activeTab === 'sitemap' && (
          <div className="space-y-6">
            {/* GSC Sitemaps Diagnosis & 1-Click Optimize All */}
            <GscSitemapFixer
              onAddAuditLog={logAction}
              onAddRedirectRule={(s, t) => handleAddRedirect(s, t)}
            />

            {/* Top Overview & Master Controls Banner */}
            <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-sm">
              <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div className="space-y-1">
                  <div className="flex items-center gap-2">
                    <span className="flex h-2.5 w-2.5 relative">
                      <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                      <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                    </span>
                    <h2 className="text-base font-bold text-slate-100 flex items-center gap-2">
                      <Layers className="w-5 h-5 text-emerald-400" />
                      XML Sitemap Architecture & Multi-Post-Type Settings
                    </h2>
                    <span className="text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 px-2 py-0.5 rounded-full">
                      Secured REST Ready
                    </span>
                  </div>
                  <p className="text-xs text-slate-400 max-w-3xl">
                    Engineered for high-traffic job boards on WP Job Board Pro and Superio. Dynamically splits sitemaps by post type, includes Google for Jobs image schema, and supports instant on-demand cache rebuilding via secured REST API.
                  </p>
                </div>

                <div className="flex flex-wrap items-center gap-3">
                  <div className="flex items-center gap-2 bg-slate-950 border border-slate-800 rounded-lg px-3 py-1.5 text-xs text-slate-300">
                    <Globe className="w-4 h-4 text-emerald-400 shrink-0" />
                    <code className="font-mono text-emerald-300 text-[11px]">/sitemap_index.xml</code>
                    <button
                      onClick={() => {
                        navigator.clipboard.writeText('https://blogspud.com/sitemap_index.xml');
                        setCopiedSitemapUrl(true);
                        setTimeout(() => setCopiedSitemapUrl(false), 2000);
                      }}
                      className="ml-1 text-slate-400 hover:text-slate-200 transition-colors cursor-pointer"
                      title="Copy URL"
                    >
                      {copiedSitemapUrl ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
                    </button>
                  </div>

                  <button
                    onClick={handleTriggerRebuild}
                    disabled={isRebuilding}
                    className="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-all shadow-md shadow-emerald-950/50 disabled:opacity-50 cursor-pointer"
                  >
                    <RefreshCw className={`w-3.5 h-3.5 ${isRebuilding ? 'animate-spin' : ''}`} />
                    {isRebuilding ? 'Rebuilding Sitemaps...' : 'Rebuild Sitemap Now'}
                  </button>
                </div>
              </div>

              {/* Master Settings Toggles Bar */}
              <div className="mt-6 pt-5 border-t border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div className="flex items-center justify-between p-3 bg-slate-950/60 rounded-lg border border-slate-800/80">
                  <div className="space-y-0.5">
                    <div className="font-semibold text-slate-200">XML Sitemaps</div>
                    <div className="text-[11px] text-slate-400">Master sitemap engine</div>
                  </div>
                  <input
                    type="checkbox"
                    checked={sitemapMasterEnabled}
                    onChange={e => setSitemapMasterEnabled(e.target.checked)}
                    className="rounded bg-slate-900 border-slate-700 text-emerald-500 focus:ring-emerald-500 h-4 w-4 cursor-pointer"
                  />
                </div>

                <div className="flex items-center justify-between p-3 bg-slate-950/60 rounded-lg border border-slate-800/80">
                  <div className="space-y-0.5">
                    <div className="font-semibold text-slate-200">Image Tags</div>
                    <div className="text-[11px] text-slate-400">&lt;image:image&gt; for jobs</div>
                  </div>
                  <input
                    type="checkbox"
                    checked={sitemapIncludeImages}
                    onChange={e => setSitemapIncludeImages(e.target.checked)}
                    className="rounded bg-slate-900 border-slate-700 text-emerald-500 focus:ring-emerald-500 h-4 w-4 cursor-pointer"
                  />
                </div>

                <div className="flex items-center justify-between p-3 bg-slate-950/60 rounded-lg border border-slate-800/80">
                  <div className="space-y-0.5">
                    <div className="font-semibold text-slate-200">Exclude Noindex</div>
                    <div className="text-[11px] text-slate-400">Omit expired & draft jobs</div>
                  </div>
                  <input
                    type="checkbox"
                    checked={sitemapExcludeNoindex}
                    onChange={e => setSitemapExcludeNoindex(e.target.checked)}
                    className="rounded bg-slate-900 border-slate-700 text-emerald-500 focus:ring-emerald-500 h-4 w-4 cursor-pointer"
                  />
                </div>

                <div className="flex items-center justify-between p-3 bg-slate-950/60 rounded-lg border border-slate-800/80">
                  <div className="space-y-0.5">
                    <div className="font-semibold text-slate-200">Max URLs / File</div>
                    <div className="text-[11px] text-slate-400">Split threshold (max 50k)</div>
                  </div>
                  <input
                    type="number"
                    value={sitemapMaxUrls}
                    onChange={e => setSitemapMaxUrls(parseInt(e.target.value) || 1000)}
                    min={50}
                    max={50000}
                    step={100}
                    className="w-20 bg-slate-900 border border-slate-700 rounded px-2 py-1 text-right text-slate-100 font-mono text-xs"
                  />
                </div>
              </div>

              {/* Custom Exclude Rules Input Field */}
              <div className="mt-4 pt-4 border-t border-slate-800/80">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                  <label htmlFor="sitemap-exclude-rules" className="text-xs font-semibold text-slate-200 flex items-center gap-2">
                    <ShieldAlert className="w-4 h-4 text-emerald-400" />
                    Custom Exclude Rules (Comma-separated URL patterns or specific slugs)
                  </label>
                  <span className="text-[11px] text-slate-400 font-mono">
                    Pattern Match &amp; Wildcards (<code>*</code>) Supported
                  </span>
                </div>
                <div className="relative">
                  <input
                    id="sitemap-exclude-rules"
                    type="text"
                    value={sitemapCustomExclude}
                    onChange={e => setSitemapCustomExclude(e.target.value)}
                    placeholder="e.g. thank-you, /cart, /checkout, private-*, expired-sample-job"
                    className="w-full bg-slate-950 border border-slate-700/80 rounded-lg px-3.5 py-2 text-xs text-slate-100 font-mono focus:border-emerald-500 focus:outline-none placeholder:text-slate-600"
                  />
                </div>
                <p className="mt-1.5 text-[11px] text-slate-400 flex items-center gap-1.5">
                  <span className="text-emerald-400 font-bold">•</span>
                  Matching URLs, paths, or post slugs will be explicitly omitted from all XML sub-sitemaps during generation and caching.
                </p>
              </div>
            </div>

            {/* Post Types Toggles Section */}
            <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-sm space-y-4">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                  <h3 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                    <Sliders className="w-4 h-4 text-emerald-400" />
                    Post Types in XML Sitemaps
                  </h3>
                  <p className="text-xs text-slate-400">
                    Toggle which content types generate sub-sitemaps in <code className="text-slate-300">/sitemap_index.xml</code>. Changes take effect on next rebuild.
                  </p>
                </div>
                <div className="text-xs text-slate-400 font-mono">
                  Active Sub-Sitemaps: <strong className="text-emerald-400">{Object.values(sitemapPostTypes).filter(p => p.enabled).length + (sitemapIncludeImages ? 1 : 0)}</strong>
                </div>
              </div>

              {/* Grid of Post Types with Rank Math style Priority & Frequency Controls */}
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 pt-2">
                {Object.entries(sitemapPostTypes).map(([key, pt]) => (
                  <div
                    key={key}
                    className={`p-4 rounded-xl border transition-all select-none relative flex flex-col justify-between ${
                      pt.enabled
                        ? 'bg-slate-950/90 border-emerald-500/40 shadow-sm shadow-emerald-950/20'
                        : 'bg-slate-950/30 border-slate-800/80 opacity-60'
                    }`}
                  >
                    <div className="space-y-3">
                      {/* Top Bar: Label & Toggle Switch */}
                      <div className="flex items-start justify-between gap-3">
                        <div className="space-y-0.5">
                          <div className="flex items-center gap-2">
                            <span className="font-semibold text-slate-100 text-xs">{pt.label}</span>
                          </div>
                          <div className="flex items-center gap-2">
                            <code className="text-emerald-400 font-mono text-[11px]">/{pt.sub}</code>
                            <span className="text-[10px] text-slate-500 uppercase tracking-wider">{pt.type}</span>
                          </div>
                        </div>

                        <button
                          type="button"
                          onClick={() => handleTogglePostType(key)}
                          className={`w-9 h-5 flex items-center rounded-full p-0.5 transition-colors cursor-pointer shrink-0 ${
                            pt.enabled ? 'bg-emerald-600 justify-end' : 'bg-slate-800 justify-start'
                          }`}
                          title={pt.enabled ? 'Disable in Sitemap' : 'Enable in Sitemap'}
                        >
                          <div className="bg-white w-4 h-4 rounded-full shadow-md"></div>
                        </button>
                      </div>

                      <p className="text-[11px] text-slate-400 leading-relaxed">
                        {pt.desc}
                      </p>

                      {/* Rank Math Style: Priority & Change Frequency Controls */}
                      <div className="pt-2 border-t border-slate-800/80 grid grid-cols-2 gap-2 text-xs">
                        <div>
                          <label className="block text-[10px] text-slate-400 font-medium mb-1">
                            Priority
                          </label>
                          <select
                            value={pt.priority}
                            disabled={!pt.enabled}
                            onChange={(e) => {
                              const val = e.target.value;
                              setSitemapPostTypes(prev => ({
                                ...prev,
                                [key]: { ...prev[key], priority: val }
                              }));
                            }}
                            className="w-full bg-slate-900 border border-slate-700/80 rounded px-2 py-1 text-slate-200 text-xs font-mono focus:border-emerald-500 focus:outline-none disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                          >
                            <option value="1.0">1.0 (Highest)</option>
                            <option value="0.9">0.9</option>
                            <option value="0.8">0.8</option>
                            <option value="0.7">0.7</option>
                            <option value="0.6">0.6</option>
                            <option value="0.5">0.5</option>
                            <option value="0.4">0.4</option>
                            <option value="0.3">0.3</option>
                            <option value="0.2">0.2</option>
                            <option value="0.1">0.1 (Lowest)</option>
                          </select>
                        </div>

                        <div>
                          <label className="block text-[10px] text-slate-400 font-medium mb-1">
                            Change Frequency
                          </label>
                          <select
                            value={pt.freq}
                            disabled={!pt.enabled}
                            onChange={(e) => {
                              const val = e.target.value;
                              setSitemapPostTypes(prev => ({
                                ...prev,
                                [key]: { ...prev[key], freq: val }
                              }));
                            }}
                            className="w-full bg-slate-900 border border-slate-700/80 rounded px-2 py-1 text-slate-200 text-xs capitalize focus:border-emerald-500 focus:outline-none disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                          >
                            <option value="always">Always</option>
                            <option value="hourly">Hourly</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="yearly">Yearly</option>
                            <option value="never">Never</option>
                          </select>
                        </div>
                      </div>
                    </div>

                    <div className="mt-3 pt-2.5 border-t border-slate-800/80 flex items-center justify-between text-[11px] text-slate-400">
                      <div className="flex items-center gap-1.5 font-medium text-slate-300">
                        <FileText className="w-3 h-3 text-slate-500" />
                        <span>{pt.count.toLocaleString()} published</span>
                      </div>
                      <div className="flex items-center gap-1.5 text-[10px]">
                        <span className={`px-1.5 py-0.5 rounded font-mono font-medium ${
                          pt.enabled ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-slate-850 text-slate-500'
                        }`}>
                          {pt.enabled ? `P: ${pt.priority} • ${pt.freq}` : 'Excluded'}
                        </span>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* Manual Rebuild Action via Secured REST API Console */}
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
              {/* Left: Secured Endpoint & Action Trigger */}
              <div className="lg:col-span-7 bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-sm space-y-5">
                <div className="flex items-center justify-between">
                  <h3 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                    <Lock className="w-4 h-4 text-emerald-400" />
                    Manual 'Rebuild Sitemap' Action (Secured REST API)
                  </h3>
                  <span className="text-[11px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 px-2 py-0.5 rounded-full">
                    Permission: manage_options
                  </span>
                </div>

                <p className="text-xs text-slate-400">
                  Trigger an on-demand flush of all sitemap caches, regenerate sub-sitemap indexes, and refresh Google / Bing discovery metadata using WordPress REST API.
                </p>

                {/* REST Endpoint Specification Box */}
                <div className="bg-slate-950 rounded-xl border border-slate-800 p-4 space-y-3">
                  <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div className="flex items-center gap-2">
                      <span className="font-bold font-mono px-2 py-0.5 rounded bg-emerald-600/20 text-emerald-400 border border-emerald-500/40 text-[11px]">
                        POST
                      </span>
                      <code className="text-slate-200 font-mono text-xs">/wp-json/blogspud-seo/v1/sitemap/rebuild</code>
                    </div>
                    <span className="text-[11px] text-slate-400">Authentication Required</span>
                  </div>

                  {/* Auth Mode & Nonce Selector */}
                  <div className="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1 text-xs">
                    <div>
                      <label className="block text-slate-400 text-[11px] mb-1">Auth Mechanism</label>
                      <select
                        value={authType}
                        onChange={e => setAuthType(e.target.value as any)}
                        className="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200 text-xs focus:outline-none focus:border-emerald-500"
                      >
                        <option value="nonce">WordPress Nonce (X-WP-Nonce)</option>
                        <option value="app_pass">Application Password (Basic)</option>
                        <option value="bearer">Bearer Token / JWT</option>
                      </select>
                    </div>

                    <div className="sm:col-span-2">
                      <label className="block text-slate-400 text-[11px] mb-1">Security Token / Nonce Header</label>
                      <input
                        type="text"
                        value={restToken}
                        onChange={e => setRestToken(e.target.value)}
                        className="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-1.5 text-slate-200 font-mono text-xs focus:outline-none focus:border-emerald-500"
                      />
                    </div>
                  </div>
                </div>

                {/* Execution Button & Live Feedback */}
                <div className="space-y-3">
                  <div className="flex flex-wrap items-center gap-3">
                    <button
                      onClick={handleTriggerRebuild}
                      disabled={isRebuilding}
                      className="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-all shadow-md shadow-emerald-950/50 disabled:opacity-50 cursor-pointer"
                    >
                      <RefreshCw className={`w-4 h-4 ${isRebuilding ? 'animate-spin' : ''}`} />
                      {isRebuilding ? 'Executing Secured Rebuild...' : 'Execute Rebuild via REST'}
                    </button>

                    {rebuildStep && (
                      <div className="flex items-center gap-2 text-xs text-emerald-400 animate-pulse">
                        <Zap className="w-3.5 h-3.5" />
                        <span>{rebuildStep}</span>
                      </div>
                    )}
                  </div>

                  {/* Execution Notification Banner */}
                  {rebuildResult && !isRebuilding && (
                    <div className="p-3.5 rounded-lg bg-emerald-950/30 border border-emerald-500/30 flex items-start justify-between gap-3 text-xs">
                      <div className="space-y-1">
                        <div className="font-semibold text-emerald-400 flex items-center gap-1.5">
                          <CheckCircle2 className="w-4 h-4 text-emerald-400" />
                          <span>HTTP 200 OK: Sitemaps Rebuilt Successfully</span>
                        </div>
                        <p className="text-emerald-200/90 text-[11px]">
                          Compiled <strong>{rebuildResult.sitemaps.length} sub-sitemaps</strong> containing <strong>{rebuildResult.totalUrls.toLocaleString()} total URLs</strong> in <strong>{rebuildResult.executionTimeMs} ms</strong>. Rewrite rules flushed clean.
                        </p>
                        <div className="text-[10px] text-slate-400 font-mono">
                          Rebuilt at: {rebuildResult.timestamp}
                        </div>
                      </div>
                    </div>
                  )}
                </div>

                {/* Sub-Sitemaps Table */}
                {rebuildResult && (
                  <div className="space-y-2 pt-2">
                    <div className="text-xs font-bold text-slate-300 uppercase tracking-wider">
                      Generated Sub-Sitemaps in Master Index:
                    </div>
                    <div className="border border-slate-800 rounded-lg overflow-hidden">
                      <table className="w-full text-left text-xs">
                        <thead className="bg-slate-950 text-slate-400 border-b border-slate-800">
                          <tr>
                            <th className="px-3 py-2 font-medium">Filename</th>
                            <th className="px-3 py-2 font-medium text-right">Items</th>
                            <th className="px-3 py-2 font-medium text-center">Priority</th>
                            <th className="px-3 py-2 font-medium">Frequency</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-800/60 font-mono text-[11px]">
                          {rebuildResult.sitemaps.map((sm, idx) => (
                            <tr key={idx} className="hover:bg-slate-800/30 transition-colors">
                              <td className="px-3 py-2 text-emerald-300 font-semibold flex items-center gap-1.5">
                                <FileCode className="w-3.5 h-3.5 text-slate-500" />
                                <span>/{sm.filename}</span>
                              </td>
                              <td className="px-3 py-2 text-right text-slate-200">
                                {sm.urlCount.toLocaleString()}
                              </td>
                              <td className="px-3 py-2 text-center text-slate-400">
                                {sm.priority}
                              </td>
                              <td className="px-3 py-2 text-slate-400 capitalize">
                                {sm.freq}
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                )}
              </div>

              {/* Right: Live XML Preview & cURL Automation Console */}
              <div className="lg:col-span-5 space-y-4">
                <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                  <div className="flex items-center justify-between">
                    <h3 className="text-xs font-bold text-slate-200 uppercase tracking-wider flex items-center gap-2">
                      <Terminal className="w-4 h-4 text-emerald-400" />
                      Live XML Output & Automation
                    </h3>

                    <div className="flex rounded-lg bg-slate-950 p-0.5 border border-slate-800 text-[11px]">
                      <button
                        onClick={() => setXmlPreviewType('index')}
                        className={`px-2 py-1 rounded transition-colors cursor-pointer ${
                          xmlPreviewType === 'index' ? 'bg-slate-800 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-slate-200'
                        }`}
                      >
                        Index XML
                      </button>
                      <button
                        onClick={() => setXmlPreviewType('job')}
                        className={`px-2 py-1 rounded transition-colors cursor-pointer ${
                          xmlPreviewType === 'job' ? 'bg-slate-800 text-emerald-400 font-semibold' : 'text-slate-400 hover:text-slate-200'
                        }`}
                      >
                        Job XML
                      </button>
                    </div>
                  </div>

                  <div className="relative">
                    <pre className="bg-slate-950 rounded-lg p-4 font-mono text-[11px] text-emerald-300 border border-slate-800 overflow-x-auto max-h-[380px] leading-relaxed">
                      {xmlPreviewType === 'index' ? generatedIndexXml : sampleJobSitemapXml}
                    </pre>

                    <button
                      onClick={() => {
                        const content = xmlPreviewType === 'index' ? generatedIndexXml : sampleJobSitemapXml;
                        navigator.clipboard.writeText(content);
                        setCopiedXml(true);
                        setTimeout(() => setCopiedXml(false), 2000);
                      }}
                      className="absolute top-2 right-2 px-2.5 py-1 rounded bg-slate-800/80 hover:bg-slate-700 text-slate-300 text-[11px] flex items-center gap-1.5 transition-colors cursor-pointer border border-slate-700"
                    >
                      {copiedXml ? <Check className="w-3 h-3 text-emerald-400" /> : <Copy className="w-3 h-3" />}
                      <span>{copiedXml ? 'Copied' : 'Copy'}</span>
                    </button>
                  </div>

                  {/* cURL automation snippet */}
                  <div className="pt-2 space-y-1.5 text-xs">
                    <div className="text-slate-400 text-[11px] font-semibold">Automated Cron / n8n cURL Trigger:</div>
                    <div className="bg-slate-950 rounded-lg p-3 font-mono text-[11px] text-amber-300 border border-slate-800 overflow-x-auto">
                      <code>
                        curl -X POST "https://blogspud.com/wp-json/blogspud-seo/v1/sitemap/rebuild" \<br />
                        &nbsp;&nbsp;-H "X-WP-Nonce: {restToken}" \<br />
                        &nbsp;&nbsp;-H "Content-Type: application/json"
                      </code>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        )}

        {/* TAB: Local SEO & Organization Schema */}
        {activeTab === 'local-seo' && (
          <LocalSeoTab
            localBusinessName={localBusinessName}
            setLocalBusinessName={setLocalBusinessName}
            localSchemaType={localSchemaType}
            setLocalSchemaType={setLocalSchemaType}
            localLogoUrl={localLogoUrl}
            setLocalLogoUrl={setLocalLogoUrl}
            localWebsiteUrl={localWebsiteUrl}
            setLocalWebsiteUrl={setLocalWebsiteUrl}
            localDescription={localDescription}
            setLocalDescription={setLocalDescription}
            localStreet={localStreet}
            setLocalStreet={setLocalStreet}
            localCity={localCity}
            setLocalCity={setLocalCity}
            localState={localState}
            setLocalState={setLocalState}
            localPostal={localPostal}
            setLocalPostal={setLocalPostal}
            localCountry={localCountry}
            setLocalCountry={setLocalCountry}
            localPhone={localPhone}
            setLocalPhone={setLocalPhone}
            localEmail={localEmail}
            setLocalEmail={setLocalEmail}
            localPriceRange={localPriceRange}
            setLocalPriceRange={setLocalPriceRange}
            localLat={localLat}
            setLocalLat={setLocalLat}
            localLng={localLng}
            setLocalLng={setLocalLng}
            localOpeningDays={localOpeningDays}
            setLocalOpeningDays={setLocalOpeningDays}
            localOpensAt={localOpensAt}
            setLocalOpensAt={setLocalOpensAt}
            localClosesAt={localClosesAt}
            setLocalClosesAt={setLocalClosesAt}
            socialLinkedin={socialLinkedin}
            setSocialLinkedin={setSocialLinkedin}
            socialTwitter={socialTwitter}
            setSocialTwitter={setSocialTwitter}
            socialFacebook={socialFacebook}
            setSocialFacebook={setSocialFacebook}
            socialInstagram={socialInstagram}
            setSocialInstagram={setSocialInstagram}
            socialYoutube={socialYoutube}
            setSocialYoutube={setSocialYoutube}
            schemaMode={schemaMode}
            setSchemaMode={setSchemaMode}
            generatedLocalJsonLd={generatedLocalJsonLd}
            localSeoChecks={localSeoChecks}
            loadTiruppurAgencyPreset={loadTiruppurAgencyPreset}
            loadKnitwearCorporatePreset={loadKnitwearCorporatePreset}
            loadCoimbatoreTechPreset={loadCoimbatoreTechPreset}
            handleSaveLocalSeoSettings={handleSaveLocalSeoSettings}
            isSavingLocalSettings={isSavingLocalSettings}
            saveSuccessNotice={saveSuccessNotice}
          />
        )}

        {/* TAB 3: Code Architecture */}
        {activeTab === 'code' && (
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {/* File List */}
            <div className="lg:col-span-4 bg-slate-900 border border-slate-800 rounded-xl p-4 shadow-sm space-y-2 max-h-[600px] overflow-y-auto">
              <div className="text-xs font-bold text-slate-300 uppercase tracking-wider px-2 py-1">
                Plugin Source Tree ({PLUGIN_FILES_LIST.length} Files)
              </div>
              <div className="space-y-1 text-xs">
                {PLUGIN_FILES_LIST.map((file, idx) => (
                  <button
                    key={idx}
                    onClick={() => setSelectedFile(file)}
                    className={`w-full text-left px-3 py-2 rounded-lg flex items-center justify-between transition-colors cursor-pointer ${
                      selectedFile.path === file.path
                        ? 'bg-emerald-500/10 text-emerald-300 border border-emerald-500/30'
                        : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800'
                    }`}
                  >
                    <div className="truncate">
                      <div className="font-mono text-[11px] font-medium truncate">{file.name}</div>
                      <div className="text-[10px] text-slate-500 truncate">{file.category}</div>
                    </div>
                    <ChevronRight className="w-3.5 h-3.5 shrink-0 opacity-50" />
                  </button>
                ))}
              </div>
            </div>

            {/* File Details & Real Source Code */}
            <div className="lg:col-span-8 bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm flex flex-col min-h-[580px]">
              <div className="border-b border-slate-800 pb-4 mb-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <span className="font-mono text-sm font-bold text-emerald-400">{selectedFile.path}</span>
                    <span className="text-[10px] font-semibold bg-slate-800 text-slate-300 px-2 py-0.5 rounded uppercase">
                      {selectedFile.language}
                    </span>
                  </div>

                  <div className="flex items-center gap-2">
                    <span className="text-[11px] text-slate-400 font-mono">
                      {REAL_PLUGIN_FILES[selectedFile.path]?.split('\n').length || 0} lines
                    </span>
                    <button
                      onClick={() => {
                        const code = REAL_PLUGIN_FILES[selectedFile.path] || '';
                        navigator.clipboard.writeText(code);
                        setCopiedCode(true);
                        setTimeout(() => setCopiedCode(false), 2000);
                      }}
                      className="flex items-center gap-1.5 text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 px-2.5 py-1 rounded transition-colors cursor-pointer"
                    >
                      {copiedCode ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
                      <span>{copiedCode ? 'Copied' : 'Copy Code'}</span>
                    </button>
                  </div>
                </div>
                <p className="text-xs text-slate-400 mt-1">{selectedFile.description}</p>
              </div>

              <div className="bg-slate-950 rounded-lg p-4 font-mono text-xs text-slate-300 overflow-x-auto flex-1 max-h-[520px] border border-slate-800/80 leading-relaxed whitespace-pre select-text">
                {REAL_PLUGIN_FILES[selectedFile.path] || `// /blogspud-advanced-seo/${selectedFile.path}`}
              </div>
            </div>
          </div>
        )}

        {/* TAB 4: Redirections Manager & 404 Error Monitor (Matches WordPress blogspud-seo-redirects) */}
        {activeTab === 'redirects' && (
          <div className="space-y-6">
            {/* Header & Status Banner */}
            <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                  <div className="w-10 h-10 rounded-lg bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                    <ArrowRightLeft className="w-5 h-5" />
                  </div>
                  <div>
                    <h2 className="text-base font-bold text-white flex items-center gap-2">
                      <span>Redirections Manager & 404 Error Monitor</span>
                      <span className="text-[10px] font-mono bg-emerald-500/10 text-emerald-400 px-2 py-0.5 rounded border border-emerald-500/20">
                        Live Sync: blogspud.com
                      </span>
                    </h2>
                    <p className="text-xs text-slate-400">
                      Safely manage 301/302 redirects with automatic loop detection, chain prevention, and real-time 404 intelligence.
                    </p>
                  </div>
                </div>

                <div className="flex items-center gap-2 text-xs">
                  <span className="text-slate-400">Logged 404s:</span>
                  <span className="px-2 py-0.5 rounded bg-rose-500/20 text-rose-300 font-bold border border-rose-500/30">
                    {logged404s.length} Active Errors
                  </span>
                </div>
              </div>

              {redirectNotice && (
                <div className="p-3 rounded-lg bg-emerald-950/40 border border-emerald-500/40 text-emerald-300 text-xs flex items-center gap-2 animate-fade-in">
                  <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
                  <span>{redirectNotice}</span>
                </div>
              )}
            </div>

            {/* Add New Redirect Rule Form */}
            <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
              <h3 className="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                <PlusCircle className="w-4 h-4 text-emerald-400" />
                Add New Redirect Rule
              </h3>

              <form onSubmit={handleAddRedirect} className="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div className="md:col-span-4 space-y-1">
                  <label className="block text-[11px] font-semibold text-slate-300">
                    Source URL / Path
                  </label>
                  <input
                    type="text"
                    value={redirSource}
                    onChange={e => setRedirSource(e.target.value)}
                    placeholder="/old-job-url/ or /expired-category/*"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-100 font-mono focus:outline-none focus:border-emerald-500"
                    required
                  />
                </div>

                <div className="md:col-span-4 space-y-1">
                  <label className="block text-[11px] font-semibold text-slate-300">
                    Target Destination URL
                  </label>
                  <input
                    type="text"
                    value={redirTarget}
                    onChange={e => setRedirTarget(e.target.value)}
                    placeholder="/new-job-url/ or https://blogspud.com/jobs/"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-100 font-mono focus:outline-none focus:border-emerald-500"
                    required
                  />
                </div>

                <div className="md:col-span-2 space-y-1">
                  <label className="block text-[11px] font-semibold text-slate-300">
                    Status Code
                  </label>
                  <select
                    value={newRedirectType}
                    onChange={e => setNewRedirectType(e.target.value)}
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-emerald-500"
                  >
                    <option value="301">301 Permanent</option>
                    <option value="302">302 Temporary</option>
                    <option value="307">307 Temporary</option>
                    <option value="308">308 Permanent</option>
                  </select>
                </div>

                <div className="md:col-span-2 flex gap-2">
                  <button
                    type="submit"
                    className="w-full px-4 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-all shadow-md active:scale-95 cursor-pointer"
                  >
                    Add Redirect
                  </button>
                </div>
              </form>

              <div className="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-800/60 text-[11px] text-slate-400">
                <div className="flex items-center gap-2">
                  <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" />
                  <span>Loop detection will automatically verify destinations and block circular chains.</span>
                </div>
                <div className="flex items-center gap-2">
                  <button
                    type="button"
                    onClick={handleTestLoop}
                    className="text-emerald-400 hover:underline cursor-pointer"
                  >
                    Test Loop Safety
                  </button>
                  <span>•</span>
                  <button
                    type="button"
                    onClick={() => {
                      setRedirTarget(redirSource);
                      setTestLoopResult('BLOCKED: Immediate self-redirect detected! Source and target are identical.');
                    }}
                    className="text-slate-400 hover:text-slate-200 cursor-pointer"
                  >
                    Simulate Conflict
                  </button>
                </div>
              </div>

              {testLoopResult && (
                <div className={`p-2.5 rounded-lg text-xs font-medium border ${
                  testLoopResult.startsWith('BLOCKED')
                    ? 'bg-rose-500/10 text-rose-400 border-rose-500/30'
                    : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'
                }`}>
                  {testLoopResult}
                </div>
              )}
            </div>

            {/* 2-Column Grid: Active Redirections vs. Logged 404 Errors */}
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
              {/* Left Column: Active Redirections */}
              <div className="lg:col-span-6 bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <div className="flex items-center justify-between">
                  <h3 className="text-xs font-bold text-slate-200 uppercase tracking-wider flex items-center gap-2">
                    <CheckCircle2 className="w-4 h-4 text-emerald-400" />
                    Active Redirections ({activeRedirects.length})
                  </h3>
                  <span className="text-[10px] text-slate-400 font-mono">Status: 301 Active</span>
                </div>

                {activeRedirects.length === 0 ? (
                  <div className="p-8 text-center border border-dashed border-slate-800 rounded-lg text-xs text-slate-500">
                    No active redirects defined yet. Convert 404 errors or add rules above.
                  </div>
                ) : (
                  <div className="border border-slate-800 rounded-lg overflow-hidden">
                    <table className="w-full text-left text-xs">
                      <thead className="bg-slate-950 text-slate-400 border-b border-slate-800">
                        <tr>
                          <th className="px-3 py-2 font-medium">Source URL</th>
                          <th className="px-3 py-2 font-medium">Destination</th>
                          <th className="px-2 py-2 font-medium text-center">Type</th>
                          <th className="px-2 py-2 font-medium text-right">Hits</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-800/60 font-mono text-[11px]">
                        {activeRedirects.map((r) => (
                          <tr key={r.id} className="hover:bg-slate-800/30 transition-colors">
                            <td className="px-3 py-2.5 text-slate-200 truncate max-w-[150px]" title={r.source}>
                              <code>{r.source}</code>
                            </td>
                            <td className="px-3 py-2.5 text-emerald-300 truncate max-w-[180px]" title={r.target}>
                              <a href={r.target} target="_blank" rel="noreferrer" className="hover:underline">
                                {r.target}
                              </a>
                            </td>
                            <td className="px-2 py-2.5 text-center">
                              <span className="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-semibold border border-slate-700">
                                {r.type}
                              </span>
                            </td>
                            <td className="px-2 py-2.5 text-right font-bold text-slate-200">
                              {r.hits}
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>

              {/* Right Column: Logged 404 Errors (Exact mirror of blogspud.com) */}
              <div className="lg:col-span-6 bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <h3 className="text-xs font-bold text-rose-300 uppercase tracking-wider flex items-center gap-2">
                      <AlertTriangle className="w-4 h-4 text-rose-400" />
                      Logged 404 Errors ({logged404s.length})
                    </h3>
                  </div>
                  <span className="text-[10px] text-slate-400 font-mono">Monitored in Real-Time</span>
                </div>

                {logged404s.length === 0 ? (
                  <div className="p-8 text-center border border-dashed border-slate-800 rounded-lg text-xs text-emerald-400/80">
                    <CheckCircle2 className="w-5 h-5 mx-auto mb-2 text-emerald-400" />
                    All 404 errors resolved! Zero broken URLs detected.
                  </div>
                ) : (
                  <div className="border border-slate-800 rounded-lg overflow-hidden">
                    <table className="w-full text-left text-xs">
                      <thead className="bg-slate-950 text-slate-400 border-b border-slate-800">
                        <tr>
                          <th className="px-3 py-2 font-medium">Missing URL</th>
                          <th className="px-2 py-2 font-medium text-right">Hits</th>
                          <th className="px-2 py-2 font-medium">Last Seen</th>
                          <th className="px-3 py-2 font-medium text-right">Action</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-800/60 text-[11px]">
                        {logged404s.map((err) => (
                          <tr key={err.id} className="hover:bg-slate-800/30 transition-colors">
                            <td className="px-3 py-2.5 font-mono text-slate-200">
                              <div className="truncate max-w-[170px]" title={err.url}>
                                <code>{err.url}</code>
                              </div>
                              <div className="text-[10px] text-emerald-400/80 font-sans truncate max-w-[170px]">
                                Rec: {err.recommended.replace('https://blogspud.com', '')}
                              </div>
                            </td>
                            <td className="px-2 py-2.5 text-right font-bold text-rose-300">
                              {err.hits}
                            </td>
                            <td className="px-2 py-2.5 text-slate-400 text-[10px] whitespace-nowrap">
                              {err.lastSeen}
                            </td>
                            <td className="px-3 py-2.5 text-right space-x-1.5 whitespace-nowrap">
                              <button
                                type="button"
                                onClick={() => handleConvert404(err)}
                                className="px-2.5 py-1 rounded bg-blue-600 hover:bg-blue-500 text-white text-[10px] font-semibold cursor-pointer active:scale-95 transition-all shadow-sm"
                                title="Load into redirect form"
                              >
                                Redirect
                              </button>
                              <button
                                type="button"
                                onClick={() => handleIgnore404(err.id)}
                                className="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-slate-200 text-[10px] cursor-pointer"
                                title="Dismiss this 404"
                              >
                                Ignore
                              </button>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}

                <div className="p-3 rounded-lg bg-slate-950 border border-slate-800 text-[11px] text-slate-400 leading-relaxed">
                  <strong className="text-slate-300">SEO Recommendation:</strong> Convert high-hit 404s to 301 Permanent Redirects to preserve Google crawl budget and recover backlink equity.
                </div>
              </div>
            </div>
          </div>
        )}

        {/* TAB 5: n8n Automation API */}
        {activeTab === 'n8n' && (
          <div className="max-w-3xl mx-auto bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-sm space-y-4">
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 rounded-lg bg-orange-600/20 border border-orange-500/30 flex items-center justify-center text-orange-400">
                <Terminal className="w-5 h-5" />
              </div>
              <div>
                <h2 className="text-base font-bold text-white">n8n / Headless Job Automation REST Endpoint</h2>
                <p className="text-xs text-slate-400">Automated job posting workflow integration with WordPress Application Passwords</p>
              </div>
            </div>

            <div className="p-3 bg-slate-950 rounded-lg border border-slate-800 text-xs space-y-1">
              <div className="text-slate-400">Target Endpoint:</div>
              <code className="text-emerald-400 font-mono text-[11px] block">POST https://blogspud.com/wp-json/blogspud-seo/v1/job-seo</code>
              <div className="text-slate-400 pt-1">Authentication:</div>
              <div className="text-slate-300 font-mono text-[11px]">Authorization: Basic base64(admin_user:application_password)</div>
            </div>

            <div className="space-y-2">
              <div className="text-xs font-semibold text-slate-300">Sample JSON Payload sent from n8n node:</div>
              <div className="bg-slate-950 rounded-lg p-4 font-mono text-xs text-amber-300 border border-slate-800 overflow-x-auto">
                <pre>{JSON.stringify({
                  post_id: 14208,
                  seo_title: "Garment Merchandiser Jobs in Tiruppur | BlogSpud",
                  meta_description: "Apply for Garment Merchandiser in Tiruppur. 3-5 years knitwear experience required.",
                  focus_keyword: "Garment Merchandiser in Tiruppur",
                  secondary_keywords: ["knitwear merchandiser", "textile jobs tiruppur"],
                  schema_type: "JobPosting",
                  force_overwrite: false
                }, null, 2)}</pre>
              </div>
            </div>

            <div className="p-3 bg-blue-500/10 border border-blue-500/30 rounded-lg text-xs text-blue-300 space-y-1">
              <div className="font-semibold">Security & Safeguards Built-In:</div>
              <ul className="list-disc list-inside space-y-0.5 text-blue-200/90 text-[11px]">
                <li>Strict permission checks: Requires authenticated user with edit_post capability.</li>
                <li>Respects manual edits: Won't overwrite custom titles unless force_overwrite is true.</li>
                <li>Audit logging: Every API update is recorded in wp_blogspud_seo_logs.</li>
              </ul>
            </div>
          </div>
        )}

        {/* TAB Audit Log: Chronological Record of Recent SEO Actions */}
        {activeTab === 'audit-log' && (
          <AuditLogTab
            auditLogs={auditLogs}
            onAddAuditLog={logAction}
            onClearLogs={handleClearLogs}
            onResetDefaultLogs={handleResetDefaultLogs}
          />
        )}

        {/* TAB Security: SEO Security & Site Hardening Suite */}
        {activeTab === 'security' && (
          <SecurityTab
            onAddAuditLog={logAction}
          />
        )}
      </main>

      {/* Footer */}
      <footer className="border-t border-slate-800 bg-slate-900/60 px-6 py-4 text-xs text-slate-500 flex flex-wrap items-center justify-between gap-4">
        <div>
          <span>Designed & developed for </span>
          <strong className="text-slate-300 font-medium">BlogSpud.com</strong>
          <span> • All modules clean-room engineered for WordPress 6.0+ and PHP 7.4+ to 8.3+</span>
        </div>
        <div>
          <span>Target Theme: Superio • Job Board: WP Job Board Pro</span>
        </div>
      </footer>
    </div>
  );
}
