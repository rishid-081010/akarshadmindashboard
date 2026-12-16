import React, { useState, useEffect, useMemo, useCallback, useRef } from 'react';
import { createPortal } from 'react-dom';
import { RefreshCw, Eye, LifeBuoy } from 'lucide-react';
import { supabase } from '../utils/supabaseClient';
import {
  fetchVoiceOverview,
  AGENTS_CONFIG,
  AGENT_IDS,
  subscribeToVoiceTelemetry,
} from '../utils/voiceAgentService';
import { fetchN8nWorkflows } from '../utils/n8nService';
import {
  normalizeRole,
  featureAccessService,
  ALL_FEATURE_KEYS,
  FEATURE_ACCESS_EVENT,
} from '../utils/featureAccessService';
import {
  fetchPortfolioOverviewCounts,
  fetchListingsSnapshot,
  fetchMatchedAgentPipeline,
  fetchTicketsSummary,
  fetchTeamRoleSummary,
  fetchSuperadminVoiceSummary,
  fetchBitrixActiveListings,
  fetchDataCleaningSummary,
  fetchBitrixInboundLeadsSummary,
  fetchBitrixOutboundLeadsSummary,
  fetchBitrixOutboundCallsSummary,
} from '../utils/overviewRoleService';
import { fetchWhatsAppOverviewSummary } from '../utils/whatsappAgentService';
import { TICKETS_UPDATED_EVENT } from '../utils/ticketService';
import AgentWorkbench from './overview/AgentWorkbench';
import LeadershipOverview from './overview/LeadershipOverview';

