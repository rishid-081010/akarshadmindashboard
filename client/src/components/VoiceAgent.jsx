import React, { useState, useEffect, useMemo, useRef } from 'react';
import {
  Mic, Activity, PhoneOff, PhoneOutgoing, Clock,
  Play, Pause, RefreshCw, Loader2, ArrowUpRight,
  Headphones, Radio, PhoneCall
} from 'lucide-react';
import VoiceDateFilter from './VoiceDateFilter';
import FullScreenLoader from './FullScreenLoader';
import VoiceAgent360 from './VoiceAgent360';
import CallDirectory from './CallDirectory';
import {
  fetchVoiceOverview,
  fetchCallRecordings,
  subscribeToVoiceTelemetry
} from '../utils/voiceAgentService';

function getDubaiToday() {
  try {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
  } catch (e) {
    return new Date().toISOString().split('T')[0];
  }
}

function formatDuration(sec) {
  const s = Math.max(0, Math.round(Number(sec || 0)));
  if (s < 60) return `${s}s`;
  const m = Math.floor(s / 60);
  const rem = s % 60;
  return rem > 0 ? `${m}m ${rem}s` : `${m}m`;
}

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

const RECORDING_FILTERS = [
  { id: 'all', label: 'All' },
  { id: 'qualified', label: 'Qualified' },
  { id: 'call_later', label: 'Call Later' },
  { id: 'not_interested', label: 'Not Interested' },
];

const OUTCOME_BADGE_STYLES = {
  qualified: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  call_later: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
  not_interested: 'bg-rose-500/15 text-rose-300 border-rose-500/30',
  no_answer: 'bg-slate-500/15 text-slate-300 border-slate-500/30',
  other: 'bg-blue-500/15 text-blue-300 border-blue-500/30',
};

