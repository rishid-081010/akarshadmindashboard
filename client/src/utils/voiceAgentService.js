// Voice Agent Service & Data Pipeline
// Connects to Supabase vapi_call_logs table to provide real-time call intelligence
import { createClient } from '@supabase/supabase-js';

const SUPABASE_BASE_URL = 'https://qgxgtavkovqklijfpnfl.supabase.co/rest/v1';
const SUPABASE_PROJECT_URL = 'https://qgxgtavkovqklijfpnfl.supabase.co';
// Secure publishable key adhering to RLS policies (replaces exposed service_role key)
const SUPABASE_KEY = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InFneGd0YXZrb3Zxa2xpamZwbmZsIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzgwNjA1MzksImV4cCI6MjA5MzYzNjUzOX0.hbxMBy0qm8Q3WVQTE8218JhtGtdNm7a9rYCUisTRb08';

export const AGENTS_CONFIG = {
  '682cf6ae-23fd-44f3-a4a3-756998cd62c1': {
    id: '682cf6ae-23fd-44f3-a4a3-756998cd62c1',
    name: 'Sarah',
    role: 'AI Acquisition Specialist',
    line: 'Line 1 (Primary AI)',
    accent: 'British / Neutral Executive',
    color: 'blue',
    badgeClass: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
    avatarBg: 'from-blue-600/30 to-cyan-600/20',
    borderColor: 'border-blue-500/30',
    textColor: 'text-blue-400',
    voiceModel: 'Yoshita PVC v1',
    engine: 'Claude Haiku 4.5',
    description: 'Spearheads high-priority residential villa & luxury apartment owner qualification.',
  },
  '91732d4e-3b60-4950-8aa6-4060c0803119': {
    id: '91732d4e-3b60-4950-8aa6-4060c0803119',
    name: 'James',
    role: 'Portfolio & Investor Outreach',
    line: 'Line 2 (High-Volume)',
    accent: 'American / Business Direct',
    color: 'purple',
    badgeClass: 'bg-purple-500/10 text-purple-400 border-purple-500/20',
    avatarBg: 'from-purple-600/30 to-indigo-600/20',
    borderColor: 'border-purple-500/30',
    textColor: 'text-purple-400',
    voiceModel: 'Yoshita PVC v1',
    engine: 'Claude Haiku 4.5',
    description: 'Executes high-velocity campaigns across prime developer towers & repeat investors.',
  },
  'f99e8e9a-48b1-411f-806e-6cb7d1dde58b': {
    id: 'f99e8e9a-48b1-411f-806e-6cb7d1dde58b',
    name: 'Aisha',
    role: 'Prime Community Specialist',
    line: 'Line 3 (Prime UAE)',
    accent: 'Bilingual UAE / International',
    color: 'emerald',
    badgeClass: 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
    avatarBg: 'from-emerald-600/30 to-teal-600/20',
    borderColor: 'border-emerald-500/30',
    textColor: 'text-emerald-400',
    voiceModel: 'Yoshita PVC v1',
    engine: 'Claude Haiku 4.5',
    description: 'Specializes in prime areas (Palm Jumeirah, Downtown, Jumeirah Islands) and owner valuation queries.',
  },
  '2816c620-9705-450e-9683-5652dc1194a6': {
    id: '2816c620-9705-450e-9683-5652dc1194a6',
    name: 'Maya',
    role: 'AI Acquisition Specialist (High-Performance)',
    line: 'Line 4 (High-Performance)',
    accent: 'Neutral / International',
    color: 'amber',
    badgeClass: 'bg-amber-500/10 text-amber-400 border-amber-500/20',
    avatarBg: 'from-amber-600/30 to-orange-600/20',
    borderColor: 'border-amber-500/30',
    textColor: 'text-amber-400',
    voiceModel: 'ElevenLabs Flash v2',
    engine: 'Claude Haiku 4.5',
    description: 'High-performance acquisition dialer running parallel owner qualification campaigns.',
  }
};

export const AGENT_IDS = Object.keys(AGENTS_CONFIG);

// Historical / secondary assistant IDs that map to named AI specialists in call attribution
const ASSISTANT_NAME_ALIASES = {
  'e607b96c-b152-42d3-bf78-24dddb7a2d78': 'Maya',
};

const AGENT_ASSISTANT_IDS = {
  '2816c620-9705-450e-9683-5652dc1194a6': [
    '2816c620-9705-450e-9683-5652dc1194a6',
    'e607b96c-b152-42d3-bf78-24dddb7a2d78',
  ],
};

function getAgentAssistantIds(primaryId) {
  return AGENT_ASSISTANT_IDS[primaryId] || [primaryId];
}

function resolveAssistantName(assistantId) {
  return AGENTS_CONFIG[assistantId]?.name || ASSISTANT_NAME_ALIASES[assistantId] || 'AI Agent';
}

// Helper to check if a call resulted in a qualified lead
// Uses CRM voice_call_status ('awaiting availability') as primary signal,
// supplemented by positive/negative note analysis for accurate qualification.
export function isQualifiedLead(call) {
  const vStatus = (call.voice_call_status || '').toLowerCase();
  const note = (call.note || '').toLowerCase();
  const summary = (call.summary || '').toLowerCase();
  const status = (call.status || '').toLowerCase();

  // Explicit negative CRM statuses — never qualified
  if (
    vStatus.includes('no action') ||
    vStatus.includes('did_not_answer') ||
    vStatus.includes('no answer') ||
    vStatus.includes('busy')
  ) {
    return false;
  }

  // Unanswered / failed calls — only qualified if CRM explicitly tagged awaiting
  if (
    status === 'voicemail' ||
    status === 'customer-did-not-answer' ||
    status === 'customer-busy' ||
    status === 'silence-timed-out' ||
    status.includes('error') ||
    status.includes('failed')
  ) {
    if (!vStatus.includes('awaiting availability')) return false;
  }

  // Negative indications in note or summary disqualify
  const combined = (note + ' ' + summary).toLowerCase();
  if (
    note.startsWith('negative -') ||
    combined.includes('not open') ||
    combined.includes('not interested') ||
    combined.includes('no interest') ||
    combined.includes('not willing') ||
    combined.includes("don't want") ||
    combined.includes('do not want') ||
    combined.includes('wrong number') ||
    combined.includes('do not call') ||
    combined.includes('declined') ||
    combined.includes('refused') ||
    combined.includes('hung up')
  ) {
    return false;
  }

  // Primary qualification signal: CRM workflow tag
  if (vStatus.includes('awaiting availability')) {
    return true;
  }

  // Secondary qualification: positive note/summary indicators
  if (
    note.startsWith('positive -') ||
    combined.includes('wants to sell') ||
    combined.includes('wants to rent') ||
    combined.includes('willing to sell') ||
    combined.includes('open to sell') ||
    combined.includes('open to rent') ||
    combined.includes('callback requested') ||
    combined.includes('agreed to callback') ||
    combined.includes('book an appointment') ||
    combined.includes('price expectations')
  ) {
    return true;
  }

  return false;
}

// Helper to check if a call was answered by a human
export function isCallAnswered(call) {
  const status = (call.status || '').toLowerCase();
  const dur = Number(call.duration_seconds) || 0;
  
  // Only count as answered if human actually spoke (customer-ended or assistant-ended with duration)
  if (status === 'customer-ended-call' || status === 'assistant-ended-call') {
    return dur > 0;
  }
  return false;
}

// Helper to check if dropped / voicemail / unanswered
export function isCallDropOrVoicemail(call) {
  const status = (call.status || '').toLowerCase();
  if (status === 'customer-ended-call' || status === 'assistant-ended-call') {
    return false;
  }
  if (
    status === 'voicemail' || 
    status === 'customer-did-not-answer' || 
    status === 'customer-busy' || 
    status.includes('failed') || 
    status.includes('error') || 
    status.includes('timeout') ||
    status === 'silence-timed-out'
  ) {
    return true;
  }
  const dur = Number(call.duration_seconds) || 0;
  return dur === 0;
}

// Format duration
export function formatDuration(seconds) {
  const sec = Math.round(Number(seconds) || 0);
  if (sec <= 0) return '0s';
  if (sec < 60) return `${sec}s`;
  const m = Math.floor(sec / 60);
  const s = sec % 60;
  return `${m}m ${s}s`;
}

