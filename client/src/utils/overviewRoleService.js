// Role-Scoped Overview Telemetry Service
// Provides lightweight, RBAC-gated data loaders for SuperAdmin, Admin, and Agent Overviews.

import { SUPABASE_BASE_URL, SUPABASE_KEY, sbFetch } from './supabaseClient';
import { activityService } from './activityService';
import { ticketService } from './ticketService';
import { authService } from './authService';
import { normalizeRole } from './featureAccessService';
import { getDateRange, triggerBackgroundVapiSync } from './voiceAgentService';

const BITRIX_DIRECT_BASE = 'https://crm.asquared.ae/rest/6/se51vx22azw2dq1s/';
export const BITRIX_PROPERTY_LISTINGS_URL = 'https://crm.asquared.ae/crm/type/1096/list/category/0/';
export const TRANSACTIONAL_DASHBOARD_URL = 'https://transactionaldashboard.asquared.ae/';

const PORTFOLIO_CACHE_TTL = 5 * 60 * 1000;
let _portfolioCache = null;
let _portfolioCacheAt = 0;

/**
 * Execute a lightweight PostgREST count query using Content-Range without transferring rows.
 */
async function fetchPostgrestCount(endpoint, mode = 'planned', fallback = null) {
  try {
    const cleanPath = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
    const res = await fetch(`${SUPABASE_BASE_URL}${cleanPath}`, {
      headers: {
        apikey: SUPABASE_KEY,
        Authorization: `Bearer ${SUPABASE_KEY}`,
        Prefer: `count=${mode}`,
      },
    });
    if (!res.ok && res.status !== 206) {
      return fallback;
    }
    const range = res.headers.get('content-range') || res.headers.get('Content-Range') || '';
    const match = range.match(/\/(\d+)/);
    if (match && match[1]) {
      const parsed = parseInt(match[1], 10);
      return Number.isFinite(parsed) ? parsed : fallback;
    }
    return fallback;
  } catch (err) {
    console.warn(`Count query failed for ${endpoint}:`, err);
    return fallback;
  }
}

/**
 * Fetch Portfolio Scale counters across verified_canonical_owners_v1,
 * verified_owners_data_v1, and canonical_buildings.
 */
export async function fetchPortfolioOverviewCounts(forceRefresh = false) {
  const now = Date.now();
  if (!forceRefresh && _portfolioCache && now - _portfolioCacheAt < PORTFOLIO_CACHE_TTL) {
    return _portfolioCache;
  }

  const [ownersRes, reachableRes, propertiesRes, buildingsRes] = await Promise.allSettled([
    fetchPostgrestCount('/verified_canonical_owners_v1?select=verified_canonical_id&limit=1', 'planned', 2151474),
    fetchPostgrestCount('/verified_canonical_owners_v1?select=verified_canonical_id&phone_normalized=not.is.null&limit=1', 'planned', 1004882),
    fetchPostgrestCount('/verified_owners_data_v1?select=verified_record_id&limit=1', 'planned', 3039403),
    fetchPostgrestCount('/canonical_buildings?select=canonical_name&entity_type=eq.building&limit=1', 'exact', 21692),
  ]);

  const result = {
    verifiedOwnersCount: ownersRes.status === 'fulfilled' && ownersRes.value !== null ? ownersRes.value : 2151474,
    reachableOwnersCount: reachableRes.status === 'fulfilled' && reachableRes.value !== null ? reachableRes.value : 1004882,
    verifiedPropertiesCount: propertiesRes.status === 'fulfilled' && propertiesRes.value !== null ? propertiesRes.value : 3039403,
    buildingsCount: buildingsRes.status === 'fulfilled' && buildingsRes.value !== null ? buildingsRes.value : 21692,
  };

  _portfolioCache = result;
  _portfolioCacheAt = now;
  return result;
}

/**
 * Check whether a real_estate_listings row is attributed to the current user.
 */
