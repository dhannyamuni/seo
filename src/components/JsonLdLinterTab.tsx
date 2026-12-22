import React, { useMemo, useState } from 'react';
import {
  CheckCircle2,
  AlertTriangle,
  XCircle,
  Code2,
  ExternalLink,
  Copy,
  Check,
  Sparkles,
  Globe,
  RefreshCw,
  FileJson,
  ShieldCheck,
  Info,
  Terminal,
  Trash2
} from 'lucide-react';
import type { AuditLogEntry } from './AuditLogTab';

interface LintIssue {
  field: string;
  entity: string;
  message: string;
  fix: string;
}

interface LintResult {
  valid: boolean;
  score: number;
  verdict: 'PASS' | 'WARNING' | 'FAIL';
  blocksFound: number;
  detectedTypes: string[];
  errors: LintIssue[];
  warnings: LintIssue[];
  passed: string[];
  formattedJson: string;
}

interface RichResultsPreset {
  id: string;
  label: string;
  badge: string;
  json: string;
}

const PRESETS: RichResultsPreset[] = [
  {
    id: 'job-valid',
    label: 'JobPosting (Valid)',
    badge: 'Tiruppur',
    json: JSON.stringify(
      {
        '@context': 'https://schema.org',
        '@type': 'JobPosting',
        '@id': 'https://blogspud.com/jobs/senior-garment-merchandiser/#jobposting',
        title: 'Senior Garment Merchandiser',
        description:
          '<p>Manage export knitwear buyer sampling, yarn costing, lab dips, and shipment timelines in Tiruppur.</p>',
        datePosted: '2026-12-21T09:00:00Z',
        validThrough: '2027-02-19T09:00:00Z',
        employmentType: 'FULL_TIME',
        directApply: true,
        url: 'https://blogspud.com/jobs/senior-garment-merchandiser/',
        hiringOrganization: {
          '@type': 'Organization',
          name: 'Classic Knitwear Exports',
          url: 'https://blogspud.com/employers/classic-knitwear-exports/',
          sameAs: 'https://blogspud.com/employers/classic-knitwear-exports/'
        },
        jobLocation: {
          '@type': 'Place',
          address: {
            '@type': 'PostalAddress',
            addressLocality: 'Tiruppur',
            addressRegion: 'Tamil Nadu',
            addressCountry: 'IN',
            postalCode: '641602'
          }
        },
        baseSalary: {
          '@type': 'MonetaryAmount',
          currency: 'INR',
          value: {
            '@type': 'QuantitativeValue',
            minValue: 35000,
            maxValue: 55000,
            unitText: 'MONTH'
          }
        },
        identifier: {
          '@type': 'PropertyValue',
          name: 'BlogSpud',
          value: 'JOB-1024'
        }
      },
      null,
      2
    )
  },
  {
    id: 'job-remote',
    label: 'JobPosting (Remote)',
    badge: 'WFH',
    json: JSON.stringify(
      {
        '@context': 'https://schema.org',
        '@type': 'JobPosting',
        title: 'Remote Apparel Sourcing Coordinator',
        description:
          '<p>Coordinate with Tiruppur and Karur knitwear suppliers remotely for UK and EU apparel orders.</p>',
        datePosted: '2026-12-21T09:00:00Z',
        validThrough: '2027-03-01T09:00:00Z',
        employmentType: 'FULL_TIME',
        jobLocationType: 'TELECOMMUTE',
        applicantLocationRequirements: {
          '@type': 'Country',
          name: 'India'
        },
        directApply: true,
        url: 'https://blogspud.com/jobs/remote-apparel-sourcing-coordinator/',
        hiringOrganization: {
          '@type': 'Organization',
          name: 'BlogSpud Careers',
          url: 'https://blogspud.com/'
        },
        identifier: {
          '@type': 'PropertyValue',
          name: 'BlogSpud',
          value: 'JOB-2048'
        }
      },
      null,
      2
    )
  },
  {
    id: 'job-broken',
    label: 'JobPosting (Errors)',
    badge: 'Test',
    json: JSON.stringify(
      {
        '@context': 'https://schema.org',
        '@type': 'JobPosting',
        title: 'Urgent Opening!!!',
        datePosted: '2026-12-21T09:00:00Z',
        validThrough: '2025-01-10T09:00:00Z',
        employmentType: 'FULL_TIME',
        hiringOrganization: {
          '@type': 'Organization'
        },
        baseSalary: {
          '@type': 'MonetaryAmount'
        }
      },
      null,
      2
    )
  },
  {
    id: 'breadcrumb',
    label: 'BreadcrumbList',
    badge: 'Rich',
    json: JSON.stringify(
      {
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        itemListElement: [
          { '@type': 'ListItem', position: 1, name: 'Home', item: 'https://blogspud.com/' },
          { '@type': 'ListItem', position: 2, name: 'Tiruppur Jobs', item: 'https://blogspud.com/jobs/tiruppur/' },
          { '@type': 'ListItem', position: 3, name: 'Senior Garment Merchandiser' }
        ]
      },
      null,
      2
    )
  },
  {
    id: 'employer',
    label: 'Organization',
    badge: 'Employer',
    json: JSON.stringify(
      {
        '@context': 'https://schema.org',
        '@type': 'Organization',
        name: 'Classic Knitwear Exports',
        url: 'https://blogspud.com/employers/classic-knitwear-exports/',
        logo: 'https://blogspud.com/wp-content/uploads/classic-knitwear-logo.png',
        sameAs: ['https://blogspud.com/employers/classic-knitwear-exports/']
      },
      null,
      2
    )
  }
];