// Format cost
export function formatCurrency(amount) {
  const val = Number(amount) || 0;
  return `$${val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

// Build ISO Date Range from filter parameters with accurate Dubai GST (+04:00) alignment
export function getDateRange({ timeFilter, selectedDate, selectedYear, selectedMonth, selectedWeek, customStartDate, customEndDate }) {
  if (timeFilter === 'All Time') {
    return { start: null, end: null, label: 'All Time (Complete Historical Database)' };
  }

  if (timeFilter === 'Custom') {
    const startStr = customStartDate || selectedDate;
    const endStr = customEndDate || selectedDate || startStr;
    const start = startStr ? `${startStr}T00:00:00+04:00` : null;
    let end = null;
    if (endStr) {
      const d = new Date(endStr + 'T00:00:00Z');
      d.setUTCDate(d.getUTCDate() + 1);
      end = d.toISOString().split('T')[0] + 'T00:00:00+04:00';
    }
    const fmt = (s) => {
      try {
        const parts = s.split('-');
        const dateObj = new Date(Date.UTC(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10)));
        return dateObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
      } catch {
        return s;
      }
    };
    return {
      start,
      end,
      label: startStr && endStr ? `Custom Range · ${fmt(startStr)} – ${fmt(endStr)}` : 'Custom Range'
    };
  }

  if (timeFilter === 'Daily') {
    const todayDubai = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
    const dStr = selectedDate || todayDubai; // dynamically default to present day's live activity
    const start = `${dStr}T00:00:00+04:00`;
    // Next day in Dubai GST
    const d = new Date(dStr + 'T00:00:00Z');
    d.setUTCDate(d.getUTCDate() + 1);
    const end = d.toISOString().split('T')[0] + 'T00:00:00+04:00';
    return { 
      start, 
      end, 
      label: new Date(dStr + 'T12:00:00Z').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }) 
    };
  }

  if (timeFilter === 'Weekly') {
    const year = Number(selectedYear) || 2026;
    const month = Number(selectedMonth) || 10;
    const week = Number(selectedWeek) || 1; // 1..5

    const mStr = String(month).padStart(2, '0');
    let startDay = (week - 1) * 7 + 1;
    let endDay = week * 7;
    const daysInMonth = new Date(Date.UTC(year, month, 0)).getUTCDate();
    if (endDay > daysInMonth) endDay = daysInMonth;

    const start = `${year}-${mStr}-${String(startDay).padStart(2, '0')}T00:00:00+04:00`;
    const endDateObj = new Date(Date.UTC(year, month - 1, endDay + 1));
    const end = endDateObj.toISOString().split('T')[0] + 'T00:00:00+04:00';
    const monthName = new Date(Date.UTC(year, month - 1, 1)).toLocaleDateString('en-US', { month: 'short' });

    return {
      start,
      end,
      label: `${monthName} ${year} • Week ${week} (${monthName} ${startDay}-${endDay})`
    };
  }

  if (timeFilter === 'Monthly') {
    const year = Number(selectedYear) || 2026;
    const month = Number(selectedMonth) || 10;
    const mStr = String(month).padStart(2, '0');
    const start = `${year}-${mStr}-01T00:00:00+04:00`;
    let nextYear = year;
    let nextMonth = month + 1;
    if (nextMonth > 12) {
      nextMonth = 1;
      nextYear++;
    }
    const end = `${nextYear}-${String(nextMonth).padStart(2, '0')}-01T00:00:00+04:00`;
    const monthName = new Date(Date.UTC(year, month - 1, 1)).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
    return {
      start,
      end,
      label: monthName
    };
  }

  return { start: null, end: null, label: 'All Time' };
}

let lastSyncTimestamp = 0;
export async function triggerBackgroundVapiSync(dateStr) {
  const now = Date.now();
  if (now - lastSyncTimestamp < 60000) return;
  lastSyncTimestamp = now;

  try {
    const todayDubai = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
    const target = dateStr || todayDubai;
    const isLocalHost =
      typeof window !== 'undefined' && ['localhost', '127.0.0.1'].includes(window.location.hostname);
    const endpoints = isLocalHost
      ? [`https://dashboard.asquared.ae/dashboard/api_sync_vapi.php?date=${encodeURIComponent(target)}`]
      : [
          `/dashboard/api_sync_vapi.php?date=${encodeURIComponent(target)}`,
          `/api_sync_vapi.php?date=${encodeURIComponent(target)}`,
          `https://dashboard.asquared.ae/dashboard/api_sync_vapi.php?date=${encodeURIComponent(target)}`
        ];
    for (const ep of endpoints) {
      try {
        const res = await fetch(ep);
        if (res.ok) {
          const json = await res.json();
          if (json.success) {
            console.log('[Auto-Sync] Reconciled VAPI calls:', json.synced_to_supabase, 'for date', target);
            break;
          }
        }
      } catch (e) {}
    }
  } catch (err) {}
}