function isListingAssignedToUser(listing, currentUser, matchedBitrixAgentId) {
  const specs = listing?.commercial_specs && typeof listing.commercial_specs === 'object' ? listing.commercial_specs : {};
  if (matchedBitrixAgentId && specs.agent_id && String(specs.agent_id) === String(matchedBitrixAgentId)) {
    return true;
  }

  const userName = (currentUser?.name || '').trim().toLowerCase();
  const brokerName = (specs.broker_agent_name || '').trim().toLowerCase();
  if (userName.length >= 3 && brokerName) {
    return brokerName === userName || brokerName.includes(userName) || userName.includes(brokerName);
  }
  return false;
}

/**
 * Fetch Listing Studio inventory & recent properties from real_estate_listings.
 */
export async function fetchListingsSnapshot(currentUser, matchedBitrixAgentId = null, forceRefresh = false) {
  try {
    const query =
      '/real_estate_listings?select=id,name,reference,property_type,status,price,purpose,bedrooms,building_name,unit_number,community,commercial_specs,created_at&order=created_at.desc.nullslast&limit=100';
    const [rows, exactTotal, exactCompleted, exactActive] = await Promise.all([
      sbFetch(query, forceRefresh ? { noCache: true } : {}),
      fetchPostgrestCount('/real_estate_listings?select=id&limit=1', 'exact', null),
      fetchPostgrestCount('/real_estate_listings?status=eq.completed&select=id&limit=1', 'exact', null),
      fetchPostgrestCount('/real_estate_listings?status=eq.active&select=id&limit=1', 'exact', null),
    ]);

    const list = Array.isArray(rows) ? rows : [];
    const totalCount = exactTotal !== null ? exactTotal : list.length;
    const completedCount =
      exactCompleted !== null
        ? exactCompleted
        : list.filter((item) => String(item.status || '').toLowerCase() === 'completed').length;
    const activeCount =
      exactActive !== null
        ? exactActive
        : list.filter((item) => String(item.status || '').toLowerCase() === 'active').length;
    const pipelineCount = Math.max(0, totalCount - completedCount);
    const assignedRows = list.filter((item) => isListingAssignedToUser(item, currentUser, matchedBitrixAgentId));

    const mapListingCard = (l) => {
      const specs = l?.commercial_specs && typeof l.commercial_specs === 'object' ? l.commercial_specs : {};
      return {
        id: l.id,
        name: l.name || l.building_name || l.reference || 'Dubai Property Listing',
        reference: l.reference || '',
        propertyType: l.property_type || 'Apartment',
        status: (l.status || 'active').toLowerCase(),
        purpose: l.purpose || 'For Sale',
        price: l.price || null,
        bedrooms: l.bedrooms || '',
        buildingName: l.building_name || '',
        community: l.community || 'Dubai',
        agentName: specs.broker_agent_name || '',
        isMine: isListingAssignedToUser(l, currentUser, matchedBitrixAgentId),
        createdAt: l.created_at || null,
      };
    };

    const prioritizedRecent = [...assignedRows, ...list.filter((l) => !isListingAssignedToUser(l, currentUser, matchedBitrixAgentId))]
      .slice(0, 10)
      .map(mapListingCard);

    return {
      totalCount,
      activeCount,
      completedCount,
      pipelineCount,
      assignedCount: assignedRows.length,
      recentListings: prioritizedRecent,
    };
  } catch (err) {
    console.warn('Failed to fetch listings snapshot:', err);
    return {
      totalCount: 0,
      activeCount: 0,
      completedCount: 0,
      pipelineCount: 0,
      assignedCount: 0,
      recentListings: [],
    };
  }
}

const PRIORITY_STAGE_WEIGHT = {
  interested: 1,
  ready: 2,
  contacted: 3,
  has_property: 4,
  no_answer: 5,
  import: 6,
};

