import React, { useState, useMemo } from 'react';
import {
  CheckSquare,
  Square,
  MinusSquare,
  CheckCircle2,
  AlertTriangle,
  Wand2,
  Sparkles,
  RefreshCw,
  Filter,
  Search,
  ArrowUpDown,
  Terminal,
  FileText,
  Tag,
  BarChart3,
  Clock,
  Copy,
  Check,
  Download,
  Play,
  X,
  SlidersHorizontal,
  Info,
  Eye,
  Edit3,
  Briefcase,
  Layers,
  ArrowRight,
  RotateCcw,
  CheckCircle,
  AlertCircle
} from 'lucide-react';

export interface BulkEntry {
  id: number;
  title: string;
  type: 'job_listing' | 'post' | 'page';
  location?: string;
  company?: string;
  focusKeyword: string;
  wordCount: number;
  metaTitle: string;
  metaDesc: string;
  keywordDensity: number; // in percentage e.g. 1.6
  status: 'optimized' | 'warning' | 'critical';
  lastModified: string;
  isFixed?: boolean;
}

export interface BatchLogEntry {
  id: string;
  timestamp: string;
  postId: number;
  postTitle: string;
  type: 'SCAN' | 'TITLE' | 'DESC' | 'DENSITY' | 'SUCCESS' | 'INFO';
  message: string;
  changes?: {
    field: string;
    before: string;
    after: string;
  }[];
}

const INITIAL_ENTRIES: BulkEntry[] = [
  {
    id: 101,
    title: 'Senior Garment Merchandiser',
    type: 'job_listing',
    location: 'Tiruppur',
    company: 'Classic Knitwear Exports',
    focusKeyword: 'Garment Merchandiser in Tiruppur',
    wordCount: 320,
    metaTitle: 'Senior Garment Merchandiser',
    metaDesc: '',
    keywordDensity: 0.3,
    status: 'critical',
    lastModified: '2026-09-18',
  },
  {
    id: 102,
    title: 'Knitting Production Manager',
    type: 'job_listing',
    location: 'SIDCO, Tiruppur',
    company: 'Avinashi Knits Ltd',
    focusKeyword: 'Knitting Production Manager',
    wordCount: 370,
    metaTitle: 'Knitting Production Manager - Immediate Vacancy in Leading Export House at SIDCO Industrial Estate Tiruppur',
    metaDesc: 'Urgent opening for Knitting Production Manager with circular knitting expertise.',
    keywordDensity: 3.8,
    status: 'critical',
    lastModified: '2026-09-19',
  },
  {
    id: 103,
    title: 'Fabric Sourcing Specialist',
    type: 'job_listing',
    location: 'Tiruppur',
    company: 'Kongu Apparels',
    focusKeyword: 'Fabric Sourcing Specialist Tiruppur',
    wordCount: 280,
    metaTitle: 'Fabric Sourcing Specialist',
    metaDesc: 'We are hiring a candidate who knows fabric sourcing and yarn procurement.',
    keywordDensity: 0.4,
    status: 'warning',
    lastModified: '2026-09-17',
  },
  {
    id: 104,
    title: 'Quality Controller (AQL 2.5)',
    type: 'job_listing',
    location: 'Tiruppur',
    company: 'Premier Knits & Dyes',
    focusKeyword: 'Garment Quality Controller Tiruppur',
    wordCount: 340,
    metaTitle: 'Quality Controller (AQL 2.5) | BlogSpud',
    metaDesc: 'Join as Garment Quality Controller in Tiruppur. Inspect inline knitted garments under AQL 2.5 standards, manage buyer lab dip approvals, and apply on BlogSpud.',
    keywordDensity: 1.4,
    status: 'warning',
    lastModified: '2026-09-20',
  },
  {
    id: 105,
    title: 'Apparel Production Coordinator',
    type: 'job_listing',
    location: 'Coimbatore',
    company: 'Western Mills Corp',
    focusKeyword: 'Apparel Production Coordinator',
    wordCount: 295,
    metaTitle: 'Apparel Production Coordinator',
    metaDesc: '',
    keywordDensity: 0.2,
    status: 'critical',
    lastModified: '2026-09-16',
  },
  {
    id: 106,
    title: 'Tiruppur Textile Industry Salary Survey 2026',
    type: 'post',
    focusKeyword: 'Tiruppur Textile Industry Salary Survey',
    wordCount: 840,
    metaTitle: 'Tiruppur Textile Industry Salary Survey 2026 | BlogSpud Insights',
    metaDesc: 'Comprehensive salary benchmarks for merchandisers, QA leads, pattern masters, and factory heads in Tiruppur garment export cluster updated for 2026.',
    keywordDensity: 1.9,
    status: 'warning',
    lastModified: '2026-09-15',
  },
  {
    id: 107,
    title: 'Garment Export Sampling Checklist',
    type: 'post',
    focusKeyword: 'Garment Export Sampling Checklist',
    wordCount: 650,
    metaTitle: 'Garment Export Sampling Checklist: From Proto to Golden Sample Submission',
    metaDesc: '',
    keywordDensity: 0.5,
    status: 'critical',
    lastModified: '2026-09-14',
  },
  {
    id: 108,
    title: 'Circular Knitting Machine Operator',
    type: 'job_listing',
    location: 'Avinashi Road, Tiruppur',
    company: 'Lotus Spinning Mills',
    focusKeyword: 'Circular Knitting Operator Tiruppur',
    wordCount: 210,
    metaTitle: 'Circular Knitting Machine Operator',
    metaDesc: 'Call 9842100000 for job in knitting unit.',
    keywordDensity: 4.6,
    status: 'critical',
    lastModified: '2026-09-19',
  },
  {
    id: 109,
    title: 'How to Negotiate Knitwear Buyer Costing',
    type: 'post',
    focusKeyword: 'Knitwear Buyer Costing',
    wordCount: 920,
    metaTitle: 'How to Negotiate Knitwear Buyer Costing | BlogSpud Guide',
    metaDesc: 'Master knitwear buyer costing formulas. Learn how to calculate yarn GSM, dyeing surcharge, printing overheads, and CMT margins with free Excel sheet.',
    keywordDensity: 1.8,
    status: 'optimized',
    lastModified: '2026-09-12',
  },
  {
    id: 110,
    title: 'Dyeing Lab Technician',
    type: 'job_listing',
    location: 'Perundurai',
    company: 'Eco Tex Processing',
    focusKeyword: 'Dyeing Lab Technician Tiruppur',
    wordCount: 260,
    metaTitle: 'Dyeing Lab Technician',
    metaDesc: '',
    keywordDensity: 0.0,
    status: 'critical',
    lastModified: '2026-09-18',
  },
  {
    id: 111,
    title: 'Export Documentation Executive',
    type: 'job_listing',
    location: 'Tiruppur',
    company: 'Supreme Logistics & Exports',
    focusKeyword: 'Export Documentation Executive Tiruppur',
    wordCount: 310,
    metaTitle: 'Export Documentation Executive for Knitwear Shipping & Customs',
    metaDesc: 'Handling export documentation, bill of lading, customs clearance and DGFT incentives for Tiruppur garment consignments.',
    keywordDensity: 0.6,
    status: 'warning',
    lastModified: '2026-09-16',
  },
  {
    id: 112,
    title: 'Textile CAD Pattern Master',
    type: 'job_listing',
    location: 'Tiruppur',
    company: 'Creative Fashions',
    focusKeyword: 'Textile CAD Pattern Master Tiruppur',
    wordCount: 330,
    metaTitle: 'Textile CAD Pattern Master Opening | Immediate Joining',
    metaDesc: 'Urgent vacancy for Gerber / Lectra CAD Pattern Master in Tiruppur. 5+ years experience creating export knitwear markers and size grading specs.',
    keywordDensity: 1.6,
    status: 'optimized',
    lastModified: '2026-09-20',
  },
];

