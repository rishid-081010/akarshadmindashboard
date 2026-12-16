import React, { useState, useEffect, useRef } from 'react';
import {
  Search, Download, SlidersHorizontal, ChevronDown, ChevronRight,
  Play, Pause, Copy, Check, Loader2, X
} from 'lucide-react';
import {
  AGENTS_CONFIG,
  AGENT_IDS,
  fetchCallDirectory,
  formatDuration,
} from '../utils/voiceAgentService';
import SmoothSelect from './SmoothSelect';

function formatDubaiDateTime(iso) {
  if (!iso) return '—';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '—';
  const datePart = d.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    timeZone: 'Asia/Dubai',
  });
  const timePart = d.toLocaleTimeString('en-US', {
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Asia/Dubai',
  });
  return `${datePart} · ${timePart}`;
}

const OUTCOME_BADGE = {
  qualified: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  call_later: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
  not_interested: 'bg-rose-500/15 text-rose-300 border-rose-500/30',
  answered: 'bg-blue-500/15 text-blue-300 border-blue-500/30',
  voicemail: 'bg-purple-500/15 text-purple-300 border-purple-500/30',
  busy: 'bg-orange-500/15 text-orange-300 border-orange-500/30',
  no_answer: 'bg-slate-500/15 text-slate-300 border-slate-500/30',
  other: 'bg-slate-500/15 text-slate-300 border-slate-500/30',
};

const OUTCOME_OPTIONS = [
  { id: 'all', label: 'All Outcomes' },
  { id: 'qualified', label: 'Qualified' },
  { id: 'call_later', label: 'Call Later' },
  { id: 'not_interested', label: 'Not Interested' },
  { id: 'answered', label: 'Answered' },
  { id: 'voicemail', label: 'Voicemail' },
  { id: 'no_answer', label: 'No Answer' },
  { id: 'busy', label: 'Busy' },
];

const DURATION_OPTIONS = [
  { id: 'all', label: 'Any Duration' },
  { id: '0', label: '0s (Missed)' },
  { id: '1-10', label: '1–10s' },
  { id: '10-20', label: '10–20s' },
  { id: '20-60', label: '20–60s' },
  { id: '60+', label: '60s+' },
  { id: 'custom', label: 'Custom Range' },
];

const DATE_OPTIONS = [
  { id: 'all', label: 'All Time' },
  { id: 'today', label: 'Today' },
  { id: '7d', label: 'Last 7 Days' },
  { id: '30d', label: 'Last 30 Days' },
  { id: 'custom', label: 'Custom Dates' },
];