/**
 * Load the logged-in user's personal Bitrix24 SPA pipeline by strict email match.
 * Intentionally never falls back to another agent's ID if the email is unmapped.
 */
export async function fetchMatchedAgentPipeline(currentUser) {
  const cleanEmail = (currentUser?.email || '').trim().toLowerCase();
  if (!cleanEmail) {
    return { matchedAgent: null, unlinked: true, total: 0, stageCounts: {}, priorityFollowUps: [] };
  }

  try {
    const agents = await activityService.getAgents();
    const matchedAgent = (agents || []).find(
      (a) => (a.email || '').trim().toLowerCase() === cleanEmail
    );

    if (!matchedAgent) {
      return { matchedAgent: null, unlinked: true, total: 0, stageCounts: {}, priorityFollowUps: [] };
    }

    const res = await activityService.getActivity(matchedAgent.id, { limit: 60, sortBy: 'priority' });
    const items = Array.isArray(res?.items) ? res.items : [];

    const stageCounts = {
      interested: 0,
      ready: 0,
      contacted: 0,
      has_property: 0,
      no_answer: 0,
      success: 0,
      failed: 0,
      not_interested: 0,
    };

    for (const item of items) {
      const k = item.stage_key || 'other';
      if (k in stageCounts) {
        stageCounts[k] += 1;
      }
    }

    const actionable = items.filter(
      (it) => !['failed', 'not_interested', 'success'].includes(it.stage_key)
    );

    actionable.sort((a, b) => {
      const wa = PRIORITY_STAGE_WEIGHT[a.stage_key] || 99;
      const wb = PRIORITY_STAGE_WEIGHT[b.stage_key] || 99;
      if (wa !== wb) return wa - wb;
      return (b.age_hours || 0) - (a.age_hours || 0);
    });

    return {
      matchedAgent,
      unlinked: false,
      total: Number(res?.total ?? items.length),
      sampledCount: items.length,
      stageCounts,
      priorityFollowUps: actionable.slice(0, 6),
    };
  } catch (err) {
    console.warn('Failed to fetch personal Bitrix pipeline:', err);
    return { matchedAgent: null, unlinked: true, total: 0, stageCounts: {}, priorityFollowUps: [], error: err.message };
  }
}

/**
 * Fetch role-scoped Support Tickets summary reusing ticketService.listTickets.
 */
export async function fetchTicketsSummary(currentUser) {
  if (!currentUser) {
    return { total: 0, openCount: 0, inProgressCount: 0, openTotal: 0, resolvedCount: 0, unreadCount: 0, recentTickets: [] };
  }
  try {
    const [tickets, unreadCount] = await Promise.all([
      ticketService.listTickets({ user: currentUser }),
      ticketService.getUnreadTicketCount(currentUser),
    ]);

    const list = Array.isArray(tickets) ? tickets : [];
    const openCount = list.filter((t) => t.status === 'open').length;
    const inProgressCount = list.filter((t) => t.status === 'in_progress').length;
    const resolvedCount = list.filter((t) => t.status === 'resolved' || t.status === 'closed').length;

    const statusOrder = { open: 1, in_progress: 2, resolved: 3, closed: 4 };
    const sorted = [...list].sort((a, b) => {
      const sa = statusOrder[a.status] || 9;
      const sb = statusOrder[b.status] || 9;
      if (sa !== sb) return sa - sb;
      return new Date(b.created_at || 0).getTime() - new Date(a.created_at || 0).getTime();
    });

    const myEmail = (currentUser?.email || '').trim().toLowerCase();
    const myId = currentUser?.id ? String(currentUser.id) : '';
    const isResolved = (t) => t.status === 'resolved' || t.status === 'closed';

    const raisedList = list.filter(
      (t) =>
        (myEmail && (t.reporter_email || '').toLowerCase() === myEmail) ||
        (myId && String(t.reporter_id || '') === myId)
    );
    const assignedList = list.filter(
      (t) =>
        (myId && Array.isArray(t.assignee_ids) && t.assignee_ids.map(String).includes(myId)) ||
        (myEmail && (t.assigned_to_email || '').toLowerCase() === myEmail)
    );

    const raisedResolved = raisedList.filter(isResolved).length;
    const assignedResolved = assignedList.filter(isResolved).length;

    return {
      total: list.length,
      openCount,
      inProgressCount,
      openTotal: openCount + inProgressCount,
      resolvedCount,
      unreadCount: Number(unreadCount || 0),
      raisedByMe: {
        total: raisedList.length,
        resolved: raisedResolved,
        unresolved: raisedList.length - raisedResolved,
      },
      assignedToMe: {
        total: assignedList.length,
        resolved: assignedResolved,
        unresolved: assignedList.length - assignedResolved,
      },
      assignedTickets: [...assignedList].sort((a, b) => {
        const sa = statusOrder[a.status] || 9;
        const sb = statusOrder[b.status] || 9;
        if (sa !== sb) return sa - sb;
        return new Date(b.created_at || 0).getTime() - new Date(a.created_at || 0).getTime();
      }),
      recentTickets: sorted.slice(0, 4),
    };
  } catch (err) {
    console.warn('Failed to load tickets summary:', err);
    return { total: 0, openCount: 0, inProgressCount: 0, openTotal: 0, resolvedCount: 0, unreadCount: 0, recentTickets: [] };
  }
}

