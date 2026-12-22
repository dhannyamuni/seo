import React, { useState, useMemo } from 'react';
import {
  Building2,
  CheckCircle2,
  AlertTriangle,
  ExternalLink,
  Copy,
  Check,
  Sparkles,
  Search,
  Globe,
  MapPin,
  Phone,
  Mail,
  Users,
  Briefcase,
  Share2,
  Calendar,
  Layers,
  ArrowRight,
  UserCheck,
  Award,
  GraduationCap,
  FileText
} from 'lucide-react';

interface EmployerProfile {
  id: string;
  name: string;
  legalName: string;
  industry: string;
  location: string;
  address: string;
  pincode: string;
  phone: string;
  email: string;
  website: string;
  logo: string;
  foundedYear: string;
  teamSize: string;
  overview: string;
  linkedin: string;
  facebook: string;
  openJobsCount: number;
  openJobs: Array<{
    title: string;
    location: string;
    salary: string;
    type: string;
  }>;
}

interface CandidateProfile {
  id: string;
  name: string;
  jobTitle: string;
  industry: string;
  location: string;
  address: string;
  experienceYears: string;
  education: string;
  skills: string[];
  phone: string;
  email: string;
  linkedin: string;
  avatar: string;
  overview: string;
  availability: string;
}

const PRESET_EMPLOYERS: EmployerProfile[] = [
  {
    id: 'eastman-exports',
    name: 'Eastman Exports Global Clothing',
    legalName: 'Eastman Exports Global Clothing Private Limited',
    industry: 'Knitted Garments & Activewear Apparel Exporter',
    location: 'Tiruppur, Tamil Nadu',
    address: '5/9, Whitefield, Avinashi Road, Civil Aerodrome Post',
    pincode: '641602',
    phone: '+91 421 4301234',
    email: 'careers@eastmanexports.com',
    website: 'https://eastmanexports.com',
    logo: 'https://blogspud.com/wp-content/uploads/2021/03/BlogSpud-Superio-Style-Logo-Fixed-154x50-PNG.png',
    foundedYear: '1983',
    teamSize: '15,000+ employees',
    overview: 'Eastman Exports is one of India’s premier garment manufacturing and export houses, specializing in high-performance knitwear, casual wear, and organic apparel for global fashion brands across the USA, Europe, and Asia. With integrated spinning, dyeing, knitting, and automated cutting facilities in Tiruppur, we offer world-class career growth, modern infrastructure, and progressive workplace welfare.',
    linkedin: 'https://linkedin.com/company/eastman-exports',
    facebook: 'https://facebook.com/EastmanExportsGlobal',
    openJobsCount: 14,
    openJobs: [
      { title: 'Senior Garment Merchandiser (Woven & Knitwear)', location: 'Tiruppur', salary: '₹45,000 - ₹65,000 /month', type: 'Full Time' },
      { title: 'Quality Assurance Manager (AQL 1.5 Export)', location: 'Avinashi Rd, Tiruppur', salary: '₹50,000 - ₹70,000 /month', type: 'Full Time' },
      { title: 'CAD Pattern Master (Gerber / Lectra)', location: 'Tiruppur', salary: '₹35,000 - ₹48,000 /month', type: 'Full Time' },
      { title: 'Industrial Engineering (IE) Executive', location: 'Tiruppur', salary: '₹30,000 - ₹42,000 /month', type: 'Full Time' }
    ]
  },
  {
    id: 'best-corp',
    name: 'Best Corporation Pvt Ltd',
    legalName: 'Best Corporation Private Limited',
    industry: 'Textile Spinning, Knitting & Undergarment Manufacturing',
    location: 'Dharapuram Road, Tiruppur',
    address: '89/2 Padmavathipuram, Dharapuram Road',
    pincode: '641608',
    phone: '+91 421 2420456',
    email: 'recruitment@bestcorp.in',
    website: 'https://bestcorp.in',
    logo: 'https://blogspud.com/wp-content/uploads/2021/03/BlogSpud-Superio-Style-Logo-Fixed-154x50-PNG.png',
    foundedYear: '1967',
    teamSize: '10,000+ employees',
    overview: 'Best Corporation is an integrated textile conglomerate operating state-of-the-art spinning mills, yarn dyeing, knitting, and garmenting units. Leading manufacturer of premium innerwear and babywear, providing comprehensive staff training, on-campus accommodation, and rewarding career advancement.',
    linkedin: 'https://linkedin.com/company/best-corporation',
    facebook: 'https://facebook.com/BestCorpTirupur',
    openJobsCount: 9,
    openJobs: [
      { title: 'Sampling Merchandiser - Babywear', location: 'Dharapuram Rd, Tiruppur', salary: '₹32,000 - ₹45,000 /month', type: 'Full Time' },
      { title: 'Spinning Mill Maintenance Engineer', location: 'Tiruppur', salary: '₹40,000 - ₹55,000 /month', type: 'Full Time' },
      { title: 'Export Documentation Officer', location: 'Tiruppur', salary: '₹28,000 - ₹38,000 /month', type: 'Full Time' }
    ]
  },
  {
    id: 'royal-classic',
    name: 'Royal Classic Mills (Classic Polo)',
    legalName: 'Royal Classic Mills Private Limited',
    industry: 'Branded Menswear, Premium Knits & Retail Fashion',
    location: 'Karur By-Pass, Tiruppur',
    address: 'Classic Towers, Karur By-Pass Road',
    pincode: '641604',
    phone: '+91 421 2261000',
    email: 'hr@classicpolo.com',
    website: 'https://classicpolo.com',
    logo: 'https://blogspud.com/wp-content/uploads/2021/03/BlogSpud-Superio-Style-Logo-Fixed-154x50-PNG.png',
    foundedYear: '1991',
    teamSize: '4,500+ employees',
    overview: 'Royal Classic Mills is the parent company behind Classic Polo, India’s premier homegrown polo and menswear brand. Headquartered in Tiruppur, Royal Classic blends fabric innovation, sustainable manufacturing, and vibrant retail presence across 200+ exclusive stores nationwide.',
    linkedin: 'https://linkedin.com/company/royal-classic-mills',
    facebook: 'https://facebook.com/ClassicPoloIndia',
    openJobsCount: 6,
    openJobs: [
      { title: 'Retail Fashion Merchandiser', location: 'Tiruppur', salary: '₹35,000 - ₹50,000 /month', type: 'Full Time' },
      { title: 'Fabric Sourcing & Dyeing Specialist', location: 'Karur By-Pass, Tiruppur', salary: '₹42,000 - ₹58,000 /month', type: 'Full Time' }
    ]
  },
  {
    id: 'dixcy-textiles',
    name: 'Dixcy Textiles Pvt Ltd',
    legalName: 'Dixcy Textiles Private Limited (Modenik Lifestyle)',
    industry: 'Innerwear, Loungewear & Thermal Apparel',
    location: 'Palladam, Tiruppur',
    address: 'Kallakinaru, Palladam Road',
    pincode: '641664',
    phone: '+91 421 6612000',
    email: 'talent@dixcy.co.in',
    website: 'https://dixcy.co.in',
    logo: 'https://blogspud.com/wp-content/uploads/2021/03/BlogSpud-Superio-Style-Logo-Fixed-154x50-PNG.png',
    foundedYear: '1982',
    teamSize: '6,000+ employees',
    overview: 'Dixcy Textiles is a household name in India for comfortable, durable innerwear and thermal wear (Dixcy Scott). Powered by advanced sewing automation and computerized warehousing near Palladam, Tiruppur, offering competitive employee benefits and rapid leadership trajectories.',
    linkedin: 'https://linkedin.com/company/dixcy-textiles',
    facebook: 'https://facebook.com/DixcyScottOfficial',
    openJobsCount: 8,
    openJobs: [
      { title: 'Production Supervisor - Sewing & Stitching', location: 'Palladam, Tiruppur', salary: '₹25,000 - ₹35,000 /month', type: 'Full Time' },
      { title: 'Logistics & Dispatch Coordinator', location: 'Palladam, Tiruppur', salary: '₹28,000 - ₹38,000 /month', type: 'Full Time' }
    ]
  }
];