// Fetch exact overview metrics from Supabase via high-performance RPCs (zero synthetic extrapolation)
export async function fetchVoiceOverview(filterParams) {
  const { start, end, label } = getDateRange(filterParams);

  // Auto-reconcile live calls for today in background if viewing Daily mode
  const currentDubaiDate = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
  if (filterParams?.timeFilter === 'Daily' && (!filterParams?.selectedDate || filterParams?.selectedDate === currentDubaiDate)) {
    triggerBackgroundVapiSync(currentDubaiDate);
  }

  const rpcHeaders = {
    'apikey': SUPABASE_KEY,
    'Authorization': `Bearer ${SUPABASE_KEY}`,
    'Content-Type': 'application/json'
  };

  try {
    // Execute server-side aggregate RPCs in parallel
    const [metricsRes, agentsRes, hourlyRes, recentCallsRes] = await Promise.all([
      fetch(`${SUPABASE_PROJECT_URL}/rest/v1/rpc/get_voice_metrics_v2`, {
        method: 'POST',
        headers: rpcHeaders,
        body: JSON.stringify({
          p_start_time: start || null,
          p_end_time: end || null,
          p_assistant_id: null
        })
      }),
      fetch(`${SUPABASE_PROJECT_URL}/rest/v1/rpc/get_voice_agent_summary_v2`, {
        method: 'POST',
        headers: rpcHeaders,
        body: JSON.stringify({
          p_start_time: start || null,
          p_end_time: end || null
        })
      }),
      fetch(`${SUPABASE_PROJECT_URL}/rest/v1/rpc/get_voice_hourly_breakdown_v2`, {
        method: 'POST',
        headers: rpcHeaders,
        body: JSON.stringify({
          p_start_time: start || null,
          p_end_time: end || null,
          p_assistant_id: null
        })
      }),
      // Fetch recent 50 calls for live stream table
      (() => {
        let q = `${SUPABASE_BASE_URL}/vapi_call_logs?select=id,status,duration_seconds,cost_usd,voice_call_status,assistantId,created_at,summary,note,customer_phone,customer_name,recording_url`;
        if (start) q += `&created_at=gte.${encodeURIComponent(start)}`;
        if (end) q += `&created_at=lt.${encodeURIComponent(end)}`;
        q += `&order=created_at.desc.nullslast&limit=50`;
        return fetch(q, { headers: { 'apikey': SUPABASE_KEY, 'Authorization': `Bearer ${SUPABASE_KEY}` } });
      })()
    ]);

    let metrics = metricsRes.ok ? await metricsRes.json() : null;
    const rawSummaries = agentsRes.ok ? await agentsRes.json() : [];
    const hourlyBreakdown = hourlyRes.ok ? await hourlyRes.json() : [];
    const sampleCalls = recentCallsRes.ok ? await recentCallsRes.json() : [];

    if (!metrics && Array.isArray(rawSummaries) && rawSummaries.length > 0) {
      const sumCalls = rawSummaries.reduce((s, r) => s + (Number(r.total_calls) || 0), 0);
      const sumAns = rawSummaries.reduce((s, r) => s + (Number(r.answered_calls) || 0), 0);
      const sumDrop = rawSummaries.reduce((s, r) => s + (Number(r.dropped_calls) || 0), 0);
      const sumQual = rawSummaries.reduce((s, r) => s + (Number(r.qualified_leads) || 0), 0);
      const sumDur = rawSummaries.reduce((s, r) => s + (Number(r.avg_duration_seconds) || 0) * (Number(r.answered_calls) || 0), 0);
      metrics = {
        total_calls: sumCalls,
        answered_calls: sumAns,
        dropped_calls: sumDrop,
        qualified_leads: sumQual,
        avg_duration_seconds: sumAns > 0 ? Math.round(sumDur / sumAns) : 0,
      };
    }
    metrics = metrics || {};

    const agentSummaryMap = {};
    (rawSummaries || []).forEach(s => {
      if (s.assistant_id) agentSummaryMap[s.assistant_id] = s;
    });

    // Format all configured agents data with live exact counts (merging any alias assistant IDs)
    const agentsList = AGENT_IDS.map(id => {
      const conf = AGENTS_CONFIG[id];
      const ids = getAgentAssistantIds(id);
      const matching = ids.map(aid => agentSummaryMap[aid]).filter(Boolean);

      const st = matching.length > 0
        ? matching.reduce((acc, cur) => {
            const curDur = (Number(cur.avg_duration_seconds) || 0) * (Number(cur.answered_calls) || 0);
            const accDur = (Number(acc.avg_duration_seconds) || 0) * (Number(acc.answered_calls) || 0);
            const totalAns = (Number(acc.answered_calls) || 0) + (Number(cur.answered_calls) || 0);
            return {
              total_calls: (Number(acc.total_calls) || 0) + (Number(cur.total_calls) || 0),
              answered_calls: totalAns,
              dropped_calls: (Number(acc.dropped_calls) || 0) + (Number(cur.dropped_calls) || 0),
              qualified_leads: (Number(acc.qualified_leads) || 0) + (Number(cur.qualified_leads) || 0),
              total_cost: (Number(acc.total_cost) || 0) + (Number(cur.total_cost) || 0),
              total_duration_seconds: (Number(acc.total_duration_seconds) || 0) + (Number(cur.total_duration_seconds) || 0),
              avg_duration_seconds: totalAns > 0 ? Math.round((accDur + curDur) / totalAns) : 0,
              is_active_24h: Boolean(acc.is_active_24h || cur.is_active_24h),
              last_call_at: acc.last_call_at || cur.last_call_at
            };
          }, {})
        : {
            total_calls: 0,
            answered_calls: 0,
            dropped_calls: 0,
            qualified_leads: 0,
            total_cost: 0,
            total_duration_seconds: 0,
            avg_duration_seconds: 0,
            is_active_24h: false,
            last_call_at: null
          };

      const agentCalls = Number(st.total_calls) || 0;
      const agentConnected = Number(st.answered_calls) || 0;
      const agentDropped = Number(st.dropped_calls) || 0;
      const agentQualified = Number(st.qualified_leads) || 0;
      const cvr = agentCalls > 0 ? ((agentQualified / agentCalls) * 100).toFixed(1) + '%' : '0.0%';
      const agentCost = Number(st.total_cost) || 0;
      const costPerLead = agentQualified > 0 ? `$${(agentCost / agentQualified).toFixed(2)}` : (agentCalls > 0 ? `$${(agentCost / agentCalls).toFixed(2)}` : '$0.00');

      return {
        ...conf,
        calls: agentCalls.toLocaleString(),
        rawCalls: agentCalls,
        connected: agentConnected.toLocaleString(),
        rawConnected: agentConnected,
        drops: agentDropped.toLocaleString(),
        rawDrops: agentDropped,
        qualified: agentQualified,
        cvr,
        cost: costPerLead,
        totalCost: `$${agentCost.toFixed(2)}`,
        avgDuration: formatDuration(st.avg_duration_seconds),
        status: st.is_active_24h ? 'Active' : 'Idle',
        isActive24h: Boolean(st.is_active_24h),
        lastCallAt: st.last_call_at
      };
    });

    const totalCalls = Number(metrics.total_calls) || 0;
    const answeredCalls = Number(metrics.answered_calls) || 0;
    const drops = Number(metrics.dropped_calls) || 0;
    const qualifiedLeads = Number(metrics.qualified_leads) || 0;
    const totalCost = Number(metrics.total_cost) || 0;
    const avgDuration = Number(metrics.avg_duration_seconds) || 0;

    return {
      label,
      totalCalls: totalCalls.toLocaleString(),
      rawTotalCalls: totalCalls,
      answeredCalls: answeredCalls.toLocaleString(),
      rawAnsweredCalls: answeredCalls,
      drops: drops.toLocaleString(),
      rawDrops: drops,
      qualifiedLeads: qualifiedLeads.toLocaleString(),
      rawQualifiedLeads: qualifiedLeads,
      avgDuration: formatDuration(avgDuration),
      rawAvgDuration: avgDuration,
      answerRate: `${metrics.answer_rate || 0}%`,
      dropRate: `${metrics.drop_rate || 0}%`,
      qualificationRate: `${metrics.qualification_rate || 0}%`,
      totalCost: formatCurrency(totalCost),
      agents: agentsList,
      hourlyBreakdown,
      sampleCalls
    };
  } catch (err) {
    console.error('Error fetching voice overview via RPC:', err);
    throw err;
  }
}

async function fetchWithRetry(url, options = {}, retries = 1) {
  let lastErr;
  for (let attempt = 0; attempt <= retries; attempt++) {
    try {
      const res = await fetch(url, options);
      if (res.ok || res.status < 500) return res;
      lastErr = new Error(`HTTP ${res.status}`);
    } catch (err) {
      lastErr = err;
    }
    if (attempt < retries) {
      await new Promise((r) => setTimeout(r, 300 * (attempt + 1)));
    }
  }
  throw lastErr || new Error('Request failed');
}

// Fetch detailed 360 data for a specific agent with full-scope hero KPIs and resilient fallbacks
export async function fetchVoiceAgent360(assistantId, filterParams, page = 1, pageSize = 25, search = '', statusFilter = 'ALL') {
  const conf = AGENTS_CONFIG[assistantId] || AGENTS_CONFIG['682cf6ae-23fd-44f3-a4a3-756998cd62c1'];
  const { start, end, label } = getDateRange(filterParams);

  const rpcHeaders = {
    'apikey': SUPABASE_KEY,
    'Authorization': `Bearer ${SUPABASE_KEY}`,
    'Content-Type': 'application/json'
  };

  const headers = {
    'apikey': SUPABASE_KEY,
    'Authorization': `Bearer ${SUPABASE_KEY}`,
    'Range-Unit': 'items',
    'Prefer': 'count=exact'
  };

  const assistantIds = getAgentAssistantIds(assistantId);
  const assistantFilter = assistantIds.length > 1
    ? `assistantId=in.(${assistantIds.map(encodeURIComponent).join(',')})`
    : `assistantId=eq.${encodeURIComponent(assistantId)}`;

  // Build paginated call logs query
  let queryUrl = `${SUPABASE_BASE_URL}/vapi_call_logs?${assistantFilter}&select=id,created_at,customer_name,customer_phone,duration_seconds,status,voice_call_status,cost_usd,recording_url,transcript,summary,note`;
  if (start) queryUrl += `&created_at=gte.${encodeURIComponent(start)}`;
  if (end) queryUrl += `&created_at=lt.${encodeURIComponent(end)}`;

  if (search && search.trim()) {
    const q = search.trim();
    queryUrl += `&or=(customer_phone.ilike.*${encodeURIComponent(q)}*,customer_name.ilike.*${encodeURIComponent(q)}*)`;
  }

  if (statusFilter === 'QUALIFIED') {
    queryUrl += `&voice_call_status=ilike.*awaiting*`;
  } else if (statusFilter === 'VOICEMAIL') {
    queryUrl += `&status=eq.voicemail`;
  } else if (statusFilter === 'BUSY') {
    queryUrl += `&status=eq.customer-busy`;
  } else if (statusFilter === 'ANSWERED') {
    queryUrl += `&duration_seconds=gt.0`;
  }

  const offset = (page - 1) * pageSize;
  queryUrl += `&order=created_at.desc.nullslast&limit=${pageSize}&offset=${offset}`;

  const [scopeResult, allTimeResult, callsResult] = await Promise.allSettled([
    fetchWithRetry(`${SUPABASE_PROJECT_URL}/rest/v1/rpc/get_voice_metrics_v2`, {
      method: 'POST',
      headers: rpcHeaders,
      body: JSON.stringify({
        p_start_time: start || null,
        p_end_time: end || null,
        p_assistant_id: assistantId
      })
    }),
    fetchWithRetry(`${SUPABASE_PROJECT_URL}/rest/v1/rpc/get_voice_metrics_v2`, {
      method: 'POST',
      headers: rpcHeaders,
      body: JSON.stringify({
        p_start_time: null,
        p_end_time: null,
        p_assistant_id: assistantId
      })
    }),
    fetchWithRetry(queryUrl, { headers })
  ]);

  const scopeOk = scopeResult.status === 'fulfilled' && scopeResult.value.ok;
  const allTimeOk = allTimeResult.status === 'fulfilled' && allTimeResult.value.ok;
  const callsOk = callsResult.status === 'fulfilled' && callsResult.value.ok;

  if (!scopeOk && !allTimeOk && !callsOk) {
    throw new Error('Unable to reach Supabase voice telemetry.');
  }

  let scopeMetrics = scopeOk ? await scopeResult.value.json().catch(() => ({})) : {};
  const allTimeMetrics = allTimeOk ? await allTimeResult.value.json().catch(() => ({})) : {};

  let calls = [];
  let totalFilteredCalls = 0;
  if (callsOk) {
    calls = await callsResult.value.json().catch(() => []);
    const contentRange = callsResult.value.headers.get('Content-Range') || '';
    const match = contentRange.match(/\/(\d+)/);
    totalFilteredCalls = match ? parseInt(match[1], 10) : calls.length;
  }

  // Fallback: if scope RPC failed, compute safe metrics from direct table count/sample
  if (!scopeOk && callsOk) {
    const answered = calls.filter(isCallAnswered).length;
    const qualified = calls.filter(isQualifiedLead).length;
    const totalCost = calls.reduce((acc, c) => acc + (Number(c.cost_usd) || 0), 0);
    const totalDur = calls.reduce((acc, c) => acc + (Number(c.duration_seconds) || 0), 0);
    const denom = totalFilteredCalls || calls.length || 1;
    scopeMetrics = {
      total_calls: totalFilteredCalls,
      answered_calls: answered,
      qualified_leads: qualified,
      total_cost: Number(totalCost.toFixed(2)),
      avg_duration_seconds: calls.length ? Math.round(totalDur / calls.length) : 0,
      answer_rate: Number(((answered / denom) * 100).toFixed(1)),
      qualification_rate: Number(((qualified / denom) * 100).toFixed(1)),
    };
  }

  return {
    agent: {
      ...conf,
      allTimeTotal: Number(allTimeMetrics.total_calls) || Number(scopeMetrics.total_calls) || 0,
      allTimeCost: Number(allTimeMetrics.total_cost) || 0
    },
    label,
    calls,
    totalCalls: totalFilteredCalls,
    metrics: scopeMetrics,
    page,
    pageSize,
    totalPages: Math.max(1, Math.ceil(totalFilteredCalls / pageSize)),
    degraded: !scopeOk || !callsOk
  };
}