export default function OverviewDashboard({
  currentUser,
  isImpersonating = false,
  onNavigate,
  onSelectListing,
  onOpenRaiseTicket,
}) {
  const getTodayDubai = () =>
    new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());

  const [selectedDate] = useState(getTodayDubai);
  const [permRevision, setPermRevision] = useState(0);
  const [refreshing, setRefreshing] = useState(false);
  const telemetryRunIdRef = useRef(0);

  const role = normalizeRole(currentUser?.role);
  const snapshotKey = `asquared_overview_snapshot_v1_${role}_${currentUser?.id || currentUser?.email || 'anon'}`;

  const [initialSnapshot] = useState(() => {
    try {
      const raw = localStorage.getItem(snapshotKey);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      if (!parsed || typeof parsed !== 'object' || !parsed.savedAt) return null;
      if (Date.now() - parsed.savedAt > 24 * 60 * 60 * 1000) return null;
      return parsed.data || null;
    } catch {
      return null;
    }
  });

  // Build reactive permission map synchronized with Roles -> Feature Visibility
  const permMap = useMemo(() => {
    const map = {};
    for (const key of ALL_FEATURE_KEYS) {
      map[key] = featureAccessService.isFeatureAllowed(role, key);
    }
    return map;
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [role, permRevision]);

  const can = useCallback((key) => Boolean(permMap[key]), [permMap]);

  // Listen for live RBAC matrix updates from SuperAdmin or cross-tab sync
  useEffect(() => {
    const bump = () => setPermRevision((r) => r + 1);
    window.addEventListener(FEATURE_ACCESS_EVENT, bump);
    window.addEventListener('storage', bump);
    return () => {
      window.removeEventListener(FEATURE_ACCESS_EVENT, bump);
      window.removeEventListener('storage', bump);
    };
  }, []);

  // Scoped Dashboard State (hydrated immediately from stale-while-revalidate snapshot when available)
  const [portfolio, setPortfolio] = useState(
    () =>
      initialSnapshot?.portfolio || {
        verifiedOwnersCount: 2151474,
        reachableOwnersCount: 1004882,
        verifiedPropertiesCount: 3039403,
        buildingsCount: 28891,
      }
  );
  const [loadingPortfolio, setLoadingPortfolio] = useState(false);
  const [bootOverlayVisible, setBootOverlayVisible] = useState(true);
  const [bootFadingOut, setBootFadingOut] = useState(false);
  const [bootProgress, setBootProgress] = useState(4);
  const hasBootedRef = useRef(false);

  const [listings, setListings] = useState(
    () =>
      initialSnapshot?.listings || {
        totalCount: 0,
        activeCount: 0,
        completedCount: 0,
        assignedCount: 0,
        recentListings: [],
      }
  );
  const [loadingListings, setLoadingListings] = useState(false);

  const [tickets, setTickets] = useState(
    () =>
      initialSnapshot?.tickets || {
        total: 0,
        openCount: 0,
        inProgressCount: 0,
        openTotal: 0,
        resolvedCount: 0,
        unreadCount: 0,
        recentTickets: [],
      }
  );
  const [loadingTickets, setLoadingTickets] = useState(false);

  const [pipeline, setPipeline] = useState(
    () =>
      initialSnapshot?.pipeline || {
        matchedAgent: null,
        unlinked: false,
        total: 0,
        stageCounts: {},
        priorityFollowUps: [],
      }
  );
  const [loadingPipeline, setLoadingPipeline] = useState(false);

  const [teamSummary, setTeamSummary] = useState(
    () =>
      initialSnapshot?.teamSummary || {
        totalUsers: 0,
        superadmins: 0,
        admins: 0,
        agents: 0,
      }
  );
  const [loadingTeam, setLoadingTeam] = useState(false);

  const [cleaningSummary, setCleaningSummary] = useState(
    () =>
      initialSnapshot?.cleaningSummary || {
        totalFilesCleaned: 0,
        totalCleanLeads: 0,
      }
  );
  const [loadingCleaning, setLoadingCleaning] = useState(false);

  const [inboundLeads, setInboundLeads] = useState(
    () =>
      initialSnapshot?.inboundLeads || {
        period: 'overall',
        totalInbound: 0,
        totalCrmLeads: 0,
        channels: [],
      }
  );
  const [inboundPeriod, setInboundPeriod] = useState('overall');
  const [loadingInboundLeads, setLoadingInboundLeads] = useState(false);
  const inboundReqIdRef = useRef(0);

  const [outboundLeads, setOutboundLeads] = useState(
    () =>
      initialSnapshot?.outboundLeads || {
        period: 'overall',
        totalInbound: 0,
        channels: [],
      }
  );
  const [outboundPeriod, setOutboundPeriod] = useState('overall');
  const [loadingOutboundLeads, setLoadingOutboundLeads] = useState(false);
  const outboundReqIdRef = useRef(0);

  const [outboundCalls, setOutboundCalls] = useState(
    () =>
      initialSnapshot?.outboundCalls || {
        period: 'overall',
        totalInbound: 0,
        channels: [],
      }
  );
  const [outboundCallsPeriod, setOutboundCallsPeriod] = useState('overall');
  const [loadingOutboundCalls, setLoadingOutboundCalls] = useState(false);
  const outboundCallsReqIdRef = useRef(0);

  const [whatsappLeads, setWhatsappLeads] = useState({
    period: 'overall',
    totalInbound: 0,
    channels: [],
  });
  const [whatsappPeriod, setWhatsappPeriod] = useState('overall');
  const [loadingWhatsappLeads, setLoadingWhatsappLeads] = useState(false);
  const whatsappReqIdRef = useRef(0);

  const [voiceData, setVoiceData] = useState(
    () =>
      initialSnapshot?.voiceData || {
        totalCallsToday: 0,
        answeredCallsToday: 0,
        qualifiedLeadsToday: 0,
        agents: AGENT_IDS.map((id) => ({
          ...AGENTS_CONFIG[id],
          callsToday: 0,
          health: 'Standby',
        })),
      }
  );
  const [voiceCostSummary, setVoiceCostSummary] = useState(
    () =>
      initialSnapshot?.voiceCostSummary || {
        dailyCalls: 0,
        dailyCost: 0,
        dailyCostPerCall: 0,
        allTimeCalls: 0,
        allTimeCost: 0,
        allTimeCostPerCall: 0,
      }
  );
  const [loadingVoiceSummary, setLoadingVoiceSummary] = useState(false);
  const [bitrixListings, setBitrixListings] = useState(
    () =>
      initialSnapshot?.bitrixListings || {
        activeCount: 0,
        publishedCount: 0,
        pipelineCount: 0,
        totalItems: 0,
      }
  );
  const [loadingBitrixListings, setLoadingBitrixListings] = useState(false);

  const [n8nData, setN8nData] = useState(
    () =>
      initialSnapshot?.n8nData || {
        summary: { activeWorkflows: 0, totalExecutionsToday: 0, healthyWorkflows: 0, errorWorkflows: 0 },
        workflows: [],
      }
  );
  const [loadingN8n, setLoadingN8n] = useState(false);
  const [showAllWorkflows, setShowAllWorkflows] = useState(false);

  const formatTimeAgo = (isoDate) => {
    if (!isoDate) return 'Awaiting trigger';
    const diffSec = Math.floor((Date.now() - new Date(isoDate).getTime()) / 1000);
    if (diffSec < 60) return 'Just now';
    if (diffSec < 3600) return `${Math.floor(diffSec / 60)}m ago`;
    if (diffSec < 86400) return `${Math.floor(diffSec / 3600)}h ago`;
    if (diffSec < 604800) return `${Math.floor(diffSec / 86400)}d ago`;
    if (diffSec < 2592000) return `${Math.floor(diffSec / 604800)}w ago`;
    return `${Math.floor(diffSec / 2592000)}mo ago`;
  };

  const applyVoiceStats = useCallback((res) => {
    if (!res) return;
    const agents = res.agents || [];
    const parseNum = (val, fallback = 0) => {
      if (typeof val === 'number') return Number.isNaN(val) ? fallback : val;
      if (typeof val === 'string') {
        const parsed = parseInt(val.replace(/,/g, ''), 10);
        return Number.isNaN(parsed) ? fallback : parsed;
      }
      return fallback;
    };

    const totalCallsNum = res.rawTotalCalls ?? parseNum(res.totalCalls, 0);
    const answeredCallsNum = res.rawAnsweredCalls ?? parseNum(res.answeredCalls, 0);
    const qualifiedLeadsNum = res.rawQualifiedLeads ?? parseNum(res.qualifiedLeads, 0);

    const agentCards = AGENT_IDS.map((id) => {
      const agentData = agents.find((a) => a.id === id) || {};
      const calls = agentData.rawCalls ?? parseNum(agentData.calls, 0);
      return {
        ...AGENTS_CONFIG[id],
        callsToday: calls,
        health: calls > 0 ? 'Active Running' : 'Standby',
      };
    });

    setVoiceData({
      totalCallsToday: totalCallsNum,
      answeredCallsToday: answeredCallsNum,
      qualifiedLeadsToday: qualifiedLeadsNum,
      agents: agentCards,
    });
  }, []);

  /**
   * Conditional RBAC-aware loader: skips any dataset the active role cannot access,
   * and discards stale responses if the user/role switches mid-flight (e.g. View As).
   */
  const loadPermittedTelemetry = useCallback(
    async (forceRefresh = false) => {
      const runId = ++telemetryRunIdRef.current;
      const isCurrent = () => telemetryRunIdRef.current === runId;
      const taskItems = [];
      const pushTask = (weight, promise, isCore = true) => {
        taskItems.push({ weight, isCore, promise: Promise.resolve(promise) });
        return promise;
      };

      const shouldFetchPortfolio = permMap.owners || permMap.buildings;
      const shouldFetchVoice = Boolean(permMap.voice);
      const shouldFetchWorkflows = Boolean(permMap.workflows);
      const shouldFetchListings = Boolean(permMap.listing);
      const shouldFetchTickets = Boolean(permMap.tickets);
      const shouldFetchPipeline = role === 'agent' && Boolean(permMap.activity);
      const shouldFetchTeam = role === 'superadmin' || Boolean(permMap.roles);
      const shouldFetchCleaning = Boolean(permMap.leads);

      if (shouldFetchCleaning) {
        setLoadingCleaning(true);
        pushTask(
          5,
          fetchDataCleaningSummary()
            .then((res) => {
              if (isCurrent() && res) setCleaningSummary(res);
            })
            .finally(() => isCurrent() && setLoadingCleaning(false))
        );
      } else {
        setLoadingCleaning(false);
      }

      if (role !== 'agent') {
        const inReqId = ++inboundReqIdRef.current;
        setLoadingInboundLeads(true);
        pushTask(
          18,
          fetchBitrixInboundLeadsSummary(inboundPeriod, forceRefresh)
            .then((res) => {
              if (isCurrent() && inReqId === inboundReqIdRef.current && res) setInboundLeads(res);
            })
            .finally(() => {
              if (isCurrent() && inReqId === inboundReqIdRef.current) setLoadingInboundLeads(false);
            }),
          false
        );

        const outReqId = ++outboundReqIdRef.current;
        setLoadingOutboundLeads(true);
        pushTask(
          18,
          fetchBitrixOutboundLeadsSummary(outboundPeriod, forceRefresh)
            .then((res) => {
              if (isCurrent() && outReqId === outboundReqIdRef.current && res) setOutboundLeads(res);
            })
            .finally(() => {
              if (isCurrent() && outReqId === outboundReqIdRef.current) setLoadingOutboundLeads(false);
            }),
          false
        );

        const outCallsReqId = ++outboundCallsReqIdRef.current;
        setLoadingOutboundCalls(true);
        pushTask(
          18,
          fetchBitrixOutboundCallsSummary(outboundCallsPeriod, forceRefresh)
            .then((res) => {
              if (isCurrent() && outCallsReqId === outboundCallsReqIdRef.current && res) setOutboundCalls(res);
            })
            .finally(() => {
              if (isCurrent() && outCallsReqId === outboundCallsReqIdRef.current) setLoadingOutboundCalls(false);
            }),
          false
        );

        const waReqId = ++whatsappReqIdRef.current;
        setLoadingWhatsappLeads(true);
        pushTask(
          14,
          fetchWhatsAppOverviewSummary(whatsappPeriod)
            .then((res) => {
              if (isCurrent() && waReqId === whatsappReqIdRef.current && res) setWhatsappLeads(res);
            })
            .finally(() => {
              if (isCurrent() && waReqId === whatsappReqIdRef.current) setLoadingWhatsappLeads(false);
            }),
          false
        );
      } else {
        setLoadingInboundLeads(false);
        setLoadingOutboundLeads(false);
        setLoadingOutboundCalls(false);
        setLoadingWhatsappLeads(false);
      }

      if (shouldFetchPortfolio) {
        setLoadingPortfolio(true);
        pushTask(
          12,
          fetchPortfolioOverviewCounts(forceRefresh)
            .then((res) => {
              if (isCurrent() && res) setPortfolio(res);
            })
            .finally(() => isCurrent() && setLoadingPortfolio(false))
        );
      } else {
        setLoadingPortfolio(false);
      }

      if (shouldFetchTickets) {
        setLoadingTickets(true);
        pushTask(
          5,
          fetchTicketsSummary(currentUser)
            .then((res) => {
              if (isCurrent() && res) setTickets(res);
            })
            .finally(() => isCurrent() && setLoadingTickets(false))
        );
      } else {
        setLoadingTickets(false);
      }

      if (shouldFetchTeam) {
        setLoadingTeam(true);
        pushTask(
          5,
          fetchTeamRoleSummary()
            .then((res) => {
              if (isCurrent() && res) setTeamSummary(res);
            })
            .finally(() => isCurrent() && setLoadingTeam(false))
        );
      } else {
        setLoadingTeam(false);
      }

      if (shouldFetchVoice) {
        pushTask(
          10,
          fetchVoiceOverview({ timeFilter: 'Daily', selectedDate }).then((res) => {
            if (isCurrent() && res) applyVoiceStats(res);
          })
        );
        if (role === 'superadmin') {
          setLoadingVoiceSummary(true);
          pushTask(
            10,
            fetchSuperadminVoiceSummary(selectedDate)
              .then((res) => {
                if (isCurrent() && res) setVoiceCostSummary(res);
              })
              .finally(() => isCurrent() && setLoadingVoiceSummary(false))
          );
        } else {
          setLoadingVoiceSummary(false);
        }
      } else {
        setLoadingVoiceSummary(false);
      }

      if (role === 'superadmin' && shouldFetchListings) {
        setLoadingBitrixListings(true);
        pushTask(
          6,
          fetchBitrixActiveListings()
            .then((res) => {
              if (isCurrent() && res) setBitrixListings(res);
            })
            .finally(() => isCurrent() && setLoadingBitrixListings(false)),
          false
        );
      } else {
        setLoadingBitrixListings(false);
      }

      if (shouldFetchWorkflows) {
        setLoadingN8n(true);
        pushTask(
          14,
          fetchN8nWorkflows(forceRefresh)
            .then((res) => {
              if (isCurrent() && res) setN8nData(res);
            })
            .finally(() => isCurrent() && setLoadingN8n(false)),
          false
        );
      } else {
        setLoadingN8n(false);
      }

      if (shouldFetchPipeline) {
        setLoadingPipeline(true);
        const pipelinePromise = fetchMatchedAgentPipeline(currentUser)
          .then((res) => {
            if (isCurrent() && res) setPipeline(res);
            return res;
          })
          .finally(() => isCurrent() && setLoadingPipeline(false));
        pushTask(6, pipelinePromise);

        if (shouldFetchListings) {
          setLoadingListings(true);
          pushTask(
            6,
            pipelinePromise
              .then((pl) =>
                fetchListingsSnapshot(currentUser, pl?.matchedAgent?.id || null, forceRefresh)
              )
              .then((res) => {
                if (isCurrent() && res) setListings(res);
              })
              .finally(() => isCurrent() && setLoadingListings(false))
          );
        } else {
          setLoadingListings(false);
        }
      } else {
        setLoadingPipeline(false);
        if (shouldFetchListings) {
          setLoadingListings(true);
          pushTask(
            6,
            fetchListingsSnapshot(currentUser, null, forceRefresh)
              .then((res) => {
                if (isCurrent() && res) setListings(res);
              })
              .finally(() => isCurrent() && setLoadingListings(false))
          );
        } else {
          setLoadingListings(false);
        }
      }

      if (!hasBootedRef.current) {
        const totalWeight = Math.max(1, taskItems.reduce((sum, item) => sum + item.weight, 0));
        let settledWeight = 0;
        const startTime = performance.now();
        let estimatedMs = 6500;
        try {
          const savedMs = Number(localStorage.getItem('asquared_overview_load_ms'));
          if (Number.isFinite(savedMs) && savedMs >= 1000 && savedMs <= 30000) {
            estimatedMs = savedMs;
          }
        } catch {
          // ignore storage errors
        }

        let displayedProgress = 4;
        let rafId = null;
        let allSettled = false;

        const tickProgress = () => {
          if (!isCurrent()) return;
          const elapsed = performance.now() - startTime;
          const weightRatio = settledWeight / totalWeight;
          const timeRatio = 1 - Math.exp((-2.2 * elapsed) / estimatedMs);
          const targetPct = allSettled
            ? 100
            : Math.min(99.2, (weightRatio * 0.65 + timeRatio * 0.35) * 99.2);

          displayedProgress += (targetPct - displayedProgress) * (allSettled ? 0.35 : 0.14);
          if (allSettled && displayedProgress > 99.6) {
            displayedProgress = 100;
          }
          setBootProgress(displayedProgress);

          if (!allSettled || displayedProgress < 100) {
            rafId = requestAnimationFrame(tickProgress);
          }
        };

        rafId = requestAnimationFrame(tickProgress);

        const trackedTasks = taskItems.map((item) =>
          item.promise.finally(() => {
            settledWeight += item.weight;
          })
        );

        try {
          await Promise.allSettled(trackedTasks);
        } finally {
          allSettled = true;
        }

        if (isCurrent()) {
          const actualMs = Math.round(performance.now() - startTime);
          try {
            if (actualMs >= 500 && actualMs <= 30000) {
              localStorage.setItem('asquared_overview_load_ms', String(actualMs));
            }
          } catch {
            // ignore storage errors
          }
          if (rafId) cancelAnimationFrame(rafId);
          setBootProgress(100);
          setTimeout(() => {
            if (!isCurrent()) return;
            setBootFadingOut(true);
            setTimeout(() => {
              hasBootedRef.current = true;
              setBootOverlayVisible(false);
              setBootFadingOut(false);
            }, 200);
          }, 140);
        } else if (rafId) {
          cancelAnimationFrame(rafId);
        }
      } else {
        await Promise.allSettled(taskItems.map((item) => item.promise));
      }
    },
    [permMap, role, currentUser, selectedDate, applyVoiceStats]
  );

  useEffect(() => {
    loadPermittedTelemetry(false);
  }, [loadPermittedTelemetry]);

  // Persist stale-while-revalidate snapshot for instant repeat loads
  useEffect(() => {
    if (!hasBootedRef.current) return undefined;
    const timer = setTimeout(() => {
      try {
        localStorage.setItem(
          snapshotKey,
          JSON.stringify({
            savedAt: Date.now(),
            data: {
              portfolio,
              listings,
              tickets,
              pipeline,
              teamSummary,
              cleaningSummary,
              inboundLeads,
              outboundLeads,
              outboundCalls,
              voiceData,
              voiceCostSummary,
              bitrixListings,
              n8nData,
            },
          })
        );
      } catch {
        // ignore storage quota errors
      }
    }, 250);
    return () => clearTimeout(timer);
  }, [
    snapshotKey,
    portfolio,
    listings,
    tickets,
    pipeline,
    teamSummary,
    cleaningSummary,
    inboundLeads,
    outboundLeads,
    outboundCalls,
    voiceData,
    voiceCostSummary,
    bitrixListings,
    n8nData,
  ]);

  // Refresh Overview ticket counter immediately when tickets change elsewhere in UI
  useEffect(() => {
    if (!permMap.tickets) return undefined;
    const handleTicketRefresh = () => {
      fetchTicketsSummary(currentUser).then((res) => {
        if (res) setTickets(res);
      });
    };
    window.addEventListener(TICKETS_UPDATED_EVENT, handleTicketRefresh);
    return () => window.removeEventListener(TICKETS_UPDATED_EVENT, handleTicketRefresh);
  }, [permMap.tickets, currentUser]);

  // Subscribe to Voice Realtime WebSocket ONLY when Voice Centre is permitted
  useEffect(() => {
    if (!permMap.voice) return undefined;

    const unsubscribe = subscribeToVoiceTelemetry(() => {
      fetchVoiceOverview({ timeFilter: 'Daily', selectedDate })
        .then((res) => {
          if (res) applyVoiceStats(res);
        })
        .catch(() => {});

      if (role === 'superadmin') {
        fetchSuperadminVoiceSummary(selectedDate)
          .then((res) => {
            if (res) setVoiceCostSummary(res);
          })
          .catch(() => {});
      }
    });

    return () => {
      if (typeof unsubscribe === 'function') unsubscribe();
    };
  }, [permMap.voice, role, selectedDate, applyVoiceStats]);

  // Real-time subscription for Listing Studio (real_estate_listings)
  useEffect(() => {
    if (!permMap.listing) return undefined;

    const syncListings = () => {
      fetchListingsSnapshot(currentUser, null, true)
        .then((res) => {
          if (res) setListings(res);
        })
        .catch(() => {});
    };

    const channel = supabase
      .channel('overview-listings-realtime')
      .on(
        'postgres_changes',
        { event: '*', schema: 'public', table: 'real_estate_listings' },
        syncListings
      )
      .subscribe();

    window.addEventListener('focus', syncListings);

    return () => {
      window.removeEventListener('focus', syncListings);
      supabase.removeChannel(channel);
    };
  }, [permMap.listing, currentUser]);

  const handleRefresh = async () => {
    setRefreshing(true);
    hasBootedRef.current = false;
    setBootProgress(4);
    setBootFadingOut(false);
    setBootOverlayVisible(true);
    try {
      await loadPermittedTelemetry(true);
    } finally {
      setTimeout(() => setRefreshing(false), 350);
    }
  };

  const handleInboundPeriodChange = async (nextPeriod) => {
    setInboundPeriod(nextPeriod);
    const inReqId = ++inboundReqIdRef.current;
    setLoadingInboundLeads(true);
    try {
      const res = await fetchBitrixInboundLeadsSummary(nextPeriod, false);
      if (inReqId === inboundReqIdRef.current && res) {
        setInboundLeads(res);
      }
    } finally {
      if (inReqId === inboundReqIdRef.current) setLoadingInboundLeads(false);
    }
  };

  const handleOutboundPeriodChange = async (nextPeriod) => {
    setOutboundPeriod(nextPeriod);
    const outReqId = ++outboundReqIdRef.current;
    setLoadingOutboundLeads(true);
    try {
      const res = await fetchBitrixOutboundLeadsSummary(nextPeriod, false);
      if (outReqId === outboundReqIdRef.current && res) {
        setOutboundLeads(res);
      }
    } finally {
      if (outReqId === outboundReqIdRef.current) setLoadingOutboundLeads(false);
    }
  };

  const handleOutboundCallsPeriodChange = async (nextPeriod) => {
    setOutboundCallsPeriod(nextPeriod);
    const reqId = ++outboundCallsReqIdRef.current;
    setLoadingOutboundCalls(true);
    try {
      const res = await fetchBitrixOutboundCallsSummary(nextPeriod, false);
      if (reqId === outboundCallsReqIdRef.current && res) {
        setOutboundCalls(res);
      }
    } finally {
      if (reqId === outboundCallsReqIdRef.current) setLoadingOutboundCalls(false);
    }
  };

  const handleWhatsappPeriodChange = async (nextPeriod) => {
    setWhatsappPeriod(nextPeriod);
    const reqId = ++whatsappReqIdRef.current;
    setLoadingWhatsappLeads(true);
    try {
      const res = await fetchWhatsAppOverviewSummary(nextPeriod);
      if (reqId === whatsappReqIdRef.current && res) {
        setWhatsappLeads(res);
      }
    } finally {
      if (reqId === whatsappReqIdRef.current) setLoadingWhatsappLeads(false);
    }
  };

  const safeNavigate = (tab) => {
    if (onNavigate && tab) onNavigate(tab);
  };

  const displayName = currentUser?.name || currentUser?.email?.split('@')[0] || 'Team Member';

  return (
    <>
      {bootOverlayVisible &&
        typeof document !== 'undefined' &&
        createPortal(
          <div
            className={`fixed inset-0 z-[9999] bg-black flex flex-col items-center justify-center p-6 select-none transition-opacity duration-200 ${
              bootFadingOut ? 'opacity-0 pointer-events-none' : 'opacity-100'
            }`}
          >
            <div className="w-64 sm:w-80 flex flex-col gap-2.5">
              <div className="flex items-center justify-between text-[11px] font-medium text-slate-400">
                <span>Loading dashboard...</span>
                <span className="tabular-nums text-[#e2e0cc] font-semibold">
                  {Math.round(bootProgress)}%
                </span>
              </div>
              <div className="w-full h-1.5 rounded-full bg-white/[0.08] border border-white/10 overflow-hidden">
                <div
                  className="h-full rounded-full"
                  style={{
                    width: `${bootProgress.toFixed(2)}%`,
                    background: 'linear-gradient(90deg, rgba(183, 169, 144, 0.55) 0%, #b7a990 60%, #e2e0cc 100%)',
                    boxShadow: '0 0 12px rgba(183, 169, 144, 0.4)',
                  }}
                />
              </div>
            </div>
          </div>,
          document.body
        )}
      <div className="w-full flex flex-col gap-6 select-text text-white font-sans animate-fade-in pr-1 pb-16">
      {/* ─── TOP HEADER BAR ────────────────────────────────────────────────── */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <div className="flex items-center gap-2.5 flex-wrap">
          <h1 className="ds-page-title">Overview</h1>
          {isImpersonating && (
            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-200 border border-amber-400/40">
              <Eye className="w-3 h-3" />
              Preview: {displayName}
            </span>
          )}
        </div>

        <div className="flex items-center gap-2.5 self-start sm:self-auto">
          {currentUser && onOpenRaiseTicket && (
            <button
              type="button"
              onClick={onOpenRaiseTicket}
              title="Report a bug, data issue, or suggestion from this page"
              className="ds-btn-secondary text-[#e2e0cc] hover:border-[#b7a990]/40"
            >
              <LifeBuoy className="w-4 h-4 text-[#b7a990] shrink-0" />
              <span>Raise a Ticket</span>
            </button>
          )}

          <button
            type="button"
            onClick={handleRefresh}
            disabled={refreshing}
            className="ds-btn-secondary"
          >
            <RefreshCw className={`w-3.5 h-3.5 text-[#b7a990] ${refreshing ? 'animate-spin' : ''}`} />
            <span>{refreshing ? 'Syncing...' : 'Refresh'}</span>
          </button>
        </div>
      </div>

      {/* ─── ROLE-TAILORED BODY ────────────────────────────────────────────── */}
      {role === 'agent' ? (
        <AgentWorkbench
          currentUser={currentUser}
          can={can}
          portfolio={portfolio}
          listings={listings}
          tickets={tickets}
          pipeline={pipeline}
          voiceData={voiceData}
          n8nData={n8nData}
          loadingPortfolio={loadingPortfolio}
          loadingListings={loadingListings}
          loadingTickets={loadingTickets}
          loadingPipeline={loadingPipeline}
          loadingN8n={loadingN8n}
          showAllWorkflows={showAllWorkflows}
          setShowAllWorkflows={setShowAllWorkflows}
          formatTimeAgo={formatTimeAgo}
          onNavigate={safeNavigate}
          onSelectListing={onSelectListing}
          onOpenRaiseTicket={onOpenRaiseTicket}
        />
      ) : (
        <LeadershipOverview
          isSuperAdmin={role === 'superadmin'}
          can={can}
          portfolio={portfolio}
          listings={listings}
          tickets={tickets}
          teamSummary={teamSummary}
          cleaningSummary={cleaningSummary}
          loadingCleaning={loadingCleaning}
          inboundLeads={inboundLeads}
          loadingInboundLeads={loadingInboundLeads}
          inboundPeriod={inboundPeriod}
          onInboundPeriodChange={handleInboundPeriodChange}
          outboundLeads={outboundLeads}
          loadingOutboundLeads={loadingOutboundLeads}
          outboundPeriod={outboundPeriod}
          onOutboundPeriodChange={handleOutboundPeriodChange}
          outboundCalls={outboundCalls}
          loadingOutboundCalls={loadingOutboundCalls}
          outboundCallsPeriod={outboundCallsPeriod}
          onOutboundCallsPeriodChange={handleOutboundCallsPeriodChange}
          whatsappLeads={whatsappLeads}
          loadingWhatsappLeads={loadingWhatsappLeads}
          whatsappPeriod={whatsappPeriod}
          onWhatsappPeriodChange={handleWhatsappPeriodChange}
          voiceData={voiceData}
          voiceCostSummary={voiceCostSummary}
          loadingVoiceSummary={loadingVoiceSummary}
          bitrixListings={bitrixListings}
          loadingBitrixListings={loadingBitrixListings}
          n8nData={n8nData}
          loadingPortfolio={loadingPortfolio}
          loadingListings={loadingListings}
          loadingTickets={loadingTickets}
          loadingTeam={loadingTeam}
          loadingN8n={loadingN8n}
          showAllWorkflows={showAllWorkflows}
          setShowAllWorkflows={setShowAllWorkflows}
          formatTimeAgo={formatTimeAgo}
          onNavigate={safeNavigate}
          onSelectListing={onSelectListing}
          onOpenRaiseTicket={onOpenRaiseTicket}
        />
      )}
      </div>
    </>
  );
}
