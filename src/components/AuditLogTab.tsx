import React, { useState, useMemo } from 'react';
import {
  History,
  Search,
  Filter,
  Download,
  Trash2,
  RefreshCw,
  PlusCircle,
  User,
  Cpu,
  Clock,
  ExternalLink,
  ChevronDown,
  ChevronUp,
  FileText,
  ShieldCheck,
  CheckCircle2,
  AlertTriangle,
  Info,
  Server,
  Database,
  ArrowRightLeft,
  Sparkles,
  Layers,
  MapPin,
  Terminal,
  Copy,
  Check
} from 'lucide-react';

export interface AuditLogEntry {
  id: string;
  timestamp: string;
  actionType: string;
  category: 'Redirects' | 'Schema' | 'Webmaster' | 'Sitemaps' | 'Local SEO' | 'Keywords' | 'Audit' | 'System';
  source: string;
  sourceType: 'user' | 'api' | 'system' | 'cron';
  target: string;
  details: string;
  status: 'success' | 'warning' | 'info' | 'error';
  ipAddress?: string;
  metadata?: Record<string, any>;
}

interface AuditLogTabProps {
  auditLogs: AuditLogEntry[];
  onAddAuditLog: (entry: Omit<AuditLogEntry, 'id' | 'timestamp'>) => void;
  onClearLogs: () => void;
  onResetDefaultLogs: () => void;
}