// Helper to extract known tower names or spoken location from call summary / DB fields
function extractBuildingContext(dbBuilding, dbArea, summary) {
  const combined = (summary || '').toLowerCase();

  if (combined.includes('act 1 act 2') || combined.includes('act one act two')) {
    return { building: 'Act One Act Two Tower 1', area: 'Burj Khalifa' };
  }
  if (combined.includes('peninsula 1')) {
    return { building: 'Peninsula 1', area: 'Business Bay' };
  }
  if (combined.includes('paramount tower')) {
    return { building: 'Paramount Tower Hotel & Residences', area: 'Business Bay' };
  }
  if (combined.includes('azizi shista') || combined.includes('azizi shaista')) {
    return { building: 'Azizi Shaista Residence', area: 'Al Furjan' };
  }
  if (combined.includes('cordoba palace')) {
    return { building: 'Cordoba Palace', area: 'Cordoba Palace' };
  }
  if (combined.includes('29 blvd') || combined.includes('29 boulevard')) {
    return { building: '29 Boulevard Tower 1', area: 'Burj Khalifa' };
  }
  if (combined.includes('upper crest')) {
    return { building: 'Upper Crest', area: 'Downtown Dubai' };
  }
  if (combined.includes('elite business bay')) {
    return { building: 'Elite Business Bay Residence', area: 'Business Bay' };
  }
  if (combined.includes('jules residence')) {
    return { building: 'Jules Residence', area: 'Arjan' };
  }
  if (combined.includes('moss tower') || combined.includes('mas tower')) {
    return { building: 'MAS Tower', area: 'Dubai' };
  }
  if (combined.includes('sol bay')) {
    return { building: 'Sol Bay', area: 'Business Bay' };
  }
  if (combined.includes('star\'s tower') || combined.includes('starz tower')) {
    return { building: 'Starz Tower 2', area: 'Al Furjan' };
  }

  const locFromSummary = (() => {
    const m = (summary || '').match(/(?:apartment|apartments|unit|units|property|villa|townhouse|bedroom[s]?)\s+(?:at|in|on)\s+([A-Z0-9][A-Za-z0-9\s&'-]{1,30}?(?:,\s*[A-Z][A-Za-z0-9\s&'-]{1,25}?)?)(?=\s+(?:for|with|asking|priced|valued|to|and)\b|\s*[.,]|$)/);
    if (!m || !m[1]) return null;
    const extracted = m[1].trim().replace(/,\s*$/, '');
    const parts = extracted.split(',').map((s) => s.trim()).filter(Boolean);
    return {
      building: parts[0] || extracted,
      area: parts[1] || 'Dubai'
    };
  })();

  const cleanDbBuilding = (dbBuilding || '').trim();
  const isGenericBuilding = !cleanDbBuilding || cleanDbBuilding.length <= 2 || /^\d+$/.test(cleanDbBuilding) || ['dubai', 'abu dhabi', 'uae'].includes(cleanDbBuilding.toLowerCase());
  const dbMentionedInSummary = !isGenericBuilding && combined.replace(/[^a-z0-9]/g, '').includes(cleanDbBuilding.toLowerCase().replace(/[^a-z0-9]/g, ''));

  if (!isGenericBuilding && (dbMentionedInSummary || !locFromSummary)) {
    const cleanDbArea = (dbArea || '').trim();
    const area = cleanDbArea.length > 2 && !/^\d+$/.test(cleanDbArea) ? cleanDbArea : 'Dubai';
    return { building: cleanDbBuilding, area, matchedSummary: dbMentionedInSummary };
  }

  if (locFromSummary) {
    return { ...locFromSummary, matchedSummary: false };
  }

  const a = dbArea && dbArea.length > 2 && !/^\d+$/.test(dbArea) ? dbArea : 'Dubai';
  return { building: 'Dubai Property', area: a, matchedSummary: false };
}

function matchOwnerRecord(ownerList, customerName, summaryText) {
  if (!Array.isArray(ownerList) || ownerList.length === 0) return {};

  const tokens = (customerName || '')
    .toLowerCase()
    .split(/\s+/)
    .filter((t) => t.length >= 3);

  let candidates = ownerList;
  if (tokens.length > 0) {
    const nameMatches = ownerList.filter((o) => {
      const fullLower = (o.full_name || '').toLowerCase();
      return fullLower && tokens.some((tok) => fullLower.includes(tok));
    });
    if (nameMatches.length === 0) {
      // Do not attach an unrelated owner record when phone numbers are shared
      return {};
    }
    candidates = nameMatches;
  }

  const cleanSummary = (summaryText || '').toLowerCase().replace(/[^a-z0-9]/g, '');
  const summaryRaw = (summaryText || '').toLowerCase();

  return (
    candidates.find((o) => {
      const b = (o.building_name || '').trim();
      if (!b || b.length <= 2 || b.toLowerCase() === 'dubai') return false;
      return cleanSummary.includes(b.toLowerCase().replace(/[^a-z0-9]/g, ''));
    }) ||
    candidates.find((o) => o.unit_number && summaryRaw.includes(String(o.unit_number).toLowerCase())) ||
    candidates.find((o) => o.building_name && !['dubai', 'abu dhabi'].includes(o.building_name.trim().toLowerCase())) ||
    candidates[0] ||
    {}
  );
}

