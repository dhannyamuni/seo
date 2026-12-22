import React, { useState } from 'react';
import {
  MapPin,
  Building2,
  Phone,
  Share2,
  Clock,
  Compass,
  Eye,
  Save,
  CheckCircle2,
  AlertTriangle,
  Copy,
  Check,
  ExternalLink,
  Sparkles,
  Sliders,
  Globe,
  Mail,
  Navigation,
  Info
} from 'lucide-react';

export interface LocalSeoTabProps {
  localBusinessName: string;
  setLocalBusinessName: (val: string) => void;
  localSchemaType: 'LocalBusiness' | 'EmploymentAgency' | 'Organization' | 'RecruitmentAgency' | 'ProfessionalService';
  setLocalSchemaType: (val: 'LocalBusiness' | 'EmploymentAgency' | 'Organization' | 'RecruitmentAgency' | 'ProfessionalService') => void;
  localLogoUrl: string;
  setLocalLogoUrl: (val: string) => void;
  localWebsiteUrl: string;
  setLocalWebsiteUrl: (val: string) => void;
  localDescription: string;
  setLocalDescription: (val: string) => void;
  localStreet: string;
  setLocalStreet: (val: string) => void;
  localCity: string;
  setLocalCity: (val: string) => void;
  localState: string;
  setLocalState: (val: string) => void;
  localPostal: string;
  setLocalPostal: (val: string) => void;
  localCountry: string;
  setLocalCountry: (val: string) => void;
  localPhone: string;
  setLocalPhone: (val: string) => void;
  localEmail: string;
  setLocalEmail: (val: string) => void;
  localPriceRange: string;
  setLocalPriceRange: (val: string) => void;
  localLat: string;
  setLocalLat: (val: string) => void;
  localLng: string;
  setLocalLng: (val: string) => void;
  localOpeningDays: string[];
  setLocalOpeningDays: React.Dispatch<React.SetStateAction<string[]>>;
  localOpensAt: string;
  setLocalOpensAt: (val: string) => void;
  localClosesAt: string;
  setLocalClosesAt: (val: string) => void;
  socialLinkedin: string;
  setSocialLinkedin: (val: string) => void;
  socialTwitter: string;
  setSocialTwitter: (val: string) => void;
  socialFacebook: string;
  setSocialFacebook: (val: string) => void;
  socialInstagram: string;
  setSocialInstagram: (val: string) => void;
  socialYoutube: string;
  setSocialYoutube: (val: string) => void;
  schemaMode: 'graph' | 'localOnly' | 'orgOnly';
  setSchemaMode: (val: 'graph' | 'localOnly' | 'orgOnly') => void;
  generatedLocalJsonLd: Record<string, any>;
  localSeoChecks: {
    checks: { label: string; desc: string; passed: boolean; value: string }[];
    passedCount: number;
    score: number;
  };
  loadTiruppurAgencyPreset: () => void;
  loadKnitwearCorporatePreset: () => void;
  loadCoimbatoreTechPreset: () => void;
  handleSaveLocalSeoSettings: () => Promise<void>;
  isSavingLocalSettings: boolean;
  saveSuccessNotice: boolean;
}

const ALL_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