export const BulkSeoEditorTab: React.FC = () => {
  // Master Entries State
  const [entries, setEntries] = useState<BulkEntry[]>(INITIAL_ENTRIES);
  const [selectedIds, setSelectedIds] = useState<number[]>([101, 102, 103, 105, 107]);

  // Filtering & Search
  const [searchQuery, setSearchQuery] = useState<string>('');
  const [typeFilter, setTypeFilter] = useState<'all' | 'job_listing' | 'post' | 'page'>('all');
  const [statusFilter, setStatusFilter] = useState<'all' | 'critical' | 'warning' | 'optimized' | 'deficient'>('all');

  // Batch Configuration Options
  const [fixMetaTitles, setFixMetaTitles] = useState<boolean>(true);
  const [fixMetaDescriptions, setFixMetaDescriptions] = useState<boolean>(true);
  const [fixKeywordDensity, setFixKeywordDensity] = useState<boolean>(true);
  const [targetDensityRange, setTargetDensityRange] = useState<string>('1.5% - 2.0%');

  // Batch Auto-Fix Processing Engine State
  const [isProcessing, setIsProcessing] = useState<boolean>(false);
  const [progressPercent, setProgressPercent] = useState<number>(0);
  const [currentProcessingItem, setCurrentProcessingItem] = useState<{ id: number; title: string; step: string } | null>(null);
  const [processedCount, setProcessedCount] = useState<number>(0);

  // Status Log Console
  const [statusLogs, setStatusLogs] = useState<BatchLogEntry[]>([
    {
      id: 'log-init',
      timestamp: '05:14:02',
      postId: 0,
      postTitle: 'System',
      type: 'INFO',
      message: 'Bulk SEO Editor initialized. 12 entries cataloged (8 deficient, 2 warnings, 2 optimized). Ready for batch Auto-Fix.'
    }
  ]);
  const [logFilter, setLogFilter] = useState<'all' | 'changes' | 'warnings'>('all');
  const [isLogExpanded, setIsLogExpanded] = useState<boolean>(true);

  // Row Inline Edit
  const [editingRowId, setEditingRowId] = useState<number | null>(null);
  const [editForm, setEditForm] = useState<{ metaTitle: string; metaDesc: string; focusKeyword: string }>({
    metaTitle: '',
    metaDesc: '',
    focusKeyword: ''
  });

  // Inspection Modal
  const [inspectItem, setInspectItem] = useState<BulkEntry | null>(null);

  // Filtered List
  const filteredEntries = useMemo(() => {
    return entries.filter(item => {
      // Search
      if (searchQuery.trim()) {
        const q = searchQuery.toLowerCase();
        const matchTitle = item.title.toLowerCase().includes(q);
        const matchKw = item.focusKeyword.toLowerCase().includes(q);
        const matchId = item.id.toString().includes(q);
        if (!matchTitle && !matchKw && !matchId) return false;
      }
      // Type
      if (typeFilter !== 'all' && item.type !== typeFilter) {
        return false;
      }
      // Status
      if (statusFilter === 'deficient') {
        return item.status === 'critical' || item.status === 'warning';
      }
      if (statusFilter !== 'all' && item.status !== statusFilter) {
        return false;
      }
      return true;
    });
  }, [entries, searchQuery, typeFilter, statusFilter]);

  // Bulk Selection Handlers
  const isAllFilteredSelected = filteredEntries.length > 0 && filteredEntries.every(e => selectedIds.includes(e.id));
  const isSomeFilteredSelected = filteredEntries.some(e => selectedIds.includes(e.id)) && !isAllFilteredSelected;

  const handleToggleSelectAll = () => {
    if (isAllFilteredSelected) {
      // Deselect filtered
      const filteredIdSet = new Set(filteredEntries.map(e => e.id));
      setSelectedIds(prev => prev.filter(id => !filteredIdSet.has(id)));
    } else {
      // Select all filtered
      const newSelected = new Set(selectedIds);
      filteredEntries.forEach(e => newSelected.add(e.id));
      setSelectedIds(Array.from(newSelected));
    }
  };

  const handleToggleRow = (id: number) => {
    setSelectedIds(prev =>
      prev.includes(id) ? prev.filter(item => item !== id) : [...prev, id]
    );
  };

  const handleSelectAllDeficient = () => {
    const deficientIds = entries.filter(e => e.status === 'critical' || e.status === 'warning').map(e => e.id);
    setSelectedIds(deficientIds);
  };

  // Metrics summary
  const totalEntries = entries.length;
  const totalSelected = selectedIds.length;
  const totalCritical = entries.filter(e => e.status === 'critical').length;
  const totalWarnings = entries.filter(e => e.status === 'warning').length;
  const totalOptimized = entries.filter(e => e.status === 'optimized').length;
  const overallAvgDensity = (entries.reduce((acc, curr) => acc + curr.keywordDensity, 0) / entries.length).toFixed(1);

  // Single Auto-Fix logic
  const autoFixSingleEntry = (entry: BulkEntry): { fixed: BulkEntry; changes: NonNullable<BatchLogEntry['changes']> } => {
    const changes: NonNullable<BatchLogEntry['changes']> = [];
    const isJob = entry.type === 'job_listing';
    const loc = entry.location || 'Tiruppur';

    let newTitle = entry.metaTitle;
    let newDesc = entry.metaDesc;
    let newDensity = entry.keywordDensity;

    // 1. Fix Meta Title if requested
    if (fixMetaTitles) {
      const base = isJob ? `${entry.title} in ${loc}` : entry.title;
      const formatted = base.length > 44 ? `${base.slice(0, 41)}... | BlogSpud` : `${base} | BlogSpud`;
      if (formatted !== entry.metaTitle) {
        changes.push({
          field: 'Meta Title',
          before: entry.metaTitle || '(empty)',
          after: formatted
        });
        newTitle = formatted;
      }
    }

    // 2. Fix Meta Description if requested
    if (fixMetaDescriptions) {
      let formattedDesc = '';
      if (isJob) {
        formattedDesc = `Apply for verified ${entry.title} in ${loc}. Review competitive salary, company perks, requirements, and submit application directly on BlogSpud.`;
      } else {
        formattedDesc = `Explore verified guide on ${entry.title}. Master key insights, textile benchmarks, and step-by-step optimization strategies for 2026 on BlogSpud.`;
      }
      // Ensure 140-160 chars
      if (formattedDesc.length > 160) {
        formattedDesc = formattedDesc.slice(0, 157) + '...';
      }
      if (formattedDesc !== entry.metaDesc) {
        changes.push({
          field: 'Meta Description',
          before: entry.metaDesc ? `${entry.metaDesc.slice(0, 40)}... (${entry.metaDesc.length} chars)` : '(empty)',
          after: `${formattedDesc} (${formattedDesc.length} chars)`
        });
        newDesc = formattedDesc;
      }
    }

    // 3. Fix Keyword Density if requested
    if (fixKeywordDensity) {
      if (entry.keywordDensity < 0.8 || entry.keywordDensity > 3.0) {
        // Normalize density to 1.6% (ideal sweet spot)
        const target = 1.6;
        const currentOccurrences = Math.round((entry.keywordDensity / 100) * entry.wordCount);
        const targetOccurrences = Math.round((target / 100) * entry.wordCount);
        const diff = targetOccurrences - currentOccurrences;
        
        changes.push({
          field: 'Keyword Density',
          before: `${entry.keywordDensity}% (${currentOccurrences} mentions / ${entry.wordCount} words - ${entry.keywordDensity < 0.8 ? 'Low' : 'Over-stuffed'})`,
          after: `${target}% (${targetOccurrences} mentions / ${entry.wordCount} words - Optimal ${diff > 0 ? `+${diff} injected` : `${diff} trimmed`})`
        });
        newDensity = target;
      }
    }

    const fixed: BulkEntry = {
      ...entry,
      metaTitle: newTitle,
      metaDesc: newDesc,
      keywordDensity: newDensity,
      status: 'optimized',
      isFixed: true,
      lastModified: 'Just now'
    };

    return { fixed, changes };
  };

  // Batch Auto-Fix Execution
  const handleRunBatchAutoFix = async () => {
    if (selectedIds.length === 0) return;

    setIsProcessing(true);
    setProgressPercent(0);
    setProcessedCount(0);

    const now = () => new Date().toLocaleTimeString();

    // Log start
    const startLog: BatchLogEntry = {
      id: `batch-${Date.now()}-start`,
      timestamp: now(),
      postId: 0,
      postTitle: 'Batch Engine',
      type: 'INFO',
      message: `Starting batch Auto-Fix on ${selectedIds.length} selected post(s). Options: Titles [${fixMetaTitles ? 'ON' : 'OFF'}], Descriptions [${fixMetaDescriptions ? 'ON' : 'OFF'}], Density [${fixKeywordDensity ? 'ON' : 'OFF'}].`
    };
    setStatusLogs(prev => [startLog, ...prev]);

    const targetList = entries.filter(e => selectedIds.includes(e.id));
    const totalToProcess = targetList.length;

    for (let i = 0; i < totalToProcess; i++) {
      const item = targetList[i];
      setCurrentProcessingItem({
        id: item.id,
        title: item.title,
        step: `Analyzing SEO heuristics & keyword density...`
      });

      // Small deliberate delay for realistic step progression
      await new Promise(r => setTimeout(r, 380));

      const { fixed, changes } = autoFixSingleEntry(item);

      // Update in state
      setEntries(prev => prev.map(e => e.id === item.id ? fixed : e));

      // Append detailed status log
      const itemLog: BatchLogEntry = {
        id: `batch-item-${item.id}-${Date.now()}`,
        timestamp: now(),
        postId: item.id,
        postTitle: item.title,
        type: changes.length > 0 ? 'SUCCESS' : 'INFO',
        message: changes.length > 0 
          ? `Auto-healed #${item.id} (${item.title}): ${changes.map(c => c.field).join(', ')} updated.`
          : `Checked #${item.id}: Already conforms to all SEO criteria.`,
        changes: changes
      };
      setStatusLogs(prev => [itemLog, ...prev]);

      const currentDone = i + 1;
      setProcessedCount(currentDone);
      setProgressPercent(Math.round((currentDone / totalToProcess) * 100));
    }

    // Final finish delay
    await new Promise(r => setTimeout(r, 250));

    const finishLog: BatchLogEntry = {
      id: `batch-${Date.now()}-finish`,
      timestamp: now(),
      postId: 0,
      postTitle: 'Batch Engine',
      type: 'SUCCESS',
      message: `Batch Auto-Fix completed! Successfully processed ${totalToProcess} entries. Flushed WordPress transients (blogspud_seo_audit_stats).`
    };
    setStatusLogs(prev => [finishLog, ...prev]);

    setIsProcessing(false);
    setCurrentProcessingItem(null);
  };

  // Single Item Auto-Fix Trigger
  const handleSingleAutoFix = (entry: BulkEntry) => {
    const { fixed, changes } = autoFixSingleEntry(entry);
    setEntries(prev => prev.map(e => e.id === entry.id ? fixed : e));

    const singleLog: BatchLogEntry = {
      id: `single-${entry.id}-${Date.now()}`,
      timestamp: new Date().toLocaleTimeString(),
      postId: entry.id,
      postTitle: entry.title,
      type: 'SUCCESS',
      message: `Single Auto-Fix applied to #${entry.id}: ${changes.map(c => `${c.field} (${c.before} ➔ ${c.after})`).join(' | ')}`,
      changes
    };
    setStatusLogs(prev => [singleLog, ...prev]);
  };

  // Inline Edit Handlers
  const handleStartEdit = (entry: BulkEntry) => {
    setEditingRowId(entry.id);
    setEditForm({
      metaTitle: entry.metaTitle,
      metaDesc: entry.metaDesc,
      focusKeyword: entry.focusKeyword
    });
  };

  const handleSaveInlineEdit = (id: number) => {
    setEntries(prev => prev.map(item => {
      if (item.id === id) {
        // Calculate new status based on inputs
        const isTitleGood = editForm.metaTitle.length >= 40 && editForm.metaTitle.length <= 60;
        const isDescGood = editForm.metaDesc.length >= 140 && editForm.metaDesc.length <= 160;
        const isDensityGood = item.keywordDensity >= 0.8 && item.keywordDensity <= 3.0;

        let status: BulkEntry['status'] = 'optimized';
        if (!isTitleGood || !isDescGood || !isDensityGood) {
          status = (!editForm.metaDesc || item.keywordDensity < 0.5 || item.keywordDensity > 3.5) ? 'critical' : 'warning';
        }

        return {
          ...item,
          metaTitle: editForm.metaTitle,
          metaDesc: editForm.metaDesc,
          focusKeyword: editForm.focusKeyword,
          status,
          lastModified: 'Just now'
        };
      }
      return item;
    }));

    const saveLog: BatchLogEntry = {
      id: `edit-${id}-${Date.now()}`,
      timestamp: new Date().toLocaleTimeString(),
      postId: id,
      postTitle: `Post #${id}`,
      type: 'SUCCESS',
      message: `Manual edits saved for post #${id} via inline editor.`
    };
    setStatusLogs(prev => [saveLog, ...prev]);
    setEditingRowId(null);
  };

  // Reset demo dataset
  const handleResetData = () => {
    setEntries(INITIAL_ENTRIES);
    setSelectedIds([101, 102, 103, 105, 107]);
    setStatusLogs([
      {
        id: `reset-${Date.now()}`,
        timestamp: new Date().toLocaleTimeString(),
        postId: 0,
        postTitle: 'System',
        type: 'INFO',
        message: 'Dataset restored to initial demo benchmark state.'
      }
    ]);
  };

  return (
    <div className="space-y-6">
      {/* Top Header Card */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-sm">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
          <div className="space-y-1.5">
            <div className="flex items-center gap-2.5 flex-wrap">
              <span className="p-2 rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                <SlidersHorizontal className="w-5 h-5" />
              </span>
              <h2 className="text-xl font-bold text-white tracking-tight">Bulk SEO Editor &amp; Batch Auto-Fix</h2>
              <span className="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                WP Job Board Pro &amp; Posts
              </span>
            </div>
            <p className="text-xs sm:text-sm text-slate-400 max-w-3xl">
              Inspect, select, and batch auto-heal meta titles, meta descriptions, and keyword density across multiple posts and job listings simultaneously with real-time progress tracking and live status logs.
            </p>
          </div>

          {/* Quick Action Buttons */}
          <div className="flex items-center gap-3 shrink-0 flex-wrap">
            <button
              type="button"
              onClick={handleResetData}
              disabled={isProcessing}
              className="px-3 py-2 rounded-lg text-xs font-semibold text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 border border-slate-700 transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
              title="Reset table data to initial benchmark test state"
            >
              <RotateCcw className="w-3.5 h-3.5" />
              Reset Demo Data
            </button>

            <button
              type="button"
              onClick={handleRunBatchAutoFix}
              disabled={isProcessing || selectedIds.length === 0}
              className="px-4 py-2 rounded-lg text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 shadow-md shadow-emerald-950 transition-all flex items-center gap-2 cursor-pointer disabled:opacity-50"
            >
              <Wand2 className={`w-4 h-4 ${isProcessing ? 'animate-spin' : ''}`} />
              {isProcessing ? 'Processing Batch...' : `Batch Auto-Fix Selected (${selectedIds.length})`}
            </button>
          </div>
        </div>

        {/* 4 Metric Counter Cards */}
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6 pt-5 border-t border-slate-800">
          <div className="p-3 bg-slate-950/60 rounded-lg border border-slate-800 space-y-1">
            <span className="text-xs text-slate-400 block">Total Entries</span>
            <div className="flex items-baseline justify-between">
              <strong className="text-lg font-bold text-white font-mono">{totalEntries}</strong>
              <span className="text-[11px] text-sky-400 font-medium font-mono">{totalSelected} selected</span>
            </div>
          </div>

          <div className="p-3 bg-slate-950/60 rounded-lg border border-slate-800 space-y-1">
            <span className="text-xs text-slate-400 block">Critical Issues</span>
            <div className="flex items-baseline justify-between">
              <strong className="text-lg font-bold text-rose-400 font-mono">{totalCritical}</strong>
              <span className="text-[11px] text-slate-500">Missing desc/titles</span>
            </div>
          </div>

          <div className="p-3 bg-slate-950/60 rounded-lg border border-slate-800 space-y-1">
            <span className="text-xs text-slate-400 block">Density Warnings</span>
            <div className="flex items-baseline justify-between">
              <strong className="text-lg font-bold text-amber-400 font-mono">{totalWarnings}</strong>
              <span className="text-[11px] text-slate-500">&lt;0.8% or &gt;3.0%</span>
            </div>
          </div>

          <div className="p-3 bg-slate-950/60 rounded-lg border border-slate-800 space-y-1">
            <span className="text-xs text-slate-400 block">Optimized Score</span>
            <div className="flex items-baseline justify-between">
              <strong className="text-lg font-bold text-emerald-400 font-mono">{totalOptimized}/{totalEntries}</strong>
              <span className="text-[11px] text-emerald-400/80 font-mono">{overallAvgDensity}% avg dens</span>
            </div>
          </div>
        </div>
      </div>

      {/* Batch Processing Active Banner & Progress Bar */}
      {isProcessing && (
        <div className="bg-slate-900 border border-emerald-500/40 rounded-xl p-5 shadow-lg space-y-3 animate-in fade-in duration-200">
          <div className="flex items-center justify-between text-xs">
            <div className="flex items-center gap-2">
              <RefreshCw className="w-4 h-4 text-emerald-400 animate-spin" />
              <span className="font-semibold text-slate-100">
                Batch Auto-Fix in Progress: {processedCount} of {selectedIds.length} items processed
              </span>
            </div>
            <span className="font-mono font-bold text-emerald-400 text-sm">{progressPercent}%</span>
          </div>

          {/* Smooth Progress Bar */}
          <div className="w-full bg-slate-950 rounded-full h-2.5 overflow-hidden border border-slate-800">
            <div
              className="bg-emerald-500 h-2.5 rounded-full transition-all duration-300 ease-out shadow-sm"
              style={{ width: `${progressPercent}%` }}
            />
          </div>

          {currentProcessingItem && (
            <div className="flex items-center justify-between text-[11px] text-slate-400 pt-1">
              <div className="flex items-center gap-1.5">
                <span className="text-emerald-300 font-mono">#{currentProcessingItem.id}</span>
                <span className="font-medium text-slate-200">{currentProcessingItem.title}</span>
                <span className="text-slate-500">&bull;</span>
                <span className="text-slate-300">{currentProcessingItem.step}</span>
              </div>
              <span className="text-[10px] text-slate-500 font-mono">REST Worker Active</span>
            </div>
          )}
        </div>
      )}

      {/* Batch Configuration Strip */}
      <div className="bg-slate-900/90 border border-slate-800 rounded-xl p-4 space-y-3">
        <div className="flex items-center justify-between flex-wrap gap-2 text-xs">
          <div className="flex items-center gap-2 text-slate-300 font-semibold">
            <Sparkles className="w-4 h-4 text-emerald-400" />
            <span>Auto-Fix Heuristic Rules</span>
            <span className="text-[11px] text-slate-500 font-normal">
              (Choose which fields the batch engine will evaluate and rewrite)
            </span>
          </div>

          <button
            type="button"
            onClick={handleSelectAllDeficient}
            className="text-[11px] font-medium text-sky-400 hover:text-sky-300 transition-colors cursor-pointer"
          >
            Select All Deficient ({totalCritical + totalWarnings})
          </button>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1 text-xs">
          {/* Rule 1: Meta Titles */}
          <label className="flex items-start gap-2.5 p-2.5 rounded-lg bg-slate-950/60 border border-slate-800/80 cursor-pointer hover:border-slate-700 transition-colors">
            <input
              type="checkbox"
              checked={fixMetaTitles}
              onChange={e => setFixMetaTitles(e.target.checked)}
              className="mt-0.5 rounded border-slate-700 text-emerald-600 focus:ring-emerald-500"
            />
            <div className="space-y-0.5">
              <span className="font-semibold text-slate-200 block">1. Meta Titles (&lt;60 chars)</span>
              <p className="text-[11px] text-slate-400">
                Frontloads focus keyword, adds location/site branding, ensures strict length &lt;60 characters.
              </p>
            </div>
          </label>

          {/* Rule 2: Meta Descriptions */}
          <label className="flex items-start gap-2.5 p-2.5 rounded-lg bg-slate-950/60 border border-slate-800/80 cursor-pointer hover:border-slate-700 transition-colors">
            <input
              type="checkbox"
              checked={fixMetaDescriptions}
              onChange={e => setFixMetaDescriptions(e.target.checked)}
              className="mt-0.5 rounded border-slate-700 text-emerald-600 focus:ring-emerald-500"
            />
            <div className="space-y-0.5">
              <span className="font-semibold text-slate-200 block">2. Meta Descriptions (140-160 chars)</span>
              <p className="text-[11px] text-slate-400">
                Generates high-CTR search snippets with actionable verbs, company perks, and direct CTA.
              </p>
            </div>
          </label>

          {/* Rule 3: Keyword Density */}
          <label className="flex items-start gap-2.5 p-2.5 rounded-lg bg-slate-950/60 border border-slate-800/80 cursor-pointer hover:border-slate-700 transition-colors">
            <input
              type="checkbox"
              checked={fixKeywordDensity}
              onChange={e => setFixKeywordDensity(e.target.checked)}
              className="mt-0.5 rounded border-slate-700 text-emerald-600 focus:ring-emerald-500"
            />
            <div className="space-y-0.5">
              <span className="font-semibold text-slate-200 block">3. Keyword Density (1.5% - 2.0%)</span>
              <p className="text-[11px] text-slate-400">
                Injects natural mentions if &lt;0.8% or trims repetitive stuffing if &gt;3.0% using LSI synonyms.
              </p>
            </div>
          </label>
        </div>
      </div>

      {/* Filter and Search Bar */}
      <div className="flex flex-col md:flex-row items-center justify-between gap-3 bg-slate-900 p-4 rounded-xl border border-slate-800 text-xs">
        {/* Search */}
        <div className="relative w-full md:w-80">
          <Search className="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input
            type="text"
            placeholder="Search by title, keyword, or #ID..."
            value={searchQuery}
            onChange={e => setSearchQuery(e.target.value)}
            className="w-full pl-9 pr-3 py-2 bg-slate-950 border border-slate-700 rounded-lg text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 text-xs"
          />
        </div>

        {/* Filters */}
        <div className="flex items-center gap-2.5 w-full md:w-auto overflow-x-auto">
          {/* Post Type Filter */}
          <div className="flex items-center gap-1 bg-slate-950 p-1 rounded-lg border border-slate-800">
            <button
              type="button"
              onClick={() => setTypeFilter('all')}
              className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                typeFilter === 'all' ? 'bg-slate-800 text-emerald-400' : 'text-slate-400 hover:text-slate-200'
              }`}
            >
              All Types
            </button>
            <button
              type="button"
              onClick={() => setTypeFilter('job_listing')}
              className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                typeFilter === 'job_listing' ? 'bg-slate-800 text-emerald-400' : 'text-slate-400 hover:text-slate-200'
              }`}
            >
              Jobs
            </button>
            <button
              type="button"
              onClick={() => setTypeFilter('post')}
              className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                typeFilter === 'post' ? 'bg-slate-800 text-emerald-400' : 'text-slate-400 hover:text-slate-200'
              }`}
            >
              Posts
            </button>
          </div>

          {/* Status Filter */}
          <div className="flex items-center gap-1 bg-slate-950 p-1 rounded-lg border border-slate-800">
            <button
              type="button"
              onClick={() => setStatusFilter('all')}
              className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                statusFilter === 'all' ? 'bg-slate-800 text-slate-200' : 'text-slate-400 hover:text-slate-200'
              }`}
            >
              All Status
            </button>
            <button
              type="button"
              onClick={() => setStatusFilter('deficient')}
              className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                statusFilter === 'deficient' ? 'bg-rose-950/60 text-rose-300' : 'text-slate-400 hover:text-slate-200'
              }`}
            >
              Needs Fix ({totalCritical + totalWarnings})
            </button>
            <button
              type="button"
              onClick={() => setStatusFilter('optimized')}
              className={`px-2.5 py-1 rounded text-[11px] font-medium transition-colors cursor-pointer ${
                statusFilter === 'optimized' ? 'bg-emerald-950/60 text-emerald-300' : 'text-slate-400 hover:text-slate-200'
              }`}
            >
              Optimized ({totalOptimized})
            </button>
          </div>
        </div>
      </div>

      {/* Main Bulk Editor Table */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden shadow-sm">
        <div className="overflow-x-auto">
          <table className="w-full text-left border-collapse text-xs">
            <thead>
              <tr className="bg-slate-950 border-b border-slate-800 text-slate-400 text-[11px]">
                <th className="py-3 px-4 w-10">
                  <button
                    type="button"
                    onClick={handleToggleSelectAll}
                    className="p-1 text-slate-400 hover:text-slate-200 cursor-pointer"
                    title={isAllFilteredSelected ? 'Deselect All' : 'Select All Filtered'}
                  >
                    {isAllFilteredSelected ? (
                      <CheckSquare className="w-4 h-4 text-emerald-400" />
                    ) : isSomeFilteredSelected ? (
                      <MinusSquare className="w-4 h-4 text-sky-400" />
                    ) : (
                      <Square className="w-4 h-4 text-slate-600" />
                    )}
                  </button>
                </th>
                <th className="py-3 px-3 font-semibold w-16">ID &amp; Type</th>
                <th className="py-3 px-3 font-semibold min-w-[200px]">Post Title &amp; Target Keyword</th>
                <th className="py-3 px-3 font-semibold min-w-[220px]">Meta Title Tag</th>
                <th className="py-3 px-3 font-semibold min-w-[240px]">Meta Description</th>
                <th className="py-3 px-3 font-semibold w-28">Keyword Density</th>
                <th className="py-3 px-3 font-semibold w-24">Status</th>
                <th className="py-3 px-4 font-semibold text-right w-24">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800/80">
              {filteredEntries.length === 0 ? (
                <tr>
                  <td colSpan={8} className="py-12 text-center text-slate-500">
                    No entries match your search or active filters.
                  </td>
                </tr>
              ) : (
                filteredEntries.map(entry => {
                  const isSelected = selectedIds.includes(entry.id);
                  const isEditing = editingRowId === entry.id;

                  // Checks
                  const titleLength = entry.metaTitle.length;
                  const isTitleOptimal = titleLength >= 40 && titleLength <= 60;
                  const descLength = entry.metaDesc.length;
                  const isDescOptimal = descLength >= 140 && descLength <= 160;
                  const isDensityOptimal = entry.keywordDensity >= 0.8 && entry.keywordDensity <= 3.0;

                  return (
                    <tr
                      key={entry.id}
                      className={`hover:bg-slate-800/40 transition-colors ${
                        isSelected ? 'bg-emerald-950/10' : ''
                      }`}
                    >
                      {/* Checkbox */}
                      <td className="py-3 px-4 align-top">
                        <button
                          type="button"
                          onClick={() => handleToggleRow(entry.id)}
                          className="p-1 text-slate-400 hover:text-slate-200 cursor-pointer"
                        >
                          {isSelected ? (
                            <CheckSquare className="w-4 h-4 text-emerald-400" />
                          ) : (
                            <Square className="w-4 h-4 text-slate-600" />
                          )}
                        </button>
                      </td>

                      {/* ID & Type */}
                      <td className="py-3 px-3 align-top font-mono text-[11px] space-y-1">
                        <span className="text-slate-300 font-semibold block">#{entry.id}</span>
                        <span className={`inline-block px-1.5 py-0.5 rounded text-[9px] uppercase font-bold tracking-wider ${
                          entry.type === 'job_listing'
                            ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20'
                            : 'bg-purple-500/10 text-purple-400 border border-purple-500/20'
                        }`}>
                          {entry.type === 'job_listing' ? 'Job' : 'Post'}
                        </span>
                      </td>

                      {/* Title & Focus Keyword */}
                      <td className="py-3 px-3 align-top space-y-1">
                        <div className="font-semibold text-slate-100 flex items-center gap-1.5">
                          <span>{entry.title}</span>
                          {entry.isFixed && (
                            <span className="px-1.5 py-0.2 rounded text-[9px] bg-emerald-500/20 text-emerald-400 font-bold border border-emerald-500/30">
                              Fixed
                            </span>
                          )}
                        </div>

                        {entry.location && (
                          <span className="text-[10px] text-slate-400 block">
                            {entry.company ? `${entry.company} &bull; ` : ''}{entry.location}
                          </span>
                        )}

                        <div className="flex items-center gap-1 text-[11px] text-emerald-400 pt-0.5">
                          <Tag className="w-3 h-3 text-slate-500" />
                          <span className="font-mono bg-slate-950 px-1.5 py-0.5 rounded text-[10px] border border-slate-800">
                            {entry.focusKeyword}
                          </span>
                        </div>
                      </td>

                      {/* Meta Title */}
                      <td className="py-3 px-3 align-top space-y-1">
                        {isEditing ? (
                          <input
                            type="text"
                            value={editForm.metaTitle}
                            onChange={e => setEditForm(prev => ({ ...prev, metaTitle: e.target.value }))}
                            className="w-full px-2.5 py-1.5 bg-slate-950 border border-slate-700 rounded text-xs text-slate-100 focus:outline-none focus:border-emerald-500"
                          />
                        ) : (
                          <>
                            <div className="text-slate-200 text-[11px] line-clamp-2">
                              {entry.metaTitle || <span className="text-rose-400 italic">No Meta Title specified</span>}
                            </div>
                            <div className="flex items-center gap-1.5">
                              <span className={`text-[10px] font-mono px-1.5 py-0.2 rounded border ${
                                isTitleOptimal
                                  ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'
                                  : titleLength > 60
                                  ? 'bg-rose-500/10 text-rose-400 border-rose-500/20'
                                  : 'bg-amber-500/10 text-amber-400 border-amber-500/20'
                              }`}>
                                {titleLength}/60 chars {titleLength > 60 ? '(Truncated)' : titleLength < 40 ? '(Short)' : '(Optimal)'}
                              </span>
                            </div>
                          </>
                        )}
                      </td>

                      {/* Meta Description */}
                      <td className="py-3 px-3 align-top space-y-1">
                        {isEditing ? (
                          <textarea
                            rows={3}
                            value={editForm.metaDesc}
                            onChange={e => setEditForm(prev => ({ ...prev, metaDesc: e.target.value }))}
                            className="w-full px-2.5 py-1 bg-slate-950 border border-slate-700 rounded text-xs text-slate-100 focus:outline-none focus:border-emerald-500"
                          />
                        ) : (
                          <>
                            <div className="text-slate-300 text-[11px] line-clamp-2 leading-relaxed">
                              {entry.metaDesc || <span className="text-rose-400 italic">Missing Meta Description snippet</span>}
                            </div>
                            <div className="flex items-center gap-1.5">
                              <span className={`text-[10px] font-mono px-1.5 py-0.2 rounded border ${
                                isDescOptimal
                                  ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20'
                                  : descLength === 0
                                  ? 'bg-rose-500/10 text-rose-400 border-rose-500/20'
                                  : 'bg-amber-500/10 text-amber-400 border-amber-500/20'
                              }`}>
                                {descLength}/160 chars {descLength === 0 ? '(Missing)' : descLength < 140 ? '(Short)' : descLength > 160 ? '(Truncated)' : '(Optimal)'}
                              </span>
                            </div>
                          </>
                        )}
                      </td>

                      {/* Keyword Density */}
                      <td className="py-3 px-3 align-top space-y-1.5">
                        <div className="flex items-center justify-between">
                          <span className={`text-xs font-mono font-bold ${
                            isDensityOptimal
                              ? 'text-emerald-400'
                              : entry.keywordDensity === 0
                              ? 'text-rose-400'
                              : entry.keywordDensity > 3.0
                              ? 'text-purple-400'
                              : 'text-amber-400'
                          }`}>
                            {entry.keywordDensity.toFixed(1)}%
                          </span>
                          <span className="text-[10px] text-slate-500 font-mono">
                            {entry.wordCount}w
                          </span>
                        </div>

                        {/* Density Bar */}
                        <div className="w-full bg-slate-950 rounded-full h-1.5 overflow-hidden border border-slate-800">
                          <div
                            className={`h-1.5 rounded-full ${
                              isDensityOptimal
                                ? 'bg-emerald-500'
                                : entry.keywordDensity > 3.0
                                ? 'bg-purple-500'
                                : 'bg-amber-500'
                            }`}
                            style={{ width: `${Math.min(100, (entry.keywordDensity / 4.0) * 100)}%` }}
                          />
                        </div>

                        <span className="text-[10px] text-slate-400 block">
                          {entry.keywordDensity === 0
                            ? '0 mentions'
                            : entry.keywordDensity > 3.0
                            ? 'Over-optimized'
                            : entry.keywordDensity < 0.8
                            ? 'Low frequency'
                            : 'Optimal (1-2%)'}
                        </span>
                      </td>

                      {/* Status */}
                      <td className="py-3 px-3 align-top">
                        {entry.status === 'optimized' ? (
                          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                            <CheckCircle2 className="w-3 h-3" />
                            Optimized
                          </span>
                        ) : entry.status === 'warning' ? (
                          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                            <AlertTriangle className="w-3 h-3" />
                            Warning
                          </span>
                        ) : (
                          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                            <AlertCircle className="w-3 h-3" />
                            Critical
                          </span>
                        )}
                      </td>

                      {/* Actions */}
                      <td className="py-3 px-4 align-top text-right space-y-1">
                        {isEditing ? (
                          <div className="flex items-center justify-end gap-1">
                            <button
                              type="button"
                              onClick={() => handleSaveInlineEdit(entry.id)}
                              className="px-2 py-1 bg-emerald-600 hover:bg-emerald-500 text-white rounded text-[10px] font-semibold cursor-pointer"
                            >
                              Save
                            </button>
                            <button
                              type="button"
                              onClick={() => setEditingRowId(null)}
                              className="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded text-[10px] cursor-pointer"
                            >
                              Cancel
                            </button>
                          </div>
                        ) : (
                          <div className="flex items-center justify-end gap-1.5">
                            <button
                              type="button"
                              onClick={() => handleSingleAutoFix(entry)}
                              className="p-1 text-slate-400 hover:text-emerald-400 hover:bg-emerald-500/10 rounded transition-colors cursor-pointer"
                              title="1-Click Auto-Fix this entry"
                            >
                              <Wand2 className="w-3.5 h-3.5" />
                            </button>

                            <button
                              type="button"
                              onClick={() => handleStartEdit(entry)}
                              className="p-1 text-slate-400 hover:text-sky-400 hover:bg-sky-500/10 rounded transition-colors cursor-pointer"
                              title="Quick Edit row"
                            >
                              <Edit3 className="w-3.5 h-3.5" />
                            </button>

                            <button
                              type="button"
                              onClick={() => setInspectItem(entry)}
                              className="p-1 text-slate-400 hover:text-slate-200 hover:bg-slate-800 rounded transition-colors cursor-pointer"
                              title="Inspect full details"
                            >
                              <Eye className="w-3.5 h-3.5" />
                            </button>
                          </div>
                        )}
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>

        {/* Table Footer / Summary Bar */}
        <div className="bg-slate-950 border-t border-slate-800 p-3 px-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
          <div>
            Showing <strong className="text-slate-200">{filteredEntries.length}</strong> of{' '}
            <strong className="text-slate-200">{entries.length}</strong> entries &bull;{' '}
            <span className="text-emerald-400 font-medium">{selectedIds.length} items currently selected</span>
          </div>

          <div className="flex items-center gap-3">
            <span className="text-[11px] text-slate-500">
              Bulk Actions apply to all checked items
            </span>
            <button
              type="button"
              onClick={handleRunBatchAutoFix}
              disabled={isProcessing || selectedIds.length === 0}
              className="px-3 py-1 rounded bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs transition-colors cursor-pointer disabled:opacity-50"
            >
              Batch Auto-Fix Selected
            </button>
          </div>
        </div>
      </div>

      {/* Live Status Log Terminal Console */}
      <div className="bg-slate-950 border border-slate-800 rounded-xl overflow-hidden shadow-sm">
        {/* Terminal Header */}
        <div className="bg-slate-900 px-4 py-3 border-b border-slate-800 flex items-center justify-between gap-3">
          <div className="flex items-center gap-2.5">
            <span className="flex items-center justify-center w-5 h-5 rounded bg-emerald-500/20 text-emerald-400">
              <Terminal className="w-3 h-3" />
            </span>
            <span className="text-xs font-bold text-slate-200 font-mono">
              Batch Execution Status Log ({statusLogs.length} Events)
            </span>
            <span className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
          </div>

          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={() => {
                const text = statusLogs.map(l => `[${l.timestamp}] [${l.type}] ${l.message}`).join('\n');
                navigator.clipboard.writeText(text);
              }}
              className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 text-[11px] font-medium transition-colors cursor-pointer flex items-center gap-1"
              title="Copy all logs"
            >
              <Copy className="w-3 h-3" />
              Copy Log
            </button>

            <button
              type="button"
              onClick={() => setStatusLogs([])}
              className="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-slate-200 text-[11px] font-medium transition-colors cursor-pointer"
            >
              Clear
            </button>

            <button
              type="button"
              onClick={() => setIsLogExpanded(!isLogExpanded)}
              className="p-1 rounded text-slate-400 hover:text-slate-200 cursor-pointer"
            >
              {isLogExpanded ? 'Collapse' : 'Expand'}
            </button>
          </div>
        </div>

        {/* Terminal Body */}
        {isLogExpanded && (
          <div className="p-4 font-mono text-[11px] max-h-72 overflow-y-auto space-y-2 divide-y divide-slate-900">
            {statusLogs.map(log => (
              <div key={log.id} className="pt-2 first:pt-0 space-y-1">
                <div className="flex items-start gap-2">
                  <span className="text-slate-500 shrink-0">[{log.timestamp}]</span>
                  <span className={`px-1.5 py-0.2 rounded text-[9px] font-bold shrink-0 ${
                    log.type === 'SUCCESS'
                      ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                      : log.type === 'INFO'
                      ? 'bg-sky-500/20 text-sky-400 border border-sky-500/30'
                      : 'bg-amber-500/20 text-amber-400 border border-amber-500/30'
                  }`}>
                    {log.type}
                  </span>
                  <span className="text-slate-200 flex-1">{log.message}</span>
                </div>

                {log.changes && log.changes.length > 0 && (
                  <div className="pl-6 space-y-1 text-[10px] text-slate-400 pt-0.5">
                    {log.changes.map((c, idx) => (
                      <div key={idx} className="flex items-start gap-1.5">
                        <span className="text-emerald-400 font-semibold">&bull; {c.field}:</span>
                        <span className="text-slate-500 line-through truncate max-w-xs">{c.before}</span>
                        <span className="text-slate-400">&rarr;</span>
                        <span className="text-sky-300 font-medium break-all">{c.after}</span>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            ))}
          </div>
        )}
      </div>

      {/* WordPress Production Clean-Room Architecture Note */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 text-xs text-slate-400 space-y-3">
        <div className="flex items-center gap-2 text-slate-200 font-semibold">
          <FileText className="w-4 h-4 text-emerald-400" />
          <span>WordPress Architecture: Background REST Worker &amp; Transient Invalidation</span>
        </div>
        <p className="leading-relaxed">
          In production WordPress, this Bulk SEO Editor is served by <code className="text-sky-300">admin/views/class-bulk-editor.php</code> with a custom <code className="text-sky-300">WP_List_Table</code>. Batch operations execute asynchronously over <code className="text-sky-300">/wp-json/blogspud-seo/v1/bulk-auto-fix</code> in chunks of 10 posts per request with nonce checks and <code className="text-sky-300">manage_options</code> verification. Upon batch completion, the 12-hour transient cache <code className="text-sky-300">blogspud_seo_audit_stats</code> is flushed so the main SEO Health dashboard updates instantaneously.
        </p>
      </div>

      {/* Inspect Item Modal */}
      {inspectItem && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-150">
          <div className="bg-slate-900 border border-slate-700 rounded-2xl max-w-xl w-full p-6 shadow-2xl space-y-4 text-xs">
            <div className="flex items-start justify-between gap-4 border-b border-slate-800 pb-3">
              <div>
                <div className="flex items-center gap-2 mb-1">
                  <span className="px-2 py-0.5 rounded bg-slate-800 text-sky-400 font-mono text-[10px]">
                    #{inspectItem.id}
                  </span>
                  <span className="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px]">
                    {inspectItem.type}
                  </span>
                  <h3 className="text-sm font-bold text-slate-100">{inspectItem.title}</h3>
                </div>
                <div className="text-slate-400 text-[11px]">
                  Focus Keyword: <strong className="text-emerald-400 font-mono">{inspectItem.focusKeyword}</strong>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setInspectItem(null)}
                className="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="space-y-3">
              <div className="p-3 bg-slate-950 rounded-lg border border-slate-800 space-y-1">
                <span className="text-[10px] text-slate-400 uppercase font-semibold block">Meta Title Tag</span>
                <p className="text-slate-200 font-medium">{inspectItem.metaTitle || '(None)'}</p>
                <span className="text-[10px] text-slate-500 font-mono">{inspectItem.metaTitle.length}/60 characters</span>
              </div>

              <div className="p-3 bg-slate-950 rounded-lg border border-slate-800 space-y-1">
                <span className="text-[10px] text-slate-400 uppercase font-semibold block">Meta Description</span>
                <p className="text-slate-200">{inspectItem.metaDesc || '(None)'}</p>
                <span className="text-[10px] text-slate-500 font-mono">{inspectItem.metaDesc.length}/160 characters</span>
              </div>

              <div className="p-3 bg-slate-950 rounded-lg border border-slate-800 space-y-1">
                <div className="flex items-center justify-between">
                  <span className="text-[10px] text-slate-400 uppercase font-semibold block">Keyword Density</span>
                  <span className="text-emerald-400 font-mono font-bold">{inspectItem.keywordDensity}%</span>
                </div>
                <p className="text-slate-400 text-[11px]">
                  Word count: {inspectItem.wordCount} words &bull; Target sweet spot: 1.2% - 2.0%
                </p>
              </div>
            </div>

            <div className="flex items-center justify-between pt-3 border-t border-slate-800">
              <button
                type="button"
                onClick={() => {
                  handleSingleAutoFix(inspectItem);
                  setInspectItem(null);
                }}
                className="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold transition-colors cursor-pointer flex items-center gap-1.5"
              >
                <Wand2 className="w-3.5 h-3.5" />
                Auto-Fix This Post Now
              </button>

              <button
                type="button"
                onClick={() => setInspectItem(null)}
                className="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 cursor-pointer"
              >
                Close
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
