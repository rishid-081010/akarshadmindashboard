import React, { useEffect, useMemo, useState } from 'react';
import FullScreenLoader from './FullScreenLoader';
import {
  Search,
  RefreshCw,
  Users,
  MessageCircle,
  Send,
  CheckCircle2,
  CalendarCheck,
  UserCheck,
  MessageSquare,
  ExternalLink,
  X,
  Calendar,
  ChevronDown,
} from 'lucide-react';
import { fetchWhatsAppAgentData } from '../utils/whatsappAgentService';
import VoiceDateFilter from './VoiceDateFilter';

function getDubaiToday() {
  try {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
  } catch {
    return new Date().toISOString().split('T')[0];
  }
}

function getIsoRangeForFilter({ timeFilter, selectedDate, selectedYear, selectedMonth, selectedWeek, customStartDate, customEndDate }) {
  if (timeFilter === 'All Time') return { startMs: 0, endMs: Infinity };
  if (timeFilter === 'Daily' && selectedDate) {
    const startMs = new Date(`${selectedDate}T00:00:00+04:00`).getTime();
    return { startMs, endMs: startMs + 86400000 - 1 };
  }
  if (timeFilter === 'Weekly' && selectedWeek) {
    const startMs = new Date(`${selectedWeek}T00:00:00+04:00`).getTime();
    return { startMs, endMs: startMs + 7 * 86400000 - 1 };
  }
  if (timeFilter === 'Monthly') {
    const ym = `${selectedYear}-${String(selectedMonth).padStart(2, '0')}`;
    const startMs = new Date(`${ym}-01T00:00:00+04:00`).getTime();
    const nextMonth = selectedMonth === 12 ? `${selectedYear + 1}-01-01` : `${selectedYear}-${String(selectedMonth + 1).padStart(2, '0')}-01`;
    const endMs = new Date(`${nextMonth}T00:00:00+04:00`).getTime() - 1;
    return { startMs, endMs };
  }
  if (timeFilter === 'Custom' && customStartDate && customEndDate) {
    const startMs = new Date(`${customStartDate}T00:00:00+04:00`).getTime();
    const endMs = new Date(`${customEndDate}T23:59:59+04:00`).getTime();
    return { startMs, endMs };
  }
  return { startMs: 0, endMs: Infinity };
}

const STATUS_BADGE = {
  qualifying: { label: 'Qualifying', cls: 'bg-blue-500/15 text-blue-300 border-blue-400/30' },
  qualified: { label: 'Qualified', cls: 'bg-emerald-500/15 text-emerald-300 border-emerald-400/30' },
  meeting_booked: { label: 'Meeting Booked', cls: 'bg-[#b7a990]/20 text-[#e2e0cc] border-[#b7a990]/40' },
  handed_off: { label: 'Human Handoff', cls: 'bg-amber-500/15 text-amber-300 border-amber-400/30' },
  texted: { label: 'Texted', cls: 'bg-white/10 text-slate-300 border-white/15' },
};

