import React, { useState, useEffect, useRef, useMemo } from 'react';
import {
  ArrowLeft, Copy, ExternalLink, Search, Play, Pause,
  Volume2, VolumeX, X, RefreshCw, RotateCcw, RotateCw
} from 'lucide-react';
import {
  fetchVoiceAgent360, formatDuration,
  isQualifiedLead, isCallAnswered
} from '../utils/voiceAgentService';

function formatCallDateTime(iso) {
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

const STATUS_FILTERS = [
  { id: 'ALL', label: 'All' },
  { id: 'QUALIFIED', label: 'Qualified' },
  { id: 'ANSWERED', label: 'Answered' },
  { id: 'VOICEMAIL', label: 'Voicemail' },
  { id: 'BUSY', label: 'Busy' },
];

export default function VoiceAgent360({
  agent,
  filterParams,
  onBack
}) {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [data, setData] = useState(null);
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('ALL');
  const [copiedId, setCopiedId] = useState(null);
  const [activeCallModal, setActiveCallModal] = useState(null);

  const [isPlayingAudio, setIsPlayingAudio] = useState(false);
  const [audioCurrentTime, setAudioCurrentTime] = useState(0);
  const [audioDuration, setAudioDuration] = useState(0);
  const [audioPlaybackRate, setAudioPlaybackRate] = useState(1.0);
  const [audioIsMuted, setAudioIsMuted] = useState(false);
  const audioRef = useRef(null);
  const reqIdRef = useRef(0);

  useEffect(() => {
    setIsPlayingAudio(false);
    setAudioCurrentTime(0);
    setAudioDuration(Number(activeCallModal?.duration_seconds) || 0);
    setAudioPlaybackRate(1.0);
    setAudioIsMuted(false);
    if (audioRef.current) {
      audioRef.current.pause();
      audioRef.current.currentTime = 0;
      audioRef.current.playbackRate = 1.0;
      audioRef.current.muted = false;
    }
  }, [activeCallModal?.id]);

  const waveformBars = useMemo(() => {
    if (!activeCallModal) return [];
    const seed = activeCallModal.id
      ? activeCallModal.id.split('').reduce((a, b) => a + b.charCodeAt(0), 0)
      : 42;
    const bars = [];
    for (let i = 0; i < 48; i++) {
      const raw = Math.sin(i * 0.38 + seed) * 0.35 + Math.cos(i * 0.85 + seed * 0.5) * 0.28 + 0.5;
      bars.push(Math.max(18, Math.min(95, Math.round(raw * 90))));
    }
    return bars;
  }, [activeCallModal?.id]);

  const handleTogglePlay = () => {
    if (!audioRef.current) return;
    if (isPlayingAudio) {
      audioRef.current.pause();
      setIsPlayingAudio(false);
    } else {
      audioRef.current.play().then(() => setIsPlayingAudio(true)).catch(() => {});
    }
  };

  const handleSeek = (newSec) => {
    if (!audioRef.current) return;
    const dur = audioDuration || Number(activeCallModal?.duration_seconds) || 1;
    const clamped = Math.max(0, Math.min(dur, newSec));
    audioRef.current.currentTime = clamped;
    setAudioCurrentTime(clamped);
    if (!isPlayingAudio) {
      audioRef.current.play().then(() => setIsPlayingAudio(true)).catch(() => {});
    }
  };

  const handleWaveformClick = (e) => {
    const rect = e.currentTarget.getBoundingClientRect();
    const clickX = e.clientX - rect.left;
    const pct = Math.max(0, Math.min(1, clickX / rect.width));
    const dur = audioDuration || Number(activeCallModal?.duration_seconds) || 1;
    handleSeek(pct * dur);
  };

  const handleCycleSpeed = () => {
    const speeds = [1.0, 1.25, 1.5, 2.0];
    const nextSpeed = speeds[(speeds.indexOf(audioPlaybackRate) + 1) % speeds.length];
    setAudioPlaybackRate(nextSpeed);
    if (audioRef.current) audioRef.current.playbackRate = nextSpeed;
  };

  const handleToggleMute = () => {
    if (!audioRef.current) return;
    const nextMuted = !audioIsMuted;
    setAudioIsMuted(nextMuted);
    audioRef.current.muted = nextMuted;
  };

  const formatAudioTime = (seconds) => {
    const s = Math.floor(seconds || 0);
    const m = Math.floor(s / 60);
    const rem = s % 60;
    return `${m}:${rem.toString().padStart(2, '0')}`;
  };

  const filterKey = `${filterParams?.timeFilter}_${filterParams?.selectedDate}_${filterParams?.selectedYear}_${filterParams?.selectedMonth}_${filterParams?.selectedWeek}_${filterParams?.customStartDate}_${filterParams?.customEndDate}`;

  const load360 = async () => {
    const reqId = ++reqIdRef.current;
    setLoading(true);
    setError(null);
    try {
      const res = await fetchVoiceAgent360(
        agent.id,
        filterParams,
        page,
        25,
        search,
        statusFilter
      );
      if (reqId === reqIdRef.current) {
        setData(res);
      }
    } catch (err) {
      console.error('Failed to load Agent 360 data:', err);
      if (reqId === reqIdRef.current) {
        setError('Could not load call data. Please retry.');
      }
    } finally {
      if (reqId === reqIdRef.current) setLoading(false);
    }
  };

  useEffect(() => {
    load360();
  }, [agent.id, filterKey, page, search, statusFilter]);

  const copyToClipboard = (text, id) => {
    if (!text) return;
    navigator.clipboard.writeText(text);
    setCopiedId(id);
    setTimeout(() => setCopiedId(null), 1500);
  };

  const metrics = data?.metrics || {};
  const currentCalls = data?.calls || [];
  const totalCallsCount = Number(metrics.total_calls ?? data?.totalCalls ?? 0);
  const answeredCalls = Number(metrics.answered_calls ?? 0);
  const allTimeTotal = Number(data?.agent?.allTimeTotal || totalCallsCount);
  const allTimeCost = Number(data?.agent?.allTimeCost || 0);

  const answerRate = metrics.answer_rate !== undefined ? `${metrics.answer_rate}%` : '0.0%';
  const qualifiedLeads = Number(metrics.qualified_leads || 0).toLocaleString();
  const qualRate = metrics.qualification_rate !== undefined ? `${metrics.qualification_rate}%` : '0.0%';
  const periodCost = `$${Number(metrics.total_cost || 0).toFixed(2)}`;
  const avgDuration = metrics.avg_duration_seconds !== undefined ? formatDuration(metrics.avg_duration_seconds) : '0s';

  const parseTranscript = (raw, totalDurSec = 0) => {
    if (!raw) return [];
    const lines = (typeof raw !== 'string' ? [String(raw)] : raw.split('\n'))
      .map((line) => line.trim())
      .filter(Boolean);

    const totalChars = lines.reduce((acc, l) => acc + l.length, 0) || 1;
    let accumulatedChars = 0;

    return lines.map((line, idx) => {
      const isAI = line.startsWith('AI:') || line.startsWith('Assistant:');
      const isUser = line.startsWith('User:') || line.startsWith('Human:') || line.startsWith('Customer:');
      const text = line.replace(/^(AI|Assistant|User|Human|Customer):\s*/i, '');
      const startSec = Math.round((accumulatedChars / totalChars) * (totalDurSec || 30));
      accumulatedChars += line.length;
      return {
        id: idx,
        isAI,
        isUser,
        speaker: isAI ? (agent?.name || 'Agent') : (isUser ? (activeCallModal?.customer_name || 'Contact') : 'Call'),
        text,
        startSec,
      };
    });
  };

  return (
    <div className="w-full flex flex-col h-full overflow-y-auto custom-scrollbar pr-1 -mr-1 text-slate-100 animate-fade-in select-text">
      {/* ─── Top Navigation Bar ──────────────────────────────────────── */}
      <div className="flex items-center justify-between gap-4 mb-6 shrink-0">
        <div className="flex items-center gap-3">
          <button
            type="button"
            onClick={onBack}
            className="ds-btn-secondary"
          >
            <ArrowLeft className="w-4 h-4 text-blue-400" />
            <span>Back to Voice Center</span>
          </button>
          <span className="text-sm font-semibold text-slate-400">
            Voice Agent 360 / <strong className="text-white">{agent.name}</strong>
          </span>
        </div>

        <button
          type="button"
          onClick={load360}
          disabled={loading}
          className="ds-btn-secondary"
        >
          <RefreshCw className={`w-4 h-4 text-blue-400 ${loading ? 'animate-spin' : ''}`} />
          <span>Refresh</span>
        </button>
      </div>

      {/* ─── Agent Summary Header ────────────────────────────────────── */}
      <div className="ds-card p-6 mb-6 flex flex-col md:flex-row md:items-center justify-between gap-5 shrink-0">
        <div>
          <h1 className="text-2xl font-bold text-white tracking-tight">{agent.name}</h1>
          <p className="text-sm font-medium text-slate-400 mt-1">
            Period: <span className="text-white font-semibold">{data?.label || 'Selected Period'}</span>
          </p>
        </div>

        <div className="flex items-center gap-6 bg-[#06111e] border border-[#1b2b3d] rounded-xl px-5 py-3.5 shrink-0">
          <div>
            <div className="text-xs font-medium text-slate-400">All-Time Calls</div>
            <div className="text-xl font-bold text-white font-sans tabular-nums mt-0.5">
              {allTimeTotal.toLocaleString()}
            </div>
          </div>
          <div className="h-9 w-[1px] bg-[#1b2b3d]" />
          <div>
            <div className="text-xs font-medium text-slate-400">All-Time Spend</div>
            <div className="text-xl font-bold text-white font-sans tabular-nums mt-0.5">
              ${allTimeCost.toFixed(2)}
            </div>
          </div>
        </div>
      </div>

      {/* ─── 4 Large Hero KPI Cards ──────────────────────────────────── */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6 shrink-0">
        <div className="ds-card p-6 flex flex-col justify-between">
          <div className="text-sm font-semibold text-slate-400">Calls Made</div>
          <div className="text-4xl font-bold text-white font-sans tabular-nums mt-3">
            {totalCallsCount.toLocaleString()}
          </div>
          <div className="text-xs font-medium text-slate-400 mt-2">Avg {avgDuration}</div>
        </div>

        <div className="ds-card p-6 flex flex-col justify-between">
          <div className="text-sm font-semibold text-slate-400">Connected</div>
          <div className="text-4xl font-bold text-emerald-400 font-sans tabular-nums mt-3">
            {answeredCalls.toLocaleString()}
          </div>
          <div className="text-xs font-medium text-slate-400 mt-2">{answerRate} answer rate</div>
        </div>

        <div className="ds-card p-6 flex flex-col justify-between">
          <div className="text-sm font-semibold text-slate-400">Qualified Leads</div>
          <div className="text-4xl font-bold text-white font-sans tabular-nums mt-3">
            {qualifiedLeads}
          </div>
          <div className="text-xs font-medium text-slate-400 mt-2">{qualRate} conversion</div>
        </div>

        <div className="ds-card p-6 flex flex-col justify-between">
          <div className="text-sm font-semibold text-slate-400">Credit Used</div>
          <div className="text-4xl font-bold text-white font-sans tabular-nums mt-3">
            {periodCost}
          </div>
          <div className="text-xs font-medium text-slate-400 mt-2">Selected period</div>
        </div>
      </div>

      {/* ─── Call Logs Table ─────────────────────────────────────────── */}
      <div className="ds-card p-6 flex flex-col shrink-0 min-h-[420px] mb-6">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 mb-4 border-b border-[#1b2b3d]">
          <div className="flex items-center gap-3">
            <h2 className="text-lg font-bold text-white">Call Logs</h2>
            <span className="text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#06111e] text-slate-300 border border-[#1b2b3d] tabular-nums">
              {totalCallsCount.toLocaleString()}
            </span>
          </div>

          <div className="relative">
            <Search className="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
            <input
              type="text"
              placeholder="Search phone or name..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
              className="pl-9 pr-3 py-2 bg-[#06111e] border border-[#1b2b3d] rounded-xl text-sm text-white placeholder-slate-500 outline-none focus:border-[#385175] w-60 sm:w-72"
            />
          </div>
        </div>

        {/* Clean Filter Pills */}
        <div className="flex flex-wrap items-center gap-2 mb-4">
          {STATUS_FILTERS.map((f) => (
            <button
              key={f.id}
              type="button"
              onClick={() => {
                setStatusFilter(f.id);
                setPage(1);
              }}
              className={`px-3.5 py-1.5 rounded-lg text-sm font-semibold transition-colors cursor-pointer ${
                statusFilter === f.id
                  ? 'bg-[#10b981] text-slate-950 font-bold'
                  : 'bg-[#06111e] text-slate-300 hover:text-white border border-[#1b2b3d]'
              }`}
            >
              {f.label}
            </button>
          ))}
        </div>

        {error && (
          <div className="mb-4 px-4 py-3 rounded-xl bg-rose-500/10 border border-rose-500/30 flex items-center justify-between text-sm text-rose-200">
            <span>{error}</span>
            <button
              type="button"
              onClick={load360}
              className="px-3 py-1 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 text-white font-semibold text-xs"
            >
              Retry
            </button>
          </div>
        )}

        {/* Table */}
        <div className="flex-1 overflow-x-auto overflow-y-auto max-h-[500px] custom-scrollbar border border-[#1b2b3d] rounded-xl bg-[#06111e]">
          <table className="w-full text-left text-sm text-slate-300 border-collapse">
            <thead className="bg-[#071322] text-slate-400 uppercase font-sans tabular-nums text-xs sticky top-0 z-10 border-b border-[#1b2b3d]">
              <tr>
                <th className="py-3 px-4">Date &amp; Time</th>
                <th className="py-3 px-4">Customer</th>
                <th className="py-3 px-4">Phone</th>
                <th className="py-3 px-4 text-center">Duration</th>
                <th className="py-3 px-4">Outcome</th>
                <th className="py-3 px-4 text-right">Cost</th>
                <th className="py-3 px-4 text-center">Details</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[#1b2b3d]/60">
              {loading && !data ? (
                <tr>
                  <td colSpan="7" className="py-12 text-center text-slate-400 text-sm">
                    Loading call logs...
                  </td>
                </tr>
              ) : currentCalls.length === 0 ? (
                <tr>
                  <td colSpan="7" className="py-12 text-center text-slate-400 text-sm">
                    No calls found for this period.
                  </td>
                </tr>
              ) : (
                currentCalls.map((c) => {
                  const isQual = isQualifiedLead(c);
                  const isAns = isCallAnswered(c);

                  return (
                    <tr
                      key={c.id}
                      className="hover:bg-[#102035] transition-colors cursor-pointer group"
                      onClick={() => setActiveCallModal(c)}
                    >
                      <td className="py-3 px-4 font-sans tabular-nums text-slate-300 whitespace-nowrap">
                        {formatCallDateTime(c.created_at)}
                      </td>

                      <td className="py-3 px-4 font-bold text-white whitespace-nowrap">
                        {c.customer_name || c.customer_phone || 'Unknown Contact'}
                      </td>

                      <td className="py-3 px-4 font-sans tabular-nums text-slate-300 whitespace-nowrap">
                        <div className="flex items-center gap-2">
                          <span>{c.customer_phone || '—'}</span>
                          {c.customer_phone && (
                            <button
                              type="button"
                              onClick={(e) => {
                                e.stopPropagation();
                                copyToClipboard(c.customer_phone, c.id);
                              }}
                              className="opacity-0 group-hover:opacity-100 text-slate-400 hover:text-white transition-opacity"
                              title="Copy Phone"
                            >
                              <Copy className="w-3.5 h-3.5" />
                            </button>
                          )}
                          {copiedId === c.id && (
                            <span className="text-xs text-emerald-400 font-semibold">Copied</span>
                          )}
                        </div>
                      </td>

                      <td className="py-3 px-4 font-sans tabular-nums text-center text-slate-200 whitespace-nowrap">
                        {formatDuration(c.duration_seconds)}
                      </td>

                      <td className="py-3 px-4 whitespace-nowrap">
                        {isQual ? (
                          <span className="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                            Qualified
                          </span>
                        ) : isAns ? (
                          <span className="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-500/15 text-blue-300 border border-blue-500/30">
                            Answered
                          </span>
                        ) : c.status === 'voicemail' ? (
                          <span className="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                            Voicemail
                          </span>
                        ) : c.status === 'customer-busy' ? (
                          <span className="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-500/15 text-rose-300 border border-rose-500/30">
                            Busy
                          </span>
                        ) : (
                          <span className="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-500/15 text-slate-300 border border-slate-500/30">
                            No Answer
                          </span>
                        )}
                      </td>

                      <td className="py-3 px-4 text-right font-sans tabular-nums text-slate-200 whitespace-nowrap">
                        {c.cost_usd ? `$${Number(c.cost_usd).toFixed(3)}` : '$0.00'}
                      </td>

                      <td className="py-3 px-4 text-center whitespace-nowrap">
                        <button
                          type="button"
                          onClick={(e) => {
                            e.stopPropagation();
                            setActiveCallModal(c);
                          }}
                          className="px-3 py-1.5 rounded-lg bg-[#0c1a2e] hover:bg-[#132642] text-white text-xs font-bold border border-[#1b2b3d] transition-colors cursor-pointer"
                        >
                          Open
                        </button>
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>

        {/* Pagination Footer */}
        <div className="flex items-center justify-between pt-4 mt-2 border-t border-[#1b2b3d] text-sm text-slate-400">
          <span>
            Total: <strong className="text-white font-sans tabular-nums">{totalCallsCount.toLocaleString()}</strong> calls
          </span>
          <div className="flex items-center gap-2">
            <button
              type="button"
              onClick={() => setPage((p) => Math.max(1, p - 1))}
              disabled={page <= 1}
              className="px-3.5 py-1.5 rounded-lg bg-[#06111e] hover:bg-[#102035] border border-[#1b2b3d] disabled:opacity-30 disabled:pointer-events-none text-white text-xs font-semibold transition-colors"
            >
              Previous
            </button>
            <span className="font-sans tabular-nums text-slate-300 text-xs px-2">
              Page {page} of {data?.totalPages || 1}
            </span>
            <button
              type="button"
              onClick={() => setPage((p) => p + 1)}
              disabled={!data?.totalPages || page >= data.totalPages}
              className="px-3.5 py-1.5 rounded-lg bg-[#06111e] hover:bg-[#102035] border border-[#1b2b3d] disabled:opacity-30 disabled:pointer-events-none text-white text-xs font-semibold transition-colors"
            >
              Next
            </button>
          </div>
        </div>
      </div>

      {/* ─── Call Audio & Transcript Modal ───────────────────────────── */}
      {activeCallModal && (
        <div
          className="fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4 animate-fade-in"
          onClick={() => setActiveCallModal(null)}
        >
          <div
            className="w-full max-w-2xl bg-[#0c1829] border border-[#233549] rounded-2xl shadow-2xl p-6 flex flex-col max-h-[90vh] overflow-hidden relative"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-start justify-between pb-4 border-b border-[#1b2b3d] mb-4">
              <div>
                <h2 className="text-xl font-bold text-white">
                  {activeCallModal.customer_name || activeCallModal.customer_phone || 'Call Details'}
                </h2>
                <p className="text-sm text-slate-400 mt-1 flex items-center gap-2 flex-wrap">
                  <span className="font-sans tabular-nums text-slate-200">{activeCallModal.customer_phone || '—'}</span>
                  <span>&bull;</span>
                  <span className="font-sans tabular-nums">{formatCallDateTime(activeCallModal.created_at)}</span>
                  <span>&bull;</span>
                  <span className="font-sans tabular-nums">{formatDuration(activeCallModal.duration_seconds)}</span>
                  <span>&bull;</span>
                  <span className="font-sans tabular-nums">${Number(activeCallModal.cost_usd || 0).toFixed(4)}</span>
                </p>
              </div>

              <button
                type="button"
                onClick={() => setActiveCallModal(null)}
                className="p-1.5 rounded-lg bg-[#06111e] hover:bg-[#102035] text-slate-400 hover:text-white border border-[#1b2b3d] transition-colors"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {activeCallModal.recording_url ? (
              <div className="bg-[#06111e] border border-[#1b2b3d] rounded-2xl p-4 mb-4">
                <audio
                  ref={audioRef}
                  src={activeCallModal.recording_url}
                  preload="metadata"
                  onTimeUpdate={() => {
                    if (audioRef.current) setAudioCurrentTime(audioRef.current.currentTime);
                  }}
                  onLoadedMetadata={() => {
                    if (audioRef.current) {
                      const dur = audioRef.current.duration;
                      if (dur && !isNaN(dur) && isFinite(dur)) setAudioDuration(dur);
                    }
                  }}
                  onPlay={() => setIsPlayingAudio(true)}
                  onPause={() => setIsPlayingAudio(false)}
                  onEnded={() => {
                    setIsPlayingAudio(false);
                    setAudioCurrentTime(0);
                  }}
                />

                <div className="flex items-center justify-between text-xs text-slate-400 mb-3">
                  <span className="font-bold text-white text-sm">Call Recording</span>
                  <a
                    href={activeCallModal.recording_url}
                    target="_blank"
                    rel="noreferrer"
                    className="text-xs text-blue-400 hover:text-blue-300 flex items-center gap-1"
                  >
                    Open Audio <ExternalLink className="w-3 h-3" />
                  </a>
                </div>

                <div
                  onClick={handleWaveformClick}
                  className="h-14 flex items-center gap-[3px] bg-[#071322] border border-[#16273b] rounded-xl px-3 py-2 cursor-pointer select-none"
                >
                  {waveformBars.map((barHeight, idx) => {
                    const barTime = (idx / waveformBars.length) * (audioDuration || Number(activeCallModal.duration_seconds) || 1);
                    const isPlayed = audioCurrentTime >= barTime;
                    return (
                      <div key={idx} className="flex-1 h-full flex items-center justify-center pointer-events-none">
                        <div
                          style={{ height: `${barHeight}%` }}
                          className={`w-full rounded-full ${isPlayed ? 'bg-emerald-400' : 'bg-slate-700/70'}`}
                        />
                      </div>
                    );
                  })}
                </div>

                <div className="flex items-center justify-between mt-3 pt-2 text-xs">
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      onClick={() => handleSeek(audioCurrentTime - 10)}
                      className="p-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 hover:text-white"
                      title="Rewind 10 seconds"
                    >
                      <RotateCcw className="w-3.5 h-3.5" />
                    </button>
                    <button
                      type="button"
                      onClick={handleTogglePlay}
                      className="flex items-center justify-center w-9 h-9 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold"
                      title={isPlayingAudio ? 'Pause' : 'Play'}
                    >
                      {isPlayingAudio ? <Pause className="w-4 h-4 fill-current" /> : <Play className="w-4 h-4 fill-current ml-0.5" />}
                    </button>
                    <button
                      type="button"
                      onClick={() => handleSeek(audioCurrentTime + 10)}
                      className="p-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 hover:text-white"
                      title="Forward 10 seconds"
                    >
                      <RotateCw className="w-3.5 h-3.5" />
                    </button>
                    <div className="font-sans tabular-nums text-xs text-white/90 ml-2 font-medium">
                      <span className="text-emerald-400">{formatAudioTime(audioCurrentTime)}</span>
                      <span className="text-white/30 mx-1">/</span>
                      <span className="text-white/60">{formatAudioTime(audioDuration || activeCallModal.duration_seconds)}</span>
                    </div>
                  </div>

                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      onClick={handleCycleSpeed}
                      className="px-2.5 py-1 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 font-sans tabular-nums text-xs font-semibold text-white/80"
                    >
                      {audioPlaybackRate}x
                    </button>
                    <button
                      type="button"
                      onClick={handleToggleMute}
                      className="p-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-slate-400 hover:text-white"
                    >
                      {audioIsMuted ? <VolumeX className="w-4 h-4 text-rose-400" /> : <Volume2 className="w-4 h-4 text-slate-300" />}
                    </button>
                  </div>
                </div>
              </div>
            ) : (
              <div className="bg-[#06111e] border border-[#1b2b3d] rounded-xl p-3.5 mb-4 text-sm text-slate-400">
                No audio recording available for this call.
              </div>
            )}

            {activeCallModal.summary && (
              <div className="bg-[#06111e] border border-[#1b2b3d] rounded-xl p-4 mb-4 text-sm">
                <div className="font-bold text-white mb-1">Summary</div>
                <p className="text-slate-300 leading-relaxed">{activeCallModal.summary}</p>
              </div>
            )}

            <div className="flex-1 min-h-0 flex flex-col">
              <div className="text-sm font-bold text-white mb-2">Transcript</div>
              <div className="flex-1 overflow-y-auto max-h-[280px] custom-scrollbar bg-[#06111e] border border-[#1b2b3d] rounded-xl p-4 space-y-3">
                {activeCallModal.transcript ? (
                  parseTranscript(activeCallModal.transcript, activeCallModal.duration_seconds).map((turn) => (
                    <div key={turn.id} className={`flex flex-col ${turn.isAI ? 'items-start' : 'items-end'}`}>
                      <span className="text-xs text-slate-400 mb-1 px-1">{turn.speaker}</span>
                      <div
                        onClick={() => activeCallModal.recording_url && handleSeek(turn.startSec)}
                        className={`max-w-[85%] rounded-2xl px-3.5 py-2 text-sm leading-relaxed ${
                          activeCallModal.recording_url ? 'cursor-pointer' : ''
                        } ${
                          turn.isAI
                            ? 'bg-blue-600/20 border border-blue-500/30 text-blue-100 rounded-tl-sm'
                            : 'bg-white/10 border border-white/15 text-white rounded-tr-sm'
                        }`}
                      >
                        {turn.text}
                      </div>
                    </div>
                  ))
                ) : (
                  <div className="text-center py-8 text-sm text-slate-400">
                    No transcript available for this call.
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