function extractSpokenName(summary) {
  const match = (summary || '').match(/The owner,\s+([A-Z][a-zA-Z'-]{2,24}),/);
  return match ? match[1].trim() : '';
}

function formatSummaryExcerpt(summary) {
  const clean = (summary || '').replace(/\s+/g, ' ').trim();
  if (!clean) return 'Owner expressed interest during AI Voice call. Follow-up required.';
  if (clean.length <= 210) return clean;

  const slice = clean.slice(0, 210);
  const lastPeriod = slice.lastIndexOf('. ');
  if (lastPeriod >= 90) {
    return slice.slice(0, lastPeriod + 1);
  }
  const lastSpace = slice.lastIndexOf(' ');
  return `${lastSpace > 0 ? slice.slice(0, lastSpace) : slice}...`;
}

const IMMEDIATE_NEGATIVE_SUMMARY_PHRASES = [
  'not interested',
  'no interest',
  'not open to selling or',
  'not open to selling at',
  'disinterest',
  'declined a follow-up',
  'declined a call',
  'refused to proceed',
  'cease further contact',
  'no immediate next action',
  'no further action is required',
  'not successfully reached',
  'no verbal response',
  'could not be determined',
  'could not be ascertained',
  'remains unknown',
  'language barrier',
  'did not state their interest',
  'failed to identify',
  'denied owning',
  'wrong number',
  'voicemail',
  'not reached directly',
  'complaint',
  'removed from',
  'do not call',
  'already sold their property',
  'no longer interested',
  'no longer owns',
  'ended abruptly before'
];

// Fetch Live Actionable Hot Leads from Supabase vapi_call_logs joined with owner_intelligence_leads
// Strictly filters for genuinely answered AI Voice calls where the summary confirms intent and next action
export async function fetchImmediateActivities() {
  const headers = {
    'apikey': SUPABASE_KEY,
    'Authorization': `Bearer ${SUPABASE_KEY}`
  };

  try {
    // Load locally marked completed leads
    const localCompletedSet = new Set();
    try {
      const raw = typeof window !== 'undefined' ? localStorage.getItem('completed_action_leads') : null;
      if (raw) {
        const arr = JSON.parse(raw);
        arr.forEach(id => localCompletedSet.add(id));
      }
    } catch (e) {
      console.warn('Could not read completed_action_leads from localStorage:', e);
    }

    // 1. Fetch genuinely answered calls (>= 20s, human conversation ended) with verified AI call summaries
    const answeredFilter = 'status=in.(customer-ended-call,assistant-ended-call)&duration_seconds=gte.20&summary=not.is.null';
    const intentOrFilter = 'or=(summary.ilike.*confirmed interest*,summary.ilike.*open to selling*,summary.ilike.*open to rent*,summary.ilike.*open to both*,summary.ilike.*interested in selling*,summary.ilike.*interested in renting*,summary.ilike.*interested in leasing*,summary.ilike.*wants to sell*,summary.ilike.*wants to rent*,voice_call_status.ilike.*Awaiting*)';

    const [intentRes, recentAnsweredRes] = await Promise.all([
      fetch(`${SUPABASE_BASE_URL}/vapi_call_logs?${answeredFilter}&${intentOrFilter}&order=created_at.desc&limit=100`, { headers }),
      fetch(`${SUPABASE_BASE_URL}/vapi_call_logs?${answeredFilter}&order=created_at.desc&limit=100`, { headers })
    ]);

    const intentCalls = intentRes.ok ? await intentRes.json() : [];
    const recentAnsweredCalls = recentAnsweredRes.ok ? await recentAnsweredRes.json() : [];

    const seenIds = new Set();
    const rawList = [];
    for (const c of [...intentCalls, ...recentAnsweredCalls]) {
      if (!seenIds.has(c.id)) {
        seenIds.add(c.id);
        rawList.push(c);
      }
    }

    rawList.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));

    // 2. Strict Call-Level Qualification: answered human call + summary-verified intent + intervention required
    const qualifiedCalls = [];
    const seenPhones = new Set();

    for (const c of rawList) {
      if (localCompletedSet.has(c.id)) {
        continue;
      }

      if (!isCallAnswered(c) || (Number(c.duration_seconds) || 0) < 20) {
        continue;
      }

      const summary = (c.summary || '').trim();
      const vStatus = (c.voice_call_status || '').trim();
      const summaryLower = summary.toLowerCase();
      const vStatusLower = vStatus.toLowerCase();

      if (summary.length < 25) {
        continue;
      }

      // Exclude if marked completed / no-action / unreached in CRM status
      if (
        vStatusLower.includes('completed') ||
        vStatusLower.includes('broker handled') ||
        vStatusLower.includes('action completed') ||
        vStatusLower.includes('no action') ||
        vStatusLower.includes('did_not_answer')
      ) {
        continue;
      }

      // Skip if a newer substantive answered conversation already superseded this call
      const hasSubsequentAnsweredCall = rawList.some((other) => {
        if (other.id === c.id || !other.customer_phone || other.customer_phone !== c.customer_phone) {
          return false;
        }
        if (new Date(other.created_at) <= new Date(c.created_at)) {
          return false;
        }
        if (!isCallAnswered(other) || (Number(other.duration_seconds) || 0) < 35) {
          return false;
        }
        const otherSum = (other.summary || '').toLowerCase();
        return !otherSum.includes('not successfully reached') && !otherSum.includes('no verbal response');
      });
      if (hasSubsequentAnsweredCall) {
        continue;
      }

      // Reject negative, unreached, language-barrier, or no-action outcomes based on actual call summary
      if (IMMEDIATE_NEGATIVE_SUMMARY_PHRASES.some((phrase) => summaryLower.includes(phrase))) {
        continue;
      }

      // Confirm actual sale/rental intent strictly from this call's AI summary (not stale contact notes)
      const hasIntent = (
        summaryLower.includes('confirmed interest') ||
        summaryLower.includes('confirmed they are open to') ||
        summaryLower.includes('indicated they are open to') ||
        summaryLower.includes('interested in selling') ||
        summaryLower.includes('interested in renting') ||
        summaryLower.includes('interested in leasing') ||
        summaryLower.includes('open to selling') ||
        summaryLower.includes('open to renting') ||
        summaryLower.includes('open to leasing') ||
        summaryLower.includes('open to both selling') ||
        summaryLower.includes('open to offer') ||
        summaryLower.includes('wants to sell') ||
        summaryLower.includes('wants to rent') ||
        summaryLower.includes('renting it out') ||
        summaryLower.includes('ready to buy') ||
        summaryLower.includes('ready to sell')
      );

      // Confirm broker follow-up / human intervention is needed
      const needsIntervention = (
        summaryLower.includes('senior consultant') ||
        summaryLower.includes('consultant') ||
        summaryLower.includes('callback') ||
        summaryLower.includes('call back') ||
        summaryLower.includes('follow up') ||
        summaryLower.includes('follow-up') ||
        summaryLower.includes('whatsapp') ||
        summaryLower.includes('meeting') ||
        summaryLower.includes('advisor') ||
        summaryLower.includes('call the owner') ||
        summaryLower.includes('call him') ||
        summaryLower.includes('call her') ||
        summaryLower.includes('contact the owner') ||
        summaryLower.includes('reach out') ||
        summaryLower.includes('scheduled to call')
      );

      if (hasIntent && needsIntervention) {
        const phoneKey = c.customer_phone || c.id;
        if (!seenPhones.has(phoneKey)) {
          seenPhones.add(phoneKey);
          qualifiedCalls.push(c);
        }
      }
    }

    if (qualifiedCalls.length === 0) return [];

    // Limit to top 6 most actionable hot leads
    const topCalls = qualifiedCalls.slice(0, 6);

    // 3. Fetch owner intelligence details for matching customer phone numbers
    const phones = topCalls.map(c => c.customer_phone).filter(Boolean);
    const ownersMap = {};
    if (phones.length > 0) {
      try {
        const encodedPhones = phones.map(p => encodeURIComponent(p)).join(',');
        const ownersRes = await fetch(
          `${SUPABASE_BASE_URL}/owner_intelligence_leads?phone_normalized=in.(${encodedPhones})&select=full_name,building_name,unit_number,master_area,reported_property_type,phone_normalized`,
          { headers }
        );
        if (ownersRes.ok) {
          const owners = await ownersRes.json();
          (owners || []).forEach(o => {
            if (o.phone_normalized) {
              if (!ownersMap[o.phone_normalized]) {
                ownersMap[o.phone_normalized] = [];
              }
              ownersMap[o.phone_normalized].push(o);
            }
          });
        }
      } catch (err) {
        console.warn('Could not join owner_intelligence_leads:', err);
      }
    }

    // 4. Format into actionable hot lead cards grounded strictly in the answered call
    return topCalls.map((c) => {
      const ownerList = ownersMap[c.customer_phone] || [];
      const owner = matchOwnerRecord(ownerList, c.customer_name, c.summary);

      const agentName = resolveAssistantName(c.assistantId);
      const durSec = Number(c.duration_seconds) || 0;
      const durStr = durSec > 0 ? formatDuration(durSec) : '';

      const ctx = extractBuildingContext(owner.building_name, owner.master_area, c.summary);
      const buildingName = ctx.building;
      const masterArea = ctx.area;
      const sameDbProperty = owner.building_name && buildingName.toLowerCase() === owner.building_name.trim().toLowerCase();
      const unitNumber = sameDbProperty && owner.unit_number && !String(owner.unit_number).includes('Joy') && String(owner.unit_number) !== '1' ? owner.unit_number : '';
      const ownerName = c.customer_name || owner.full_name || extractSpokenName(c.summary) || 'Property Owner';

      const title = `${buildingName}${unitNumber ? ` · Unit ${unitNumber}` : ''}`;
      const subtitle = `${ownerName} · ${masterArea}`;

      const summaryLower = (c.summary || '').toLowerCase();
      const mentionsSell = /\bsell(?:ing)?\b|\bsale\b/.test(summaryLower);
      const mentionsRent = /\brent(?:ing|al)?\b|\bleas(?:e|ing)?\b/.test(summaryLower);

      let badge = 'Action Required';
      let badgeStyle = 'bg-amber-500/15 text-amber-300 border-amber-500/30';
      let actionType = 'Follow-up';

      if (summaryLower.includes('whatsapp')) {
        badge = 'WhatsApp Follow-Up';
        badgeStyle = 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30';
        actionType = 'WhatsApp';
      } else if (summaryLower.includes('meeting')) {
        badge = 'Meeting Requested';
        badgeStyle = 'bg-purple-500/15 text-purple-300 border-purple-500/30';
        actionType = 'Meeting';
      } else if (/\bcallback\b|\bcall back\b|scheduled to call|\bafter \d/.test(summaryLower)) {
        badge = 'Urgent Callback';
        badgeStyle = 'bg-amber-500/15 text-amber-300 border-amber-500/30';
        actionType = 'Callback';
      } else if (mentionsSell && mentionsRent) {
        badge = 'Open to Sell / Rent';
        badgeStyle = 'bg-sky-500/15 text-sky-300 border-sky-500/30';
        actionType = 'Sale / Rent Mandate';
      } else if (mentionsSell) {
        badge = 'Ready to Sell';
        badgeStyle = 'bg-rose-500/15 text-rose-300 border-rose-500/30';
        actionType = 'Sale Mandate';
      } else if (mentionsRent) {
        badge = 'Ready to Rent';
        badgeStyle = 'bg-teal-500/15 text-teal-300 border-teal-500/30';
        actionType = 'Rent Mandate';
      }

      const description = formatSummaryExcerpt(c.summary);

      // Relative time calculation
      let time = 'Recently';
      if (c.created_at) {
        const diffMs = Date.now() - new Date(c.created_at).getTime();
        const diffMins = Math.floor(diffMs / 60000);
        if (diffMins < 1) time = 'Just now';
        else if (diffMins < 60) time = `${diffMins} mins ago`;
        else {
          const diffHours = Math.floor(diffMins / 60);
          if (diffHours < 24) time = `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
          else {
            const diffDays = Math.floor(diffHours / 24);
            time = `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
          }
        }
      }

      const cleanPhone = (c.customer_phone || '').replace(/[^0-9]/g, '');

      return {
        id: c.id,
        title,
        subtitle,
        ownerName,
        building: buildingName,
        unit: unitNumber,
        area: masterArea,
        badge,
        badgeStyle,
        actionType,
        actionStatus: 'Pending Action',
        statusLabel: 'No action performed yet',
        description,
        time,
        agent: durStr ? `${agentName} · ${durStr}` : agentName,
        targetTab: 'voice',
        actionLabel: 'Open Voice 360',
        recordingUrl: c.recording_url,
        phone: c.customer_phone,
        cleanPhone
      };
    });
  } catch (err) {
    console.error('Error in fetchImmediateActivities:', err);
    return [];
  }
}