export default function CallDirectory() {
  const [searchInput, setSearchInput] = useState('');
  const [search, setSearch] = useState('');
  const [agentId, setAgentId] = useState('ALL');
  const [outcome, setOutcome] = useState('all');
  const [durationPreset, setDurationPreset] = useState('all');
  const [minDuration, setMinDuration] = useState('');
  const [maxDuration, setMaxDuration] = useState('');
  const [datePreset, setDatePreset] = useState('all');
  const [startDate, setStartDate] = useState('');
  const [endDate, setEndDate] = useState('');
  const [hasRecording, setHasRecording] = useState(false);
  const [multiAttemptOnly, setMultiAttemptOnly] = useState(false);
  const [sortBy, setSortBy] = useState('newest');
  const [showFilters, setShowFilters] = useState(false);

  const [page, setPage] = useState(1);
  const [gotoPage, setGotoPage] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [data, setData] = useState({ rows: [], totalRawCalls: 0, page: 1, pageSize: 50, totalPages: 1 });

  const [expandedKeys, setExpandedKeys] = useState(() => new Set());
  const [copiedId, setCopiedId] = useState(null);
  const [playingUrl, setPlayingUrl] = useState(null);
  const audioRef = useRef(null);
  const reqIdRef = useRef(0);

  // Debounce search input
  useEffect(() => {
    const t = setTimeout(() => {
      setSearch(searchInput);
      setPage(1);
    }, 300);
    return () => clearTimeout(t);
  }, [searchInput]);

  useEffect(() => {
    return () => {
      if (audioRef.current) {
        audioRef.current.pause();
        audioRef.current = null;
      }
    };
  }, []);

  const loadDirectory = async () => {
    const reqId = ++reqIdRef.current;
    setLoading(true);
    setError(null);
    try {
      const res = await fetchCallDirectory({
        search,
        agentId,
        outcome,
        durationPreset,
        minDuration,
        maxDuration,
        datePreset,
        startDate,
        endDate,
        hasRecording,
        multiAttemptOnly,
        sortBy,
        page,
        pageSize: 50,
      });
      if (reqId === reqIdRef.current) {
        setData(res);
      }
    } catch (err) {
      console.error('Failed to load Call Directory:', err);
      if (reqId === reqIdRef.current) {
        setError('Could not load calls from Supabase.');
      }
    } finally {
      if (reqId === reqIdRef.current) setLoading(false);
    }
  };

  useEffect(() => {
    loadDirectory();
  }, [
    search,
    agentId,
    outcome,
    durationPreset,
    minDuration,
    maxDuration,
    datePreset,
    startDate,
    endDate,
    hasRecording,
    multiAttemptOnly,
    sortBy,
    page,
  ]);

  const handleTogglePlay = (url) => {
    if (!url) return;
    if (playingUrl === url && audioRef.current) {
      audioRef.current.pause();
      setPlayingUrl(null);
      return;
    }
    if (audioRef.current) {
      audioRef.current.pause();
    }
    const audio = new Audio(url);
    audioRef.current = audio;
    setPlayingUrl(url);
    audio.onended = () => setPlayingUrl(null);
    audio.onerror = () => setPlayingUrl(null);
    audio.play().catch(() => setPlayingUrl(null));
  };

  const toggleExpand = (key) => {
    setExpandedKeys((prev) => {
      const next = new Set(prev);
      if (next.has(key)) next.delete(key);
      else next.add(key);
      return next;
    });
  };

  const handleCopyId = (id, e) => {
    e.stopPropagation();
    navigator.clipboard.writeText(id);
    setCopiedId(id);
    setTimeout(() => setCopiedId(null), 1500);
  };

  const handleResetFilters = () => {
    setSearchInput('');
    setSearch('');
    setAgentId('ALL');
    setOutcome('all');
    setDurationPreset('all');
    setMinDuration('');
    setMaxDuration('');
    setDatePreset('all');
    setStartDate('');
    setEndDate('');
    setHasRecording(false);
    setMultiAttemptOnly(false);
    setSortBy('newest');
    setPage(1);
  };

  const handleExportCsv = () => {
    if (!data.rows.length) return;
    const headers = ['Lead Name', 'Phone', 'Latest Call ID', 'Attempts', 'Latest Outcome', 'Agent', 'Latest Duration (s)', 'Date', 'Recording URL'];
    const lines = data.rows.map((r) => [
      `"${(r.leadName || '').replace(/"/g, '""')}"`,
      `"${r.phone || ''}"`,
      `"${r.latestCallId || ''}"`,
      r.attemptCount,
      `"${r.latestOutcome?.label || ''}"`,
      `"${r.agentName || ''}"`,
      r.durationSeconds,
      `"${formatDubaiDateTime(r.latestDate)}"`,
      `"${r.playableRecordingUrl || ''}"`,
    ].join(','));
    const csv = [headers.join(','), ...lines].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `voice_calls_page_${page}.csv`;
    link.click();
    URL.revokeObjectURL(link.href);
  };

  const activeFilterCount = [
    agentId !== 'ALL',
    outcome !== 'all',
    durationPreset !== 'all',
    datePreset !== 'all',
    hasRecording,
    multiAttemptOnly,
  ].filter(Boolean).length;

  return (
    <div className="mb-6 shrink-0">
      {/* ─── Search & Filter Bar (Owners Data Style) ─────────────────── */}
      <div className="relative z-30 bg-[#0c1829]/55 backdrop-blur-xl border border-white/15 rounded-2xl p-3 sm:p-4 mb-4">
        <div className="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
          <div className="relative flex-1">
            <Search className="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={searchInput}
              onChange={(e) => setSearchInput(e.target.value)}
              placeholder="Search by lead name, phone number, or Call ID..."
              className="w-full bg-[#06111e]/55 hover:bg-[#06111e]/75 focus:bg-[#06111e]/85 border border-white/15 focus:border-[#b7a990] rounded-2xl pl-11 pr-9 py-3 text-xs sm:text-sm font-medium text-white placeholder-slate-400 focus:outline-none transition-all"
            />
            {searchInput && (
              <button
                type="button"
                onClick={() => setSearchInput('')}
                className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white"
              >
                <X className="w-4 h-4" />
              </button>
            )}
          </div>

          <button
            type="button"
            onClick={handleExportCsv}
            disabled={!data.rows.length}
            className="ds-btn-secondary shrink-0 disabled:opacity-40"
          >
            <Download className="w-4 h-4 text-slate-300" />
            <span>Export CSV</span>
          </button>
        </div>

        {/* Quick Filter Row */}
        <div className="flex flex-wrap items-center justify-between gap-3 mt-3 pt-3 border-t border-white/10">
          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={() => { setHasRecording((v) => !v); setPage(1); }}
              className={`px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer ${
                hasRecording
                  ? 'bg-emerald-600/20 text-emerald-300 border-emerald-500/40'
                  : 'bg-[#06111e]/60 text-slate-300 border-white/15 hover:text-white'
              }`}
            >
              Has Recording
            </button>

            <button
              type="button"
              onClick={() => { setMultiAttemptOnly((v) => !v); setPage(1); }}
              className={`px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer ${
                multiAttemptOnly
                  ? 'bg-emerald-600/20 text-emerald-300 border-emerald-500/40'
                  : 'bg-[#06111e]/60 text-slate-300 border-white/15 hover:text-white'
              }`}
            >
              Multi-Attempt (2+)
            </button>

            <button
              type="button"
              onClick={() => setShowFilters((v) => !v)}
              className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer ${
                showFilters || activeFilterCount > 0
                  ? 'bg-blue-600/20 text-blue-300 border-blue-500/40'
                  : 'bg-[#06111e]/60 text-slate-300 border-white/15 hover:text-white'
              }`}
            >
              <SlidersHorizontal className="w-3.5 h-3.5" />
              <span>Filters{activeFilterCount > 0 ? ` (${activeFilterCount})` : ''}</span>
            </button>

            {activeFilterCount > 0 && (
              <button
                type="button"
                onClick={handleResetFilters}
                className="px-2.5 py-1.5 rounded-xl text-xs font-semibold text-slate-400 hover:text-white cursor-pointer"
              >
                Reset
              </button>
            )}
          </div>

          <div className="flex items-center gap-2">
            <span className="text-xs text-slate-400">Sort</span>
            <SmoothSelect
              value={sortBy}
              onChange={(val) => { setSortBy(val); setPage(1); }}
              menuAlign="right"
              className="min-w-[160px]"
              options={[
                { value: 'newest', label: 'Newest First' },
                { value: 'oldest', label: 'Oldest First' },
                { value: 'longest', label: 'Longest Duration' },
                { value: 'shortest', label: 'Shortest Duration' },
                { value: 'most_attempts', label: 'Most Attempts' },
              ]}
            />
          </div>
        </div>

        {/* Expandable Detailed Filters Panel */}
        {showFilters && (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-3 pt-3 border-t border-white/10">
            <div>
              <label className="block text-[11px] font-semibold text-slate-400 uppercase mb-1">Agent</label>
              <SmoothSelect
                value={agentId}
                onChange={(val) => { setAgentId(val); setPage(1); }}
                options={[
                  { value: 'ALL', label: 'All Agents' },
                  ...AGENT_IDS.map((id) => ({ value: id, label: AGENTS_CONFIG[id].name })),
                ]}
              />
            </div>

            <div>
              <label className="block text-[11px] font-semibold text-slate-400 uppercase mb-1">Outcome</label>
              <SmoothSelect
                value={outcome}
                onChange={(val) => { setOutcome(val); setPage(1); }}
                options={OUTCOME_OPTIONS.map((o) => ({ value: o.id, label: o.label }))}
              />
            </div>

            <div>
              <label className="block text-[11px] font-semibold text-slate-400 uppercase mb-1">Duration</label>
              <SmoothSelect
                value={durationPreset}
                onChange={(val) => { setDurationPreset(val); setPage(1); }}
                options={DURATION_OPTIONS.map((d) => ({ value: d.id, label: d.label }))}
              />
              {durationPreset === 'custom' && (
                <div className="flex items-center gap-2 mt-2">
                  <input
                    type="text"
                    inputMode="numeric"
                    placeholder="Min s"
                    value={minDuration}
                    onChange={(e) => { setMinDuration(e.target.value.replace(/\D/g, '')); setPage(1); }}
                    className="w-1/2 bg-[#06111e] border border-[#1b2b3d] rounded-lg px-2.5 py-1.5 text-xs text-white outline-none"
                  />
                  <input
                    type="text"
                    inputMode="numeric"
                    placeholder="Max s"
                    value={maxDuration}
                    onChange={(e) => { setMaxDuration(e.target.value.replace(/\D/g, '')); setPage(1); }}
                    className="w-1/2 bg-[#06111e] border border-[#1b2b3d] rounded-lg px-2.5 py-1.5 text-xs text-white outline-none"
                  />
                </div>
              )}
            </div>

            <div>
              <label className="block text-[11px] font-semibold text-slate-400 uppercase mb-1">Date</label>
              <SmoothSelect
                value={datePreset}
                onChange={(val) => { setDatePreset(val); setPage(1); }}
                options={DATE_OPTIONS.map((d) => ({ value: d.id, label: d.label }))}
              />
              {datePreset === 'custom' && (
                <div className="flex items-center gap-2 mt-2">
                  <input
                    type="date"
                    value={startDate}
                    onChange={(e) => { setStartDate(e.target.value); setPage(1); }}
                    className="w-1/2 bg-[#06111e] border border-[#1b2b3d] rounded-lg px-2 py-1.5 text-xs text-white outline-none"
                  />
                  <input
                    type="date"
                    value={endDate}
                    onChange={(e) => { setEndDate(e.target.value); setPage(1); }}
                    className="w-1/2 bg-[#06111e] border border-[#1b2b3d] rounded-lg px-2 py-1.5 text-xs text-white outline-none"
                  />
                </div>
              )}
            </div>
          </div>
        )}
      </div>

      {/* ─── Calls Table (Owners Data Layout) ────────────────────────── */}
      <div className="bg-[#0c1829]/55 backdrop-blur-xl border border-white/15 rounded-2xl overflow-hidden">
        {error && (
          <div className="p-4 bg-rose-500/10 border-b border-rose-500/30 flex items-center justify-between text-sm text-rose-200">
            <span>{error}</span>
            <button type="button" onClick={loadDirectory} className="px-3 py-1 rounded-lg bg-rose-500/20 text-white text-xs font-semibold">
              Retry
            </button>
          </div>
        )}

        <div className="overflow-x-auto min-h-[420px] max-h-[500px] overflow-y-auto custom-scrollbar">
          <table className="w-full text-left border-collapse">
            <thead className="bg-[#071322] text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-[#1b2b3d] sticky top-0 z-10">
              <tr>
                <th className="py-2.5 px-3">Lead &amp; Call ID</th>
                <th className="py-2.5 px-3">Phone</th>
                <th className="py-2.5 px-3">Date &amp; Time</th>
                <th className="py-2.5 px-3 text-center">Attempts</th>
                <th className="py-2.5 px-3">Latest Outcome</th>
                <th className="py-2.5 px-3">Agent</th>
                <th className="py-2.5 px-3 text-center">Duration</th>
                <th className="py-2.5 px-3 text-center">Recording</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[#1b2b3d]/70 text-xs">
              {loading && data.rows.length === 0 ? (
                <tr>
                  <td colSpan="8" className="py-12 text-center text-slate-400">
                    <Loader2 className="w-5 h-5 animate-spin mx-auto mb-2 text-blue-400" />
                    Loading call records...
                  </td>
                </tr>
              ) : data.rows.length === 0 ? (
                <tr>
                  <td colSpan="8" className="py-12 text-center text-slate-400">
                    No calls match the selected filters.
                  </td>
                </tr>
              ) : (
                data.rows.map((row) => {
                  const isExpanded = expandedKeys.has(row.key);
                  const isPlayingRow = Boolean(row.playableRecordingUrl && playingUrl === row.playableRecordingUrl);
                  const latestBadge = OUTCOME_BADGE[row.latestOutcome?.category] || OUTCOME_BADGE.other;

                  return (
                    <React.Fragment key={row.key}>
                      <tr
                        onClick={() => toggleExpand(row.key)}
                        className="hover:bg-[#102035]/70 transition-colors cursor-pointer"
                      >
                        {/* Lead & Call ID */}
                        <td className="py-2.5 px-3">
                          <div className="flex items-center gap-2">
                            {row.attemptCount > 1 ? (
                              isExpanded ? <ChevronDown className="w-3.5 h-3.5 text-slate-400 shrink-0" /> : <ChevronRight className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                            ) : (
                              <span className="w-3.5 shrink-0" />
                            )}
                            <div className="min-w-0">
                              <div className="font-bold text-white truncate max-w-[170px]">{row.leadName}</div>
                              <div className="flex items-center gap-1 text-[11px] text-slate-400 font-sans tabular-nums mt-0.5">
                                <span title={row.latestCallId}>{row.latestCallId.slice(0, 8)}…</span>
                                <button
                                  type="button"
                                  onClick={(e) => handleCopyId(row.latestCallId, e)}
                                  className="text-slate-500 hover:text-white"
                                  title="Copy Call ID"
                                >
                                  {copiedId === row.latestCallId ? <Check className="w-3 h-3 text-emerald-400" /> : <Copy className="w-3 h-3" />}
                                </button>
                              </div>
                            </div>
                          </div>
                        </td>

                        {/* Phone */}
                        <td className="py-2.5 px-3 font-sans tabular-nums text-slate-200 whitespace-nowrap">
                          {row.phone}
                        </td>

                        {/* Date & Time */}
                        <td className="py-2.5 px-3 font-sans tabular-nums text-slate-300 whitespace-nowrap">
                          {formatDubaiDateTime(row.latestDate)}
                        </td>

                        {/* No. of Attempts */}
                        <td className="py-2.5 px-3 text-center whitespace-nowrap">
                          <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#06111e] text-slate-200 border border-[#1b2b3d] tabular-nums">
                            {row.attemptCount}
                          </span>
                        </td>

                        {/* Latest Outcome */}
                        <td className="py-2.5 px-3 whitespace-nowrap">
                          <span className={`px-2 py-0.5 rounded-full text-[11px] font-bold border ${latestBadge}`}>
                            {row.latestOutcome?.label}
                          </span>
                        </td>

                        {/* Agent */}
                        <td className="py-2.5 px-3 font-semibold text-blue-300 whitespace-nowrap">
                          {row.agentName}
                        </td>

                        {/* Duration (latest call only) */}
                        <td className="py-2.5 px-3 text-center font-sans tabular-nums text-slate-200 whitespace-nowrap">
                          {formatDuration(row.durationSeconds)}
                        </td>

                        {/* Recording */}
                        <td className="py-2.5 px-3 text-center whitespace-nowrap">
                          {row.playableRecordingUrl ? (
                            <button
                              type="button"
                              onClick={(e) => {
                                e.stopPropagation();
                                handleTogglePlay(row.playableRecordingUrl);
                              }}
                              title={isPlayingRow ? 'Pause recording' : 'Play recording'}
                              className={`w-8 h-8 rounded-lg inline-flex items-center justify-center transition-colors cursor-pointer ${
                                isPlayingRow
                                  ? 'bg-emerald-600 text-white'
                                  : 'bg-[#0c1a2e] hover:bg-[#132642] text-slate-200 border border-[#1b2b3d]'
                              }`}
                            >
                              {isPlayingRow ? <Pause className="w-3.5 h-3.5" /> : <Play className="w-3.5 h-3.5 ml-0.5" />}
                            </button>
                          ) : (
                            <span className="text-slate-500">—</span>
                          )}
                        </td>
                      </tr>

                      {/* Expanded Attempt History Drawer */}
                      {isExpanded && row.attemptCount > 1 && (
                        <tr className="bg-[#06111e]/80">
                          <td colSpan="8" className="px-6 py-3">
                            <div className="space-y-2">
                              {row.attempts.map((att) => {
                                const attBadge = OUTCOME_BADGE[att.outcome?.category] || OUTCOME_BADGE.other;
                                const isPlayingAtt = Boolean(att.isPlayable && playingUrl === att.recordingUrl);
                                return (
                                  <div
                                    key={att.id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-3.5 py-2 rounded-xl bg-[#0c1829] border border-[#1b2b3d] text-xs"
                                  >
                                    <div className="flex items-center gap-3 flex-wrap">
                                      <span className="font-bold text-white">Attempt #{att.attemptNumber}</span>
                                      <span className="text-slate-400 font-sans tabular-nums">{att.id.slice(0, 8)}…</span>
                                      <span className="text-slate-300">{formatDubaiDateTime(att.createdAt)}</span>
                                      <span className={`px-2 py-0.5 rounded-full font-semibold border ${attBadge}`}>
                                        {att.outcome?.label}
                                      </span>
                                      <span className="text-blue-300 font-medium">{att.agentName}</span>
                                      <span className="text-slate-300 font-sans tabular-nums">{formatDuration(att.durationSeconds)}</span>
                                    </div>
                                    {att.isPlayable ? (
                                      <button
                                        type="button"
                                        onClick={() => handleTogglePlay(att.recordingUrl)}
                                        className={`px-2.5 py-1 rounded-lg inline-flex items-center gap-1 font-semibold cursor-pointer ${
                                          isPlayingAtt
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-[#06111e] text-slate-200 border border-[#1b2b3d] hover:text-white'
                                        }`}
                                      >
                                        {isPlayingAtt ? <Pause className="w-3 h-3" /> : <Play className="w-3 h-3" />}
                                        <span>{isPlayingAtt ? 'Pause' : 'Play'}</span>
                                      </button>
                                    ) : (
                                      <span className="text-slate-500">No audio</span>
                                    )}
                                  </div>
                                );
                              })}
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

        {/* Pagination Footer (Owners Data Style) */}
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 border-t border-[#1b2b3d] bg-[#071322]/70 text-xs text-slate-400">
          <span>
            Showing <strong className="text-white font-sans tabular-nums">{data.rows.length}</strong> leads from{' '}
            <strong className="text-white font-sans tabular-nums">{data.totalRawCalls.toLocaleString()}</strong> matching calls (Page {page.toLocaleString()} of {data.totalPages.toLocaleString()})
          </span>

          <div className="flex flex-wrap items-center gap-1.5">
            <button
              type="button"
              onClick={() => setPage((p) => Math.max(1, p - 1))}
              disabled={page <= 1}
              className="px-3 py-1.5 rounded-lg bg-[#06111e] border border-[#1b2b3d] text-white font-semibold disabled:opacity-30 cursor-pointer"
            >
              Previous
            </button>

            {(() => {
              const total = data.totalPages || 1;
              const pages = [];
              const start = Math.max(1, Math.min(page - 2, total - 4));
              const end = Math.min(total, start + 4);
              for (let i = start; i <= end; i++) pages.push(i);
              return (
                <>
                  {start > 1 && (
                    <>
                      <button
                        type="button"
                        onClick={() => setPage(1)}
                        className="min-w-[30px] h-8 px-2 rounded-lg bg-[#06111e] border border-[#1b2b3d] text-slate-300 hover:text-white font-semibold cursor-pointer"
                      >
                        1
                      </button>
                      {start > 2 && <span className="px-1 text-slate-500">...</span>}
                    </>
                  )}
                  {pages.map((p) => (
                    <button
                      key={p}
                      type="button"
                      onClick={() => setPage(p)}
                      className={`min-w-[30px] h-8 px-2 rounded-lg font-semibold tabular-nums cursor-pointer ${
                        p === page
                          ? 'bg-blue-600 text-white border border-blue-500'
                          : 'bg-[#06111e] border border-[#1b2b3d] text-slate-300 hover:text-white'
                      }`}
                    >
                      {p.toLocaleString()}
                    </button>
                  ))}
                  {end < total && (
                    <>
                      {end < total - 1 && <span className="px-1 text-slate-500">...</span>}
                      <button
                        type="button"
                        onClick={() => setPage(total)}
                        className="min-w-[30px] h-8 px-2 rounded-lg bg-[#06111e] border border-[#1b2b3d] text-slate-300 hover:text-white font-semibold tabular-nums cursor-pointer"
                      >
                        {total.toLocaleString()}
                      </button>
                    </>
                  )}
                </>
              );
            })()}

            <button
              type="button"
              onClick={() => setPage((p) => Math.min(data.totalPages, p + 1))}
              disabled={page >= data.totalPages}
              className="px-3 py-1.5 rounded-lg bg-[#06111e] border border-[#1b2b3d] text-white font-semibold disabled:opacity-30 cursor-pointer"
            >
              Next
            </button>

            <span className="h-5 w-[1px] bg-[#1b2b3d] mx-1 hidden sm:inline-block" />

            <form
              onSubmit={(e) => {
                e.preventDefault();
                const n = parseInt(gotoPage, 10);
                if (n >= 1 && n <= data.totalPages) {
                  setPage(n);
                  setGotoPage('');
                }
              }}
              className="flex items-center gap-1.5"
            >
              <span className="text-slate-400">Go to:</span>
              <input
                type="text"
                inputMode="numeric"
                value={gotoPage}
                onChange={(e) => setGotoPage(e.target.value.replace(/\D/g, ''))}
                placeholder="Page #"
                className="w-16 px-2 py-1.5 rounded-lg bg-[#06111e] border border-[#1b2b3d] text-white text-xs outline-none text-center"
              />
              <button
                type="submit"
                className="px-2.5 py-1.5 rounded-lg bg-blue-600/20 text-blue-300 border border-blue-500/30 font-semibold cursor-pointer"
              >
                Go
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  );
}