/**
 * Summarize dashboard user roles (never retains password hashes or credentials).
 */
export async function fetchTeamRoleSummary() {
  try {
    const res = await authService.getUsers();
    const users = Array.isArray(res?.users) ? res.users : [];
    let superadmins = 0;
    let admins = 0;
    let agents = 0;

    for (const u of users) {
      const r = normalizeRole(u.role);
      if (r === 'superadmin') superadmins += 1;
      else if (r === 'admin') admins += 1;
      else agents += 1;
    }

    return {
      totalUsers: users.length,
      superadmins,
      admins,
      agents,
    };
  } catch (err) {
    console.warn('Failed to summarize team roles:', err);
    return { totalUsers: 0, superadmins: 0, admins: 0, agents: 0 };
  }
}

/**
 * Fetch lightweight daily-reset + all-time voice call & cost summary for SuperAdmin Overview.
 * Synchronizes today's Vapi calls in the background and computes cost per call.
 */
export async function fetchSuperadminVoiceSummary(selectedDate = null) {
  const todayDubai = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
  const targetDate = selectedDate || todayDubai;
  const { start, end } = getDateRange({ timeFilter: 'Daily', selectedDate: targetDate });

  if (targetDate === todayDubai) {
    triggerBackgroundVapiSync(todayDubai);
  }

  try {
    const res = await fetch(`${SUPABASE_BASE_URL}/rpc/get_superadmin_voice_summary`, {
      method: 'POST',
      headers: {
        apikey: SUPABASE_KEY,
        Authorization: `Bearer ${SUPABASE_KEY}`,
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        p_start_time: start || null,
        p_end_time: end || null,
      }),
    });

    if (!res.ok) {
      throw new Error(`RPC error (${res.status})`);
    }

    const data = await res.json();
    const dailyCalls = Number(data?.daily_calls || 0);
    const dailyCost = Number(data?.daily_cost || 0);
    const allTimeCalls = Number(data?.all_time_calls || 0);
    const allTimeCost = Number(data?.all_time_cost || 0);

    return {
      dailyCalls,
      dailyCost,
      dailyCostPerCall: dailyCalls > 0 ? dailyCost / dailyCalls : 0,
      allTimeCalls,
      allTimeCost,
      allTimeCostPerCall: allTimeCalls > 0 ? allTimeCost / allTimeCalls : 0,
      dateLabel: targetDate,
    };
  } catch (err) {
    console.warn('Failed to load SuperAdmin voice summary:', err);
    return {
      dailyCalls: 0,
      dailyCost: 0,
      dailyCostPerCall: 0,
      allTimeCalls: 0,
      allTimeCost: 0,
      allTimeCostPerCall: 0,
      dateLabel: targetDate,
    };
  }
}

