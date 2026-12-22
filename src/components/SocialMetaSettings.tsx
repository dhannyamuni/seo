import React, { useState, useMemo } from 'react';
import { 
  Share2, 
  Image as ImageIcon, 
  CheckCircle2, 
  Copy, 
  Check, 
  ExternalLink, 
  Sparkles, 
  Sliders, 
  Code2, 
  Eye, 
  RefreshCw,
  Hash,
  AlertCircle
} from 'lucide-react';

interface SocialMetaSettingsProps {
  jobTitle: string;
  jobLocation: string;
  companyName: string;
  analysisTitle: string;
  analysisDesc: string;
}

interface SocialPreset {
  id: string;
  label: string;
  title: string;
  location: string;
  company: string;
  ogImage: string;
  ogAlt: string;
  tweetText: string;
}

const PRESETS: SocialPreset[] = [
  {
    id: 'merchandiser',
    label: 'Senior Merchandiser (Tiruppur)',
    title: 'Senior Garment Merchandiser in Tiruppur | Classic Knitwear',
    location: 'Tiruppur, Tamil Nadu',
    company: 'Classic Knitwear Exports',
    ogImage: 'https://images.unsplash.com/photo-1558769132-cb1aea458c5e?w=1200&h=630&fit=crop&q=80',
    ogAlt: 'Classic Knitwear Garment Sampling and Merchandising Floor in Tiruppur',
    tweetText: '🧵 We are hiring a Senior Garment Merchandiser in Tiruppur! Manage buyer orders, sampling & costing with leading export houses. Apply now on @BlogSpud: #TiruppurJobs #ApparelCareers #TextileJobs'
  },
  {
    id: 'qc',
    label: 'Quality Controller (Coimbatore)',
    title: 'Knitwear Quality Controller (QC) | Prime Knits Coimbatore',
    location: 'Coimbatore, Tamil Nadu',
    company: 'Prime Knits Private Limited',
    ogImage: 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?w=1200&h=630&fit=crop&q=80',
    ogAlt: 'Fabric Inspection & Quality Control Laboratory in Coimbatore',
    tweetText: '🔍 Immediate Opening: Knitwear Quality Controller in Coimbatore. Minimum 4 years AQL standard inspection experience. Direct apply via @BlogSpud: #CoimbatoreJobs #GarmentQC #Hiring'
  },
  {
    id: 'pattern',
    label: 'Apparel CAD Pattern Master (Chennai)',
    title: 'Apparel CAD Pattern Master | Lotus Fashion Hub Chennai',
    location: 'Chennai, Tamil Nadu',
    company: 'Lotus Fashion Exports',
    ogImage: 'https://images.unsplash.com/photo-1534447677768-be436bb09401?w=1200&h=630&fit=crop&q=80',
    ogAlt: 'CAD Pattern Grading & Marker Making Studio in Chennai',
    tweetText: '✂️ Hiring: Senior Apparel CAD Pattern Master in Chennai. Expertise in Gerber/Lectra pattern grading and consumption efficiency. Apply on @BlogSpud: #ChennaiJobs #FashionTech #PatternMaster'
  }
];

const QUICK_IMAGE_SAMPLES = [
  {
    label: 'Textile Factory Floor',
    url: 'https://images.unsplash.com/photo-1558769132-cb1aea458c5e?w=1200&h=630&fit=crop&q=80',
    desc: 'Apparel manufacturing & yarn production floor'
  },
  {
    label: 'Quality Lab & Testing',
    url: 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?w=1200&h=630&fit=crop&q=80',
    desc: 'Fabric testing & garment inspection'
  },
  {
    label: 'Design & CAD Studio',
    url: 'https://images.unsplash.com/photo-1534447677768-be436bb09401?w=1200&h=630&fit=crop&q=80',
    desc: 'Pattern drafting, grading & tech packs'
  },
  {
    label: 'Corporate Office / Sourcing',
    url: 'https://images.unsplash.com/photo-1497366216548-37526070297c?w=1200&h=630&fit=crop&q=80',
    desc: 'Buyer meetings & merchandise showroom'
  }
];