let _cachedTotalLeads = null;
let _lastFetchedLeadsTime = 0;
const LEADS_CACHE_TTL = 10 * 60 * 1000; // 10 minutes

// Fetch total live non-duplicate leads / verified owners count from Supabase using fast planned count
export async function fetchTotalLeadsCount() {
  const now = Date.now();
  if (_cachedTotalLeads && (now - _lastFetchedLeadsTime < LEADS_CACHE_TTL)) {
    return _cachedTotalLeads;
  }

  const headers = {
    'apikey': SUPABASE_KEY,
    'Authorization': `Bearer ${SUPABASE_KEY}`,
    'Prefer': 'count=planned'
  };

  try {
    const res = await fetch(`${SUPABASE_BASE_URL}/owners_data?limit=1`, { headers });
    const contentRange = res.headers.get('Content-Range') || '';
    const match = contentRange.match(/\/(\d+)/);
    if (match && match[1]) {
      const count = parseInt(match[1], 10);
      _cachedTotalLeads = count;
      _lastFetchedLeadsTime = now;
      return count;
    }
  } catch (err) {
    console.warn('Failed to fetch planned count from owners_data:', err);
  }

  return 3042722;
}

// Mark a lead as completed manually by broker and persist across sessions and database
export async function markLeadAsCompleted(callId, phone) {
  if (!callId) return false;

  // 1. Immediately persist to localStorage for instant local retention across page reloads
  try {
    if (typeof window !== 'undefined') {
      const raw = localStorage.getItem('completed_action_leads');
      let completed = raw ? JSON.parse(raw) : [];
      if (!completed.includes(callId)) {
        completed.push(callId);
        localStorage.setItem('completed_action_leads', JSON.stringify(completed));
      }
    }
  } catch (err) {
    console.warn('LocalStorage write failed:', err);
  }

  // 2. Persist to Supabase database via secure RPC
  try {
    const res = await fetch(`${SUPABASE_PROJECT_URL}/rest/v1/rpc/mark_lead_completed`, {
      method: 'POST',
      headers: {
        'apikey': SUPABASE_KEY,
        'Authorization': `Bearer ${SUPABASE_KEY}`,
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ p_call_id: callId })
    });
    return res.ok;
  } catch (err) {
    console.warn('Supabase mark_lead_completed failed:', err);
    return false;
  }
}

let _realtimeClient = null;

function getRealtimeClient() {
  if (!_realtimeClient) {
    _realtimeClient = createClient(SUPABASE_PROJECT_URL, SUPABASE_KEY, {
      realtime: {
        params: {
          eventsPerSecond: 10
        }
      }
    });
  }
  return _realtimeClient;
}

/**
 * Subscribe to live telephony call events via Supabase Realtime WebSocket.
 * Throttles burst events with a 350ms buffer and notifies listeners.
 * Returns an unsubscribe cleanup function.
 */
export function subscribeToVoiceTelemetry(onEvents) {
  try {
    const client = getRealtimeClient();
    let buffer = [];
    let timer = null;

    const flush = () => {
      if (buffer.length > 0 && typeof onEvents === 'function') {
        const batch = [...buffer];
        buffer = [];
        onEvents(batch);
      }
    };

    const channelName = 'voice_telemetry_' + Math.random().toString(36).slice(2, 9);
    const channel = client
      .channel(channelName)
      .on('postgres_changes', { event: '*', schema: 'public', table: 'vapi_call_logs' }, (payload) => {
        buffer.push(payload);
        if (!timer) {
          timer = setTimeout(() => {
            timer = null;
            flush();
          }, 350);
        }
      })
      .subscribe((status, err) => {
        if (err) {
          console.warn('[Realtime Telemetry] Connection status:', status, err.message);
        }
      });

    return () => {
      if (timer) clearTimeout(timer);
      client.removeChannel(channel);
    };
  } catch (err) {
    console.warn('[Realtime Telemetry] Failed to initiate subscription:', err);
    return () => {};
  }
}

function classifyCallOutcome(voiceStatus, summary, v2Outcome) {
  const vs = String(voiceStatus || '').toLowerCase();
  const sum = String(summary || '').toLowerCase();
  const o2 = String(v2Outcome || '').toLowerCase();

  if (
    o2 === 'qualified' ||
    vs.includes('awaiting availability') ||
    vs.includes('create buyers lead') ||
    vs.includes('broker handled') ||
    ((sum.includes('interested') || sum.includes('willing to sell') || sum.includes('willing to rent')) &&
      !sum.includes('not interested') &&
      !sum.includes('declined') &&
      !sum.includes('no longer interested'))
  ) {
    return { category: 'qualified', label: 'Qualified' };
  }

  if (
    o2 === 'callback_requested' ||
    vs.includes('callback') ||
    sum.includes('call back') ||
    sum.includes('callback') ||
    sum.includes('call later') ||
    sum.includes('busy right now')
  ) {
    return { category: 'call_later', label: 'Call Later' };
  }

  if (
    o2 === 'not_interested' ||
    o2 === 'opt_out' ||
    vs.includes('no action') ||
    sum.includes('not interested') ||
    sum.includes('declined') ||
    sum.includes('no longer interested')
  ) {
    return { category: 'not_interested', label: 'Not Interested' };
  }

  if (
    o2 === 'no_answer' ||
    o2 === 'busy' ||
    o2 === 'voicemail' ||
    vs.includes('no answer') ||
    vs === 'did_not_answer'
  ) {
    return { category: 'no_answer', label: 'No Answer' };
  }

  return { category: 'other', label: voiceStatus || v2Outcome || 'Completed' };
}

/**
 * Fetch playable call recordings from vapi_call_logs (V1) and call_attempts (V2)
 * filtered by active date range and outcome category.
 */