function summarizeBitrixListingItems(items) {
  let activeCount = 0;
  let publishedCount = 0;
  let pipelineCount = 0;

  for (const item of items) {
    const stage = String(item?.stageId || '').toUpperCase();
    const isInactive =
      stage.endsWith(':FAIL') ||
      stage.endsWith(':SAVED_AS_DRAFT') ||
      stage.endsWith(':ERRORS_IN_LISTING');
    if (isInactive) continue;

    activeCount += 1;
    if (stage.endsWith(':LISTING_PUBLISHED') || stage.endsWith(':SUCCESS')) {
      publishedCount += 1;
    } else {
      pipelineCount += 1;
    }
  }

  return {
    activeCount,
    publishedCount,
    pipelineCount,
    totalItems: items.length,
    source: 'bitrix_spa_1096',
  };
}

import { fetchCleanedFilesHistoryFromCloud } from './leadCleanerClient';

const INBOUND_SOURCE_GROUPS = [
  { key: 'bayut', name: 'Bayut', color: '#10b981', ids: ['UC_XU1CGV', 'UC_KB3OIM', 'UC_I3E05O', 'SRC_BAYUT'] },
  { key: 'property_finder', name: 'Property Finder', color: '#b7a990', ids: ['UC_DD38ZP', 'UC_N5AW2B', 'UC_2NT7D6', 'SRC_PROPERTY_FINDER'] },
  { key: 'google_web', name: 'Google & Web', color: '#60a5fa', ids: ['UC_FLZAKU', 'WEB', 'WEBFORM', '9'] },
  { key: 'whatsapp_direct', name: 'WhatsApp & Direct', color: '#2dd4bf', ids: ['CALLCENTER24WHATSAPP', '8|CHATONDESK', 'CALL', 'EMAIL', 'CALLBACK'] },
  { key: 'dubizzle', name: 'Dubizzle', color: '#e2e0cc', ids: ['UC_5NTXHK', 'UC_5PD5PE', 'UC_L0IVI3', 'SRC_DUBIZZLE'] },
  { key: 'meta_social', name: 'Meta & Social', color: '#94a3b8', ids: ['UC_2PVF81', '4|FBINSTAGRAMDIRECT', 'SRC_FACEBOOK_MESSENGER'] },
];

const OUTBOUND_CALL_STAGE_GROUPS = [
  { key: 'no_answer', name: 'No Answer', color: '#94a3b8', stages: ['DT1100_44:CLIENT'] },
  { key: 'import_data', name: 'Import Data', color: '#60a5fa', stages: ['DT1100_44:NEW'] },
  { key: 'contacted', name: 'Contacted', color: '#2dd4bf', stages: ['DT1100_44:UC_5B620Q'] },
  { key: 'ready_call', name: 'Ready for Call', color: '#b7a990', stages: ['DT1100_44:ASQ_READY_CALL'] },
  {
    key: 'interested',
    name: 'Interested & Qualified',
    color: '#10b981',
    stages: ['DT1100_44:UC_4IMVM8', 'DT1100_44:SUCCESS', 'DT1100_44:UC_HGMTGR'],
  },
  {
    key: 'not_interested',
    name: 'Not Interested / Failed',
    color: '#e2e0cc',
    stages: ['DT1100_44:UC_QE3TNO', 'DT1100_44:UC_R5D0DH', 'DT1100_44:FAIL'],
  },
];