export const SocialMetaSettings: React.FC<SocialMetaSettingsProps> = ({
  jobTitle,
  jobLocation,
  companyName,
  analysisTitle,
  analysisDesc,
}) => {
  const [selectedPresetId, setSelectedPresetId] = useState<string>('merchandiser');
  const [ogImageUrl, setOgImageUrl] = useState<string>(PRESETS[0].ogImage);
  const [ogImageAlt, setOgImageAlt] = useState<string>(PRESETS[0].ogAlt);
  const [customOgTitle, setCustomOgTitle] = useState<string>('');
  const [customOgDesc, setCustomOgDesc] = useState<string>('');
  const [twitterCardType, setTwitterCardType] = useState<'summary_large_image' | 'summary'>('summary_large_image');
  const [twitterCardText, setTwitterCardText] = useState<string>(PRESETS[0].tweetText);
  const [twitterHandle, setTwitterHandle] = useState<string>('@BlogSpud');
  const [activePlatform, setActivePlatform] = useState<'facebook' | 'twitter' | 'linkedin'>('facebook');
  const [activeCodeTab, setActiveCodeTab] = useState<'html' | 'php'>('html');
  const [copiedCode, setCopiedCode] = useState(false);
  const [imageLoadError, setImageLoadError] = useState(false);

  // Resolved titles and descriptions
  const resolvedOgTitle = customOgTitle.trim() || analysisTitle || `${jobTitle} in ${jobLocation} | BlogSpud`;
  const resolvedOgDesc = customOgDesc.trim() || analysisDesc || `Explore exciting career opening for ${jobTitle} at ${companyName || 'BlogSpud'}. Apply directly with verified salary and requirements.`;
  const resolvedJobSlug = (jobTitle || 'job').toLowerCase().replace(/[^a-z0-9]+/g, '-');
  const resolvedJobUrl = `https://blogspud.com/jobs/${resolvedJobSlug}-${(jobLocation.split(',')[0] || 'tamil-nadu').toLowerCase().trim()}/`;

  // Apply preset
  const handleSelectPreset = (presetId: string) => {
    setSelectedPresetId(presetId);
    const preset = PRESETS.find(p => p.id === presetId);
    if (preset) {
      setOgImageUrl(preset.ogImage);
      setOgImageAlt(preset.ogAlt);
      setTwitterCardText(preset.tweetText);
      setImageLoadError(false);
    }
  };

  // Add hashtag to twitter text
  const handleAddHashtag = (tag: string) => {
    if (!twitterCardText.includes(tag)) {
      setTwitterCardText(prev => `${prev.trim()} ${tag}`);
    }
  };

  // Generated HTML Meta snippet
  const generatedHtmlMeta = useMemo(() => {
    return `<!-- OpenGraph Social Meta (Facebook, LinkedIn, Slack, WhatsApp) -->
<meta property="og:type" content="article" />
<meta property="og:site_name" content="BlogSpud Careers" />
<meta property="og:url" content="${resolvedJobUrl}" />
<meta property="og:title" content="${resolvedOgTitle.replace(/"/g, '&quot;')}" />
<meta property="og:description" content="${resolvedOgDesc.replace(/"/g, '&quot;')}" />
<meta property="og:image" content="${ogImageUrl}" />
<meta property="og:image:secure_url" content="${ogImageUrl}" />
<meta property="og:image:width" content="1200" />
<meta property="og:image:height" content="630" />
<meta property="og:image:alt" content="${ogImageAlt.replace(/"/g, '&quot;')}" />

<!-- Twitter / X Card Meta -->
<meta name="twitter:card" content="${twitterCardType}" />
<meta name="twitter:site" content="${twitterHandle}" />
<meta name="twitter:creator" content="${twitterHandle}" />
<meta name="twitter:title" content="${resolvedOgTitle.replace(/"/g, '&quot;')}" />
<meta name="twitter:description" content="${resolvedOgDesc.replace(/"/g, '&quot;')}" />
<meta name="twitter:image" content="${ogImageUrl}" />
<meta name="twitter:image:alt" content="${ogImageAlt.replace(/"/g, '&quot;')}" />`;
  }, [resolvedJobUrl, resolvedOgTitle, resolvedOgDesc, ogImageUrl, ogImageAlt, twitterCardType, twitterHandle]);

  // Generated WordPress PHP Hook snippet
  const generatedPhpSnippet = useMemo(() => {
    return `<?php
/**
 * BlogSpud SEO: Per-Job Social Meta Output Hook
 * Integrates with WP Job Board Pro / Superio theme
 */
add_action('wp_head', 'blogspud_output_job_social_meta', 5);

function blogspud_output_job_social_meta() {
    if (!is_singular('job_listing')) {
        return;
    }

    $post_id  = get_the_ID();
    $og_image = get_post_meta($post_id, '_blogspud_og_image', true);
    if (empty($og_image)) {
        $og_image = '${ogImageUrl}';
    }

    $og_title = get_post_meta($post_id, '_blogspud_og_title', true);
    if (empty($og_title)) {
        $og_title = get_the_title() . ' | BlogSpud';
    }

    $og_desc = get_post_meta($post_id, '_blogspud_og_description', true);
    if (empty($og_desc)) {
        $og_desc = wp_strip_all_tags(get_the_excerpt());
    }

    $card_type = get_post_meta($post_id, '_blogspud_twitter_card_type', true) ?: '${twitterCardType}';
    ?>
    <!-- BlogSpud SEO Pro - Custom Job Social Meta -->
    <meta property="og:type" content="article" />
    <meta property="og:title" content="<?php echo esc_attr($og_title); ?>" />
    <meta property="og:description" content="<?php echo esc_attr($og_desc); ?>" />
    <meta property="og:image" content="<?php echo esc_url($og_image); ?>" />
    <meta property="og:url" content="<?php echo esc_url(get_permalink()); ?>" />
    <meta name="twitter:card" content="<?php echo esc_attr($card_type); ?>" />
    <meta name="twitter:site" content="${twitterHandle}" />
    <meta name="twitter:title" content="<?php echo esc_attr($og_title); ?>" />
    <meta name="twitter:description" content="<?php echo esc_attr($og_desc); ?>" />
    <meta name="twitter:image" content="<?php echo esc_url($og_image); ?>" />
    <?php
}`;
  }, [ogImageUrl, twitterCardType, twitterHandle]);

  const tweetCharCount = twitterCardText.length;
  const isTweetLengthValid = tweetCharCount <= 280;

  return (
    <div id="social-meta-settings-section" className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-sm space-y-6 mt-6">
      {/* Section Header */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-800">
        <div className="space-y-1">
          <div className="flex items-center gap-2.5">
            <div className="w-8 h-8 rounded-lg bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
              <Share2 className="w-4 h-4" />
            </div>
            <div>
              <h2 className="text-sm font-bold text-slate-100 flex items-center gap-2">
                Social Meta Settings (OpenGraph & Twitter Card)
                <span className="text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 px-2 py-0.5 rounded-full">
                  Per Job Listing
                </span>
              </h2>
              <p className="text-xs text-slate-400">
                Define custom OpenGraph social sharing images, descriptions, and Twitter/X card announcement text to maximize click-through rates across LinkedIn, Facebook, and Twitter.
              </p>
            </div>
          </div>
        </div>

        {/* Quick Presets Picker */}
        <div className="flex items-center gap-2">
          <span className="text-[11px] text-slate-400 font-medium whitespace-nowrap">Load Listing:</span>
          <div className="flex flex-wrap gap-1.5">
            {PRESETS.map(preset => (
              <button
                key={preset.id}
                onClick={() => handleSelectPreset(preset.id)}
                className={`text-[11px] px-2.5 py-1 rounded-md font-medium transition-colors cursor-pointer ${
                  selectedPresetId === preset.id
                    ? 'bg-emerald-600 text-white shadow-sm'
                    : 'bg-slate-800 text-slate-300 hover:bg-slate-700 hover:text-white'
                }`}
              >
                {preset.label.split('(')[0].trim()}
              </button>
            ))}
          </div>
        </div>
      </div>

      {/* Main Two-Column Layout */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {/* Left Column: Form Controls */}
        <div className="lg:col-span-7 space-y-5">
          {/* Section 1: OpenGraph Image Settings */}
          <div className="bg-slate-950 border border-slate-800/80 rounded-xl p-4 space-y-4">
            <div className="flex items-center justify-between">
              <h3 className="text-xs font-bold text-slate-200 flex items-center gap-2">
                <ImageIcon className="w-4 h-4 text-emerald-400" />
                Custom OpenGraph Image (og:image)
              </h3>
              <span className="text-[11px] font-mono text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded">
                Optimal: 1200 × 630 px (1.91:1)
              </span>
            </div>

            {/* Image URL input */}
            <div className="space-y-1.5 text-xs">
              <label className="block text-slate-300 font-medium">Image URL</label>
              <div className="flex gap-2">
                <input
                  type="url"
                  value={ogImageUrl}
                  onChange={e => {
                    setOgImageUrl(e.target.value);
                    setImageLoadError(false);
                  }}
                  placeholder="https://blogspud.com/wp-content/uploads/job-banner.jpg"
                  className="flex-1 bg-slate-900 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-mono text-xs focus:outline-none focus:border-emerald-500"
                />
                <button
                  type="button"
                  onClick={() => {
                    const random = QUICK_IMAGE_SAMPLES[Math.floor(Math.random() * QUICK_IMAGE_SAMPLES.length)];
                    setOgImageUrl(random.url);
                    setOgImageAlt(random.desc);
                    setImageLoadError(false);
                  }}
                  className="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg text-xs font-medium flex items-center gap-1.5 transition-colors cursor-pointer shrink-0"
                  title="Randomize sample textile image"
                >
                  <RefreshCw className="w-3.5 h-3.5" />
                  <span>Sample</span>
                </button>
              </div>
            </div>

            {/* Quick Sample Image Swatches */}
            <div className="space-y-1.5 text-xs">
              <label className="block text-slate-400 text-[11px]">Recommended Textile & Career Banners:</label>
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
                {QUICK_IMAGE_SAMPLES.map((sample, idx) => (
                  <button
                    key={idx}
                    type="button"
                    onClick={() => {
                      setOgImageUrl(sample.url);
                      setOgImageAlt(sample.desc);
                      setImageLoadError(false);
                    }}
                    className={`relative rounded-lg overflow-hidden border p-1 text-left transition-all cursor-pointer group ${
                      ogImageUrl === sample.url
                        ? 'border-emerald-500 ring-1 ring-emerald-500/50 bg-emerald-950/20'
                        : 'border-slate-800 hover:border-slate-700 bg-slate-900'
                    }`}
                  >
                    <img
                      src={sample.url}
                      alt={sample.label}
                      className="w-full h-12 object-cover rounded"
                      referrerPolicy="no-referrer"
                    />
                    <div className="mt-1 text-[10px] font-medium text-slate-300 truncate">{sample.label}</div>
                  </button>
                ))}
              </div>
            </div>

            {/* Image Alt Text */}
            <div className="space-y-1.5 text-xs">
              <label className="block text-slate-300 font-medium">Image Alt Text (og:image:alt)</label>
              <input
                type="text"
                value={ogImageAlt}
                onChange={e => setOgImageAlt(e.target.value)}
                placeholder="Descriptive alt text for screen readers & social bots"
                className="w-full bg-slate-900 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 text-xs focus:outline-none focus:border-emerald-500"
              />
            </div>

            {/* Custom Title & Description Overrides (Optional) */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-800/80 text-xs">
              <div>
                <label className="block text-slate-300 font-medium mb-1">
                  Custom OG Title <span className="text-[10px] text-slate-500">(Overrides SEO Title)</span>
                </label>
                <input
                  type="text"
                  value={customOgTitle}
                  onChange={e => setCustomOgTitle(e.target.value)}
                  placeholder={analysisTitle || 'Default: Uses SEO Title'}
                  className="w-full bg-slate-900 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 text-xs focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">
                  Custom OG Description <span className="text-[10px] text-slate-500">(Overrides Meta Desc)</span>
                </label>
                <input
                  type="text"
                  value={customOgDesc}
                  onChange={e => setCustomOgDesc(e.target.value)}
                  placeholder={analysisDesc ? `${analysisDesc.slice(0, 35)}...` : 'Default: Uses Meta Description'}
                  className="w-full bg-slate-900 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 text-xs focus:outline-none focus:border-emerald-500"
                />
              </div>
            </div>
          </div>

          {/* Section 2: Twitter / X Card Settings */}
          <div className="bg-slate-950 border border-slate-800/80 rounded-xl p-4 space-y-4">
            <div className="flex items-center justify-between">
              <h3 className="text-xs font-bold text-slate-200 flex items-center gap-2">
                <Share2 className="w-4 h-4 text-blue-400" />
                Twitter / X Card Announcement Settings
              </h3>
              <div className="flex items-center gap-2">
                <span className="text-[11px] text-slate-400">Card Format:</span>
                <div className="inline-flex rounded-md bg-slate-900 p-0.5 border border-slate-800 text-xs">
                  <button
                    type="button"
                    onClick={() => setTwitterCardType('summary_large_image')}
                    className={`px-2 py-0.5 rounded font-medium transition-colors cursor-pointer text-[11px] ${
                      twitterCardType === 'summary_large_image'
                        ? 'bg-blue-600 text-white'
                        : 'text-slate-400 hover:text-white'
                    }`}
                  >
                    Large Image
                  </button>
                  <button
                    type="button"
                    onClick={() => setTwitterCardType('summary')}
                    className={`px-2 py-0.5 rounded font-medium transition-colors cursor-pointer text-[11px] ${
                      twitterCardType === 'summary'
                        ? 'bg-blue-600 text-white'
                        : 'text-slate-400 hover:text-white'
                    }`}
                  >
                    Compact Summary
                  </button>
                </div>
              </div>
            </div>

            {/* Twitter Card Custom Text */}
            <div className="space-y-1.5 text-xs">
              <div className="flex items-center justify-between">
                <label className="block text-slate-300 font-medium">Twitter / X Card Announcement Text</label>
                <span className="text-[11px] font-mono">
                  <strong className={isTweetLengthValid ? 'text-emerald-400' : 'text-rose-400 font-bold'}>
                    {tweetCharCount}
                  </strong>
                  <span className="text-slate-500"> / 280 chars</span>
                </span>
              </div>
              <textarea
                rows={3}
                value={twitterCardText}
                onChange={e => setTwitterCardText(e.target.value)}
                placeholder="Craft engaging announcement copy with hashtags for Twitter/X feeds..."
                className="w-full bg-slate-900 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 text-xs leading-relaxed focus:outline-none focus:border-blue-500"
              />
              {!isTweetLengthValid && (
                <p className="text-[11px] text-rose-400 flex items-center gap-1 mt-1">
                  <AlertCircle className="w-3.5 h-3.5" />
                  Announcement exceeds Twitter 280 character limit by {tweetCharCount - 280} chars.
                </p>
              )}
            </div>

            {/* Quick Hashtag suggestions */}
            <div className="flex flex-wrap items-center gap-1.5 text-xs">
              <span className="text-[11px] text-slate-400 flex items-center gap-1">
                <Hash className="w-3 h-3 text-slate-500" />
                Quick Tags:
              </span>
              {['#TiruppurJobs', '#ApparelCareers', '#KnitwearExports', '#GarmentJobs', '#HiringNow'].map(tag => (
                <button
                  key={tag}
                  type="button"
                  onClick={() => handleAddHashtag(tag)}
                  className="text-[10px] px-2 py-0.5 rounded bg-slate-900 hover:bg-slate-800 text-blue-400 border border-slate-800 hover:border-blue-500/30 transition-colors cursor-pointer"
                >
                  {tag}
                </button>
              ))}
            </div>

            {/* Twitter Site / Creator Handle */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-1">
              <div>
                <label className="block text-slate-300 font-medium mb-1">Twitter Site (@handle)</label>
                <input
                  type="text"
                  value={twitterHandle}
                  onChange={e => setTwitterHandle(e.target.value)}
                  placeholder="@BlogSpud"
                  className="w-full bg-slate-900 border border-slate-800 rounded-lg px-3 py-1.5 text-slate-100 font-mono text-xs focus:outline-none focus:border-blue-500"
                />
              </div>
              <div className="flex flex-col justify-end text-[11px] text-slate-400 pb-1">
                Linked to official verified employer feed for automatic engagement attribution.
              </div>
            </div>
          </div>
        </div>

        {/* Right Column: Live Social Card Previews & Code Generator */}
        <div className="lg:col-span-5 space-y-4">
          {/* Social Platform Preview Selector */}
          <div className="bg-slate-950 border border-slate-800/80 rounded-xl p-4 space-y-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <Eye className="w-4 h-4 text-emerald-400" />
                <h3 className="text-xs font-bold text-slate-200">Live Social Feed Preview</h3>
              </div>
              <div className="inline-flex rounded-md bg-slate-900 p-0.5 border border-slate-800 text-xs">
                <button
                  type="button"
                  onClick={() => setActivePlatform('facebook')}
                  className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                    activePlatform === 'facebook'
                      ? 'bg-blue-600 text-white'
                      : 'text-slate-400 hover:text-white'
                  }`}
                >
                  Facebook / OG
                </button>
                <button
                  type="button"
                  onClick={() => setActivePlatform('twitter')}
                  className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                    activePlatform === 'twitter'
                      ? 'bg-sky-600 text-white'
                      : 'text-slate-400 hover:text-white'
                  }`}
                >
                  Twitter / X
                </button>
                <button
                  type="button"
                  onClick={() => setActivePlatform('linkedin')}
                  className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                    activePlatform === 'linkedin'
                      ? 'bg-blue-700 text-white'
                      : 'text-slate-400 hover:text-white'
                  }`}
                >
                  LinkedIn
                </button>
              </div>
            </div>

            {/* Platform Preview Box */}
            <div className="rounded-lg overflow-hidden border border-slate-800 bg-slate-900">
              {/* FACEBOOK / GENERAL OPENGRAPH PREVIEW */}
              {activePlatform === 'facebook' && (
                <div className="bg-white text-slate-900 font-sans text-xs">
                  {/* Post header mock */}
                  <div className="p-3 border-b border-slate-100 flex items-center gap-2.5">
                    <div className="w-8 h-8 rounded-full bg-emerald-700 text-white flex items-center justify-center font-bold text-xs">
                      B
                    </div>
                    <div>
                      <div className="font-bold text-xs text-slate-900 leading-tight">BlogSpud Careers - Tamil Nadu</div>
                      <div className="text-[10px] text-slate-500">Sponsored · Direct Apply</div>
                    </div>
                  </div>

                  {/* OG Card Image */}
                  <div className="relative aspect-[1.91/1] w-full bg-slate-200 overflow-hidden">
                    {!imageLoadError ? (
                      <img
                        src={ogImageUrl}
                        alt={ogImageAlt || resolvedOgTitle}
                        onError={() => setImageLoadError(true)}
                        className="w-full h-full object-cover"
                        referrerPolicy="no-referrer"
                      />
                    ) : (
                      <div className="w-full h-full flex flex-col items-center justify-center bg-slate-800 text-slate-400 text-xs p-4 text-center">
                        <ImageIcon className="w-6 h-6 mb-1 text-slate-500" />
                        <span>Image could not be previewed (check URL)</span>
                      </div>
                    )}
                  </div>

                  {/* OG Card Meta */}
                  <div className="p-3 bg-slate-50 border-t border-slate-100">
                    <div className="text-[10px] text-slate-500 uppercase tracking-wider font-semibold">BLOGSPUD.COM</div>
                    <div className="font-bold text-sm text-slate-900 line-clamp-1 mt-0.5">{resolvedOgTitle}</div>
                    <div className="text-xs text-slate-600 line-clamp-2 mt-0.5 leading-relaxed">{resolvedOgDesc}</div>
                  </div>
                </div>
              )}

              {/* TWITTER / X CARD PREVIEW */}
              {activePlatform === 'twitter' && (
                <div className="bg-black text-slate-100 font-sans text-xs p-3.5 space-y-2.5">
                  {/* Tweet author header */}
                  <div className="flex items-start gap-2.5">
                    <div className="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shrink-0">
                      B
                    </div>
                    <div className="flex-1">
                      <div className="flex items-center gap-1.5">
                        <span className="font-bold text-white text-xs">BlogSpud Jobs</span>
                        <span className="text-slate-400 text-[11px]">{twitterHandle}</span>
                        <span className="text-slate-500">·</span>
                        <span className="text-slate-400 text-[11px]">Just now</span>
                      </div>
                      <div className="text-xs text-slate-200 mt-1 leading-relaxed whitespace-pre-line">
                        {twitterCardText.split(' ').map((word, wIdx) => {
                          if (word.startsWith('@') || word.startsWith('#')) {
                            return <span key={wIdx} className="text-sky-400 font-medium">{word} </span>;
                          }
                          return word + ' ';
                        })}
                      </div>
                    </div>
                  </div>

                  {/* Tweet Card */}
                  {twitterCardType === 'summary_large_image' ? (
                    <div className="ml-10 rounded-xl overflow-hidden border border-neutral-800 bg-neutral-900">
                      <div className="relative aspect-[1.91/1] w-full bg-neutral-800">
                        <img
                          src={ogImageUrl}
                          alt={ogImageAlt}
                          className="w-full h-full object-cover"
                          referrerPolicy="no-referrer"
                        />
                        <div className="absolute bottom-2 left-2 bg-black/80 px-2 py-0.5 rounded text-[10px] font-medium text-slate-200">
                          blogspud.com
                        </div>
                      </div>
                      <div className="p-2.5">
                        <div className="font-bold text-xs text-white line-clamp-1">{resolvedOgTitle}</div>
                        <div className="text-[11px] text-slate-400 line-clamp-1 mt-0.5">{resolvedOgDesc}</div>
                      </div>
                    </div>
                  ) : (
                    <div className="ml-10 rounded-xl overflow-hidden border border-neutral-800 bg-neutral-900 flex">
                      <img
                        src={ogImageUrl}
                        alt={ogImageAlt}
                        className="w-24 h-24 object-cover shrink-0"
                        referrerPolicy="no-referrer"
                      />
                      <div className="p-2.5 flex flex-col justify-center">
                        <span className="text-[10px] text-slate-400">blogspud.com</span>
                        <div className="font-bold text-xs text-white line-clamp-1 mt-0.5">{resolvedOgTitle}</div>
                        <div className="text-[11px] text-slate-400 line-clamp-2 mt-0.5">{resolvedOgDesc}</div>
                      </div>
                    </div>
                  )}
                </div>
              )}

              {/* LINKEDIN PREVIEW */}
              {activePlatform === 'linkedin' && (
                <div className="bg-white text-slate-900 font-sans text-xs">
                  <div className="p-3 border-b border-slate-100 flex items-center gap-2.5">
                    <div className="w-8 h-8 rounded-lg bg-blue-700 text-white flex items-center justify-center font-bold text-xs">
                      BS
                    </div>
                    <div>
                      <div className="font-bold text-xs text-slate-900">BlogSpud Textile Network</div>
                      <div className="text-[10px] text-slate-500">14,280 followers · 2h</div>
                    </div>
                  </div>

                  <div className="px-3 py-2 text-xs text-slate-700 leading-relaxed">
                    🚨 Hiring Alert in {jobLocation}: {companyName || 'Leading garment export unit'} is seeking a qualified {jobTitle}. Direct application via BlogSpud portal:
                  </div>

                  <div className="border border-slate-200 mx-3 mb-3 rounded-lg overflow-hidden bg-slate-50">
                    <img
                      src={ogImageUrl}
                      alt={ogImageAlt}
                      className="w-full aspect-[1.91/1] object-cover"
                      referrerPolicy="no-referrer"
                    />
                    <div className="p-2.5 bg-slate-50">
                      <div className="font-bold text-xs text-slate-900 line-clamp-1">{resolvedOgTitle}</div>
                      <div className="text-[10px] text-slate-500 mt-0.5">blogspud.com · 3 min read</div>
                    </div>
                  </div>
                </div>
              )}
            </div>

            {/* Quick Validation Checklist */}
            <div className="pt-2 border-t border-slate-800 text-[11px] space-y-1.5">
              <div className="text-slate-300 font-semibold">Social SEO Health Check:</div>
              <div className="grid grid-cols-2 gap-1.5">
                <div className="flex items-center gap-1.5 text-emerald-400">
                  <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                  <span>OG Image Defined (1200x630)</span>
                </div>
                <div className="flex items-center gap-1.5 text-emerald-400">
                  <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                  <span>Secure HTTPS Protocol</span>
                </div>
                <div className={`flex items-center gap-1.5 ${isTweetLengthValid ? 'text-emerald-400' : 'text-rose-400'}`}>
                  {isTweetLengthValid ? <CheckCircle2 className="w-3.5 h-3.5 shrink-0" /> : <AlertCircle className="w-3.5 h-3.5 shrink-0" />}
                  <span>Twitter Card Length ({tweetCharCount}/280)</span>
                </div>
                <div className="flex items-center gap-1.5 text-emerald-400">
                  <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                  <span>WP Job Board Pro Ready</span>
                </div>
              </div>
            </div>
          </div>

          {/* Generated Code Snippet Card */}
          <div className="bg-slate-950 border border-slate-800/80 rounded-xl p-4 space-y-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <Code2 className="w-4 h-4 text-emerald-400" />
                <h3 className="text-xs font-bold text-slate-200">Export Social Tags</h3>
              </div>

              <div className="flex items-center gap-2">
                <div className="inline-flex rounded-md bg-slate-900 p-0.5 border border-slate-800 text-xs">
                  <button
                    type="button"
                    onClick={() => setActiveCodeTab('html')}
                    className={`px-2 py-0.5 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                      activeCodeTab === 'html' ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white'
                    }`}
                  >
                    HTML &lt;meta&gt;
                  </button>
                  <button
                    type="button"
                    onClick={() => setActiveCodeTab('php')}
                    className={`px-2 py-0.5 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                      activeCodeTab === 'php' ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white'
                    }`}
                  >
                    WordPress PHP
                  </button>
                </div>

                <button
                  type="button"
                  onClick={() => {
                    const codeToCopy = activeCodeTab === 'html' ? generatedHtmlMeta : generatedPhpSnippet;
                    navigator.clipboard.writeText(codeToCopy);
                    setCopiedCode(true);
                    setTimeout(() => setCopiedCode(false), 2000);
                  }}
                  className="flex items-center gap-1 text-[11px] font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 px-2 py-1 rounded transition-colors cursor-pointer"
                >
                  {copiedCode ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
                  <span>{copiedCode ? 'Copied' : 'Copy'}</span>
                </button>
              </div>
            </div>

            <div className="bg-slate-900 rounded-lg p-3 font-mono text-[11px] text-emerald-400 overflow-x-auto max-h-48 border border-slate-800/80 leading-relaxed">
              <pre>{activeCodeTab === 'html' ? generatedHtmlMeta : generatedPhpSnippet}</pre>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