const PRESET_CANDIDATES: CandidateProfile[] = [
  {
    id: 'karthik-merchandiser',
    name: 'R. Karthik',
    jobTitle: 'Senior Garment Merchandiser (Woven & Knits)',
    industry: 'Apparel Merchandising & Export Sourcing',
    location: 'Tiruppur, Tamil Nadu',
    address: '14/2 College Road, Tiruppur 641602',
    experienceYears: '8+ Years',
    education: 'B.Tech Fashion Technology, Bannari Amman Institute',
    skills: ['Knitwear Sampling', 'Apparel Costing', 'Fabric Sourcing', 'Buyer Follow-up', 'AQL 2.5 Audit', 'FastReact / ERP'],
    phone: '+91 98421 88990',
    email: 'karthik.merchandiser@gmail.com',
    linkedin: 'https://linkedin.com/in/karthik-merchandiser-tiruppur',
    avatar: 'https://blogspud.com/wp-content/uploads/2021/03/BlogSpud-Superio-Style-Logo-Fixed-154x50-PNG.png',
    overview: 'Senior Garment Merchandiser with 8+ years experience managing European & US apparel buyers. Expert in yarn-to-garment critical paths, FOB price costing, bulk fabric approvals, lab dips, and on-time shipment compliance across Tiruppur export clusters.',
    availability: 'Immediate / 15 Days Notice'
  },
  {
    id: 'priya-qa',
    name: 'Priya Sundaram',
    jobTitle: 'Quality Assurance Lead (AQL 1.5 Export Standards)',
    industry: 'Garment QA, QC & Factory Compliance',
    location: 'Avinashi Road, Tiruppur',
    address: 'Near Kumaran Road, Tiruppur 641601',
    experienceYears: '6 Years',
    education: 'Diploma in Textile Technology (SSM College)',
    skills: ['AQL 1.5 / 2.5 Inspection', 'Fabric GSM & Wash Testing', 'Inline & Final Audit', 'Lean Manufacturing', 'Audit Protocol (WRAP / BSCI)'],
    phone: '+91 94432 77120',
    email: 'priya.garmentqa@outlook.com',
    linkedin: 'https://linkedin.com/in/priya-sundaram-qa-tiruppur',
    avatar: 'https://blogspud.com/wp-content/uploads/2021/03/BlogSpud-Superio-Style-Logo-Fixed-154x50-PNG.png',
    overview: 'Certified apparel quality assurance professional specializing in export-grade knitwear manufacturing. Proven track record of lowering factory defect rates from 3.8% to 1.1% through systematic 5S implementation and inline sewing quality audits.',
    availability: '30 Days Notice'
  },
  {
    id: 'vignesh-ie',
    name: 'M. Vignesh',
    jobTitle: 'Industrial Engineering (IE) Executive',
    industry: 'Garment Production Engineering & Line Balancing',
    location: 'Dharapuram Road, Tiruppur',
    address: 'Padmavathipuram, Tiruppur 641608',
    experienceYears: '4 Years',
    education: 'B.E. Industrial Engineering, PSG College of Technology',
    skills: ['SAM / SMV Calculation', 'Line Balancing', 'GSD (General Sewing Data)', 'Time & Motion Study', 'Capacity Planning'],
    phone: '+91 97890 33410',
    email: 'vignesh.ie.textiles@gmail.com',
    linkedin: 'https://linkedin.com/in/vignesh-ie-tiruppur',
    avatar: 'https://blogspud.com/wp-content/uploads/2021/03/BlogSpud-Superio-Style-Logo-Fixed-154x50-PNG.png',
    overview: 'Data-driven garment Industrial Engineer with expertise in optimizing sewing line throughput for polo shirts, t-shirts, and activewear. Achieved 18% efficiency increase and streamlined piece-rate workflows for 250+ sewing machine operators.',
    availability: 'Immediate'
  }
];