const OUTBOUND_LEAD_GROUPS = [
  { key: 'interested_sell_rent', name: 'Interested to Sell/Rent', color: '#10b981', type: 'spa1100', stage: 'DT1100_44:UC_4IMVM8' },
  { key: 'owner_data_crm', name: 'Owner Data (CRM)', color: '#60a5fa', type: 'crm_lead', sourceId: 'UC_8GVZBY' },
  { key: 'has_property', name: 'Has Property', color: '#2dd4bf', type: 'spa1100', stage: 'DT1100_44:UC_HGMTGR' },
  { key: 'telesales_crm', name: 'TeleSales (CRM)', color: '#b7a990', type: 'crm_lead', sourceId: 'UC_3ZZYAR' },
  { key: 'success', name: 'Success', color: '#e2e0cc', type: 'spa1100', stage: 'DT1100_44:SUCCESS' },
];

const _inboundCacheByPeriod = new Map();
const _outboundCacheByPeriod = new Map();
const _outboundCallsCacheByPeriod = new Map();

function getInboundPeriodStart(period) {
  if (!period || period === 'overall') return null;
  const dubaiToday = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
  const [y, m, d] = dubaiToday.split('-').map(Number);

  if (period === 'today') {
    return `${dubaiToday}T00:00:00+04:00`;
  }
  if (period === 'this_week') {
    const dt = new Date(Date.UTC(y, m - 1, d - 6));
    return `${dt.toISOString().split('T')[0]}T00:00:00+04:00`;
  }
  if (period === 'this_month') {
    const ym = `${String(y).padStart(4, '0')}-${String(m).padStart(2, '0')}-01`;
    return `${ym}T00:00:00+04:00`;
  }
  return null;
}

/**
 * Fetch live inbound leads breakdown by channel from Bitrix24 CRM (crm.lead.list),
 * supporting period filtering: 'today' | 'this_week' | 'this_month' | 'overall'.
 */
export async function fetchBitrixInboundLeadsSummary(period = 'overall', forceRefresh = false) {
  const safePeriod = ['today', 'this_week', 'this_month', 'overall'].includes(period) ? period : 'overall';
  const now = Date.now();
  const cached = _inboundCacheByPeriod.get(safePeriod);
  if (!forceRefresh && cached && now - cached.at < PORTFOLIO_CACHE_TTL) {
    return cached.data;
  }

  try {
    const startIso = getInboundPeriodStart(safePeriod);
    const dateFilter = startIso ? `&filter[${encodeURIComponent('>=DATE_CREATE')}]=${encodeURIComponent(startIso)}` : '';

    const [allRes, ...groupResults] = await Promise.all([
      fetch(`${BITRIX_DIRECT_BASE}crm.lead.list.json?select[]=ID${dateFilter}`).then((r) => (r.ok ? r.json() : {})),
      ...INBOUND_SOURCE_GROUPS.map(async (g) => {
        const qs = g.ids.map((id) => `filter[SOURCE_ID][]=${encodeURIComponent(id)}`).join('&');
        const res = await fetch(`${BITRIX_DIRECT_BASE}crm.lead.list.json?select[]=ID&${qs}${dateFilter}`);
        const json = res.ok ? await res.json() : {};
        return {
          key: g.key,
          name: g.name,
          color: g.color,
          count: Number(json?.total || 0),
        };
      }),
    ]);

    const sorted = groupResults.sort((a, b) => b.count - a.count);
    const totalInbound = sorted.reduce((sum, item) => sum + item.count, 0);
    const totalCrmLeads = Number(allRes?.total || totalInbound);

    const payload = {
      period: safePeriod,
      totalInbound,
      totalCrmLeads,
      channels: sorted,
    };
    _inboundCacheByPeriod.set(safePeriod, { data: payload, at: now });
    return payload;
  } catch (err) {
    console.warn('Failed to fetch Bitrix inbound leads summary:', err);
    return {
      period: safePeriod,
      totalInbound: 0,
      totalCrmLeads: 0,
      channels: INBOUND_SOURCE_GROUPS.map((g) => ({ key: g.key, name: g.name, color: g.color, count: 0 })),
    };
  }
}