export default function VoiceAgent() {
  const initialToday = useMemo(() => getDubaiToday(), []);
  const initialParts = useMemo(() => {
    const [y, m] = initialToday.split('-').map(Number);
    return { year: y || 2026, month: m || 10 };
  }, [initialToday]);

  const [timeFilter, setTimeFilter] = useState('Daily');
  const [selectedDate, setSelectedDate] = useState(initialToday);
  const [selectedYear, setSelectedYear] = useState(initialParts.year);
  const [selectedMonth, setSelectedMonth] = useState(initialParts.month);
  const [selectedWeek, setSelectedWeek] = useState(1);
  const [customStartDate, setCustomStartDate] = useState(initialToday);
  const [customEndDate, setCustomEndDate] = useState(initialToday);

  const [loading, setLoading] = useState(true);
  const [overviewData, setOverviewData] = useState(null);
  const [selectedAgentFor360, setSelectedAgentFor360] = useState(null);

  // Call Recordings state
  const [recordingFilter, setRecordingFilter] = useState('all');
  const [recordings, setRecordings] = useState([]);
  const [loadingRecordings, setLoadingRecordings] = useState(true);
  const [playingId, setPlayingId] = useState(null);
  const [audioErrorId, setAudioErrorId] = useState(null);
  const audioRef = useRef(null);
  const scrollContainerRef = useRef(null);
  const scrollRafRef = useRef(null);
  const overviewReqIdRef = useRef(0);
  const recordingsReqIdRef = useRef(0);

  const filterParams = useMemo(() => ({
    timeFilter, selectedDate, selectedYear, selectedMonth, selectedWeek, customStartDate, customEndDate
  }), [timeFilter, selectedDate, selectedYear, selectedMonth, selectedWeek, customStartDate, customEndDate]);

  const loadData = async (silent = false) => {
    const reqId = ++overviewReqIdRef.current;
    if (!silent) setLoading(true);
    try {
      const res = await fetchVoiceOverview(filterParams);
      if (reqId === overviewReqIdRef.current) {
        setOverviewData(res);
      }
    } catch (err) {
      console.error('Failed to load voice overview from Supabase:', err);
    } finally {
      if (!silent && reqId === overviewReqIdRef.current) setLoading(false);
    }
  };

  const loadRecordings = async (silent = false) => {
    const reqId = ++recordingsReqIdRef.current;
    if (!silent) setLoadingRecordings(true);
    try {
      const list = await fetchCallRecordings(filterParams, recordingFilter, 60);
      if (reqId === recordingsReqIdRef.current) {
        setRecordings(list);
      }
    } catch (err) {
      console.error('Failed to load call recordings:', err);
      if (reqId === recordingsReqIdRef.current) setRecordings([]);
    } finally {
      if (!silent && reqId === recordingsReqIdRef.current) setLoadingRecordings(false);
    }
  };

  useEffect(() => {
    loadData();
  }, [filterParams]);

  useEffect(() => {
    loadRecordings();
  }, [filterParams, recordingFilter]);

  useEffect(() => {
    const unsubscribe = subscribeToVoiceTelemetry(() => {
      loadData(true);
      loadRecordings(true);
    });
    return () => {
      if (typeof unsubscribe === 'function') unsubscribe();
    };
  }, [filterParams, recordingFilter]);

  useEffect(() => {
    return () => {
      if (scrollRafRef.current) {
        cancelAnimationFrame(scrollRafRef.current);
        scrollRafRef.current = null;
      }
      if (audioRef.current) {
        audioRef.current.pause();
        audioRef.current = null;
      }
    };
  }, []);

  const stopContinuousScroll = () => {
    if (scrollRafRef.current) {
      cancelAnimationFrame(scrollRafRef.current);
      scrollRafRef.current = null;
    }
  };

  const startContinuousScroll = (direction) => {
    stopContinuousScroll();
    let lastTime = performance.now();
    const speedPxPerSec = 520;

    const step = (now) => {
      const dt = Math.min(50, now - lastTime) / 1000;
      lastTime = now;
      if (scrollContainerRef.current) {
        scrollContainerRef.current.scrollTop += direction * speedPxPerSec * dt;
      }
      scrollRafRef.current = requestAnimationFrame(step);
    };

    scrollRafRef.current = requestAnimationFrame(step);
  };

  const handleTogglePlay = (call) => {
    if (!call?.recordingUrl) return;
    setAudioErrorId(null);

    if (playingId === call.id && audioRef.current) {
      audioRef.current.pause();
      setPlayingId(null);
      return;
    }

    if (audioRef.current) {
      audioRef.current.pause();
    }

    const audio = new Audio(call.recordingUrl);
    audioRef.current = audio;
    setPlayingId(call.id);

    audio.onended = () => setPlayingId(null);
    audio.onerror = () => {
      setPlayingId(null);
      setAudioErrorId(call.id);
    };
    audio.play().catch(() => {
      setPlayingId(null);
      setAudioErrorId(call.id);
    });
  };

  if (selectedAgentFor360) {
    return (
      <VoiceAgent360
        agent={selectedAgentFor360}
        filterParams={filterParams}
        onBack={() => setSelectedAgentFor360(null)}
      />
    );
  }

  const agents = overviewData?.agents || [];
  const callsCount = overviewData?.totalCalls || (loading ? '—' : '0');
  const dropsCount = overviewData?.drops || (loading ? '—' : '0');
  const leadsCount = overviewData?.qualifiedLeads || (loading ? '—' : '0');
  const durationStr = overviewData?.avgDuration || (loading ? '—' : '0s');

  return (
    <div
      className="w-full flex flex-col h-full animate-fade-in text-white/80 overflow-y-auto [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none] pr-1 -mr-1 select-text relative"
    >
      <FullScreenLoader loading={loading} label="Loading Voice Agent..." cacheKey="voice" initialOnly={true} />
      {/* ─── Header Bar ────────────────────────────────────────────── */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-4 shrink-0">
        <h1 className="ds-page-title">Voice Agent Centre</h1>

        <button
          onClick={() => {
            loadData(false);
            loadRecordings(false);
          }}
          disabled={loading}
          className="ds-btn-secondary self-start sm:self-auto"
        >
          <RefreshCw className={`w-4 h-4 text-blue-400 ${loading ? 'animate-spin' : ''}`} />
          <span>Refresh</span>
        </button>
      </div>

      {/* ─── Top Row: Date Filter (Left) + Key Metrics (Right) ─────── */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6 items-stretch shrink-0">
        <VoiceDateFilter
          timeFilter={timeFilter}
          setTimeFilter={setTimeFilter}
          selectedDate={selectedDate}
          setSelectedDate={setSelectedDate}
          selectedYear={selectedYear}
          setSelectedYear={setSelectedYear}
          selectedMonth={selectedMonth}
          setSelectedMonth={setSelectedMonth}
          selectedWeek={selectedWeek}
          setSelectedWeek={setSelectedWeek}
          customStartDate={customStartDate}
          setCustomStartDate={setCustomStartDate}
          customEndDate={customEndDate}
          setCustomEndDate={setCustomEndDate}
          activeLabel={overviewData?.label}
          loading={loading}
        />

        <div className="ds-card p-6 flex flex-col gap-4">
          <div className="flex items-center justify-between border-b border-[#1b2b3d] pb-3">
            <h2 className="text-base font-bold text-white">Key Metrics</h2>
          </div>

          <div className="flex flex-col justify-between gap-3 flex-1">
            <div className="ds-subcard ds-subcard-interactive px-5 py-4 flex items-center justify-between flex-1">
              <div className="flex items-center gap-3">
                <PhoneOutgoing className="w-5 h-5 text-[#e2e0cc]" />
                <span className="text-sm font-semibold text-slate-200">Calls Placed</span>
              </div>
              <div className="text-2xl font-bold text-white font-sans tabular-nums">
                {callsCount}
              </div>
            </div>

            <div className="ds-subcard ds-subcard-interactive px-5 py-4 flex items-center justify-between flex-1">
              <div className="flex items-center gap-3">
                <PhoneOff className="w-5 h-5 text-slate-400" />
                <span className="text-sm font-semibold text-slate-200">Voicemails &amp; Drops</span>
              </div>
              <div className="text-2xl font-bold text-white font-sans tabular-nums">
                {dropsCount}
              </div>
            </div>

            <div className="ds-subcard ds-subcard-interactive px-5 py-4 flex items-center justify-between flex-1">
              <div className="flex items-center gap-3">
                <Activity className="w-5 h-5 text-emerald-400" />
                <span className="text-sm font-semibold text-slate-200">Qualified Leads</span>
              </div>
              <div className="text-2xl font-bold text-white font-sans tabular-nums">
                {leadsCount}
              </div>
            </div>

            <div className="ds-subcard ds-subcard-interactive px-5 py-4 flex items-center justify-between flex-1">
              <div className="flex items-center gap-3">
                <Clock className="w-5 h-5 text-[#b7a990]" />
                <span className="text-sm font-semibold text-slate-200">Average Duration</span>
              </div>
              <div className="text-2xl font-bold text-white font-sans tabular-nums">
                {durationStr}
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* ─── Bottom Row: Voice Agents (Vertical Stack) + Call Recordings ── */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6 shrink-0">
        {/* Left: Vertical Voice Agents */}
        <div className="ds-card p-6 flex flex-col gap-4">
          <div className="flex items-center justify-between border-b border-[#1b2b3d] pb-3">
            <h2 className="text-base font-bold text-white">Voice Agents</h2>
          </div>

          <div className="flex flex-col gap-3">
            {agents.map((agent, idx) => {
              const AgentIcon = [Mic, Headphones, Radio, PhoneCall][idx % 4];
              return (
              <div
                key={agent.id}
                className="ds-subcard px-5 py-4 flex flex-col gap-3.5"
              >
                {/* Top: Identity + Agent 365 button */}
                <div className="flex items-center justify-between gap-3">
                  <div className="flex items-center gap-3 min-w-0">
                    <div className={`w-10 h-10 rounded-xl bg-gradient-to-br ${agent.avatarBg} border ${agent.borderColor} flex items-center justify-center shrink-0`}>
                      <AgentIcon className={`w-5 h-5 ${agent.textColor}`} />
                    </div>
                    <div className="min-w-0">
                      <div className="flex items-center gap-2 flex-wrap">
                        <span className="text-base font-bold text-white truncate">{agent.name}</span>
                        <span
                          className={`text-xs font-semibold px-2 py-0.5 rounded-full ${
                            agent.isActive24h
                              ? 'bg-emerald-500/15 text-emerald-300'
                              : 'bg-slate-500/15 text-slate-400'
                          }`}
                        >
                          {agent.isActive24h ? 'Active' : 'Idle'}
                        </span>
                        <span
                          className="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-[#0c1a2e] text-slate-300 border border-[#1b2b3d] tabular-nums"
                          title="Set Vapi API key or credit budget to display live remaining balance"
                        >
                          Remaining Credits: {agent.remainingCredits ?? '—'}
                        </span>
                      </div>
                    </div>
                  </div>

                  <button
                    type="button"
                    onClick={() => setSelectedAgentFor360(agent)}
                    className="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-[#0c1a2e] hover:bg-[#132642] text-white border border-[#1b2b3d] hover:border-blue-500/40 transition-colors cursor-pointer"
                  >
                    <span>Agent 365</span>
                    <ArrowUpRight className="w-3.5 h-3.5 text-blue-400" />
                  </button>
                </div>

                {/* Bottom: Time-period call breakdown & credit usage */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2.5 border-t border-[#1b2b3d]">
                  <div>
                    <div className="text-xs text-slate-400 font-medium">Calls Made</div>
                    <div className="text-lg font-bold text-white font-sans tabular-nums mt-0.5">{agent.calls}</div>
                  </div>
                  <div>
                    <div className="text-xs text-slate-400 font-medium">Connected</div>
                    <div className="text-lg font-bold text-emerald-400 font-sans tabular-nums mt-0.5">{agent.connected}</div>
                  </div>
                  <div>
                    <div className="text-xs text-slate-400 font-medium">Dropped</div>
                    <div className="text-lg font-bold text-slate-300 font-sans tabular-nums mt-0.5">{agent.drops}</div>
                  </div>
                  <div>
                    <div className="text-xs text-slate-400 font-medium">Credit Used</div>
                    <div className="text-lg font-bold text-white font-sans tabular-nums mt-0.5">{agent.totalCost}</div>
                  </div>
                </div>
              </div>
              );
            })}
          </div>
        </div>

        {/* Right: Call Recordings */}
        <div className="ds-card p-6 flex flex-col gap-4">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#1b2b3d] pb-3">
            <div className="flex items-center gap-2.5">
              <h2 className="text-base font-bold text-white">Call Recordings</h2>
              <span className="text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#0c1a2e] text-slate-300 border border-[#1b2b3d] tabular-nums">
                {recordings.length}
              </span>
            </div>

            <div className="flex flex-wrap items-center gap-1.5">
              {RECORDING_FILTERS.map((f) => (
                <button
                  key={f.id}
                  type="button"
                  onClick={() => setRecordingFilter(f.id)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer ${
                    recordingFilter === f.id
                      ? 'bg-emerald-600 text-white'
                      : 'bg-[#0c1a2e] text-slate-300 hover:text-white border border-[#1b2b3d]'
                  }`}
                >
                  {f.label}
                </button>
              ))}
            </div>
          </div>

          <div className="flex-1 min-h-0 overflow-y-auto max-h-[600px] space-y-2.5 pr-1 custom-scrollbar">
            {loadingRecordings ? (
              <div className="py-16 flex items-center justify-center gap-2 text-sm font-medium text-slate-400">
                <Loader2 className="w-4 h-4 animate-spin text-blue-400" />
                <span>Loading recordings...</span>
              </div>
            ) : recordings.length === 0 ? (
              <div className="py-16 text-center text-sm font-medium text-slate-400">
                No call recordings found for this period and filter.
              </div>
            ) : (
              recordings.map((call) => {
                const isPlaying = playingId === call.id;
                const badgeStyle = OUTCOME_BADGE_STYLES[call.outcomeCategory] || OUTCOME_BADGE_STYLES.other;
                return (
                  <div
                    key={call.id}
                    className={`ds-subcard px-4 py-3.5 flex items-center justify-between gap-4 transition-colors ${
                      isPlaying ? 'border-emerald-500/40 bg-emerald-500/5' : ''
                    }`}
                  >
                    <div className="min-w-0 flex-1">
                      <div className="flex flex-wrap items-center gap-2.5">
                        <span className="text-sm font-bold text-white truncate">
                          {call.customerName || call.customerPhone}
                        </span>
                        {call.customerName && call.customerPhone && (
                          <span className="text-xs font-medium text-slate-400 font-sans tabular-nums">
                            {call.customerPhone}
                          </span>
                        )}
                        <span className={`text-xs font-semibold px-2 py-0.5 rounded-md border ${badgeStyle}`}>
                          {call.outcomeLabel}
                        </span>
                      </div>

                      <div className="flex flex-wrap items-center gap-3 mt-1.5 text-xs font-medium text-slate-300 font-sans tabular-nums">
                        <span>{formatCallDateTime(call.createdAt)}</span>
                        <span className="text-slate-500">•</span>
                        <span className="font-semibold text-blue-300">{call.agentName}</span>
                        <span className="text-slate-500">•</span>
                        <span>{formatDuration(call.durationSeconds)}</span>
                      </div>
                    </div>

                    <button
                      type="button"
                      onClick={() => handleTogglePlay(call)}
                      className={`w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors cursor-pointer ${
                        isPlaying
                          ? 'bg-emerald-600 text-white'
                          : 'bg-[#0c1a2e] hover:bg-[#132642] text-slate-200 hover:text-white border border-[#1b2b3d]'
                      }`}
                      title={isPlaying ? 'Pause recording' : 'Play recording'}
                    >
                      {isPlaying ? <Pause className="w-4 h-4" /> : <Play className="w-4 h-4 ml-0.5" />}
                    </button>
                  </div>
                );
              })
            )}
          </div>
        </div>
      </div>

      {/* ─── Bottom: Call Directory (Owners Data Layout) ────────────── */}
      <CallDirectory />
    </div>
  );
}