export const LocalSeoTab: React.FC<LocalSeoTabProps> = ({
  localBusinessName,
  setLocalBusinessName,
  localSchemaType,
  setLocalSchemaType,
  localLogoUrl,
  setLocalLogoUrl,
  localWebsiteUrl,
  setLocalWebsiteUrl,
  localDescription,
  setLocalDescription,
  localStreet,
  setLocalStreet,
  localCity,
  setLocalCity,
  localState,
  setLocalState,
  localPostal,
  setLocalPostal,
  localCountry,
  setLocalCountry,
  localPhone,
  setLocalPhone,
  localEmail,
  setLocalEmail,
  localPriceRange,
  setLocalPriceRange,
  localLat,
  setLocalLat,
  localLng,
  setLocalLng,
  localOpeningDays,
  setLocalOpeningDays,
  localOpensAt,
  setLocalOpensAt,
  localClosesAt,
  setLocalClosesAt,
  socialLinkedin,
  setSocialLinkedin,
  socialTwitter,
  setSocialTwitter,
  socialFacebook,
  setSocialFacebook,
  socialInstagram,
  setSocialInstagram,
  socialYoutube,
  setSocialYoutube,
  schemaMode,
  setSchemaMode,
  generatedLocalJsonLd,
  localSeoChecks,
  loadTiruppurAgencyPreset,
  loadKnitwearCorporatePreset,
  loadCoimbatoreTechPreset,
  handleSaveLocalSeoSettings,
  isSavingLocalSettings,
  saveSuccessNotice,
}) => {
  const [activePreviewTab, setActivePreviewTab] = useState<'code' | 'knowledgeCard'>('code');
  const [copiedJson, setCopiedJson] = useState(false);

  const jsonString = JSON.stringify(generatedLocalJsonLd, null, 2);

  const handleCopyCode = () => {
    navigator.clipboard.writeText(`<script type="application/ld+json">\n${jsonString}\n</script>`);
    setCopiedJson(true);
    setTimeout(() => setCopiedJson(false), 2000);
  };

  const toggleDay = (day: string) => {
    setLocalOpeningDays(prev => 
      prev.includes(day) ? prev.filter(d => d !== day) : [...prev, day]
    );
  };

  return (
    <div className="space-y-6">
      {/* Top Banner & Quick Actions */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div className="space-y-1">
            <div className="flex items-center gap-2">
              <span className="p-2 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                <MapPin className="w-5 h-5" />
              </span>
              <div>
                <h2 className="text-base font-bold text-slate-100 flex items-center gap-2">
                  Local SEO & Organization Schema Manager
                  <span className="text-[11px] px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-semibold border border-emerald-500/30">
                    Schema.org v2026
                  </span>
                </h2>
                <p className="text-xs text-slate-400">
                  Input business identity, physical address, phone, and verified social profiles to output schema graph for Google Knowledge Panels & Local 3-Pack.
                </p>
              </div>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <div className="flex items-center gap-1 bg-slate-950 p-1 rounded-lg border border-slate-800 text-xs">
              <span className="text-[11px] text-slate-400 px-2 font-medium">Quick Presets:</span>
              <button
                type="button"
                onClick={loadTiruppurAgencyPreset}
                className="px-2 py-1 rounded text-[11px] font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 transition-colors"
                title="Tiruppur Employment & Media Hub"
              >
                Tiruppur Hub
              </button>
              <button
                type="button"
                onClick={loadKnitwearCorporatePreset}
                className="px-2 py-1 rounded text-[11px] font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 transition-colors"
                title="Garment Export Manufacturer"
              >
                Exporter
              </button>
              <button
                type="button"
                onClick={loadCoimbatoreTechPreset}
                className="px-2 py-1 rounded text-[11px] font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 transition-colors"
                title="Regional Executive Search"
              >
                Coimbatore Tech
              </button>
            </div>

            <button
              type="button"
              onClick={handleSaveLocalSeoSettings}
              disabled={isSavingLocalSettings}
              className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white shadow-sm transition-colors cursor-pointer disabled:opacity-50"
            >
              <Save className="w-3.5 h-3.5" />
              {isSavingLocalSettings ? 'Saving...' : 'Save Settings'}
            </button>
          </div>
        </div>

        {/* Live Save Success Notice */}
        {saveSuccessNotice && (
          <div className="mt-4 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs flex items-center justify-between animate-fadeIn">
            <div className="flex items-center gap-2">
              <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
              <span>
                <strong>Success:</strong> Local SEO settings synchronized to WordPress database (<code>wp_options: blogspud_seo_settings</code>) and sanitized.
              </span>
            </div>
            <span className="text-[11px] text-emerald-400 font-mono">Status: HTTP 200 OK</span>
          </div>
        )}
      </div>

      {/* Main 2-Column Interface */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {/* Left Column: Form Controls (7 cols) */}
        <div className="lg:col-span-7 space-y-5">
          {/* Card 1: Schema Format & Primary Type */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-800/80 pb-3">
              <div className="flex items-center gap-2">
                <Sliders className="w-4 h-4 text-emerald-400" />
                <h3 className="text-sm font-semibold text-slate-200">Schema Graph Configuration</h3>
              </div>
              <span className="text-[11px] text-slate-400 font-mono">@context: schema.org</span>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
              <div>
                <label className="block text-slate-300 font-medium mb-1.5">Primary Schema Entity Type</label>
                <select
                  value={localSchemaType}
                  onChange={(e) => setLocalSchemaType(e.target.value as any)}
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-200 focus:outline-none focus:border-emerald-500"
                >
                  <option value="EmploymentAgency">EmploymentAgency (Job Portal / Recruitment)</option>
                  <option value="LocalBusiness">LocalBusiness (General Local Entity)</option>
                  <option value="Organization">Organization (Corporate Entity)</option>
                  <option value="RecruitmentAgency">RecruitmentAgency (Staffing Agency)</option>
                  <option value="ProfessionalService">ProfessionalService (Consulting & Services)</option>
                </select>
                <p className="text-[11px] text-slate-400 mt-1">Recommended for recruitment & career media hubs.</p>
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1.5">Graph Output Format</label>
                <select
                  value={schemaMode}
                  onChange={(e) => setSchemaMode(e.target.value as any)}
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-200 focus:outline-none focus:border-emerald-500"
                >
                  <option value="graph">Dual Graph (LocalBusiness + Organization)</option>
                  <option value="localOnly">LocalBusiness / EmploymentAgency Only</option>
                  <option value="orgOnly">Organization Only</option>
                </select>
                <p className="text-[11px] text-slate-400 mt-1">Dual graph establishes local physical presence and brand authority.</p>
              </div>
            </div>
          </div>

          {/* Card 2: Business Identity & Branding */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex items-center gap-2 border-b border-slate-800/80 pb-3">
              <Building2 className="w-4 h-4 text-emerald-400" />
              <h3 className="text-sm font-semibold text-slate-200">Business Identity & Branding</h3>
            </div>

            <div className="space-y-3.5 text-xs">
              <div>
                <label className="block text-slate-300 font-medium mb-1">
                  Business / Hub Name <span className="text-red-400">*</span>
                </label>
                <input
                  type="text"
                  value={localBusinessName}
                  onChange={(e) => setLocalBusinessName(e.target.value)}
                  placeholder="e.g. BlogSpud Media & Careers Hub"
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-slate-300 font-medium mb-1">
                    Official Website URL
                  </label>
                  <input
                    type="url"
                    value={localWebsiteUrl}
                    onChange={(e) => setLocalWebsiteUrl(e.target.value)}
                    placeholder="https://blogspud.com"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                  />
                </div>

                <div>
                  <label className="block text-slate-300 font-medium mb-1">
                    Price Range / Tier
                  </label>
                  <input
                    type="text"
                    value={localPriceRange}
                    onChange={(e) => setLocalPriceRange(e.target.value)}
                    placeholder="e.g. Free for Jobseekers or $$"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                  />
                </div>
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">
                  Brand Logo Image URL (ImageObject)
                </label>
                <div className="flex gap-2">
                  <input
                    type="url"
                    value={localLogoUrl}
                    onChange={(e) => setLocalLogoUrl(e.target.value)}
                    placeholder="https://blogspud.com/wp-content/uploads/logo.png"
                    className="flex-1 bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                  />
                  {localLogoUrl && (
                    <div className="w-9 h-9 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center overflow-hidden shrink-0">
                      <img
                        src={localLogoUrl}
                        alt="Logo Preview"
                        className="w-full h-full object-contain p-1"
                        onError={(e) => {
                          (e.target as HTMLElement).style.display = 'none';
                        }}
                      />
                    </div>
                  )}
                </div>
                <p className="text-[11px] text-slate-500 mt-1">Google recommends min. 112x112px square in PNG, JPG, or SVG.</p>
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">
                  Business Description
                </label>
                <textarea
                  rows={2}
                  value={localDescription}
                  onChange={(e) => setLocalDescription(e.target.value)}
                  placeholder="Summary of services, recruitment scope, and industry focus..."
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500 text-xs"
                />
              </div>
            </div>
          </div>

          {/* Card 3: Physical Address & Geo Coordinates */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-800/80 pb-3">
              <div className="flex items-center gap-2">
                <Navigation className="w-4 h-4 text-emerald-400" />
                <h3 className="text-sm font-semibold text-slate-200">Physical Address & Geo Coordinates</h3>
              </div>
              <span className="text-[11px] text-emerald-400 font-medium">Google Maps Ready</span>
            </div>

            <div className="space-y-3.5 text-xs">
              <div>
                <label className="block text-slate-300 font-medium mb-1">Street Address</label>
                <input
                  type="text"
                  value={localStreet}
                  onChange={(e) => setLocalStreet(e.target.value)}
                  placeholder="42 Avinashi Road, Near Kumaran Road"
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                  <label className="block text-slate-300 font-medium mb-1">City / Locality</label>
                  <input
                    type="text"
                    value={localCity}
                    onChange={(e) => setLocalCity(e.target.value)}
                    placeholder="Tiruppur"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                  />
                </div>

                <div>
                  <label className="block text-slate-300 font-medium mb-1">State / Region</label>
                  <input
                    type="text"
                    value={localState}
                    onChange={(e) => setLocalState(e.target.value)}
                    placeholder="Tamil Nadu"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                  />
                </div>

                <div>
                  <label className="block text-slate-300 font-medium mb-1">Postal Code</label>
                  <input
                    type="text"
                    value={localPostal}
                    onChange={(e) => setLocalPostal(e.target.value)}
                    placeholder="641602"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                  />
                </div>

                <div>
                  <label className="block text-slate-300 font-medium mb-1">Country</label>
                  <input
                    type="text"
                    value={localCountry}
                    onChange={(e) => setLocalCountry(e.target.value)}
                    placeholder="India"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                  />
                </div>
              </div>

              {/* Coordinates */}
              <div className="p-3 bg-slate-950 rounded-lg border border-slate-800/90 space-y-2">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-1.5 text-slate-300 font-medium">
                    <Compass className="w-3.5 h-3.5 text-emerald-400" />
                    <span>GPS Coordinates (GeoCoordinates)</span>
                  </div>
                  <div className="flex gap-2">
                    <button
                      type="button"
                      onClick={() => { setLocalLat('11.1085'); setLocalLng('77.3411'); }}
                      className="text-[10px] text-emerald-400 hover:text-emerald-300 underline"
                    >
                      Tiruppur GPS
                    </button>
                    <button
                      type="button"
                      onClick={() => { setLocalLat('11.0168'); setLocalLng('76.9558'); }}
                      className="text-[10px] text-emerald-400 hover:text-emerald-300 underline"
                    >
                      Coimbatore GPS
                    </button>
                  </div>
                </div>

                <div className="grid grid-cols-2 gap-3">
                  <div>
                    <label className="block text-[11px] text-slate-400 mb-0.5">Latitude</label>
                    <input
                      type="text"
                      value={localLat}
                      onChange={(e) => setLocalLat(e.target.value)}
                      placeholder="11.1085"
                      className="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-1.5 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                    />
                  </div>
                  <div>
                    <label className="block text-[11px] text-slate-400 mb-0.5">Longitude</label>
                    <input
                      type="text"
                      value={localLng}
                      onChange={(e) => setLocalLng(e.target.value)}
                      placeholder="77.3411"
                      className="w-full bg-slate-900 border border-slate-800 rounded px-2.5 py-1.5 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                    />
                  </div>
                </div>
                <p className="text-[11px] text-slate-500">Crucial for Google Maps pin location and vicinity searches like "garment jobs near me".</p>
              </div>
            </div>
          </div>

          {/* Card 4: Contact Information & Operating Hours */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex items-center gap-2 border-b border-slate-800/80 pb-3">
              <Phone className="w-4 h-4 text-emerald-400" />
              <h3 className="text-sm font-semibold text-slate-200">Contact Information & Hours</h3>
            </div>

            <div className="space-y-3.5 text-xs">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-slate-300 font-medium mb-1">
                    Telephone Number (E.164) <span className="text-red-400">*</span>
                  </label>
                  <div className="relative">
                    <Phone className="w-3.5 h-3.5 text-slate-500 absolute left-3 top-2.5" />
                    <input
                      type="tel"
                      value={localPhone}
                      onChange={(e) => setLocalPhone(e.target.value)}
                      placeholder="+91 421 2200000"
                      className="w-full bg-slate-950 border border-slate-800 rounded-lg pl-8 pr-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                    />
                  </div>
                  <p className="text-[11px] text-slate-500 mt-1">Enables 1-click click-to-call on mobile SERPs.</p>
                </div>

                <div>
                  <label className="block text-slate-300 font-medium mb-1">Contact Email</label>
                  <div className="relative">
                    <Mail className="w-3.5 h-3.5 text-slate-500 absolute left-3 top-2.5" />
                    <input
                      type="email"
                      value={localEmail}
                      onChange={(e) => setLocalEmail(e.target.value)}
                      placeholder="careers@blogspud.com"
                      className="w-full bg-slate-950 border border-slate-800 rounded-lg pl-8 pr-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                    />
                  </div>
                </div>
              </div>

              {/* Operating Days */}
              <div>
                <div className="flex items-center justify-between mb-1.5">
                  <label className="text-slate-300 font-medium">Weekly Operating Schedule</label>
                  <span className="text-[11px] text-slate-400">
                    {localOpeningDays.length} days active
                  </span>
                </div>
                <div className="flex flex-wrap gap-1.5">
                  {ALL_DAYS.map((day) => {
                    const active = localOpeningDays.includes(day);
                    return (
                      <button
                        key={day}
                        type="button"
                        onClick={() => toggleDay(day)}
                        className={`px-2.5 py-1 rounded text-xs font-medium transition-colors cursor-pointer ${
                          active
                            ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40'
                            : 'bg-slate-950 text-slate-400 border border-slate-800 hover:border-slate-700'
                        }`}
                      >
                        {day.slice(0, 3)}
                      </button>
                    );
                  })}
                </div>
              </div>

              <div className="grid grid-cols-2 gap-3 pt-1">
                <div>
                  <label className="block text-[11px] text-slate-400 mb-1">Opens At</label>
                  <input
                    type="time"
                    value={localOpensAt}
                    onChange={(e) => setLocalOpensAt(e.target.value)}
                    className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-100 font-mono text-xs focus:outline-none focus:border-emerald-500"
                  />
                </div>
                <div>
                  <label className="block text-[11px] text-slate-400 mb-1">Closes At</label>
                  <input
                    type="time"
                    value={localClosesAt}
                    onChange={(e) => setLocalClosesAt(e.target.value)}
                    className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-100 font-mono text-xs focus:outline-none focus:border-emerald-500"
                  />
                </div>
              </div>
            </div>
          </div>

          {/* Card 5: Social Profiles (sameAs) */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-800/80 pb-3">
              <div className="flex items-center gap-2">
                <Share2 className="w-4 h-4 text-emerald-400" />
                <h3 className="text-sm font-semibold text-slate-200">Social Profiles (sameAs)</h3>
              </div>
              <span className="text-[11px] text-slate-400 font-mono">Knowledge Panel Links</span>
            </div>

            <div className="space-y-3 text-xs">
              <p className="text-[11px] text-slate-400">
                Google verifies your official entity by cross-referencing your website with its official profiles on major networks.
              </p>

              <div>
                <label className="block text-slate-300 font-medium mb-1">LinkedIn Company / Org Page</label>
                <input
                  type="url"
                  value={socialLinkedin}
                  onChange={(e) => setSocialLinkedin(e.target.value)}
                  placeholder="https://www.linkedin.com/company/blogspud"
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">Twitter / X Profile</label>
                <input
                  type="url"
                  value={socialTwitter}
                  onChange={(e) => setSocialTwitter(e.target.value)}
                  placeholder="https://twitter.com/BlogSpudJobs"
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">Facebook Official Page</label>
                <input
                  type="url"
                  value={socialFacebook}
                  onChange={(e) => setSocialFacebook(e.target.value)}
                  placeholder="https://facebook.com/blogspud"
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-slate-300 font-medium mb-1">Instagram Handle URL</label>
                  <input
                    type="url"
                    value={socialInstagram}
                    onChange={(e) => setSocialInstagram(e.target.value)}
                    placeholder="https://instagram.com/blogspud_careers"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                  />
                </div>

                <div>
                  <label className="block text-slate-300 font-medium mb-1">YouTube Channel URL</label>
                  <input
                    type="url"
                    value={socialYoutube}
                    onChange={(e) => setSocialYoutube(e.target.value)}
                    placeholder="https://youtube.com/@BlogSpud"
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 font-mono text-[11px] focus:outline-none focus:border-emerald-500"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Right Column: Live Output & Google Preview (5 cols) */}
        <div className="lg:col-span-5 space-y-5">
          {/* Output Card */}
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 shadow-sm space-y-4 sticky top-6">
            {/* Header with Preview Mode Tabs */}
            <div className="flex items-center justify-between border-b border-slate-800/80 pb-3">
              <div className="flex items-center gap-1 bg-slate-950 p-1 rounded-lg border border-slate-800">
                <button
                  type="button"
                  onClick={() => setActivePreviewTab('code')}
                  className={`flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-medium transition-colors ${
                    activePreviewTab === 'code'
                      ? 'bg-slate-800 text-emerald-400 shadow-xs'
                      : 'text-slate-400 hover:text-slate-200'
                  }`}
                >
                  <Eye className="w-3.5 h-3.5" />
                  JSON-LD Output
                </button>
                <button
                  type="button"
                  onClick={() => setActivePreviewTab('knowledgeCard')}
                  className={`flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-medium transition-colors ${
                    activePreviewTab === 'knowledgeCard'
                      ? 'bg-slate-800 text-emerald-400 shadow-xs'
                      : 'text-slate-400 hover:text-slate-200'
                  }`}
                >
                  <Building2 className="w-3.5 h-3.5" />
                  SERP Card Preview
                </button>
              </div>

              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={handleCopyCode}
                  className="flex items-center gap-1 text-xs text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 px-2.5 py-1 rounded border border-slate-700 transition-colors"
                >
                  {copiedJson ? (
                    <>
                      <Check className="w-3 h-3 text-emerald-400" />
                      <span className="text-emerald-400">Copied</span>
                    </>
                  ) : (
                    <>
                      <Copy className="w-3 h-3" />
                      <span>Copy</span>
                    </>
                  )}
                </button>

                <a
                  href="https://search.google.com/test/rich-results"
                  target="_blank"
                  rel="noopener noreferrer"
                  className="text-xs text-slate-400 hover:text-emerald-400 flex items-center gap-1 transition-colors"
                  title="Test in Google Rich Results"
                >
                  <ExternalLink className="w-3.5 h-3.5" />
                </a>
              </div>
            </div>

            {/* TAB CONTENT 1: JSON-LD Syntax Code View */}
            {activePreviewTab === 'code' && (
              <div className="space-y-2">
                <div className="flex items-center justify-between text-[11px] text-slate-400">
                  <span>Script Tag Ready:</span>
                  <span className="font-mono text-emerald-400">application/ld+json</span>
                </div>

                <div className="bg-slate-950 rounded-lg p-3 font-mono text-[11px] text-emerald-300 border border-slate-800 max-h-[380px] overflow-y-auto leading-relaxed select-all">
                  <div className="text-slate-500 mb-1">&lt;script type="application/ld+json" class="blogspud-local-schema"&gt;</div>
                  <pre className="whitespace-pre-wrap">{jsonString}</pre>
                  <div className="text-slate-500 mt-1">&lt;/script&gt;</div>
                </div>
              </div>
            )}

            {/* TAB CONTENT 2: Simulated Google Search & Maps Card */}
            {activePreviewTab === 'knowledgeCard' && (
              <div className="bg-white text-slate-900 rounded-xl p-4 shadow-md space-y-3 text-xs border border-slate-200">
                <div className="flex items-start justify-between gap-3">
                  <div className="space-y-0.5">
                    <h4 className="text-base font-bold text-slate-900 leading-snug">
                      {localBusinessName || 'BlogSpud Media & Careers Hub'}
                    </h4>
                    <p className="text-[11px] text-slate-600 font-medium">
                      {localSchemaType} in {localCity}, Tamil Nadu
                    </p>
                    <div className="flex items-center gap-1 text-amber-500 text-[11px] font-semibold pt-0.5">
                      <span>4.9</span>
                      <span>★★★★★</span>
                      <span className="text-slate-500 font-normal">(128 reviews)</span>
                    </div>
                  </div>

                  {localLogoUrl && (
                    <div className="w-12 h-12 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center p-1 shrink-0 overflow-hidden">
                      <img src={localLogoUrl} alt="Logo" className="w-full h-full object-contain" />
                    </div>
                  )}
                </div>

                <div className="pt-2 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-700">
                  <div className="flex items-start gap-1.5">
                    <MapPin className="w-3.5 h-3.5 text-slate-500 shrink-0 mt-0.5" />
                    <span>{localStreet}, {localCity}, {localState} {localPostal}</span>
                  </div>

                  <div className="flex items-center gap-1.5">
                    <Phone className="w-3.5 h-3.5 text-slate-500 shrink-0" />
                    <span className="text-blue-600 font-medium">{localPhone}</span>
                  </div>

                  <div className="flex items-center gap-1.5">
                    <Clock className="w-3.5 h-3.5 text-slate-500 shrink-0" />
                    <span className="text-emerald-700 font-medium">
                      Open now • {localOpensAt} - {localClosesAt} ({localOpeningDays.length} days/wk)
                    </span>
                  </div>

                  <div className="flex items-center gap-1.5">
                    <Globe className="w-3.5 h-3.5 text-slate-500 shrink-0" />
                    <span className="text-blue-600 truncate">{localWebsiteUrl}</span>
                  </div>
                </div>

                {/* Social Profiles Chips */}
                <div className="pt-2 border-t border-slate-100 flex flex-wrap gap-1">
                  {socialLinkedin && (
                    <span className="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-medium border border-blue-100">
                      LinkedIn
                    </span>
                  )}
                  {socialTwitter && (
                    <span className="px-2 py-0.5 rounded bg-sky-50 text-sky-700 text-[10px] font-medium border border-sky-100">
                      Twitter/X
                    </span>
                  )}
                  {socialFacebook && (
                    <span className="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-medium border border-indigo-100">
                      Facebook
                    </span>
                  )}
                  {socialInstagram && (
                    <span className="px-2 py-0.5 rounded bg-pink-50 text-pink-700 text-[10px] font-medium border border-pink-100">
                      Instagram
                    </span>
                  )}
                  {socialYoutube && (
                    <span className="px-2 py-0.5 rounded bg-red-50 text-red-700 text-[10px] font-medium border border-red-100">
                      YouTube
                    </span>
                  )}
                </div>
              </div>
            )}

            {/* Rich Results & Compliance Scorecard */}
            <div className="pt-3 border-t border-slate-800 space-y-3">
              <div className="flex items-center justify-between">
                <span className="text-xs font-semibold text-slate-300">Rich Results Readiness</span>
                <div className="flex items-center gap-1.5">
                  <span className={`text-xs font-bold px-2 py-0.5 rounded-full ${
                    localSeoChecks.score === 100
                      ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                      : 'bg-amber-500/20 text-amber-400 border border-amber-500/30'
                  }`}>
                    {localSeoChecks.score}/100 • {localSeoChecks.score === 100 ? 'Fully Optimized' : 'Needs Items'}
                  </span>
                </div>
              </div>

              <div className="space-y-1.5">
                {localSeoChecks.checks.map((c, i) => (
                  <div
                    key={i}
                    className="flex items-center justify-between text-xs p-2 rounded-lg bg-slate-950/70 border border-slate-800/80"
                  >
                    <div className="flex items-center gap-2">
                      {c.passed ? (
                        <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400 shrink-0" />
                      ) : (
                        <AlertTriangle className="w-3.5 h-3.5 text-amber-400 shrink-0" />
                      )}
                      <div>
                        <span className="font-medium text-slate-200">{c.label}</span>
                        <div className="text-[10px] text-slate-400 truncate max-w-[200px]">{c.value}</div>
                      </div>
                    </div>
                    <span className={`text-[10px] font-semibold px-1.5 py-0.5 rounded ${
                      c.passed ? 'text-emerald-400' : 'text-amber-400'
                    }`}>
                      {c.passed ? 'PASSED' : 'REQUIRED'}
                    </span>
                  </div>
                ))}
              </div>

              <div className="p-3 bg-slate-950/80 rounded-lg border border-slate-800 text-[11px] text-slate-400 space-y-1">
                <div className="flex items-center gap-1.5 text-slate-300 font-semibold">
                  <Info className="w-3.5 h-3.5 text-emerald-400" />
                  WordPress Core Hook
                </div>
                <p>
                  Rendered in <code>blogspud-advanced-seo/includes/class-local-seo.php</code> and aggregated dynamically into <code>class-schema.php</code> via <code>wp_head</code>.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