/**
 * Fetch live outbound leads breakdown from Bitrix24 (qualified SPA 1100 owner stages +
 * converted Owner Data / TeleSales CRM leads), supporting period filtering.
 */
export async function fetchBitrixOutboundLeadsSummary(period = 'overall', forceRefresh = false) {
  const safePeriod = ['today', 'this_week', 'this_month', 'overall'].includes(period) ? period : 'overall';
  const now = Date.now();
  const cached = _outboundCacheByPeriod.get(safePeriod);
  if (!forceRefresh && cached && now - cached.at < PORTFOLIO_CACHE_TTL) {
    return cached.data;
  }

  try {
    const startIso = getInboundPeriodStart(safePeriod);
    const spaDateFilter = startIso
      ? `&filter[${encodeURIComponent('>=movedTime')}]=${encodeURIComponent(startIso)}`
      : '';
    const leadDateFilter = startIso
      ? `&filter[${encodeURIComponent('>=DATE_CREATE')}]=${encodeURIComponent(startIso)}`
      : '';

    const groupResults = await Promise.all(
      OUTBOUND_LEAD_GROUPS.map(async (g) => {
        const url =
          g.type === 'crm_lead'
            ? `${BITRIX_DIRECT_BASE}crm.lead.list.json?select[]=ID&filter[SOURCE_ID]=${encodeURIComponent(g.sourceId)}${leadDateFilter}`
            : `${BITRIX_DIRECT_BASE}crm.item.list.json?entityTypeId=1100&select[]=id&filter[categoryId]=44&filter[stageId]=${encodeURIComponent(g.stage)}${spaDateFilter}`;
        const res = await fetch(url);
        const json = res.ok ? await res.json() : {};
        return {
          key: g.key,
          name: g.name,
          color: g.color,
          count: Number(json?.total || 0),
        };
      })
    );

    const sorted = groupResults.sort((a, b) => b.count - a.count);
    const totalInbound = sorted.reduce((sum, item) => sum + item.count, 0);

    const payload = {
      period: safePeriod,
      totalInbound,
      channels: sorted,
    };
    _outboundCacheByPeriod.set(safePeriod, { data: payload, at: now });
    return payload;
  } catch (err) {
    console.warn('Failed to fetch Bitrix outbound leads summary:', err);
    return {
      period: safePeriod,
      totalInbound: 0,
      channels: OUTBOUND_LEAD_GROUPS.map((g) => ({ key: g.key, name: g.name, color: g.color, count: 0 })),
    };
  }
}

/**
 * Fetch live outbound calls stage breakdown from Bitrix24 SPA 1100
 * (Telesales - Owners data, categoryId=44), supporting period filtering via movedTime.
 */
export async function fetchBitrixOutboundCallsSummary(period = 'overall', forceRefresh = false) {
  const safePeriod = ['today', 'this_week', 'this_month', 'overall'].includes(period) ? period : 'overall';
  const now = Date.now();
  const cached = _outboundCallsCacheByPeriod.get(safePeriod);
  if (!forceRefresh && cached && now - cached.at < PORTFOLIO_CACHE_TTL) {
    return cached.data;
  }

  try {
    const startIso = getInboundPeriodStart(safePeriod);
    const dateFilter = startIso
      ? `&filter[${encodeURIComponent('>=movedTime')}]=${encodeURIComponent(startIso)}`
      : '';

    const groupResults = await Promise.all(
      OUTBOUND_CALL_STAGE_GROUPS.map(async (g) => {
        const qs = g.stages.map((s) => `filter[stageId][]=${encodeURIComponent(s)}`).join('&');
        const res = await fetch(
          `${BITRIX_DIRECT_BASE}crm.item.list.json?entityTypeId=1100&select[]=id&filter[categoryId]=44&${qs}${dateFilter}`
        );
        const json = res.ok ? await res.json() : {};
        return {
          key: g.key,
          name: g.name,
          color: g.color,
          count: Number(json?.total || 0),
        };
      })
    );

    const sorted = groupResults.sort((a, b) => b.count - a.count);
    const totalInbound = sorted.reduce((sum, item) => sum + item.count, 0);

    const payload = {
      period: safePeriod,
      totalInbound,
      channels: sorted,
    };
    _outboundCallsCacheByPeriod.set(safePeriod, { data: payload, at: now });
    return payload;
  } catch (err) {
    console.warn('Failed to fetch Bitrix outbound calls summary:', err);
    return {
      period: safePeriod,
      totalInbound: 0,
      channels: OUTBOUND_CALL_STAGE_GROUPS.map((g) => ({ key: g.key, name: g.name, color: g.color, count: 0 })),
    };
  }
}