function extractJsonLdBlocks(input: string): string[] {
  const trimmed = input.trim();
  if (!trimmed) return [];
  const regex = /<script[^>]*type=["']application\/ld\+json["'][^>]*>([\s\S]*?)<\/script>/gi;
  const blocks: string[] = [];
  let match: RegExpExecArray | null;
  while ((match = regex.exec(trimmed)) !== null) {
    const content = match[1].trim();
    if (content) blocks.push(content);
  }
  return blocks.length > 0 ? blocks : [trimmed];
}

function isValidUrl(val: unknown): boolean {
  if (typeof val !== 'string' || !val.trim()) return false;
  try {
    const parsed = new URL(val);
    return parsed.protocol === 'http:' || parsed.protocol === 'https:';
  } catch {
    return false;
  }
}

function lintJsonLd(rawInput: string): LintResult {
  const blocks = extractJsonLdBlocks(rawInput);
  const errors: LintIssue[] = [];
  const warnings: LintIssue[] = [];
  const passed: string[] = [];
  const detectedTypes: string[] = [];
  const formatted: string[] = [];

  if (blocks.length === 0) {
    return {
      valid: false,
      score: 0,
      verdict: 'FAIL',
      blocksFound: 0,
      detectedTypes: [],
      errors: [
        {
          field: '$',
          entity: 'Input',
          message: 'No JSON-LD markup found. Paste raw JSON-LD or HTML containing <script type="application/ld+json">.',
          fix: 'Include at least one JSON-LD object with @context and @type.'
        }
      ],
      warnings: [],
      passed: [],
      formattedJson: ''
    };
  }

  let jobPostingCount = 0;

  blocks.forEach((rawBlock, idx) => {
    const label = blocks.length > 1 ? `Block #${idx + 1}` : 'JSON-LD';
    let parsed: unknown;
    try {
      parsed = JSON.parse(rawBlock);
    } catch (err) {
      errors.push({
        field: label,
        entity: label,
        message: `Invalid JSON syntax: ${err instanceof Error ? err.message : 'Unable to parse JSON'}.`,
        fix: 'Fix trailing commas, unquoted keys, unescaped quotes, or missing braces.'
      });
      return;
    }

    if (parsed === null || typeof parsed !== 'object') {
      errors.push({
        field: label,
        entity: label,
        message: 'Root JSON-LD value must be an object or array of objects.',
        fix: 'Wrap schema properties inside { "@context": "https://schema.org", ... }.'
      });
      return;
    }

    formatted.push(JSON.stringify(parsed, null, 2));
    passed.push(`${label}: Valid JSON syntax parsed cleanly.`);

    const isArrayRoot = Array.isArray(parsed);
    const rootObj = !isArrayRoot ? (parsed as Record<string, unknown>) : null;

    if (rootObj) {
      const ctx = rootObj['@context'];
      if (!ctx) {
        errors.push({
          field: '@context',
          entity: label,
          message: 'Missing required "@context" property.',
          fix: 'Add "@context": "https://schema.org" at the root of the JSON-LD object.'
        });
      } else if (typeof ctx === 'string' && !ctx.toLowerCase().includes('schema.org')) {
        warnings.push({
          field: '@context',
          entity: label,
          message: `Non-standard @context value "${ctx}".`,
          fix: 'Use "https://schema.org" for Google Rich Results eligibility.'
        });
      } else {
        passed.push(`${label}: Valid "@context" references schema.org.`);
      }
    }

    const entities: Record<string, unknown>[] = [];
    if (rootObj && Array.isArray(rootObj['@graph'])) {
      rootObj['@graph'].forEach((node) => {
        if (node && typeof node === 'object' && !Array.isArray(node)) {
          entities.push(node as Record<string, unknown>);
        }
      });
    } else if (rootObj) {
      entities.push(rootObj);
    } else if (Array.isArray(parsed)) {
      parsed.forEach((node) => {
        if (node && typeof node === 'object' && !Array.isArray(node)) {
          entities.push(node as Record<string, unknown>);
        }
      });
    }

    if (entities.length === 0) {
      errors.push({
        field: '@graph',
        entity: label,
        message: 'No schema entities found inside JSON-LD block.',
        fix: 'Populate @graph or define @type directly on the root object.'
      });
      return;
    }

    entities.forEach((entity) => {
      const rawType = entity['@type'];
      const types = Array.isArray(rawType)
        ? rawType.filter((t): t is string => typeof t === 'string' && t.trim() !== '')
        : typeof rawType === 'string' && rawType.trim() !== ''
        ? [rawType]
        : [];

      if (types.length === 0) {
        errors.push({
          field: '@type',
          entity: label,
          message: 'Schema entity is missing "@type".',
          fix: 'Specify a valid Schema.org type such as JobPosting, Organization, BreadcrumbList, or Article.'
        });
        return;
      }

      const primaryType = types[0];
      types.forEach((t) => {
        if (!detectedTypes.includes(t)) detectedTypes.push(t);
      });

      if (types.includes('JobPosting')) {
        jobPostingCount++;
        const isRemote =
          typeof entity.jobLocationType === 'string' &&
          entity.jobLocationType.toUpperCase() === 'TELECOMMUTE';

        const required: Array<[string, string]> = [
          ['title', 'Add a concise job title without promotional text.'],
          ['description', 'Provide a full HTML or plain-text description of job duties and requirements.'],
          ['datePosted', 'Use ISO 8601 format (e.g. 2026-12-21T09:00:00Z).'],
          ['hiringOrganization', 'Include { "@type": "Organization", "name": "Company Name" }.'],
          ['employmentType', 'Use FULL_TIME, PART_TIME, CONTRACTOR, INTERN, or TEMPORARY.']
        ];

        required.forEach(([field, fix]) => {
          if (!entity[field]) {
            errors.push({
              field,
              entity: 'JobPosting',
              message: `Missing Google-required property "${field}".`,
              fix
            });
          } else {
            passed.push(`JobPosting: Required "${field}" present.`);
          }
        });

        const org = entity.hiringOrganization as Record<string, unknown> | undefined;
        if (org && typeof org === 'object' && !org.name) {
          errors.push({
            field: 'hiringOrganization.name',
            entity: 'JobPosting',
            message: 'Missing "hiringOrganization.name".',
            fix: 'Set the legal employer name inside hiringOrganization.'
          });
        }

        const datePostedTs =
          typeof entity.datePosted === 'string' ? Date.parse(entity.datePosted) : Number.NaN;
        if (entity.datePosted && Number.isNaN(datePostedTs)) {
          errors.push({
            field: 'datePosted',
            entity: 'JobPosting',
            message: 'Invalid ISO 8601 date in "datePosted".',
            fix: 'Format as YYYY-MM-DD or YYYY-MM-DDTHH:MM:SSZ.'
          });
        }

        if (!entity.validThrough) {
          warnings.push({
            field: 'validThrough',
            entity: 'JobPosting',
            message: 'Missing "validThrough" expiration date.',
            fix: 'Add an ISO 8601 expiration date so Google removes expired jobs automatically.'
          });
        } else if (typeof entity.validThrough === 'string') {
          const validTs = Date.parse(entity.validThrough);
          if (Number.isNaN(validTs)) {
            errors.push({
              field: 'validThrough',
              entity: 'JobPosting',
              message: 'Invalid ISO 8601 date in "validThrough".',
              fix: 'Format as YYYY-MM-DD or YYYY-MM-DDTHH:MM:SSZ.'
            });
          } else {
            if (!Number.isNaN(datePostedTs) && validTs < datePostedTs) {
              errors.push({
                field: 'validThrough',
                entity: 'JobPosting',
                message: '"validThrough" is earlier than "datePosted".',
                fix: 'Ensure the job expiration date is on or after the posting date.'
              });
            }
            if (validTs < Date.now()) {
              warnings.push({
                field: 'validThrough',
                entity: 'JobPosting',
                message: 'This JobPosting is already expired (validThrough is in the past).',
                fix: 'Update validThrough if still hiring, or apply noindex / remove the listing.'
              });
            } else {
              passed.push('JobPosting: validThrough is active and properly formatted.');
            }
          }
        }

        if (isRemote) {
          if (!entity.applicantLocationRequirements) {
            errors.push({
              field: 'applicantLocationRequirements',
              entity: 'JobPosting',
              message: 'Remote (TELECOMMUTE) jobs require "applicantLocationRequirements".',
              fix: 'Add { "@type": "Country", "name": "India" } (or eligible country/region).'
            });
          } else {
            passed.push('JobPosting: TELECOMMUTE remote requirements configured.');
          }
        } else if (!entity.jobLocation) {
          errors.push({
            field: 'jobLocation',
            entity: 'JobPosting',
            message: 'Missing Google-required property "jobLocation".',
            fix: 'Add a Place object with PostalAddress (addressLocality, addressRegion, addressCountry).'
          });
        } else {
          const loc = entity.jobLocation as Record<string, unknown>;
          const addr = loc?.address as Record<string, unknown> | undefined;
          if (!addr || !addr.addressLocality || !addr.addressCountry) {
            warnings.push({
              field: 'jobLocation.address',
              entity: 'JobPosting',
              message: 'Incomplete PostalAddress in "jobLocation".',
              fix: 'Include addressLocality, addressRegion, and addressCountry (e.g. Tiruppur, Tamil Nadu, IN).'
            });
          } else {
            passed.push('JobPosting: jobLocation PostalAddress is valid.');
          }
        }

        if (!entity.baseSalary) {
          warnings.push({
            field: 'baseSalary',
            entity: 'JobPosting',
            message: 'Recommended field "baseSalary" is omitted (only include real disclosed salaries).',
            fix: 'Add MonetaryAmount with currency and QuantitativeValue when salary data is available.'
          });
        } else if (typeof entity.baseSalary === 'object') {
          const salary = entity.baseSalary as Record<string, unknown>;
          if (!salary.currency || !salary.value) {
            errors.push({
              field: 'baseSalary',
              entity: 'JobPosting',
              message: 'baseSalary is missing "currency" or "value".',
              fix: 'Include currency (e.g. INR) and QuantitativeValue (value or minValue/maxValue + unitText).'
            });
          } else {
            passed.push('JobPosting: baseSalary structure is valid.');
          }
        }

        (['directApply', 'identifier', 'url'] as const).forEach((rec) => {
          if (entity[rec] === undefined) {
            warnings.push({
              field: rec,
              entity: 'JobPosting',
              message: `Recommended field "${rec}" is missing.`,
              fix: `Adding "${rec}" improves Google for Jobs matching and CTR.`
            });
          }
        });
      } else if (types.includes('Organization') || types.includes('LocalBusiness')) {
        if (!entity.name) {
          errors.push({
            field: 'name',
            entity: primaryType,
            message: `Missing required "${primaryType}.name".`,
            fix: 'Provide the official organization or business name.'
          });
        } else {
          passed.push(`${primaryType}: Required "name" present.`);
        }
        if (!isValidUrl(entity.url)) {
          warnings.push({
            field: 'url',
            entity: primaryType,
            message: `Missing or invalid "${primaryType}.url".`,
            fix: 'Use a full HTTPS URL for the entity website.'
          });
        }
        if (types.includes('LocalBusiness') && !entity.address) {
          errors.push({
            field: 'address',
            entity: 'LocalBusiness',
            message: 'LocalBusiness schema requires a PostalAddress in "address".',
            fix: 'Add addressLocality, addressRegion, and addressCountry.'
          });
        }
        if (!entity.logo) {
          warnings.push({
            field: 'logo',
            entity: primaryType,
            message: `Recommended field "${primaryType}.logo" is missing.`,
            fix: 'Add a crawlable logo URL (at least 112×112px).'
          });
        }
      } else if (types.includes('BreadcrumbList')) {
        const items = entity.itemListElement;
        if (!Array.isArray(items) || items.length === 0) {
          errors.push({
            field: 'itemListElement',
            entity: 'BreadcrumbList',
            message: 'BreadcrumbList requires a non-empty "itemListElement" array.',
            fix: 'Provide ListItem entries with position, name, and item URL.'
          });
        } else {
          items.forEach((rawItem, itemIdx) => {
            const item = rawItem as Record<string, unknown>;
            if (!item || !item.position || !item.name) {
              errors.push({
                field: `itemListElement[${itemIdx}]`,
                entity: 'BreadcrumbList',
                message: `Breadcrumb item #${itemIdx + 1} is missing "position" or "name".`,
                fix: 'Each ListItem requires 1-based integer position and name.'
              });
            }
          });
          if (items.length < 2) {
            warnings.push({
              field: 'itemListElement',
              entity: 'BreadcrumbList',
              message: 'BreadcrumbList has fewer than 2 items.',
              fix: 'Google requires at least 2 breadcrumb steps to render a trail.'
            });
          } else {
            passed.push(`BreadcrumbList: ${items.length} trail items validated.`);
          }
        }
      } else if (
        types.includes('Article') ||
        types.includes('NewsArticle') ||
        types.includes('BlogPosting')
      ) {
        (['headline', 'datePublished', 'author'] as const).forEach((field) => {
          if (!entity[field]) {
            errors.push({
              field,
              entity: primaryType,
              message: `Missing required "${primaryType}.${field}".`,
              fix: `Provide a valid value for "${field}".`
            });
          } else {
            passed.push(`${primaryType}: "${field}" present.`);
          }
        });
        (['image', 'dateModified', 'publisher'] as const).forEach((rec) => {
          if (!entity[rec]) {
            warnings.push({
              field: rec,
              entity: primaryType,
              message: `Recommended field "${primaryType}.${rec}" is missing.`,
              fix: `Adding "${rec}" strengthens Article Rich Results eligibility.`
            });
          }
        });
      } else if (types.includes('WebSite')) {
        if (!entity.name || !entity.url) {
          errors.push({
            field: 'name/url',
            entity: 'WebSite',
            message: 'WebSite schema should include both "name" and "url".',
            fix: 'Add site name and canonical homepage URL.'
          });
        } else {
          passed.push('WebSite: name and url are present.');
        }
      } else if (types.includes('Person')) {
        if (!entity.name) {
          errors.push({
            field: 'name',
            entity: 'Person',
            message: 'Person schema requires "name".',
            fix: 'Provide the full name of the person or candidate.'
          });
        } else {
          passed.push('Person: Required "name" present.');
        }
      } else {
        passed.push(`${primaryType}: Detected Schema.org entity with valid @type.`);
      }
    });
  });

  if (jobPostingCount > 1) {
    warnings.push({
      field: '@type: JobPosting',
      entity: 'Document',
      message: `Found ${jobPostingCount} JobPosting entities in one input. Google recommends one consolidated JobPosting per job page.`,
      fix: 'Disable duplicate schema output from competing SEO plugins or themes.'
    });
  }

  const score = Math.max(0, Math.min(100, 100 - errors.length * 20 - warnings.length * 5));
  const verdict: 'PASS' | 'WARNING' | 'FAIL' =
    errors.length > 0 ? 'FAIL' : warnings.length > 0 ? 'WARNING' : 'PASS';

  return {
    valid: errors.length === 0,
    score,
    verdict,
    blocksFound: blocks.length,
    detectedTypes,
    errors,
    warnings,
    passed: Array.from(new Set(passed)),
    formattedJson: formatted.join('\n\n')
  };
}

export interface JsonLdLinterTabProps {
  onAddAuditLog?: (entry: Omit<AuditLogEntry, 'id' | 'timestamp'>) => void;
}

export const JsonLdLinterTab: React.FC<JsonLdLinterTabProps> = ({ onAddAuditLog }) => {
  const [subView, setSubView] = useState<'linter' | 'api-guide'>('linter');
  const [markup, setMarkup] = useState<string>(PRESETS[0].json);
  const [activePreset, setActivePreset] = useState<string>(PRESETS[0].id);
  const [targetUrl, setTargetUrl] = useState<string>(
    'https://blogspud.com/jobs/senior-garment-merchandiser/'
  );
  const [propertyUrl, setPropertyUrl] = useState<string>('https://blogspud.com/');
  const [copiedKey, setCopiedKey] = useState<string | null>(null);
  const [lastLintRunAt, setLastLintRunAt] = useState<string | null>(null);

  const lintResult = useMemo(() => lintJsonLd(markup), [markup]);

  const richResultsTestUrl = useMemo(() => {
    const clean = targetUrl.trim();
    if (!isValidUrl(clean)) return 'https://search.google.com/test/rich-results';
    return `https://search.google.com/test/rich-results?url=${encodeURIComponent(clean)}`;
  }, [targetUrl]);

  const copyText = (text: string, key: string) => {
    navigator.clipboard.writeText(text);
    setCopiedKey(key);
    setTimeout(() => setCopiedKey(null), 2000);
  };

  const handleLoadPreset = (preset: RichResultsPreset) => {
    setActivePreset(preset.id);
    setMarkup(preset.json);
    setLastLintRunAt(new Date().toLocaleTimeString());
  };

  const handleFormatJson = () => {
    if (lintResult.formattedJson) {
      setMarkup(lintResult.formattedJson);
      setLastLintRunAt(new Date().toLocaleTimeString());
    }
  };

  const handleLogValidation = () => {
    const now = new Date().toLocaleTimeString();
    setLastLintRunAt(now);
    onAddAuditLog?.({
      actionType: 'Schema Linted',
      category: 'Schema',
      source: 'JSON-LD Linter',
      sourceType: 'user',
      target: lintResult.detectedTypes.join(', ') || 'Raw JSON-LD Markup',
      details: `Validated ${lintResult.blocksFound} block(s): ${lintResult.verdict} (${lintResult.score}/100) — ${lintResult.errors.length} error(s), ${lintResult.warnings.length} warning(s).`,
      status: lintResult.verdict === 'FAIL' ? 'error' : lintResult.verdict === 'WARNING' ? 'warning' : 'success',
      ipAddress: 'local'
    });
  };

  const curlCommand = `curl -sS -X POST "https://searchconsole.googleapis.com/v1/urlInspection/index:inspect" \\
  -H "Authorization: Bearer \${GSC_ACCESS_TOKEN}" \\
  -H "Content-Type: application/json" \\
  -d '${JSON.stringify({
    inspectionUrl: targetUrl.trim() || 'https://blogspud.com/',
    siteUrl: propertyUrl.trim() || 'https://blogspud.com/',
    languageCode: 'en-US'
  })}'`;

  const wpConfigSnippet = `// Add to wp-config.php (keep outside web-readable code):
define( 'BLOGSPUD_GSC_ACCESS_TOKEN', getenv( 'GSC_ACCESS_TOKEN' ) ?: '' );

// Or supply a short-lived refreshed OAuth token dynamically:
add_filter( 'blogspud_seo_gsc_access_token', function () {
    return function_exists( 'my_get_gsc_oauth_token' ) ? my_get_gsc_oauth_token() : '';
} );`;

  const verdictColor =
    lintResult.verdict === 'PASS'
      ? 'text-emerald-400 border-emerald-500/40 bg-emerald-500/10'
      : lintResult.verdict === 'WARNING'
      ? 'text-amber-300 border-amber-500/40 bg-amber-500/10'
      : 'text-rose-400 border-rose-500/40 bg-rose-500/10';

  const scoreRingBorder =
    lintResult.verdict === 'PASS'
      ? 'border-emerald-400 text-emerald-300'
      : lintResult.verdict === 'WARNING'
      ? 'border-amber-400 text-amber-300'
      : 'border-rose-400 text-rose-300';

  return (
    <div className="space-y-6">
      {/* Top Banner */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="flex items-start gap-3">
            <span className="p-2.5 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
              <FileJson className="w-5 h-5" />
            </span>
            <div>
              <h2 className="text-base font-bold text-slate-100 flex flex-wrap items-center gap-2">
                <span>JSON-LD Schema Linter &amp; Google Rich Results Validator</span>
                <span className="text-[11px] px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-mono border border-slate-700">
                  includes/class-schema-linter.php
                </span>
              </h2>
              <p className="text-xs text-slate-400 mt-0.5 max-w-3xl">
                Lint raw JSON-LD or pasted HTML script tags against Google for Jobs &amp; Schema.org rules in real time, and connect WordPress to the official Google Search Console URL Inspection API (<code className="text-slate-300">urlInspection/index:inspect</code>).
              </p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <div className="flex items-center bg-slate-950 p-1 rounded-lg border border-slate-800 text-xs">
              <button
                type="button"
                onClick={() => setSubView('linter')}
                className={`px-3 py-1 rounded font-medium transition-colors cursor-pointer ${
                  subView === 'linter'
                    ? 'bg-slate-800 text-emerald-400'
                    : 'text-slate-400 hover:text-slate-200'
                }`}
              >
                Linter &amp; Test
              </button>
              <button
                type="button"
                onClick={() => setSubView('api-guide')}
                className={`flex items-center gap-1.5 px-3 py-1 rounded font-medium transition-colors cursor-pointer ${
                  subView === 'api-guide'
                    ? 'bg-slate-800 text-emerald-400'
                    : 'text-slate-400 hover:text-slate-200'
                }`}
              >
                <Code2 className="w-3.5 h-3.5" />
                <span>Google API &amp; WP Hook</span>
              </button>
            </div>

            <a
              href={richResultsTestUrl}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-500 text-white transition-colors"
            >
              <ExternalLink className="w-3.5 h-3.5" />
              <span>Open Google Rich Results Test</span>
            </a>
          </div>
        </div>
      </div>

      {subView === 'linter' ? (
        <>
          {/* Preset Picker & Editor + Validation Split */}
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {/* Left: Editor */}
            <div className="lg:col-span-6 space-y-4">
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <h3 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                    <Sparkles className="w-4 h-4 text-emerald-400" />
                    <span>JSON-LD / HTML Script Input</span>
                  </h3>
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      onClick={handleFormatJson}
                      disabled={!lintResult.formattedJson}
                      className="px-2.5 py-1 text-[11px] font-medium rounded bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 disabled:opacity-40 cursor-pointer"
                    >
                      Format JSON
                    </button>
                    <button
                      type="button"
                      onClick={() => {
                        setMarkup('');
                        setActivePreset('');
                      }}
                      className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-medium rounded bg-slate-800 hover:bg-rose-950/60 text-slate-300 hover:text-rose-300 border border-slate-700 cursor-pointer"
                    >
                      <Trash2 className="w-3 h-3" />
                      Clear
                    </button>
                  </div>
                </div>

                {/* Preset Pills */}
                <div className="flex flex-wrap gap-1.5">
                  {PRESETS.map((preset) => (
                    <button
                      key={preset.id}
                      type="button"
                      onClick={() => handleLoadPreset(preset)}
                      className={`px-2.5 py-1 rounded-md text-[11px] font-medium border transition-colors cursor-pointer ${
                        activePreset === preset.id
                          ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/40'
                          : 'bg-slate-950 text-slate-400 border-slate-800 hover:text-slate-200 hover:border-slate-700'
                      }`}
                    >
                      {preset.label}{' '}
                      <span className="opacity-65 font-normal">({preset.badge})</span>
                    </button>
                  ))}
                </div>

                <textarea
                  value={markup}
                  onChange={(e) => {
                    setMarkup(e.target.value);
                    setActivePreset('');
                  }}
                  rows={18}
                  spellCheck={false}
                  placeholder='Paste raw JSON-LD or HTML containing <script type="application/ld+json">...</script>'
                  className="w-full rounded-lg bg-slate-950 border border-slate-800 focus:border-emerald-500/60 focus:outline-none p-3.5 text-xs font-mono text-emerald-100 leading-relaxed resize-y"
                />

                <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                  <button
                    type="button"
                    onClick={handleLogValidation}
                    className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition-colors cursor-pointer shadow-sm"
                  >
                    <RefreshCw className="w-3.5 h-3.5" />
                    <span>Run &amp; Log Validation</span>
                  </button>
                  <span className="text-[11px] text-slate-400">
                    {lastLintRunAt ? `Last logged: ${lastLintRunAt}` : 'Live validation runs as you type'}
                  </span>
                </div>
              </div>
            </div>

            {/* Right: Validation Verdict & Details */}
            <div className="lg:col-span-6 space-y-4">
              {/* Verdict Card */}
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm">
                <div className="flex items-center justify-between gap-4">
                  <div className="flex items-center gap-4">
                    <div
                      className={`w-16 h-16 rounded-full border-4 flex flex-col items-center justify-center shrink-0 ${scoreRingBorder}`}
                    >
                      <span className="text-lg font-bold leading-none">{lintResult.score}</span>
                      <span className="text-[9px] text-slate-400">/100</span>
                    </div>
                    <div>
                      <div className="flex items-center gap-2">
                        <span
                          className={`text-xs font-bold px-2.5 py-0.5 rounded-full border ${verdictColor}`}
                        >
                          {lintResult.verdict}
                        </span>
                        <span className="text-xs text-slate-400">
                          {lintResult.blocksFound} block{lintResult.blocksFound === 1 ? '' : 's'}
                        </span>
                      </div>
                      <div className="mt-2 flex flex-wrap gap-1.5">
                        {lintResult.detectedTypes.length > 0 ? (
                          lintResult.detectedTypes.map((type) => (
                            <span
                              key={type}
                              className="text-[11px] px-2 py-0.5 rounded bg-slate-800 text-slate-200 border border-slate-700 font-mono"
                            >
                              @type: {type}
                            </span>
                          ))
                        ) : (
                          <span className="text-[11px] text-slate-500">No @type detected</span>
                        )}
                      </div>
                    </div>
                  </div>
                  <div className="text-right text-[11px] space-y-1 shrink-0">
                    <div className="text-rose-400 font-semibold">
                      {lintResult.errors.length} Error{lintResult.errors.length === 1 ? '' : 's'}
                    </div>
                    <div className="text-amber-300 font-semibold">
                      {lintResult.warnings.length} Warning{lintResult.warnings.length === 1 ? '' : 's'}
                    </div>
                    <div className="text-emerald-400 font-semibold">
                      {lintResult.passed.length} Passed
                    </div>
                  </div>
                </div>
              </div>

              {/* Errors */}
              {lintResult.errors.length > 0 && (
                <div className="bg-slate-900 border border-rose-500/30 rounded-xl p-4 space-y-2.5">
                  <h4 className="text-xs font-bold text-rose-400 flex items-center gap-1.5">
                    <XCircle className="w-4 h-4" />
                    <span>Errors Blocking Rich Results ({lintResult.errors.length})</span>
                  </h4>
                  <ul className="space-y-2">
                    {lintResult.errors.map((err, i) => (
                      <li
                        key={`${err.field}-${i}`}
                        className="rounded-lg bg-rose-950/30 border border-rose-500/20 p-3 text-xs space-y-1"
                      >
                        <div className="font-mono text-[11px] text-rose-300">
                          {err.entity} → {err.field}
                        </div>
                        <div className="text-slate-100">{err.message}</div>
                        <div className="text-slate-400 text-[11px]">
                          <strong className="text-slate-300">Fix:</strong> {err.fix}
                        </div>
                      </li>
                    ))}
                  </ul>
                </div>
              )}

              {/* Warnings */}
              {lintResult.warnings.length > 0 && (
                <div className="bg-slate-900 border border-amber-500/30 rounded-xl p-4 space-y-2.5">
                  <h4 className="text-xs font-bold text-amber-300 flex items-center gap-1.5">
                    <AlertTriangle className="w-4 h-4" />
                    <span>Warnings &amp; Recommended Improvements ({lintResult.warnings.length})</span>
                  </h4>
                  <ul className="space-y-2">
                    {lintResult.warnings.map((w, i) => (
                      <li
                        key={`${w.field}-${i}`}
                        className="rounded-lg bg-amber-950/20 border border-amber-500/20 p-3 text-xs space-y-1"
                      >
                        <div className="font-mono text-[11px] text-amber-300">
                          {w.entity} → {w.field}
                        </div>
                        <div className="text-slate-100">{w.message}</div>
                        <div className="text-slate-400 text-[11px]">
                          <strong className="text-slate-300">Fix:</strong> {w.fix}
                        </div>
                      </li>
                    ))}
                  </ul>
                </div>
              )}

              {/* Passed Checks */}
              <div className="bg-slate-900 border border-slate-800 rounded-xl p-4 space-y-2.5">
                <h4 className="text-xs font-bold text-emerald-400 flex items-center gap-1.5">
                  <CheckCircle2 className="w-4 h-4" />
                  <span>Passed Checks ({lintResult.passed.length})</span>
                </h4>
                {lintResult.passed.length > 0 ? (
                  <ul className="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                    {lintResult.passed.map((msg, i) => (
                      <li key={i} className="text-xs text-slate-300 flex items-start gap-2">
                        <Check className="w-3.5 h-3.5 text-emerald-400 shrink-0 mt-0.5" />
                        <span>{msg}</span>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p className="text-xs text-slate-500">Fix JSON syntax errors to inspect entity fields.</p>
                )}
              </div>
            </div>
          </div>

          {/* Google Rich Results API Ping Card */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
              <div>
                <h3 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                  <Globe className="w-4 h-4 text-blue-400" />
                  <span>Google Rich Results API Check (URL Inspection API)</span>
                </h3>
                <p className="text-xs text-slate-400 mt-0.5">
                  Target Google&apos;s official endpoint (<code className="text-slate-300">POST https://searchconsole.googleapis.com/v1/urlInspection/index:inspect</code>) from your WordPress admin to inspect indexed <code className="text-slate-300">richResultsResult</code> verdicts.
                </p>
              </div>
              <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-blue-500/10 text-blue-300 border border-blue-500/30 shrink-0">
                <ShieldCheck className="w-3.5 h-3.5" />
                <span>OAuth 2.0 Server-Side in WordPress</span>
              </span>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div className="space-y-1.5">
                <label className="text-xs font-medium text-slate-300 block">
                  Page URL to Inspect
                </label>
                <input
                  type="url"
                  value={targetUrl}
                  onChange={(e) => setTargetUrl(e.target.value)}
                  className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-800 focus:border-blue-500/60 focus:outline-none text-xs text-slate-100 font-mono"
                  placeholder="https://blogspud.com/jobs/..."
                />
              </div>
              <div className="space-y-1.5">
                <label className="text-xs font-medium text-slate-300 block">
                  Search Console Property URL
                </label>
                <input
                  type="text"
                  value={propertyUrl}
                  onChange={(e) => setPropertyUrl(e.target.value)}
                  className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-800 focus:border-blue-500/60 focus:outline-none text-xs text-slate-100 font-mono"
                  placeholder="https://blogspud.com/ or sc-domain:blogspud.com"
                />
              </div>
            </div>

            <div className="rounded-lg bg-slate-950 border border-slate-800 p-3.5 flex items-start gap-2.5 text-xs text-slate-300">
              <Info className="w-4 h-4 text-blue-400 shrink-0 mt-0.5" />
              <div className="space-y-1">
                <p>
                  Google does not offer an unauthenticated API for raw code-snippet Rich Results tests. The official API returns structured data findings for the <strong>currently indexed version</strong> of a URL and requires Search Console OAuth permission (<code className="text-emerald-300">webmasters.readonly</code>).
                </p>
                <p className="text-slate-400">
                  In the installed WordPress plugin, open <strong>BlogSpud SEO → JSON-LD Linter</strong> to fetch live same-site HTML and ping Google&apos;s API using <code className="text-slate-200">BLOGSPUD_GSC_ACCESS_TOKEN</code> or the <code className="text-slate-200">blogspud_seo_gsc_access_token</code> filter. Use the button below for an immediate interactive Google live test in your browser.
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center gap-2.5">
              <a
                href={richResultsTestUrl}
                target="_blank"
                rel="noopener noreferrer"
                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-500 text-white transition-colors"
              >
                <ExternalLink className="w-3.5 h-3.5" />
                <span>Run Live Google Rich Results Test</span>
              </a>
              <button
                type="button"
                onClick={() => setSubView('api-guide')}
                className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors cursor-pointer"
              >
                <Terminal className="w-3.5 h-3.5" />
                <span>View Server API Setup &amp; cURL</span>
              </button>
            </div>
          </div>
        </>
      ) : (
        /* Server API Setup & WordPress Integration View */
        <div className="space-y-4">
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
            <div className="flex items-center justify-between gap-2">
              <h3 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                <Terminal className="w-4 h-4 text-emerald-400" />
                <span>Direct Google Search Console URL Inspection API Request</span>
              </h3>
              <button
                type="button"
                onClick={() => copyText(curlCommand, 'curl')}
                className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 cursor-pointer"
              >
                {copiedKey === 'curl' ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
                <span>{copiedKey === 'curl' ? 'Copied' : 'Copy cURL'}</span>
              </button>
            </div>
            <pre className="rounded-lg bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-emerald-200 overflow-x-auto leading-relaxed">
              {curlCommand}
            </pre>
          </div>

          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-3">
            <div className="flex items-center justify-between gap-2">
              <h3 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                <Code2 className="w-4 h-4 text-amber-400" />
                <span>WordPress Server-Side Token Configuration (No Credentials in DB or UI)</span>
              </h3>
              <button
                type="button"
                onClick={() => copyText(wpConfigSnippet, 'wp')}
                className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 cursor-pointer"
              >
                {copiedKey === 'wp' ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
                <span>{copiedKey === 'wp' ? 'Copied' : 'Copy Snippet'}</span>
              </button>
            </div>
            <pre className="rounded-lg bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-slate-200 overflow-x-auto leading-relaxed">
              {wpConfigSnippet}
            </pre>
            <p className="text-xs text-slate-400">
              In WordPress, the linter registers two admin AJAX endpoints (<code className="text-slate-300">blogspud_seo_lint_schema</code> and <code className="text-slate-300">blogspud_seo_ping_rich_results</code>), enforces admin capability + nonce checks, restricts live HTML fetches strictly to your site&apos;s host over verified HTTPS/HTTP, and never echoes OAuth tokens back to the browser.
            </p>
          </div>
        </div>
      )}
    </div>
  );
};