export async function fetchCallRecordings(filterParams, outcomeFilter = 'all', limit = 60) {
  const { start, end } = getDateRange(filterParams || {});
  const fetchLimit = outcomeFilter === 'all' ? limit : Math.max(limit * 3, 180);

  let v1Query =
    `${SUPABASE_BASE_URL}/vapi_call_logs?select=id,assistantId,customer_phone,customer_name,duration_seconds,status,voice_call_status,recording_url,summary,created_at` +
    `&recording_url=ilike.*supabase.co/storage*&order=created_at.desc.nullslast&limit=${fetchLimit}`;

  if (start) v1Query += `&created_at=gte.${encodeURIComponent(start)}`;
  if (end) v1Query += `&created_at=lt.${encodeURIComponent(end)}`;

  if (outcomeFilter === 'qualified') {
    v1Query += `&or=(voice_call_status.ilike.*Awaiting%20availability*,voice_call_status.ilike.*Create%20buyers%20lead*,voice_call_status.ilike.*Broker%20Handled*,summary.ilike.*interested*)`;
  } else if (outcomeFilter === 'call_later') {
    v1Query += `&or=(voice_call_status.ilike.*callback*,summary.ilike.*callback*,summary.ilike.*call%20back*,summary.ilike.*call%20later*)`;
  } else if (outcomeFilter === 'not_interested') {
    v1Query += `&or=(voice_call_status.ilike.*no%20action*,summary.ilike.*not%20interested*,summary.ilike.*declined*)`;
  } else if (outcomeFilter === 'no_answer') {
    v1Query += `&or=(voice_call_status.ilike.*No%20answer*,voice_call_status.eq.did_not_answer)`;
  }

  let v2Query =
    `${SUPABASE_BASE_URL}/call_attempts?select=id,provider_call_id,agent_id,duration_seconds,outcome,qualification_notes,recording_url,initiated_at` +
    `&recording_url=not.is.null&recording_url=neq.&order=initiated_at.desc.nullslast&limit=${limit}`;

  if (start) v2Query += `&initiated_at=gte.${encodeURIComponent(start)}`;
  if (end) v2Query += `&initiated_at=lt.${encodeURIComponent(end)}`;

  if (outcomeFilter === 'qualified') {
    v2Query += `&outcome=eq.qualified`;
  } else if (outcomeFilter === 'call_later') {
    v2Query += `&outcome=eq.callback_requested`;
  } else if (outcomeFilter === 'not_interested') {
    v2Query += `&outcome=in.(not_interested,opt_out)`;
  } else if (outcomeFilter === 'no_answer') {
    v2Query += `&outcome=in.(no_answer,busy,voicemail)`;
  }

  const headers = {
    apikey: SUPABASE_KEY,
    Authorization: `Bearer ${SUPABASE_KEY}`,
  };

  const [v1Res, v2Res] = await Promise.all([
    fetch(v1Query, { headers }).then((r) => (r.ok ? r.json() : [])).catch(() => []),
    fetch(v2Query, { headers }).then((r) => (r.ok ? r.json() : [])).catch(() => []),
  ]);

  const byUrl = new Map();

  for (const row of Array.isArray(v1Res) ? v1Res : []) {
    if (!row?.recording_url) continue;
    const classified = classifyCallOutcome(row.voice_call_status, row.summary, null);
    if (outcomeFilter !== 'all' && classified.category !== outcomeFilter) continue;
    const agentCfg = AGENTS_CONFIG[row.assistantId];
    byUrl.set(row.recording_url, {
      id: row.id,
      customerName: row.customer_name || null,
      customerPhone: row.customer_phone || 'Unknown',
      agentName: agentCfg?.name || 'Voice Agent',
      durationSeconds: Number(row.duration_seconds || 0),
      createdAt: row.created_at,
      recordingUrl: row.recording_url,
      outcomeCategory: classified.category,
      outcomeLabel: classified.label,
    });
  }

  for (const row of Array.isArray(v2Res) ? v2Res : []) {
    if (!row?.recording_url || byUrl.has(row.recording_url)) continue;
    const classified = classifyCallOutcome(null, row.qualification_notes, row.outcome);
    if (outcomeFilter !== 'all' && classified.category !== outcomeFilter) continue;
    const agentCfg = AGENTS_CONFIG[row.agent_id];
    byUrl.set(row.recording_url, {
      id: row.provider_call_id || row.id,
      customerName: null,
      customerPhone: 'V2 Lead Call',
      agentName: agentCfg?.name || row.agent_id || 'Voice Agent',
      durationSeconds: Number(row.duration_seconds || 0),
      createdAt: row.initiated_at,
      recordingUrl: row.recording_url,
      outcomeCategory: classified.category,
      outcomeLabel: classified.label,
    });
  }

  return Array.from(byUrl.values())
    .sort((a, b) => new Date(b.createdAt || 0).getTime() - new Date(a.createdAt || 0).getTime())
    .slice(0, limit);
}

function classifyDirectoryAttempt(row) {
  const st = (row.status || '').toLowerCase();
  const base = classifyCallOutcome(row.voice_call_status, '', row.summary || row.note || '');
  if (base.category !== 'other') return base;
  if (st === 'voicemail') return { category: 'voicemail', label: 'Voicemail' };
  if (st === 'customer-busy') return { category: 'busy', label: 'Busy' };
  if (st === 'customer-did-not-answer' || st === 'silence-timed-out') {
    return { category: 'no_answer', label: 'No Answer' };
  }
  if (Number(row.duration_seconds) > 0) return { category: 'answered', label: 'Answered' };
  return { category: 'no_answer', label: 'No Answer' };
}

function resolveDirectoryDateBounds(datePreset, startDate, endDate) {
  const dubaiNow = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
  const addDays = (ymd, delta) => {
    const [y, m, d] = ymd.split('-').map(Number);
    const dt = new Date(Date.UTC(y, m - 1, d + delta));
    return dt.toISOString().split('T')[0];
  };

  if (datePreset === 'today') {
    return {
      start: `${dubaiNow}T00:00:00+04:00`,
      end: `${addDays(dubaiNow, 1)}T00:00:00+04:00`,
    };
  }
  if (datePreset === '7d') {
    return {
      start: `${addDays(dubaiNow, -6)}T00:00:00+04:00`,
      end: `${addDays(dubaiNow, 1)}T00:00:00+04:00`,
    };
  }
  if (datePreset === '30d') {
    return {
      start: `${addDays(dubaiNow, -29)}T00:00:00+04:00`,
      end: `${addDays(dubaiNow, 1)}T00:00:00+04:00`,
    };
  }
  if (datePreset === 'custom') {
    return {
      start: startDate ? `${startDate}T00:00:00+04:00` : null,
      end: endDate ? `${addDays(endDate, 1)}T00:00:00+04:00` : null,
    };
  }
  return { start: null, end: null };
}

/**
 * Fetch and group calls into lead-level rows (Attempt 1, 2, 3... combined in one row)
 * with server-side filtering by search, agent, outcome, duration, date, and recording availability.
 */