/**
 * Fetch Data Cleaning KPIs (total files cleaned & total clean leads) from Supabase cloud registry.
 */
export async function fetchDataCleaningSummary() {
  try {
    const history = await fetchCleanedFilesHistoryFromCloud();
    const list = Array.isArray(history) ? history : [];
    const weekAgoMs = Date.now() - 7 * 24 * 60 * 60 * 1000;
    const weekList = list.filter((item) => {
      const ts = new Date(item?.cleanedAt || item?.cleaned_at || item?.created_at || 0).getTime();
      return Number.isFinite(ts) && ts >= weekAgoMs;
    });
    const totalCleanLeads = weekList.reduce(
      (sum, item) => sum + Number(item?.cleanRows ?? item?.cleanCount ?? item?.clean_count ?? item?.validRows ?? 0),
      0
    );
    return {
      totalFilesCleaned: weekList.length,
      totalCleanLeads,
    };
  } catch (err) {
    console.warn('Failed to fetch data cleaning summary:', err);
    return { totalFilesCleaned: 0, totalCleanLeads: 0 };
  }
}

/**
 * Fetch live active property listings count from Bitrix24 Property Listings SPA (entityTypeId 1096).
 * Tries same-origin PHP proxy first, with direct Bitrix REST fallback.
 */
export async function fetchBitrixActiveListings() {
  const isLocal =
    typeof window !== 'undefined' && ['localhost', '127.0.0.1'].includes(window.location.hostname);

  const proxyUrls = isLocal
    ? ['https://dashboard.asquared.ae/dashboard/api_activity.php?action=get_active_listings']
    : [
        '/api_activity.php?action=get_active_listings',
        '/dashboard/api_activity.php?action=get_active_listings',
      ];

  for (const url of proxyUrls) {
    try {
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      if (res.ok) {
        const json = await res.json();
        if (json?.success && typeof json.activeCount === 'number') {
          return {
            activeCount: json.activeCount,
            publishedCount: Number(json.publishedCount || 0),
            pipelineCount: Number(json.pipelineCount || 0),
            totalItems: Number(json.totalItems || json.activeCount),
            source: json.source || 'bitrix_spa_1096',
          };
        }
      }
    } catch (e) {
      // Fall through to next endpoint or direct Bitrix REST
    }
  }

  try {
    const allItems = [];
    let start = 0;
    for (let page = 0; page < 10; page += 1) {
      const url = `${BITRIX_DIRECT_BASE}crm.item.list.json?entityTypeId=1096&select[]=id&select[]=title&select[]=stageId&start=${start}`;
      const res = await fetch(url);
      if (!res.ok) break;
      const json = await res.json();
      const batch = Array.isArray(json?.result?.items) ? json.result.items : [];
      allItems.push(...batch);
      if (!json?.next || batch.length < 50) break;
      start = Number(json.next);
    }
    return summarizeBitrixListingItems(allItems);
  } catch (err) {
    console.warn('Failed to fetch Bitrix active listings:', err);
    return {
      activeCount: 0,
      publishedCount: 0,
      pipelineCount: 0,
      totalItems: 0,
      source: 'bitrix_spa_1096',
      error: err.message,
    };
  }
}