export function AuditLogTab({
  auditLogs,
  onAddAuditLog,
  onClearLogs,
  onResetDefaultLogs
}: AuditLogTabProps) {
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedCategory, setSelectedCategory] = useState<string>('all');
  const [selectedSourceType, setSelectedSourceType] = useState<string>('all');
  const [selectedStatus, setSelectedStatus] = useState<string>('all');
  const [expandedLogId, setExpandedLogId] = useState<string | null>(null);
  const [copiedId, setCopiedId] = useState<string | null>(null);
  const [isExporting, setIsExporting] = useState(false);
  const [showSimulateModal, setShowSimulateModal] = useState(false);

  // New simulated log form state
  const [simActionType, setSimActionType] = useState('Redirect Created');
  const [simCategory, setSimCategory] = useState<'Redirects' | 'Schema' | 'Webmaster' | 'Sitemaps' | 'Local SEO' | 'Keywords' | 'Audit' | 'System'>('Redirects');
  const [simSource, setSimSource] = useState('selvarani0216@gmail.com (Admin)');
  const [simSourceType, setSimSourceType] = useState<'user' | 'api' | 'system' | 'cron'>('user');
  const [simTarget, setSimTarget] = useState('/jobs/garment-qc/ → /jobs/quality-controller/');
  const [simDetails, setSimDetails] = useState('Automated 301 redirection added to resolve 404 crawl anomaly.');
  const [simStatus, setSimStatus] = useState<'success' | 'warning' | 'info' | 'error'>('success');

  // Filtered logs computation
  const filteredLogs = useMemo(() => {
    return auditLogs.filter(log => {
      // Search filter
      if (searchQuery.trim()) {
        const q = searchQuery.toLowerCase();
        const matchesSearch =
          log.actionType.toLowerCase().includes(q) ||
          log.target.toLowerCase().includes(q) ||
          log.source.toLowerCase().includes(q) ||
          log.details.toLowerCase().includes(q) ||
          (log.ipAddress && log.ipAddress.toLowerCase().includes(q));
        if (!matchesSearch) return false;
      }

      // Category filter
      if (selectedCategory !== 'all' && log.category !== selectedCategory) {
        return false;
      }

      // Source type filter
      if (selectedSourceType !== 'all' && log.sourceType !== selectedSourceType) {
        return false;
      }

      // Status filter
      if (selectedStatus !== 'all' && log.status !== selectedStatus) {
        return false;
      }

      return true;
    });
  }, [auditLogs, searchQuery, selectedCategory, selectedSourceType, selectedStatus]);

  // Summary Metrics
  const metrics = useMemo(() => {
    const total = auditLogs.length;
    const userActions = auditLogs.filter(l => l.sourceType === 'user').length;
    const apiActions = auditLogs.filter(l => l.sourceType === 'api').length;
    const systemActions = auditLogs.filter(l => l.sourceType === 'system' || l.sourceType === 'cron').length;
    const redirects = auditLogs.filter(l => l.category === 'Redirects').length;
    const schemas = auditLogs.filter(l => l.category === 'Schema').length;
    const sitemaps = auditLogs.filter(l => l.category === 'Sitemaps').length;

    return { total, userActions, apiActions, systemActions, redirects, schemas, sitemaps };
  }, [auditLogs]);

  // Export to CSV
  const handleExportCsv = () => {
    setIsExporting(true);
    try {
      const headers = ['ID', 'Timestamp', 'Action Type', 'Category', 'Source', 'Source Type', 'Target', 'Status', 'IP Address', 'Details'];
      const rows = filteredLogs.map(l => [
        `"${l.id}"`,
        `"${l.timestamp}"`,
        `"${l.actionType.replace(/"/g, '""')}"`,
        `"${l.category}"`,
        `"${l.source.replace(/"/g, '""')}"`,
        `"${l.sourceType}"`,
        `"${l.target.replace(/"/g, '""')}"`,
        `"${l.status}"`,
        `"${l.ipAddress || ''}"`,
        `"${l.details.replace(/"/g, '""')}"`
      ]);

      const csvContent = 'data:text/csv;charset=utf-8,' + [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
      const encodedUri = encodeURI(csvContent);
      const link = document.createElement('a');
      link.setAttribute('href', encodedUri);
      link.setAttribute('download', `blogspud-seo-audit-log-${new Date().toISOString().split('T')[0]}.csv`);
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    } finally {
      setTimeout(() => setIsExporting(false), 800);
    }
  };

  // Export to JSON
  const handleExportJson = () => {
    const dataStr = 'data:text/json;charset=utf-8,' + encodeURIComponent(JSON.stringify(filteredLogs, null, 2));
    const link = document.createElement('a');
    link.setAttribute('href', dataStr);
    link.setAttribute('download', `blogspud-seo-audit-log-${new Date().toISOString().split('T')[0]}.json`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

  // Copy details helper
  const handleCopyDetails = (id: string, text: string) => {
    navigator.clipboard.writeText(text);
    setCopiedId(id);
    setTimeout(() => setCopiedId(null), 2500);
  };

  // Submit Simulated Log
  const handleSimulateSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onAddAuditLog({
      actionType: simActionType,
      category: simCategory,
      source: simSource,
      sourceType: simSourceType,
      target: simTarget,
      details: simDetails,
      status: simStatus,
      ipAddress: simSourceType === 'user' ? '203.0.113.195' : '10.0.4.12',
      metadata: {
        simulatedAt: new Date().toISOString(),
        environment: 'BlogSpud Production',
        clientUserAgent: 'Mozilla/5.0 (WordPress Admin / API)'
      }
    });
    setShowSimulateModal(false);
  };

  // Helper badge color
  const getStatusColor = (status: string) => {
    switch (status) {
      case 'success':
        return 'text-emerald-400 bg-emerald-500/10 border-emerald-500/30';
      case 'warning':
        return 'text-amber-400 bg-amber-500/10 border-amber-500/30';
      case 'error':
        return 'text-rose-400 bg-rose-500/10 border-rose-500/30';
      default:
        return 'text-blue-400 bg-blue-500/10 border-blue-500/30';
    }
  };

  const getCategoryIcon = (category: string) => {
    switch (category) {
      case 'Redirects':
        return <ArrowRightLeft className="w-3.5 h-3.5 text-indigo-400" />;
      case 'Schema':
        return <Sparkles className="w-3.5 h-3.5 text-amber-400" />;
      case 'Webmaster':
        return <ShieldCheck className="w-3.5 h-3.5 text-blue-400" />;
      case 'Sitemaps':
        return <Layers className="w-3.5 h-3.5 text-emerald-400" />;
      case 'Local SEO':
        return <MapPin className="w-3.5 h-3.5 text-teal-400" />;
      case 'Keywords':
        return <Search className="w-3.5 h-3.5 text-purple-400" />;
      case 'Audit':
        return <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400" />;
      default:
        return <Server className="w-3.5 h-3.5 text-slate-400" />;
    }
  };

  const getSourceIcon = (sourceType: string) => {
    switch (sourceType) {
      case 'api':
        return <Terminal className="w-3 h-3 text-cyan-400" />;
      case 'system':
      case 'cron':
        return <Cpu className="w-3 h-3 text-violet-400" />;
      default:
        return <User className="w-3 h-3 text-blue-400" />;
    }
  };

  return (
    <div className="space-y-6">
      {/* Top Header Card */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-sm">
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800/80 pb-5">
          <div>
            <div className="flex items-center gap-2.5">
              <div className="w-9 h-9 rounded-lg bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400">
                <History className="w-5 h-5" />
              </div>
              <div>
                <h1 className="text-lg font-bold text-slate-100 flex items-center gap-2">
                  SEO Audit &amp; Action Log
                  <span className="px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    Live Tracking
                  </span>
                </h1>
                <p className="text-xs text-slate-400 mt-0.5">
                  Real-time chronologic record of all SEO changes, schema generations, 301 redirects, sitemap pings, and API automations.
                </p>
              </div>
            </div>
          </div>

          <div className="flex items-center gap-2 flex-wrap">
            <button
              onClick={() => setShowSimulateModal(true)}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white shadow-sm transition-colors cursor-pointer"
            >
              <PlusCircle className="w-3.5 h-3.5" />
              <span>Record Action</span>
            </button>
            <button
              onClick={handleExportCsv}
              disabled={isExporting || filteredLogs.length === 0}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors cursor-pointer disabled:opacity-50"
            >
              <Download className="w-3.5 h-3.5" />
              <span>Export CSV</span>
            </button>
            <button
              onClick={handleExportJson}
              disabled={filteredLogs.length === 0}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors cursor-pointer disabled:opacity-50"
            >
              <FileText className="w-3.5 h-3.5" />
              <span>JSON</span>
            </button>
            <button
              onClick={onResetDefaultLogs}
              title="Reset to default sample audit entries"
              className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-slate-200 border border-slate-700 transition-colors cursor-pointer"
            >
              <RefreshCw className="w-3.5 h-3.5" />
            </button>
            <button
              onClick={onClearLogs}
              title="Clear all recorded entries"
              className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium bg-rose-950/40 hover:bg-rose-900/60 text-rose-300 border border-rose-800/50 transition-colors cursor-pointer"
            >
              <Trash2 className="w-3.5 h-3.5" />
            </button>
          </div>
        </div>

        {/* Quick KPI Overview */}
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 pt-5">
          <div className="bg-slate-950/60 border border-slate-800/80 rounded-lg p-3">
            <span className="text-[11px] text-slate-400 font-medium block">Total Recorded</span>
            <span className="text-xl font-bold text-slate-100">{metrics.total}</span>
            <span className="text-[10px] text-slate-500 block mt-0.5">In-memory events</span>
          </div>

          <div className="bg-slate-950/60 border border-slate-800/80 rounded-lg p-3">
            <span className="text-[11px] text-slate-400 font-medium block">User Actions</span>
            <span className="text-xl font-bold text-blue-400">{metrics.userActions}</span>
            <span className="text-[10px] text-slate-500 block mt-0.5">WordPress Admin UI</span>
          </div>

          <div className="bg-slate-950/60 border border-slate-800/80 rounded-lg p-3">
            <span className="text-[11px] text-slate-400 font-medium block">API Integrations</span>
            <span className="text-xl font-bold text-cyan-400">{metrics.apiActions}</span>
            <span className="text-[10px] text-slate-500 block mt-0.5">REST API / n8n</span>
          </div>

          <div className="bg-slate-950/60 border border-slate-800/80 rounded-lg p-3">
            <span className="text-[11px] text-slate-400 font-medium block">301 Redirects</span>
            <span className="text-xl font-bold text-indigo-400">{metrics.redirects}</span>
            <span className="text-[10px] text-slate-500 block mt-0.5">Safeguarded URLs</span>
          </div>

          <div className="bg-slate-950/60 border border-slate-800/80 rounded-lg p-3">
            <span className="text-[11px] text-slate-400 font-medium block">Schema Markup</span>
            <span className="text-xl font-bold text-amber-400">{metrics.schemas}</span>
            <span className="text-[10px] text-slate-500 block mt-0.5">Job &amp; Employer</span>
          </div>

          <div className="bg-slate-950/60 border border-slate-800/80 rounded-lg p-3">
            <span className="text-[11px] text-slate-400 font-medium block">Sitemaps &amp; Pings</span>
            <span className="text-xl font-bold text-emerald-400">{metrics.sitemaps}</span>
            <span className="text-[10px] text-slate-500 block mt-0.5">IndexNow / Crawlers</span>
          </div>
        </div>
      </div>

      {/* Filter and Search Bar */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-4 shadow-sm flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">
        <div className="relative flex-1">
          <Search className="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" />
          <input
            type="text"
            value={searchQuery}
            onChange={e => setSearchQuery(e.target.value)}
            placeholder="Search audit log by action type, target URL, source user, or detail..."
            className="w-full bg-slate-950 border border-slate-800 rounded-lg pl-9 pr-3 py-2 text-xs text-slate-100 placeholder:text-slate-500 focus:outline-none focus:border-emerald-500"
          />
        </div>

        <div className="flex items-center gap-2 flex-wrap">
          {/* Category Filter */}
          <div className="flex items-center gap-1.5 text-xs text-slate-400">
            <Filter className="w-3.5 h-3.5 text-slate-500" />
            <select
              value={selectedCategory}
              onChange={e => setSelectedCategory(e.target.value)}
              className="bg-slate-950 border border-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-slate-200 focus:outline-none focus:border-emerald-500 cursor-pointer"
            >
              <option value="all">All Categories</option>
              <option value="Redirects">Redirects</option>
              <option value="Schema">Schema</option>
              <option value="Webmaster">Webmaster</option>
              <option value="Sitemaps">Sitemaps</option>
              <option value="Local SEO">Local SEO</option>
              <option value="Keywords">Keywords</option>
              <option value="Audit">Audit &amp; Fix</option>
              <option value="System">System</option>
            </select>
          </div>

          {/* Source Type Filter */}
          <select
            value={selectedSourceType}
            onChange={e => setSelectedSourceType(e.target.value)}
            className="bg-slate-950 border border-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-slate-200 focus:outline-none focus:border-emerald-500 cursor-pointer"
          >
            <option value="all">All Sources</option>
            <option value="user">User Actions (UI)</option>
            <option value="api">API / Automation</option>
            <option value="system">System Engine</option>
            <option value="cron">Scheduled Cron</option>
          </select>

          {/* Status Filter */}
          <select
            value={selectedStatus}
            onChange={e => setSelectedStatus(e.target.value)}
            className="bg-slate-950 border border-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-slate-200 focus:outline-none focus:border-emerald-500 cursor-pointer"
          >
            <option value="all">All Statuses</option>
            <option value="success">Success</option>
            <option value="warning">Warning</option>
            <option value="info">Info</option>
            <option value="error">Error</option>
          </select>
        </div>
      </div>

      {/* Main Audit Log Table */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden shadow-sm">
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs text-slate-300">
            <thead className="bg-slate-950/80 text-[11px] uppercase tracking-wider text-slate-400 font-semibold border-b border-slate-800">
              <tr>
                <th className="py-3 px-4 w-44">Timestamp</th>
                <th className="py-3 px-4 w-48">Action Type</th>
                <th className="py-3 px-4">Target Entity / URL</th>
                <th className="py-3 px-4 w-52">User / API Source</th>
                <th className="py-3 px-4 w-28 text-center">Status</th>
                <th className="py-3 px-4 w-24 text-right">Details</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800/60 font-mono">
              {filteredLogs.length === 0 ? (
                <tr>
                  <td colSpan={6} className="py-12 text-center text-slate-500 font-sans">
                    <History className="w-8 h-8 text-slate-600 mx-auto mb-2 opacity-50" />
                    <p className="font-semibold text-slate-400">No matching audit log entries found</p>
                    <p className="text-xs text-slate-500 mt-1">Try adjusting your search query or filter options.</p>
                  </td>
                </tr>
              ) : (
                filteredLogs.map(log => {
                  const isExpanded = expandedLogId === log.id;
                  return (
                    <React.Fragment key={log.id}>
                      <tr className={`hover:bg-slate-800/40 transition-colors ${isExpanded ? 'bg-slate-800/50' : ''}`}>
                        {/* Timestamp */}
                        <td className="py-3 px-4 text-slate-400 whitespace-nowrap font-sans text-xs">
                          <div className="flex items-center gap-1.5">
                            <Clock className="w-3.5 h-3.5 text-slate-500 shrink-0" />
                            <span>{log.timestamp}</span>
                          </div>
                        </td>

                        {/* Action Type */}
                        <td className="py-3 px-4 font-sans">
                          <div className="flex items-center gap-2">
                            <span className="shrink-0 p-1 rounded bg-slate-800 border border-slate-700/60">
                              {getCategoryIcon(log.category)}
                            </span>
                            <span className="font-semibold text-slate-100">{log.actionType}</span>
                          </div>
                        </td>

                        {/* Target Entity / URL */}
                        <td className="py-3 px-4 max-w-xs sm:max-w-md truncate">
                          <span className="text-slate-300 font-sans">{log.target}</span>
                        </td>

                        {/* User / API Source */}
                        <td className="py-3 px-4 font-sans text-xs">
                          <div className="flex items-center gap-1.5">
                            {getSourceIcon(log.sourceType)}
                            <span className="text-slate-300 truncate max-w-[170px]" title={log.source}>
                              {log.source}
                            </span>
                          </div>
                          {log.ipAddress && (
                            <span className="text-[10px] text-slate-500 font-mono block pl-4">
                              {log.ipAddress}
                            </span>
                          )}
                        </td>

                        {/* Status */}
                        <td className="py-3 px-4 text-center">
                          <span className={`inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold border ${getStatusColor(log.status)}`}>
                            {log.status === 'success' && <CheckCircle2 className="w-2.5 h-2.5" />}
                            {log.status === 'warning' && <AlertTriangle className="w-2.5 h-2.5" />}
                            {log.status === 'info' && <Info className="w-2.5 h-2.5" />}
                            <span className="capitalize">{log.status}</span>
                          </span>
                        </td>

                        {/* Actions / Expand */}
                        <td className="py-3 px-4 text-right">
                          <button
                            onClick={() => setExpandedLogId(isExpanded ? null : log.id)}
                            className="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-400 hover:text-emerald-300 px-2 py-1 rounded bg-slate-800/80 hover:bg-slate-700/80 transition-colors cursor-pointer"
                          >
                            <span>{isExpanded ? 'Hide' : 'Inspect'}</span>
                            {isExpanded ? <ChevronUp className="w-3 h-3" /> : <ChevronDown className="w-3 h-3" />}
                          </button>
                        </td>
                      </tr>

                      {/* Expandable Inspection Drawer */}
                      {isExpanded && (
                        <tr className="bg-slate-950/70 border-b border-slate-800">
                          <td colSpan={6} className="p-4 sm:px-6">
                            <div className="space-y-3 font-sans">
                              <div className="flex items-center justify-between">
                                <div className="text-xs font-semibold text-slate-300 flex items-center gap-2">
                                  <span>Event Metadata &amp; Payload Specification:</span>
                                  <span className="text-[11px] text-slate-500 font-mono">ID: {log.id}</span>
                                </div>
                                <button
                                  onClick={() => handleCopyDetails(log.id, JSON.stringify(log, null, 2))}
                                  className="inline-flex items-center gap-1 text-[11px] text-slate-400 hover:text-slate-200 px-2 py-0.5 rounded bg-slate-800 transition-colors cursor-pointer"
                                >
                                  {copiedId === log.id ? <Check className="w-3 h-3 text-emerald-400" /> : <Copy className="w-3 h-3" />}
                                  <span>{copiedId === log.id ? 'Copied JSON' : 'Copy Event JSON'}</span>
                                </button>
                              </div>

                              <div className="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-3 space-y-1.5">
                                  <div className="text-slate-400 font-semibold text-[11px] uppercase tracking-wide">
                                    Action Details
                                  </div>
                                  <p className="text-slate-200 leading-relaxed text-xs">
                                    {log.details}
                                  </p>
                                  <div className="pt-2 text-[11px] text-slate-400 space-y-0.5">
                                    <div><strong>Category:</strong> {log.category}</div>
                                    <div><strong>Source Type:</strong> {log.sourceType.toUpperCase()}</div>
                                    <div><strong>Target Location:</strong> <code>{log.target}</code></div>
                                  </div>
                                </div>

                                <div className="bg-slate-900/90 border border-slate-800 rounded-lg p-3">
                                  <div className="text-slate-400 font-semibold text-[11px] uppercase tracking-wide mb-1.5">
                                    System Metadata
                                  </div>
                                  <pre className="text-[11px] font-mono text-emerald-400/90 overflow-x-auto p-2 bg-slate-950 rounded border border-slate-800/80 max-h-36">
                                    {JSON.stringify(
                                      log.metadata || {
                                        action: log.actionType,
                                        source: log.source,
                                        ip: log.ipAddress || '127.0.0.1',
                                        registeredAt: log.timestamp
                                      },
                                      null,
                                      2
                                    )}
                                  </pre>
                                </div>
                              </div>
                            </div>
                          </td>
                        </tr>
                      )}
                    </React.Fragment>
                  );
                })
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Manual / Simulated Log Modal */}
      {showSimulateModal && (
        <div className="fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 max-w-lg w-full shadow-2xl space-y-4">
            <div className="flex items-center justify-between border-b border-slate-800 pb-3">
              <h2 className="text-base font-bold text-slate-100 flex items-center gap-2">
                <PlusCircle className="w-4 h-4 text-emerald-400" />
                Record Manual SEO Action
              </h2>
              <button
                onClick={() => setShowSimulateModal(false)}
                className="text-slate-400 hover:text-slate-200 text-sm font-bold cursor-pointer"
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleSimulateSubmit} className="space-y-3.5 text-xs">
              <div>
                <label className="block text-slate-300 font-medium mb-1">Action Type</label>
                <select
                  value={simActionType}
                  onChange={e => {
                    setSimActionType(e.target.value);
                    if (e.target.value.includes('Redirect')) setSimCategory('Redirects');
                    else if (e.target.value.includes('Schema')) setSimCategory('Schema');
                    else if (e.target.value.includes('Webmaster')) setSimCategory('Webmaster');
                    else if (e.target.value.includes('Sitemap')) setSimCategory('Sitemaps');
                    else if (e.target.value.includes('Local')) setSimCategory('Local SEO');
                    else if (e.target.value.includes('Keyword')) setSimCategory('Keywords');
                  }}
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                >
                  <option value="Redirect Created">Redirect Created (301 Permanent)</option>
                  <option value="Schema Updated">Schema Updated (JobPosting / Employer)</option>
                  <option value="Webmaster Connected">Webmaster Connected (Google / Bing / Pinterest)</option>
                  <option value="Sitemap Rebuilt">Sitemap Rebuilt (XML endpoints regenerated)</option>
                  <option value="Local SEO Updated">Local SEO Updated (Tiruppur Geo entity)</option>
                  <option value="Keyword Tracked">Keyword Tracked (Daily rank monitor)</option>
                  <option value="404 Resolved">404 Resolved (Redirect rule attached)</option>
                  <option value="Auto-Audit Executed">Auto-Audit Executed (Bulk metadata generation)</option>
                </select>
              </div>

              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-slate-300 font-medium mb-1">Category</label>
                  <select
                    value={simCategory}
                    onChange={e => setSimCategory(e.target.value as any)}
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                  >
                    <option value="Redirects">Redirects</option>
                    <option value="Schema">Schema</option>
                    <option value="Webmaster">Webmaster</option>
                    <option value="Sitemaps">Sitemaps</option>
                    <option value="Local SEO">Local SEO</option>
                    <option value="Keywords">Keywords</option>
                    <option value="Audit">Audit</option>
                    <option value="System">System</option>
                  </select>
                </div>

                <div>
                  <label className="block text-slate-300 font-medium mb-1">Source Type</label>
                  <select
                    value={simSourceType}
                    onChange={e => {
                      const type = e.target.value as any;
                      setSimSourceType(type);
                      if (type === 'api') setSimSource('WP REST API (n8n Automation)');
                      else if (type === 'cron') setSimSource('WP-Cron Scheduled Event');
                      else if (type === 'system') setSimSource('IndexNow API Engine');
                      else setSimSource('selvarani0216@gmail.com (Admin)');
                    }}
                    className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                  >
                    <option value="user">User (Admin UI)</option>
                    <option value="api">API (REST / n8n)</option>
                    <option value="system">System (IndexNow / Crawler)</option>
                    <option value="cron">Scheduled Cron</option>
                  </select>
                </div>
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">User / API Source Identifier</label>
                <input
                  type="text"
                  value={simSource}
                  onChange={e => setSimSource(e.target.value)}
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">Target Entity / URL</label>
                <input
                  type="text"
                  value={simTarget}
                  onChange={e => setSimTarget(e.target.value)}
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">Action Description / Details</label>
                <textarea
                  rows={2}
                  value={simDetails}
                  onChange={e => setSimDetails(e.target.value)}
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                />
              </div>

              <div>
                <label className="block text-slate-300 font-medium mb-1">Status</label>
                <select
                  value={simStatus}
                  onChange={e => setSimStatus(e.target.value as any)}
                  className="w-full bg-slate-950 border border-slate-800 rounded-lg px-3 py-2 text-slate-100 focus:outline-none focus:border-emerald-500"
                >
                  <option value="success">Success</option>
                  <option value="warning">Warning</option>
                  <option value="info">Info</option>
                  <option value="error">Error</option>
                </select>
              </div>

              <div className="pt-3 flex items-center justify-end gap-2 border-t border-slate-800">
                <button
                  type="button"
                  onClick={() => setShowSimulateModal(false)}
                  className="px-3 py-1.5 rounded-lg text-xs font-medium text-slate-400 hover:text-slate-200 bg-slate-800 transition-colors cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="px-4 py-1.5 rounded-lg text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-500 transition-colors cursor-pointer"
                >
                  Save Action to Log
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