export async function fetchCallDirectory({
  search = '',
  agentId = 'ALL',
  outcome = 'all',
  durationPreset = 'all',
  minDuration = '',
  maxDuration = '',
  datePreset = 'all',
  startDate = '',
  endDate = '',
  hasRecording = false,
  multiAttemptOnly = false,
  sortBy = 'newest',
  page = 1,
  pageSize = 20,
} = {}) {
  const selectCols = 'id,created_at,customer_name,customer_phone,duration_seconds,status,voice_call_status,cost_usd,recording_url,summary,note,assistantId';
  let queryUrl = `${SUPABASE_BASE_URL}/vapi_call_logs?select=${selectCols}`;

  // 1. Agent filter (supports Maya's historical alias)
  if (agentId && agentId !== 'ALL') {
    const ids = getAgentAssistantIds(agentId);
    if (ids.length > 1) {
      queryUrl += `&assistantId=in.(${ids.map(encodeURIComponent).join(',')})`;
    } else {
      queryUrl += `&assistantId=eq.${encodeURIComponent(agentId)}`;
    }
  }

  // 2. Date filter
  const { start, end } = resolveDirectoryDateBounds(datePreset, startDate, endDate);
  if (start) queryUrl += `&created_at=gte.${encodeURIComponent(start)}`;
  if (end) queryUrl += `&created_at=lt.${encodeURIComponent(end)}`;

  // 3. Duration filter
  let dMin = null;
  let dMax = null;
  if (durationPreset === '0') {
    dMin = 0;
    dMax = 0;
  } else if (durationPreset === '1-10') {
    dMin = 1;
    dMax = 10;
  } else if (durationPreset === '10-20') {
    dMin = 10;
    dMax = 20;
  } else if (durationPreset === '20-60') {
    dMin = 20;
    dMax = 60;
  } else if (durationPreset === '60+') {
    dMin = 60;
  } else if (durationPreset === 'custom') {
    if (minDuration !== '' && !Number.isNaN(Number(minDuration))) dMin = Math.max(0, Number(minDuration));
    if (maxDuration !== '' && !Number.isNaN(Number(maxDuration))) dMax = Math.max(0, Number(maxDuration));
  }
  if (dMin !== null) queryUrl += `&duration_seconds=gte.${dMin}`;
  if (dMax !== null) queryUrl += `&duration_seconds=lte.${dMax}`;

  // 4. Playable recording filter
  if (hasRecording) {
    queryUrl += `&recording_url=ilike.*supabase.co/storage*`;
  }

  // 5. Outcome filter (server-side narrowing)
  if (outcome === 'qualified') {
    queryUrl += `&or=(voice_call_status.ilike.*Awaiting%20availability*,voice_call_status.ilike.*Create%20buyers%20lead*,voice_call_status.ilike.*Broker%20Handled*)`;
  } else if (outcome === 'call_later') {
    queryUrl += `&or=(voice_call_status.ilike.*callback*,summary.ilike.*callback*,summary.ilike.*call%20back*,summary.ilike.*call%20later*)`;
  } else if (outcome === 'not_interested') {
    queryUrl += `&or=(voice_call_status.ilike.*no%20action*,summary.ilike.*not%20interested*,summary.ilike.*declined*)`;
  } else if (outcome === 'answered') {
    queryUrl += `&duration_seconds=gt.0`;
  } else if (outcome === 'voicemail') {
    queryUrl += `&status=eq.voicemail`;
  } else if (outcome === 'busy') {
    queryUrl += `&status=eq.customer-busy`;
  } else if (outcome === 'no_answer') {
    queryUrl += `&or=(status.eq.customer-did-not-answer,voice_call_status.ilike.*no%20answer*,voice_call_status.eq.did_not_answer)`;
  }

  // 6. Search filter (lead name, phone, or exact UUID call ID)
  if (search && search.trim()) {
    const q = search.trim();
    const isUuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(q);
    if (isUuid) {
      queryUrl += `&or=(id.eq.${encodeURIComponent(q)},customer_phone.ilike.*${encodeURIComponent(q)}*,customer_name.ilike.*${encodeURIComponent(q)}*)`;
    } else {
      queryUrl += `&or=(customer_phone.ilike.*${encodeURIComponent(q)}*,customer_name.ilike.*${encodeURIComponent(q)}*)`;
    }
  }

  // 7. Ordering & batch window
  let orderClause = 'created_at.desc.nullslast';
  if (sortBy === 'oldest') orderClause = 'created_at.asc.nullslast';
  else if (sortBy === 'longest') orderClause = 'duration_seconds.desc.nullslast';
  else if (sortBy === 'shortest') orderClause = 'duration_seconds.asc.nullslast';

  const batchSize = 1000;
  const batchOffset = Math.max(0, (page - 1) * pageSize);
  queryUrl += `&order=${orderClause}&limit=${batchSize}&offset=${batchOffset}`;

  const headers = {
    apikey: SUPABASE_KEY,
    Authorization: `Bearer ${SUPABASE_KEY}`,
    'Range-Unit': 'items',
    Prefer: 'count=exact',
  };

  const res = await fetchWithRetry(queryUrl, { headers });
  if (!res.ok) throw new Error(`Call directory query failed: ${res.status}`);

  const rawRows = await res.json();
  const contentRange = res.headers.get('Content-Range') || '';
  const countMatch = contentRange.match(/\/(\d+)/);
  const totalRawCalls = countMatch ? parseInt(countMatch[1], 10) : rawRows.length;

  // Group attempts by normalized phone (fallback to row.id when phone is missing)
  const groups = new Map();
  for (const row of Array.isArray(rawRows) ? rawRows : []) {
    const rawPhone = (row.customer_phone || '').trim();
    const normPhone = rawPhone ? rawPhone.replace(/\s+/g, '') : `id:${row.id}`;
    const classified = classifyDirectoryAttempt(row);
    const isPlayable = Boolean(row.recording_url && row.recording_url.includes('supabase.co/storage'));

    const attempt = {
      id: row.id,
      createdAt: row.created_at,
      durationSeconds: Number(row.duration_seconds) || 0,
      costUsd: Number(row.cost_usd) || 0,
      outcome: classified,
      agentName: resolveAssistantName(row.assistantId),
      assistantId: row.assistantId,
      recordingUrl: row.recording_url || '',
      isPlayable,
      summary: row.summary || row.note || '',
    };

    if (!groups.has(normPhone)) {
      groups.set(normPhone, {
        key: normPhone,
        leadName: (row.customer_name || '').trim() || rawPhone || 'Unknown Lead',
        phone: rawPhone || '—',
        attempts: [attempt],
      });
    } else {
      const g = groups.get(normPhone);
      if (g.leadName === rawPhone || g.leadName === 'Unknown Lead') {
        if (row.customer_name && row.customer_name.trim()) {
          g.leadName = row.customer_name.trim();
        }
      }
      g.attempts.push(attempt);
    }
  }

  let groupedRows = Array.from(groups.values()).map((g) => {
    // Sort attempts chronologically so Attempt #1 is oldest and latest is last
    const chrono = [...g.attempts].sort(
      (a, b) => new Date(a.createdAt || 0).getTime() - new Date(b.createdAt || 0).getTime()
    );
    const numbered = chrono.map((a, idx) => ({ ...a, attemptNumber: idx + 1 }));
    const latest = numbered[numbered.length - 1];
    const bestPlayable = [...numbered].reverse().find((a) => a.isPlayable) || null;
    const totalDurationSeconds = numbered.reduce((s, a) => s + a.durationSeconds, 0);

    return {
      key: g.key,
      leadName: g.leadName,
      phone: g.phone,
      latestCallId: latest.id,
      latestDate: latest.createdAt,
      agentName: latest.agentName,
      durationSeconds: latest.durationSeconds,
      totalDurationSeconds,
      latestOutcome: latest.outcome,
      playableRecordingUrl: bestPlayable ? bestPlayable.recordingUrl : '',
      playableAttemptId: bestPlayable ? bestPlayable.id : null,
      attemptCount: numbered.length,
      attempts: numbered,
    };
  });

  if (multiAttemptOnly) {
    groupedRows = groupedRows.filter((r) => r.attemptCount >= 2);
  }

  if (sortBy === 'most_attempts') {
    groupedRows.sort((a, b) => b.attemptCount - a.attemptCount);
  }

  const totalPages = Math.max(1, Math.ceil(totalRawCalls / pageSize));
  const finalRows = groupedRows.slice(0, pageSize);

  // Backfill permanent Supabase Storage recordings for any displayed lead missing one in the current window
  const phonesMissingAudio = finalRows
    .filter((r) => !r.playableRecordingUrl && r.phone && r.phone !== '—')
    .map((r) => r.phone);

  if (phonesMissingAudio.length > 0) {
    try {
      const inList = phonesMissingAudio.map((p) => `"${p.replace(/"/g, '')}"`).join(',');
      const recUrl = `${SUPABASE_BASE_URL}/vapi_call_logs?select=id,customer_phone,recording_url,created_at&customer_phone=in.(${encodeURIComponent(inList)})&recording_url=ilike.*supabase.co/storage*&order=created_at.desc.nullslast&limit=200`;
      const recRes = await fetchWithRetry(recUrl, {
        headers: { apikey: SUPABASE_KEY, Authorization: `Bearer ${SUPABASE_KEY}` },
      });
      if (recRes.ok) {
        const recRows = await recRes.json();
        const recByPhone = new Map();
        for (const rr of Array.isArray(recRows) ? recRows : []) {
          const norm = (rr.customer_phone || '').trim().replace(/\s+/g, '');
          if (norm && rr.recording_url && !recByPhone.has(norm)) {
            recByPhone.set(norm, rr);
          }
        }
        for (const row of finalRows) {
          if (!row.playableRecordingUrl) {
            const match = recByPhone.get(row.key);
            if (match) {
              row.playableRecordingUrl = match.recording_url;
              row.playableAttemptId = match.id;
            }
          }
        }
      }
    } catch (e) {
      // Non-fatal: keep rows without backfill
    }
  }

  return {
    rows: finalRows,
    totalRawCalls,
    page,
    pageSize,
    totalPages,
  };
}