function formatTime(iso) {
  if (!iso) return '—';
  try {
    return new Date(iso).toLocaleString('en-AE', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  } catch {
    return '—';
  }
}

export default function WhatsAppAgent() {
  const [data, setData] = useState({
    kpis: {
      totalConversions: 0,
      currentlyQualifying: 0,
      leadsTexted: 0,
      leadsQualified: 0,
      meetingsBooked: 0,
      handedOff: 0,
    },
    conversations: [],
  });
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [dateOpen, setDateOpen] = useState(false);
  const [timeFilter, setTimeFilter] = useState('All Time');
  const [selectedDate, setSelectedDate] = useState(getDubaiToday);
  const [selectedYear, setSelectedYear] = useState(() => Number(getDubaiToday().slice(0, 4)));
  const [selectedMonth, setSelectedMonth] = useState(() => Number(getDubaiToday().slice(5, 7)));
  const [selectedWeek, setSelectedWeek] = useState(getDubaiToday);
  const [customStartDate, setCustomStartDate] = useState(getDubaiToday);
  const [customEndDate, setCustomEndDate] = useState(getDubaiToday);
  const [activeThread, setActiveThread] = useState(null);

  const loadData = async () => {
    setLoading(true);
    try {
      const res = await fetchWhatsAppAgentData();
      setData(res);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadData();
  }, []);

  const periodConversations = useMemo(() => {
    const { startMs, endMs } = getIsoRangeForFilter({
      timeFilter,
      selectedDate,
      selectedYear,
      selectedMonth,
      selectedWeek,
      customStartDate,
      customEndDate,
    });
    if (!startMs && endMs === Infinity) return data.conversations;
    return data.conversations.filter((c) => {
      const ts = new Date(c.lastAt || c.enteredAt || 0).getTime();
      return ts >= startMs && ts <= endMs;
    });
  }, [data.conversations, timeFilter, selectedDate, selectedYear, selectedMonth, selectedWeek, customStartDate, customEndDate]);

  const periodLabel =
    timeFilter === 'All Time'
      ? 'All Time'
      : timeFilter === 'Daily'
        ? selectedDate
        : timeFilter === 'Weekly'
          ? `Week of ${selectedWeek}`
          : timeFilter === 'Monthly'
            ? `${selectedYear}-${String(selectedMonth).padStart(2, '0')}`
            : `${customStartDate} → ${customEndDate}`;

  const filteredConversations = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return periodConversations;
    return periodConversations.filter(
      (c) =>
        c.name.toLowerCase().includes(q) ||
        c.phone.toLowerCase().includes(q) ||
        c.lastMessage.toLowerCase().includes(q)
    );
  }, [periodConversations, search]);

  const periodKpis = useMemo(() => ({
    totalConversions: periodConversations.length,
    currentlyQualifying: periodConversations.filter((c) => c.status === 'qualifying').length,
    leadsTexted: periodConversations.filter((c) => c.messages.some((m) => m.direction === 'outbound')).length,
    leadsQualified: periodConversations.filter((c) => c.status === 'qualified').length,
    meetingsBooked: periodConversations.filter((c) => c.status === 'meeting_booked').length,
    handedOff: periodConversations.filter((c) => c.status === 'handed_off').length,
  }), [periodConversations]);

  const kpiItems = [
    { label: 'Total Conversions', value: periodKpis.totalConversions, sub: 'All WhatsApp leads', subTone: 'text-slate-400', Icon: Users, iconTone: 'text-slate-400' },
    { label: 'Currently Qualifying', value: periodKpis.currentlyQualifying, sub: 'Active conversations', subTone: 'text-blue-400', Icon: MessageCircle, iconTone: 'text-blue-400' },
    { label: 'Leads Texted', value: periodKpis.leadsTexted, sub: 'Outbound messages sent', subTone: 'text-slate-400', Icon: Send, iconTone: 'text-slate-400' },
    { label: 'Leads Qualified', value: periodKpis.leadsQualified, sub: 'Ready for next step', subTone: 'text-emerald-400', Icon: CheckCircle2, iconTone: 'text-emerald-400' },
    { label: 'Meetings Booked', value: periodKpis.meetingsBooked, sub: 'Scheduled viewings', subTone: 'text-[#e2e0cc]', Icon: CalendarCheck, iconTone: 'text-[#b7a990]' },
    { label: 'Handed Off to Human', value: periodKpis.handedOff, sub: 'Escalated to agent', subTone: 'text-amber-400', Icon: UserCheck, iconTone: 'text-amber-400' },
  ];

  return (
    <div className="w-full min-h-full flex flex-col gap-5 text-white font-sans pr-1">
      <FullScreenLoader loading={loading} label="Loading WhatsApp Agent..." cacheKey="whatsapp" />
      {/* Header */}
      <div className="flex items-center justify-between gap-4 pt-1 shrink-0">
        <h1 className="ds-page-title">WhatsApp Agent</h1>

        <div className="relative flex items-center gap-2.5">
          <button
            type="button"
            onClick={() => setDateOpen((v) => !v)}
            className="ds-btn-secondary"
          >
            <Calendar className="w-3.5 h-3.5 text-emerald-400" />
            <span>{periodLabel}</span>
            <ChevronDown className={`w-3.5 h-3.5 text-slate-400 transition-transform ${dateOpen ? 'rotate-180' : ''}`} />
          </button>

          {dateOpen && (
            <div className="absolute right-0 top-12 z-50 w-[380px] sm:w-[440px]">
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
              />
            </div>
          )}

          <button type="button" onClick={loadData} disabled={loading} className="ds-btn-secondary">
            <RefreshCw className={`w-3.5 h-3.5 text-[#b7a990] ${loading ? 'animate-spin' : ''}`} />
            <span>{loading ? 'Syncing...' : 'Refresh'}</span>
          </button>
        </div>
      </div>

      {/* KPI Strip (Workflows Card Style) */}
      <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 shrink-0">
        {kpiItems.map((item) => {
          const Icon = item.Icon;
          return (
            <div
              key={item.label}
              className="ds-card px-4 py-4 bg-white/[0.04] backdrop-blur-2xl border border-white/15 flex flex-col justify-between gap-2.5"
            >
              <div className="flex items-start justify-between gap-2">
                <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400 leading-snug">
                  {item.label}
                </span>
                <Icon className={`w-4 h-4 shrink-0 ${item.iconTone}`} />
              </div>
              <div className="text-3xl font-extrabold text-white tabular-nums leading-none">
                {loading ? '—' : item.value.toLocaleString()}
              </div>
              <div className={`text-[11px] font-medium ${item.subTone} truncate`}>
                {item.sub}
              </div>
            </div>
          );
        })}
      </div>

      {/* Search Bar */}
      <div className="relative shrink-0">
        <Search className="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" />
        <input
          type="text"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Search by lead name, phone number, or message..."
          className="w-full bg-[#06111e]/55 hover:bg-[#06111e]/75 focus:bg-[#06111e]/85 border border-white/15 focus:border-[#b7a990] rounded-2xl pl-11 pr-9 py-2.5 text-xs sm:text-sm font-medium text-white placeholder-slate-400 focus:outline-none transition-all"
        />
        {search && (
          <button
            type="button"
            onClick={() => setSearch('')}
            className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer"
          >
            <X className="w-4 h-4" />
          </button>
        )}
      </div>

      {/* Conversations Table (One Row Per Lead) */}
      <div className="flex-1 min-h-[340px] ds-card bg-white/[0.04] backdrop-blur-2xl border border-white/15 flex flex-col overflow-hidden">
        <div className="flex-1 overflow-auto custom-scrollbar">
          <table className="w-full table-fixed text-left border-collapse min-w-[920px]">
            <thead className="sticky top-0 z-10 bg-[#071322]/95 backdrop-blur-md border-b border-white/10">
              <tr className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                <th className="w-[12.5%] py-3 px-4">Lead</th>
                <th className="w-[12.5%] py-3 px-4">Phone</th>
                <th className="w-[12.5%] py-3 px-4">Messages</th>
                <th className="w-[12.5%] py-3 px-4">Human Agent</th>
                <th className="w-[12.5%] py-3 px-4">Status</th>
                <th className="w-[12.5%] py-3 px-4">Entered Pipeline</th>
                <th className="w-[12.5%] py-3 px-4">Last Activity</th>
                <th className="w-[12.5%] py-3 px-4">Chat</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-white/[0.06] text-xs">
              {loading ? (
                <tr>
                  <td colSpan="8" className="py-12 text-center text-slate-400">
                    Loading conversations...
                  </td>
                </tr>
              ) : filteredConversations.length === 0 ? (
                <tr>
                  <td colSpan="8" className="py-12 text-center text-slate-400">
                    No conversations found.
                  </td>
                </tr>
              ) : (
                filteredConversations.map((c) => {
                  const badge = STATUS_BADGE[c.status] || STATUS_BADGE.texted;
                  const waDigits = String(c.phone || '').replace(/\D/g, '');
                  return (
                    <tr
                      key={c.id}
                      onClick={() => setActiveThread(c)}
                      className="hover:bg-white/[0.05] transition-colors cursor-pointer"
                    >
                      <td className="py-3 px-4 font-bold text-white whitespace-nowrap">
                        <div className="inline-flex items-center gap-2.5">
                          <span className="w-7 h-7 rounded-full bg-blue-500/15 border border-blue-400/30 text-blue-300 text-xs font-bold flex items-center justify-center shrink-0 uppercase">
                            {String(c.name || '?').trim().charAt(0)}
                          </span>
                          <span>{c.name}</span>
                        </div>
                      </td>
                      <td className="py-3 px-4 text-slate-300 font-mono text-[11px] whitespace-nowrap">
                        <div className="inline-flex items-center gap-2">
                          <span>{c.phone}</span>
                          {waDigits && (
                            <a
                              href={`https://wa.me/${waDigits}`}
                              target="_blank"
                              rel="noreferrer"
                              onClick={(e) => e.stopPropagation()}
                              title="Open in WhatsApp"
                              aria-label="Open in WhatsApp"
                              className="inline-flex items-center justify-center p-1 rounded-md bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-400/30 text-emerald-400 transition-colors"
                            >
                              <ExternalLink className="w-3 h-3" />
                            </a>
                          )}
                        </div>
                      </td>
                      <td className="py-3 px-4">
                        <div className="inline-flex items-center gap-3">
                          <span className="inline-flex items-center justify-center min-w-[26px] px-2 py-0.5 rounded-md bg-white/[0.08] border border-white/15 text-white text-xs font-bold tabular-nums">
                            {c.messageCount}
                          </span>
                          <div className="inline-flex items-center gap-2 text-xs font-bold text-slate-300 tabular-nums whitespace-nowrap">
                            <span>AI: <span className="text-emerald-300">{c.aiCount ?? 0}</span></span>
                            <span className="text-white/25">|</span>
                            <span>Lead: <span className="text-white">{c.leadCount ?? 0}</span></span>
                          </div>
                        </div>
                      </td>
                      <td className="py-3 px-4 whitespace-nowrap">
                        {c.humanAgentAssigned ? (
                          <span className="font-semibold text-white">{c.humanAgent}</span>
                        ) : (
                          <span className="text-slate-400 font-medium">Not assigned yet</span>
                        )}
                      </td>
                      <td className="py-3 px-4 whitespace-nowrap">
                        <span className={`px-2 py-0.5 rounded-full text-[11px] font-semibold border ${badge.cls}`}>
                          {badge.label}
                        </span>
                      </td>
                      <td className="py-3 px-4 text-slate-400 whitespace-nowrap tabular-nums">{formatTime(c.enteredAt)}</td>
                      <td className="py-3 px-4 text-slate-400 whitespace-nowrap tabular-nums">{formatTime(c.lastAt)}</td>
                      <td className="py-3 px-4 whitespace-nowrap">
                        <button
                          type="button"
                          onClick={(e) => {
                            e.stopPropagation();
                            setActiveThread(c);
                          }}
                          className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-slate-200 text-[11px] font-semibold cursor-pointer"
                        >
                          <MessageSquare className="w-3 h-3 text-emerald-400" />
                          <span>Read</span>
                        </button>
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Read-Only Chat Modal */}
      {activeThread && (
        <div
          className="fixed inset-0 z-50 bg-black/65 backdrop-blur-sm flex items-center justify-center p-4"
          onClick={() => setActiveThread(null)}
        >
          <div
            className="w-full max-w-2xl h-[75vh] ds-card bg-[#0b1728]/95 backdrop-blur-2xl border border-white/15 flex flex-col overflow-hidden shadow-2xl"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="px-5 py-3.5 border-b border-white/10 flex items-center justify-between gap-3 shrink-0">
              <div className="min-w-0">
                <div className="text-sm font-bold text-white truncate">{activeThread.name}</div>
                <div className="text-xs text-slate-400 truncate">{activeThread.phone}</div>
              </div>
              <div className="flex items-center gap-2 shrink-0">
                <span className="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white/[0.06] border border-white/10 text-slate-300">
                  Read-only
                </span>
                <button
                  type="button"
                  onClick={() => setActiveThread(null)}
                  className="p-1.5 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-slate-300 hover:text-white cursor-pointer"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
            </div>

            <div className="flex-1 overflow-y-auto custom-scrollbar p-5 space-y-3">
              {activeThread.messages.map((m) => {
                const isInbound = m.direction === 'inbound';
                return (
                  <div key={m.id} className={`flex ${isInbound ? 'justify-start' : 'justify-end'}`}>
                    <div
                      className={`max-w-[78%] rounded-2xl px-4 py-2.5 border text-xs leading-relaxed ${
                        isInbound
                          ? 'bg-white/[0.06] border-white/10 text-slate-100 rounded-tl-sm'
                          : 'bg-emerald-500/15 border-emerald-400/25 text-emerald-50 rounded-tr-sm'
                      }`}
                    >
                      <div className="whitespace-pre-wrap break-words">{m.body}</div>
                      <div className="text-[10px] text-slate-400 mt-1.5 flex items-center justify-end gap-2">
                        <span>{formatTime(m.created_at)}</span>
                        {m.status && <span className="capitalize">{m.status}</span>}
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