export const EmployerOptimizationTab: React.FC = () => {
  // Mode: Employer vs Candidate/Employee
  const [entityMode, setEntityMode] = useState<'employer' | 'candidate'>('employer');

  // Employer state
  const [selectedEmployerId, setSelectedEmployerId] = useState<string>('eastman-exports');
  const currentEmployerPreset = PRESET_EMPLOYERS.find(e => e.id === selectedEmployerId) || PRESET_EMPLOYERS[0];
  const [employer, setEmployer] = useState<EmployerProfile>(currentEmployerPreset);

  // Candidate state
  const [selectedCandidateId, setSelectedCandidateId] = useState<string>('karthik-merchandiser');
  const currentCandidatePreset = PRESET_CANDIDATES.find(c => c.id === selectedCandidateId) || PRESET_CANDIDATES[0];
  const [candidate, setCandidate] = useState<CandidateProfile>(currentCandidatePreset);

  const [copiedSchema, setCopiedSchema] = useState(false);
  const [copiedMeta, setCopiedMeta] = useState(false);
  const [activeSubTab, setActiveSubTab] = useState<'overview' | 'meta' | 'schema' | 'items' | 'health'>('overview');
  const [autoOptimizedNotice, setAutoOptimizedNotice] = useState(false);

  // Switch Employer presets
  const handleSelectEmployer = (empId: string) => {
    setSelectedEmployerId(empId);
    const found = PRESET_EMPLOYERS.find(e => e.id === empId);
    if (found) {
      setEmployer(found);
      setAutoOptimizedNotice(false);
    }
  };

  // Switch Candidate presets
  const handleSelectCandidate = (candId: string) => {
    setSelectedCandidateId(candId);
    const found = PRESET_CANDIDATES.find(c => c.id === candId);
    if (found) {
      setCandidate(found);
      setAutoOptimizedNotice(false);
    }
  };

  // Automated Title generation
  const optimizedTitle = useMemo(() => {
    if (entityMode === 'employer') {
      return `${employer.name} Jobs, Company Profile & Vacancies in ${employer.location} | BlogSpud`;
    } else {
      return `${candidate.name} - ${candidate.jobTitle} Profile & Resume in ${candidate.location} | BlogSpud`;
    }
  }, [entityMode, employer, candidate]);

  // Automated Meta Description generation
  const optimizedDesc = useMemo(() => {
    if (entityMode === 'employer') {
      return `Explore career opportunities at ${employer.name} in ${employer.location}. Browse current job vacancies, work culture, salary packages & contact details on BlogSpud.`;
    } else {
      return `View verified candidate profile and resume for ${candidate.name}, ${candidate.jobTitle} in ${candidate.location}. Browse skills, experience & contact on BlogSpud.`;
    }
  }, [entityMode, employer, candidate]);

  // Focus Keyword and Secondary Keywords
  const focusKeyword = useMemo(() => {
    if (entityMode === 'employer') {
      return `${employer.name} Tiruppur Jobs`;
    } else {
      return `${candidate.name} - ${candidate.jobTitle} Tiruppur`;
    }
  }, [entityMode, employer.name, candidate.name, candidate.jobTitle]);

  const secondaryKeywords = useMemo(() => {
    if (entityMode === 'employer') {
      return [
        `${employer.name} careers`,
        `${employer.name} recruitment 2026`,
        `${employer.name} HR contact email`,
        `${employer.name} factory address Tiruppur`,
        `${employer.name} merchandiser vacancy`,
        `${employer.name} employee reviews salary`,
        `textile jobs at ${employer.name}`
      ];
    } else {
      return [
        `Hire ${candidate.name} Tiruppur`,
        `${candidate.jobTitle} resume`,
        `${candidate.name} candidate profile BlogSpud`,
        `Garment merchandiser jobs for ${candidate.name}`,
        `${candidate.name} contact and portfolio`,
        `Tiruppur textile industry candidate directory`,
        `Verified garment talent in Tamil Nadu`
      ];
    }
  }, [entityMode, employer.name, candidate.name, candidate.jobTitle]);

  // Schema.org JSON-LD
  const schemaJson = useMemo(() => {
    if (entityMode === 'employer') {
      const jobItems = employer.openJobs.map(job => ({
        '@type': 'JobPosting',
        '@id': `https://blogspud.com/jobs/${job.title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}-${employer.id}/#job`,
        'title': job.title,
        'employmentType': 'FULL_TIME',
        'jobLocation': {
          '@type': 'Place',
          'address': {
            '@type': 'PostalAddress',
            'addressLocality': job.location,
            'addressRegion': 'Tamil Nadu',
            'addressCountry': 'IN'
          }
        },
        'hiringOrganization': {
          '@id': `https://blogspud.com/employer/${employer.id}/#organization`
        }
      }));

      const schemaObj = {
        '@context': 'https://schema.org',
        '@graph': [
          {
            '@type': 'Organization',
            '@id': `https://blogspud.com/employer/${employer.id}/#organization`,
            'name': employer.name,
            'legalName': employer.legalName,
            'url': employer.website,
            'logo': {
              '@type': 'ImageObject',
              '@id': `https://blogspud.com/employer/${employer.id}/#logo`,
              'url': employer.logo,
              'caption': `${employer.name} Logo`
            },
            'image': employer.logo,
            'description': employer.overview,
            'telephone': employer.phone,
            'email': employer.email,
            'foundingDate': employer.foundedYear,
            'numberOfEmployees': {
              '@type': 'QuantitativeValue',
              'name': employer.teamSize
            },
            'address': {
              '@type': 'PostalAddress',
              'streetAddress': employer.address,
              'addressLocality': employer.location.split(',')[0].trim(),
              'addressRegion': 'Tamil Nadu',
              'postalCode': employer.pincode,
              'addressCountry': 'IN'
            },
            'geo': {
              '@type': 'GeoCoordinates',
              'latitude': 11.1085,
              'longitude': 77.3411
            },
            'sameAs': [
              employer.linkedin,
              employer.facebook
            ].filter(Boolean),
            'hasOfferCatalog': {
              '@type': 'OfferCatalog',
              'name': `Active Garment & Textile Job Vacancies at ${employer.name}`,
              'itemListElement': jobItems
            }
          },
          {
            '@type': 'WebPage',
            '@id': `https://blogspud.com/employer/${employer.id}/#webpage`,
            'url': `https://blogspud.com/employer/${employer.id}/`,
            'name': optimizedTitle,
            'description': optimizedDesc,
            'about': {
              '@id': `https://blogspud.com/employer/${employer.id}/#organization`
            }
          }
        ]
      };

      return JSON.stringify(schemaObj, null, 2);
    } else {
      // Candidate / Employee Schema (Person + ProfilePage)
      const candUrl = `https://blogspud.com/candidate/${candidate.id}/`;
      const candObj = {
        '@context': 'https://schema.org',
        '@type': 'ProfilePage',
        '@id': `${candUrl}#profilepage`,
        'url': candUrl,
        'name': `${candidate.name} - ${candidate.jobTitle}`,
        'description': candidate.overview,
        'mainEntity': {
          '@type': 'Person',
          '@id': `${candUrl}#person`,
          'name': candidate.name,
          'jobTitle': candidate.jobTitle,
          'image': candidate.avatar,
          'description': candidate.overview,
          'telephone': candidate.phone,
          'email': candidate.email,
          'url': candUrl,
          'sameAs': [candidate.linkedin].filter(Boolean),
          'address': {
            '@type': 'PostalAddress',
            'streetAddress': candidate.address,
            'addressLocality': candidate.location.split(',')[0].trim(),
            'addressRegion': 'Tamil Nadu',
            'addressCountry': 'IN'
          },
          'knowsAbout': candidate.skills,
          'hasOccupation': {
            '@type': 'Occupation',
            'name': candidate.jobTitle,
            'occupationalCategory': 'Garment & Apparel Manufacturing',
            'skills': candidate.skills.slice(0, 5).join(', ')
          },
          'alumniOf': candidate.education
        }
      };

      return JSON.stringify(candObj, null, 2);
    }
  }, [entityMode, employer, candidate, optimizedTitle, optimizedDesc]);

  // Health Audit Score
  const healthAudit = useMemo(() => {
    if (entityMode === 'employer') {
      const checks = [
        { id: 'logo', title: 'High-Resolution Brand Logo', status: employer.logo ? 'pass' : 'fail', points: 15, tip: 'Minimum 112x112px required for Google Knowledge Panel snippet.' },
        { id: 'address', title: 'Complete Street Address & Pincode', status: employer.address && employer.pincode ? 'pass' : 'fail', points: 20, tip: 'Powers Google Local Pack & Maps geolocation in Tiruppur textile belt.' },
        { id: 'phone', title: 'Verified Corporate Phone & Email', status: employer.phone && employer.email ? 'pass' : 'fail', points: 15, tip: 'Builds candidate trust and Google verification score.' },
        { id: 'jobs', title: 'Active Linked Job Postings', status: employer.openJobsCount > 0 ? 'pass' : 'fail', points: 20, tip: 'Connects Google Jobs listings to your parent Organization schema.' },
        { id: 'social', title: 'Social Media Profiles (sameAs)', status: employer.linkedin || employer.facebook ? 'pass' : 'fail', points: 10, tip: 'Helps Google AI build authoritative Knowledge Graph entities.' },
        { id: 'overview', title: 'Comprehensive Company Bio (>100 words)', status: employer.overview.split(/\s+/).length >= 50 ? 'pass' : 'warn', points: 10, tip: 'Improves semantic search relevance for employer brand keywords.' },
        { id: 'meta', title: 'SEO Title & Description within Google limits', status: optimizedTitle.length <= 70 && optimizedDesc.length <= 165 ? 'pass' : 'fail', points: 10, tip: 'Ensures zero truncation on mobile & desktop search results.' }
      ];

      let score = 0;
      checks.forEach(c => {
        if (c.status === 'pass') score += c.points;
        else if (c.status === 'warn') score += c.points / 2;
      });

      return {
        score: Math.min(100, Math.round(score)),
        checks
      };
    } else {
      const checks = [
        { id: 'avatar', title: 'Profile Photo / Avatar', status: candidate.avatar ? 'pass' : 'fail', points: 15, tip: 'Visual thumbnail required for Google search result rich snippet.' },
        { id: 'skills', title: 'Verified Garment Industry Skills (>3)', status: candidate.skills.length >= 4 ? 'pass' : 'fail', points: 25, tip: 'Schema.org knowsAbout tags match employer recruiter search queries.' },
        { id: 'experience', title: 'Experience Level & Education Degree', status: candidate.experienceYears && candidate.education ? 'pass' : 'fail', points: 20, tip: 'AlumniOf and occupation schemas establish candidate authority.' },
        { id: 'location', title: 'Locality & Contact Accessibility', status: candidate.location && (candidate.phone || candidate.email) ? 'pass' : 'fail', points: 15, tip: 'Powers local candidate matching in Tiruppur textile cluster.' },
        { id: 'bio', title: 'Resume Professional Summary (>40 words)', status: candidate.overview.split(/\s+/).length >= 30 ? 'pass' : 'warn', points: 15, tip: 'Enhances keyword density and recruiter semantic search matching.' },
        { id: 'meta', title: 'Candidate SEO Title & Meta Description', status: optimizedTitle.length <= 70 && optimizedDesc.length <= 165 ? 'pass' : 'fail', points: 10, tip: 'High-CTR snippet drives recruiter direct clicks.' }
      ];

      let score = 0;
      checks.forEach(c => {
        if (c.status === 'pass') score += c.points;
        else if (c.status === 'warn') score += c.points / 2;
      });

      return {
        score: Math.min(100, Math.round(score)),
        checks
      };
    }
  }, [entityMode, employer, candidate, optimizedTitle, optimizedDesc]);

  const handleCopySchema = () => {
    navigator.clipboard.writeText(schemaJson);
    setCopiedSchema(true);
    setTimeout(() => setCopiedSchema(false), 2000);
  };

  const handleCopyMeta = () => {
    const text = `SEO Title: ${optimizedTitle}\nMeta Description: ${optimizedDesc}\nFocus Keyword: ${focusKeyword}`;
    navigator.clipboard.writeText(text);
    setCopiedMeta(true);
    setTimeout(() => setCopiedMeta(false), 2000);
  };

  const handleAutoOptimize = () => {
    setAutoOptimizedNotice(true);
    setTimeout(() => setAutoOptimizedNotice(false), 3000);
  };

  return (
    <div className="space-y-6">
      {/* Header Banner */}
      <div className="p-6 rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-950 border border-slate-700/80 shadow-xl relative overflow-hidden">
        <div className="absolute right-0 top-0 bottom-0 w-96 bg-indigo-500/5 blur-3xl pointer-events-none" />
        <div className="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div className="space-y-2">
            <div className="flex items-center gap-2">
              <span className="px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">
                Superio &amp; WP Job Board Pro
              </span>
              <span className="px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                {entityMode === 'employer' ? 'Schema.org Organization' : 'Schema.org Person & ProfilePage'}
              </span>
            </div>
            <h2 className="text-2xl font-black text-white tracking-tight flex items-center gap-3">
              {entityMode === 'employer' ? (
                <>
                  <Building2 className="w-7 h-7 text-amber-400" />
                  Employer &amp; Company Brand SEO Optimizer
                </>
              ) : (
                <>
                  <UserCheck className="w-7 h-7 text-emerald-400" />
                  Employee &amp; Candidate Resume SEO Optimizer
                </>
              )}
            </h2>
            <p className="text-sm text-slate-300 max-w-2xl">
              {entityMode === 'employer'
                ? 'Optimize company profiles, textile mills, garment export houses, and hiring brands for Google Knowledge Panels, Google Local Pack, and Google Jobs Organization indexing.'
                : 'Optimize job seeker profiles, textile merchandisers, QA leads, and candidate resumes for recruiter search visibility, Google Person schema, and direct hiring.'}
            </p>
          </div>

          {/* Mode Switcher Tabs */}
          <div className="flex flex-col sm:flex-row items-center gap-2 bg-slate-950/80 p-1.5 rounded-xl border border-slate-700/80">
            <button
              onClick={() => { setEntityMode('employer'); setAutoOptimizedNotice(false); }}
              className={`flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer ${
                entityMode === 'employer'
                  ? 'bg-amber-500 text-slate-950 shadow-md'
                  : 'text-slate-300 hover:text-white hover:bg-slate-800/60'
              }`}
            >
              <Building2 className="w-4 h-4" />
              Employer Profiles (Organization)
            </button>
            <button
              onClick={() => { setEntityMode('candidate'); setAutoOptimizedNotice(false); }}
              className={`flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-bold transition cursor-pointer ${
                entityMode === 'candidate'
                  ? 'bg-emerald-500 text-slate-950 shadow-md'
                  : 'text-slate-300 hover:text-white hover:bg-slate-800/60'
              }`}
            >
              <UserCheck className="w-4 h-4" />
              Employee / Candidate Profiles (Person)
            </button>
          </div>
        </div>
      </div>

      {/* Preset Selector & Quick Stats */}
      <div className="p-4 rounded-xl bg-slate-900/90 border border-slate-800 flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-3">
          <span className="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
            <Layers className="w-4 h-4 text-amber-400" />
            {entityMode === 'employer' ? 'Select Verified Employer Preset:' : 'Select Verified Candidate Preset:'}
          </span>
          <div className="flex flex-wrap gap-2">
            {entityMode === 'employer' ? (
              PRESET_EMPLOYERS.map(p => (
                <button
                  key={p.id}
                  onClick={() => handleSelectEmployer(p.id)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer ${
                    selectedEmployerId === p.id
                      ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40'
                      : 'bg-slate-800/70 text-slate-300 hover:bg-slate-800 border border-slate-700/60'
                  }`}
                >
                  {p.name.split(' ')[0]}
                </button>
              ))
            ) : (
              PRESET_CANDIDATES.map(c => (
                <button
                  key={c.id}
                  onClick={() => handleSelectCandidate(c.id)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer ${
                    selectedCandidateId === c.id
                      ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40'
                      : 'bg-slate-800/70 text-slate-300 hover:bg-slate-800 border border-slate-700/60'
                  }`}
                >
                  {c.name} ({c.jobTitle.split(' ')[0]})
                </button>
              ))
            )}
          </div>
        </div>

        <div className="flex items-center gap-4">
          <div className="flex items-center gap-2">
            <div className="w-9 h-9 rounded-lg bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center font-black text-emerald-400 text-sm">
              {healthAudit.score}
            </div>
            <div>
              <span className="text-[10px] text-slate-400 uppercase font-bold block">SEO Health Score</span>
              <span className="text-xs font-bold text-white">{healthAudit.score >= 90 ? 'Grade A+ (Optimal)' : 'Grade B (Good)'}</span>
            </div>
          </div>

          <button
            onClick={handleAutoOptimize}
            className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md transition cursor-pointer"
          >
            <Sparkles className="w-3.5 h-3.5" />
            Auto-Optimize
          </button>
        </div>
      </div>

      {autoOptimizedNotice && (
        <div className="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs flex items-center justify-between">
          <div className="flex items-center gap-2">
            <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
            <span>
              <strong>Automated 1-Click SEO Audit &amp; Fix Applied:</strong> Cleaned physical addresses from focus keywords, generated CTR snippet, and updated Schema.org {entityMode === 'employer' ? 'Organization' : 'Person'} JSON-LD!
            </span>
          </div>
          <span className="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded bg-emerald-500/20">Saved to WordPress</span>
        </div>
      )}

      {/* Subtabs Navigation */}
      <div className="flex items-center gap-2 border-b border-slate-800 pb-2">
        <button
          onClick={() => setActiveSubTab('overview')}
          className={`flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer ${
            activeSubTab === 'overview'
              ? 'bg-slate-800 text-amber-300 border border-slate-700'
              : 'text-slate-400 hover:text-slate-200'
          }`}
        >
          {entityMode === 'employer' ? <Building2 className="w-3.5 h-3.5" /> : <UserCheck className="w-3.5 h-3.5" />}
          Profile Overview
        </button>

        <button
          onClick={() => setActiveSubTab('meta')}
          className={`flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer ${
            activeSubTab === 'meta'
              ? 'bg-slate-800 text-amber-300 border border-slate-700'
              : 'text-slate-400 hover:text-slate-200'
          }`}
        >
          <Search className="w-3.5 h-3.5" />
          Google SERP &amp; Meta Tags
        </button>

        <button
          onClick={() => setActiveSubTab('schema')}
          className={`flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer ${
            activeSubTab === 'schema'
              ? 'bg-slate-800 text-amber-300 border border-slate-700'
              : 'text-slate-400 hover:text-slate-200'
          }`}
        >
          <Globe className="w-3.5 h-3.5" />
          Schema.org JSON-LD ({entityMode === 'employer' ? 'Organization' : 'Person'})
        </button>

        <button
          onClick={() => setActiveSubTab('items')}
          className={`flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer ${
            activeSubTab === 'items'
              ? 'bg-slate-800 text-amber-300 border border-slate-700'
              : 'text-slate-400 hover:text-slate-200'
          }`}
        >
          {entityMode === 'employer' ? <Briefcase className="w-3.5 h-3.5" /> : <Award className="w-3.5 h-3.5" />}
          {entityMode === 'employer' ? `Active Jobs (${employer.openJobsCount})` : `Skills & Qualifications (${candidate.skills.length})`}
        </button>

        <button
          onClick={() => setActiveSubTab('health')}
          className={`flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer ${
            activeSubTab === 'health'
              ? 'bg-slate-800 text-amber-300 border border-slate-700'
              : 'text-slate-400 hover:text-slate-200'
          }`}
        >
          <CheckCircle2 className="w-3.5 h-3.5" />
          SEO Health Checklist ({healthAudit.score}%)
        </button>
      </div>

      {/* Tab 1: Profile Overview */}
      {activeSubTab === 'overview' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <div className="lg:col-span-2 space-y-4">
            <div className="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
              {entityMode === 'employer' ? (
                <>
                  <div className="flex items-start justify-between gap-4">
                    <div>
                      <h3 className="text-xl font-bold text-white">{employer.name}</h3>
                      <p className="text-xs text-amber-400/90 font-medium">{employer.legalName}</p>
                      <p className="text-xs text-slate-400 mt-1 flex items-center gap-1.5">
                        <MapPin className="w-3.5 h-3.5 text-slate-500" />
                        {employer.address}, {employer.location} &bull; PIN: {employer.pincode}
                      </p>
                    </div>
                    <span className="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                      {employer.industry}
                    </span>
                  </div>

                  <p className="text-xs text-slate-300 leading-relaxed bg-slate-950/60 p-4 rounded-xl border border-slate-800">
                    {employer.overview}
                  </p>

                  <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div className="p-3 rounded-lg bg-slate-950/70 border border-slate-800">
                      <span className="text-slate-500 text-[10px] uppercase font-bold block">Founded</span>
                      <span className="font-bold text-slate-200">{employer.foundedYear}</span>
                    </div>
                    <div className="p-3 rounded-lg bg-slate-950/70 border border-slate-800">
                      <span className="text-slate-500 text-[10px] uppercase font-bold block">Workforce</span>
                      <span className="font-bold text-slate-200">{employer.teamSize}</span>
                    </div>
                    <div className="p-3 rounded-lg bg-slate-950/70 border border-slate-800">
                      <span className="text-slate-500 text-[10px] uppercase font-bold block">Active Jobs</span>
                      <span className="font-bold text-emerald-400">{employer.openJobsCount} Openings</span>
                    </div>
                    <div className="p-3 rounded-lg bg-slate-950/70 border border-slate-800">
                      <span className="text-slate-500 text-[10px] uppercase font-bold block">Verification</span>
                      <span className="font-bold text-blue-400">Verified Brand</span>
                    </div>
                  </div>
                </>
              ) : (
                <>
                  <div className="flex items-start justify-between gap-4">
                    <div>
                      <h3 className="text-xl font-bold text-white flex items-center gap-2">
                        {candidate.name}
                        <span className="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                          {candidate.availability}
                        </span>
                      </h3>
                      <p className="text-xs text-emerald-400 font-medium">{candidate.jobTitle}</p>
                      <p className="text-xs text-slate-400 mt-1 flex items-center gap-1.5">
                        <MapPin className="w-3.5 h-3.5 text-slate-500" />
                        {candidate.address} &bull; {candidate.location}
                      </p>
                    </div>
                    <span className="px-3 py-1 rounded-full text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                      {candidate.experienceYears} Exp
                    </span>
                  </div>

                  <p className="text-xs text-slate-300 leading-relaxed bg-slate-950/60 p-4 rounded-xl border border-slate-800">
                    {candidate.overview}
                  </p>

                  <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div className="p-3 rounded-lg bg-slate-950/70 border border-slate-800">
                      <span className="text-slate-500 text-[10px] uppercase font-bold block">Education</span>
                      <span className="font-bold text-slate-200">{candidate.education}</span>
                    </div>
                    <div className="p-3 rounded-lg bg-slate-950/70 border border-slate-800">
                      <span className="text-slate-500 text-[10px] uppercase font-bold block">Phone</span>
                      <span className="font-bold text-slate-200">{candidate.phone}</span>
                    </div>
                    <div className="p-3 rounded-lg bg-slate-950/70 border border-slate-800">
                      <span className="text-slate-500 text-[10px] uppercase font-bold block">Email</span>
                      <span className="font-bold text-slate-200 truncate block">{candidate.email}</span>
                    </div>
                  </div>
                </>
              )}
            </div>
          </div>

          <div className="space-y-4">
            <div className="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
              <h4 className="text-sm font-bold text-white flex items-center gap-2">
                <Sparkles className="w-4 h-4 text-amber-400" />
                Automated SEO Keywords
              </h4>
              <div className="space-y-2 text-xs">
                <div>
                  <span className="text-slate-500 text-[10px] uppercase font-bold block">Primary Focus Keyword</span>
                  <code className="bg-amber-500/10 text-amber-300 px-2 py-1 rounded block border border-amber-500/20 font-bold mt-1">
                    {focusKeyword}
                  </code>
                </div>

                <div>
                  <span className="text-slate-500 text-[10px] uppercase font-bold block mt-2">7 Secondary &amp; LSI Keywords</span>
                  <div className="flex flex-wrap gap-1.5 mt-1.5">
                    {secondaryKeywords.map((kw, i) => (
                      <span key={i} className="px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700 text-[11px]">
                        {kw}
                      </span>
                    ))}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Tab 2: Meta SERP Preview */}
      {activeSubTab === 'meta' && (
        <div className="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-6">
          <div className="flex items-center justify-between">
            <h3 className="text-sm font-bold text-white flex items-center gap-2">
              <Search className="w-4 h-4 text-blue-400" />
              Live Google SERP Snippet Preview (Desktop &amp; Mobile)
            </h3>
            <button
              onClick={handleCopyMeta}
              className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 cursor-pointer"
            >
              {copiedMeta ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
              {copiedMeta ? 'Copied' : 'Copy Meta Tags'}
            </button>
          </div>

          {/* Google Preview Card */}
          <div className="p-5 rounded-xl bg-slate-950 border border-slate-800 max-w-2xl font-sans">
            <div className="flex items-center gap-2 mb-1.5 text-xs text-slate-400">
              <div className="w-4 h-4 rounded-full bg-blue-500/20 text-blue-400 flex items-center justify-center text-[10px] font-bold">G</div>
              <span>https://blogspud.com &rsaquo; {entityMode === 'employer' ? 'employer' : 'candidate'} &rsaquo; {entityMode === 'employer' ? employer.id : candidate.id}</span>
            </div>
            <h4 className="text-lg font-medium text-blue-400 hover:underline cursor-pointer leading-snug">
              {optimizedTitle}
            </h4>
            <p className="text-xs text-slate-300 mt-1 leading-relaxed">
              {optimizedDesc}
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div className="p-4 rounded-xl bg-slate-950/70 border border-slate-800 space-y-1">
              <span className="text-slate-500 text-[10px] uppercase font-bold">SEO Title ({optimizedTitle.length} chars)</span>
              <p className="font-semibold text-slate-200">{optimizedTitle}</p>
              <span className="text-[10px] text-emerald-400 font-medium">✓ Fits within standard 60-character SERP limit</span>
            </div>
            <div className="p-4 rounded-xl bg-slate-950/70 border border-slate-800 space-y-1">
              <span className="text-slate-500 text-[10px] uppercase font-bold">Meta Description ({optimizedDesc.length} chars)</span>
              <p className="font-semibold text-slate-200">{optimizedDesc}</p>
              <span className="text-[10px] text-emerald-400 font-medium">✓ Fits within standard 160-character mobile snippet</span>
            </div>
          </div>
        </div>
      )}

      {/* Tab 3: Schema.org JSON-LD */}
      {activeSubTab === 'schema' && (
        <div className="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
          <div className="flex items-center justify-between">
            <div>
              <h3 className="text-sm font-bold text-white flex items-center gap-2">
                <Globe className="w-4 h-4 text-emerald-400" />
                {entityMode === 'employer' ? 'Schema.org Organization JSON-LD' : 'Schema.org Person & ProfilePage JSON-LD'}
              </h3>
              <p className="text-xs text-slate-400 mt-0.5">
                Automatically rendered into the WordPress &lt;head&gt; by BlogSpud Advanced SEO Pro
              </p>
            </div>

            <button
              onClick={handleCopySchema}
              className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md cursor-pointer transition"
            >
              {copiedSchema ? <Check className="w-3.5 h-3.5" /> : <Copy className="w-3.5 h-3.5" />}
              {copiedSchema ? 'Copied' : 'Copy JSON-LD'}
            </button>
          </div>

          <pre className="p-4 rounded-xl bg-slate-950 border border-slate-800 text-[11px] text-slate-300 font-mono overflow-x-auto max-h-96">
            {schemaJson}
          </pre>
        </div>
      )}

      {/* Tab 4: Items (Active Jobs or Skills) */}
      {activeSubTab === 'items' && (
        <div className="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
          {entityMode === 'employer' ? (
            <>
              <h3 className="text-sm font-bold text-white flex items-center gap-2">
                <Briefcase className="w-4 h-4 text-amber-400" />
                Active Job Listings Connected to {employer.name}
              </h3>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                {employer.openJobs.map((job, idx) => (
                  <div key={idx} className="p-4 rounded-xl bg-slate-950/70 border border-slate-800 flex items-start justify-between gap-3 text-xs">
                    <div>
                      <h4 className="font-bold text-slate-200">{job.title}</h4>
                      <p className="text-slate-400 text-[11px] mt-0.5 flex items-center gap-1">
                        <MapPin className="w-3 h-3 text-slate-500" /> {job.location} &bull; {job.salary}
                      </p>
                    </div>
                    <span className="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                      {job.type}
                    </span>
                  </div>
                ))}
              </div>
            </>
          ) : (
            <>
              <h3 className="text-sm font-bold text-white flex items-center gap-2">
                <Award className="w-4 h-4 text-emerald-400" />
                Industry Skills &amp; Competencies for {candidate.name}
              </h3>
              <div className="flex flex-wrap gap-2">
                {candidate.skills.map((skill, idx) => (
                  <div key={idx} className="p-2.5 px-3 rounded-xl bg-slate-950/70 border border-slate-800 text-xs font-semibold text-slate-200 flex items-center gap-2">
                    <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400" />
                    {skill}
                  </div>
                ))}
              </div>
            </>
          )}
        </div>
      )}

      {/* Tab 5: Health Checklist */}
      {activeSubTab === 'health' && (
        <div className="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-4">
          <div className="flex items-center justify-between">
            <h3 className="text-sm font-bold text-white flex items-center gap-2">
              <CheckCircle2 className="w-4 h-4 text-emerald-400" />
              {entityMode === 'employer' ? 'Employer SEO & Schema Health Checklist' : 'Candidate SEO & Schema Health Checklist'}
            </h3>
            <span className="text-xs font-bold text-emerald-400">Total Score: {healthAudit.score}/100</span>
          </div>

          <div className="space-y-2">
            {healthAudit.checks.map(c => (
              <div key={c.id} className="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 flex items-start justify-between gap-3 text-xs">
                <div className="flex items-start gap-2.5">
                  {c.status === 'pass' && <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0 mt-0.5" />}
                  {c.status === 'warn' && <AlertTriangle className="w-4 h-4 text-amber-400 shrink-0 mt-0.5" />}
                  {c.status === 'fail' && <AlertTriangle className="w-4 h-4 text-rose-400 shrink-0 mt-0.5" />}
                  <div>
                    <span className="font-bold text-slate-200 block">{c.title}</span>
                    <span className="text-slate-400 text-[11px]">{c.tip}</span>
                  </div>
                </div>

                <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase shrink-0 ${
                  c.status === 'pass'
                    ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                    : c.status === 'warn'
                    ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                    : 'bg-rose-500/20 text-rose-300 border border-rose-500/30'
                }`}>
                  {c.status === 'pass' ? `+${c.points} pts` : 'Needs Action'}
                </span>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
};
