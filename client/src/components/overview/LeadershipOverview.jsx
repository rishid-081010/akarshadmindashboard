import React, { useState, useRef } from 'react';
import { ShieldAlert, ArrowUpRight, Search, Sparkles, ChevronDown, Paperclip } from 'lucide-react';
import InboundLeadsChart from './InboundLeadsChart';
import {
  BITRIX_PROPERTY_LISTINGS_URL,
  TRANSACTIONAL_DASHBOARD_URL,
} from '../../utils/overviewRoleService';
import {
  KpiStatCard,
  SupportQueueCard,
  ListingsPulseCard,
  QuickAccessStrip,
  VoiceFleetCard,
  WorkflowsOverviewCard,
} from './OverviewShared';

function formatUsd(val, decimals = 2) {
  const num = Number(val || 0);
  if (!Number.isFinite(num)) return '$0.00';
  return `$${num.toLocaleString('en-US', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  })}`;
}

/**
 * SuperAdmin (Executive Command) & Admin (Operations Command) Overview
 * Strictly gates every KPI, panel, and telemetry block by featureAccessService permissions.
 */
export default function LeadershipOverview({
  isSuperAdmin,
  can,
  portfolio,
  listings,
  tickets,
  teamSummary,
  cleaningSummary,
  loadingCleaning,
  voiceData,
  voiceCostSummary,
  loadingVoiceSummary,
  bitrixListings,
  loadingBitrixListings,
  n8nData,
  loadingPortfolio,
  loadingListings,
  loadingTickets,
  loadingTeam,
  loadingN8n,
  showAllWorkflows,
  setShowAllWorkflows,
  formatTimeAgo,
  onNavigate,
  onSelectListing,
  onOpenRaiseTicket,
  inboundLeads,
  loadingInboundLeads,
  inboundPeriod,
  onInboundPeriodChange,
  outboundLeads,
  loadingOutboundLeads,
  outboundPeriod,
  onOutboundPeriodChange,
  outboundCalls,
  loadingOutboundCalls,
  outboundCallsPeriod,
  onOutboundCallsPeriodChange,
  whatsappLeads,
  loadingWhatsappLeads,
  whatsappPeriod,
  onWhatsappPeriodChange,
}) {
  const [ticketsExpanded, setTicketsExpanded] = useState(false);
  const [aiQuickInput, setAiQuickInput] = useState('');
  const [searchQuickInput, setSearchQuickInput] = useState('');
  const [aiAttachedFile, setAiAttachedFile] = useState(null);
  const aiFileRef = useRef(null);

  const handleSearchQuickSubmit = (e) => {
    if (e) e.preventDefault();
    const q = searchQuickInput.trim();
    if (q) {
      window.location.hash = `#search?q=${encodeURIComponent(q)}`;
    }
    setSearchQuickInput('');
    onNavigate && onNavigate('search');
  };

  const handleAiQuickSubmit = async (e) => {
    if (e) e.preventDefault();
    const trimmed = aiQuickInput.trim();
    if (!trimmed && !aiAttachedFile) {
      onNavigate && onNavigate('agent');
      return;
    }
    let fullPrompt = trimmed;
    if (aiAttachedFile) {
      fullPrompt = `${trimmed ? `${trimmed}\n\n` : ''}[Attached file: ${aiAttachedFile.name}]${
        aiAttachedFile.preview ? `\n\`\`\`\n${aiAttachedFile.preview}\n\`\`\`` : ''
      }`;
    }
    try {
      localStorage.setItem('asquared_ai_agent_pending_prompt', fullPrompt);
    } catch {}
    setAiQuickInput('');
    setAiAttachedFile(null);
    onNavigate && onNavigate('agent');
  };

  const handleAiFileChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => {
      const text = typeof reader.result === 'string' ? reader.result.slice(0, 2000) : '';
      setAiAttachedFile({ name: file.name, preview: text });
    };
    reader.readAsText(file);
    e.target.value = '';
  };
  // Build top 4 KPI slots: dedicated executive cards for SuperAdmin, role-gated ops cards for Admin
  const kpiCards = [];

  if (isSuperAdmin) {
    if (can('voice')) {
      const dailyCalls = Number(voiceCostSummary?.dailyCalls ?? voiceData?.totalCallsToday ?? 0);
      const dailyCost = Number(voiceCostSummary?.dailyCost || 0);
      const dailyPerCall = Number(voiceCostSummary?.dailyCostPerCall || 0);

      kpiCards.push({
        key: 'superadmin-voice-cost',
        label: 'Voice Calls (Today)',
        metrics: [
          { label: 'Total Calls', value: dailyCalls.toLocaleString(), tone: 'default' },
          { label: 'Total Cost', value: formatUsd(dailyCost, 2), tone: 'gold' },
          { label: 'Cost / Call', value: formatUsd(dailyPerCall, 3), tone: 'emerald' },
        ],
        loading: loadingVoiceSummary,
        onClick: () => onNavigate && onNavigate('voice'),
      });
    }

    if (can('listing')) {
      const totalListings = Number(listings?.totalCount || 0);
      const published = Number(listings?.completedCount || 0);
      const pipeline = Number(listings?.pipelineCount ?? Math.max(0, totalListings - published));

      kpiCards.push({
        key: 'superadmin-live-listings',
        label: 'Live Listings',
        value: totalListings.toLocaleString(),
        metrics: [
          { label: 'Published', value: published.toLocaleString(), tone: 'emerald' },
          { label: 'Pipeline', value: pipeline.toLocaleString(), tone: 'gold' },
        ],
        loading: loadingListings,
        onClick: () => onNavigate && onNavigate('listing'),
      });
    }

    if (can('transactions')) {
      kpiCards.push({
        key: 'superadmin-transactions',
        label: 'DLD Transactions',
        description: 'Dubai Land Department market & historical sales analytics.',
        href: TRANSACTIONAL_DASHBOARD_URL,
      });
    }
  } else {
    if (can('owners')) {
      kpiCards.push({
        key: 'owners-ops',
        label: 'Reachable Owners',
        value: Number(portfolio?.reachableOwnersCount || 0).toLocaleString(),
        metrics: [
          {
            label: 'Verified',
            value: Number(portfolio?.verifiedOwnersCount || 0).toLocaleString(),
            tone: 'emerald',
          },
        ],
        loading: loadingPortfolio,
        onClick: () => onNavigate && onNavigate('owners'),
      });
    } else if (can('buildings')) {
      kpiCards.push({
        key: 'buildings-fallback',
        label: 'Buildings',
        value: Number(portfolio?.buildingsCount || 0).toLocaleString(),
        loading: loadingPortfolio,
        onClick: () => onNavigate && onNavigate('buildings'),
      });
    }

    if (can('voice')) {
      kpiCards.push({
        key: 'voice',
        label: 'Voice Calls (Today)',
        value: Number(voiceData?.totalCallsToday || 0).toLocaleString(),
        metrics: [
          {
            label: 'Connected',
            value: Number(voiceData?.answeredCallsToday || 0).toLocaleString(),
            tone: 'emerald',
          },
          {
            label: 'Qualified',
            value: Number(voiceData?.qualifiedLeadsToday || 0).toLocaleString(),
            tone: 'gold',
          },
        ],
        onClick: () => onNavigate && onNavigate('voice'),
      });
    } else if (can('buildings') && can('owners')) {
      kpiCards.push({
        key: 'buildings-secondary',
        label: 'Buildings',
        value: Number(portfolio?.buildingsCount || 0).toLocaleString(),
        loading: loadingPortfolio,
        onClick: () => onNavigate && onNavigate('buildings'),
      });
    }

    if (can('listing')) {
      const totalListings = Number(listings?.totalCount || 0);
      const completed = Number(listings?.completedCount || 0);
      const pipeline = Number(listings?.pipelineCount ?? Math.max(0, totalListings - completed));
      kpiCards.push({
        key: 'listing',
        label: 'Listings Studio',
        value: totalListings.toLocaleString(),
        metrics: [
          { label: 'Published', value: completed.toLocaleString(), tone: 'emerald' },
          { label: 'Pipeline', value: pipeline.toLocaleString(), tone: 'gold' },
        ],
        loading: loadingListings,
        onClick: () => onNavigate && onNavigate('listing'),
      });
    }

    if (can('tickets')) {
      kpiCards.push({
        key: 'tickets',
        label: 'Support Inbox',
        badge: tickets?.unreadCount > 0 ? `${tickets.unreadCount} unread` : undefined,
        value: Number(tickets?.openTotal || 0).toLocaleString(),
        metrics: [
          { label: 'Open', value: Number(tickets?.openCount || 0).toLocaleString(), tone: 'amber' },
          { label: 'Resolved', value: Number(tickets?.resolvedCount || 0).toLocaleString(), tone: 'emerald' },
        ],
        loading: loadingTickets,
        onClick: () => onNavigate && onNavigate('tickets'),
      });
    } else if (can('workflows')) {
      kpiCards.push({
        key: 'workflows-kpi',
        label: 'Active Workflows',
        value: Number(n8nData?.summary?.activeWorkflows || 0).toLocaleString(),
        metrics: [
          {
            label: 'Runs Today',
            value: Number(n8nData?.summary?.totalExecutionsToday || 0).toLocaleString(),
            tone: 'emerald',
          },
        ],
        loading: loadingN8n,
        onClick: () => onNavigate && onNavigate('workflows'),
      });
    }
  }

  const showGovernanceCard = isSuperAdmin || can('roles');
  const hasLeftColumn = can('listing');
  const hasRightColumn = can('tickets') || showGovernanceCard;
  const hasWideTicketsCard = kpiCards.some((c) => c.className?.includes('lg:col-span-2'));

  return (
    <div className="flex flex-col gap-6">
      {/* Top Asymmetric Bento: Inbound Leads + Support Tickets (Left) | Top KPIs + Ask AI/Search + Outbound Leads (Right) */}
      <div className="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch">
        {/* Left Column: Square Inbound Leads (Top) + Support Tickets (Below) */}
        <div className="xl:col-span-6 flex flex-col gap-5">
          <InboundLeadsChart
            title="Inbound Leads"
            data={inboundLeads}
            loading={loadingInboundLeads}
            period={inboundPeriod}
            onPeriodChange={onInboundPeriodChange}
          />

          {can('tickets') && (
            <div className="flex-1 flex flex-col">
              {isSuperAdmin ? (
                <div className="ds-card p-5 flex-1 flex flex-col justify-between gap-4">
                <div>
                  <div className="flex items-center justify-between gap-2 mb-3.5 pb-3 border-b border-[#1b2b3d]">
                    <div className="flex items-center gap-2">
                      <h3 className="text-base font-bold text-white tracking-tight">Support Tickets</h3>
                      {tickets?.unreadCount > 0 && (
                        <span className="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-[#b7a990]/15 text-[#e2e0cc] border border-[#b7a990]/30">
                          {tickets.unreadCount} unread
                        </span>
                      )}
                    </div>
                    <button
                      type="button"
                      onClick={() => onNavigate && onNavigate('tickets')}
                      title="Open Support Tickets"
                      className="w-7 h-7 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 hover:border-[#b7a990]/50 flex items-center justify-center text-slate-300 hover:text-[#b7a990] transition-colors cursor-pointer"
                    >
                      <ArrowUpRight className="w-3.5 h-3.5" />
                    </button>
                  </div>

                  {/* Raised by You & Raised to You summary */}
                  <div className="grid grid-cols-2 gap-5 divide-x divide-white/10">
                    <div>
                      <div className="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                        Raised by You
                      </div>
                      <div className="space-y-1.5 text-sm">
                        <div className="flex items-center justify-between">
                          <span className="text-slate-400">Total</span>
                          <span className="font-bold text-white tabular-nums">{Number(tickets?.raisedByMe?.total || 0).toLocaleString()}</span>
                        </div>
                        <div className="flex items-center justify-between">
                          <span className="text-slate-400">Resolved</span>
                          <span className="font-bold text-emerald-300 tabular-nums">{Number(tickets?.raisedByMe?.resolved || 0).toLocaleString()}</span>
                        </div>
                        <div className="flex items-center justify-between">
                          <span className="text-slate-400">Unresolved</span>
                          <span className="font-bold text-amber-300 tabular-nums">{Number(tickets?.raisedByMe?.unresolved || 0).toLocaleString()}</span>
                        </div>
                      </div>
                    </div>
                    <div className="pl-5">
                      <div className="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                        Raised to You
                      </div>
                      <div className="space-y-1.5 text-sm">
                        <div className="flex items-center justify-between">
                          <span className="text-slate-400">Total</span>
                          <span className="font-bold text-white tabular-nums">{Number(tickets?.assignedToMe?.total || 0).toLocaleString()}</span>
                        </div>
                        <div className="flex items-center justify-between">
                          <span className="text-slate-400">Resolved</span>
                          <span className="font-bold text-emerald-300 tabular-nums">{Number(tickets?.assignedToMe?.resolved || 0).toLocaleString()}</span>
                        </div>
                        <div className="flex items-center justify-between">
                          <span className="text-slate-400">To Resolve</span>
                          <span className="font-bold text-amber-300 tabular-nums">{Number(tickets?.assignedToMe?.unresolved || 0).toLocaleString()}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                {/* Collapsible Tickets Raised to You (minimized by default) */}
                <div className="pt-3 border-t border-[#1b2b3d]">
                  <button
                    type="button"
                    onClick={() => setTicketsExpanded((v) => !v)}
                    className="w-full flex items-center justify-between gap-2 text-xs font-bold uppercase tracking-wider text-slate-300 hover:text-white transition-colors cursor-pointer"
                  >
                    <span>Tickets Raised to You ({(tickets?.assignedTickets || []).length})</span>
                    <ChevronDown
                      className={`w-4 h-4 text-slate-400 transition-transform duration-150 ${
                        ticketsExpanded ? 'rotate-180' : ''
                      }`}
                    />
                  </button>

                  <div className="mt-3 overflow-y-auto max-h-[240px] custom-scrollbar space-y-2 pr-1">
                    {loadingTickets ? (
                      <div className="py-3.5 text-center text-xs text-slate-400">Loading tickets...</div>
                    ) : (tickets?.assignedTickets || []).length === 0 ? (
                      <div className="py-3.5 text-center text-xs text-slate-400 ds-subcard">
                        No tickets currently assigned to you.
                      </div>
                    ) : (
                      (ticketsExpanded
                        ? tickets?.assignedTickets || []
                        : (tickets?.assignedTickets || []).slice(0, 1)
                      ).map((t) => (
                        <div
                          key={t.id}
                          onClick={() => onNavigate && onNavigate('tickets')}
                          className="ds-subcard ds-subcard-interactive px-3.5 py-2.5 cursor-pointer flex items-center justify-between gap-3"
                        >
                          <div className="min-w-0">
                            <div className="text-sm font-semibold text-white truncate">
                              {t.subject || t.title || `Ticket #${t.ticket_number || t.id}`}
                            </div>
                            <div className="text-xs text-slate-400 truncate mt-0.5">
                              {t.reporter_name || t.reporter_email || 'Team Member'} · {t.status?.replace('_', ' ') || 'open'}
                            </div>
                          </div>
                          <span className="text-[11px] font-bold uppercase px-2 py-0.5 rounded-full bg-white/5 border border-white/10 text-slate-300 shrink-0">
                            {t.priority || 'normal'}
                          </span>
                        </div>
                      ))
                    )}
                  </div>
                </div>
              </div>
            ) : (
              <SupportQueueCard
                title="Team Support Triage"
                ticketsState={tickets}
                loading={loadingTickets}
                isAdminRole={true}
                onNavigate={onNavigate}
                onOpenRaiseTicket={onOpenRaiseTicket}
              />
            )}
            </div>
          )}
        </div>

        {/* Right Column: Top KPIs + Ask AI / Search + Outbound Leads */}
        <div className="xl:col-span-6 flex flex-col gap-5">
          {kpiCards.filter((c) => c.key !== 'superadmin-transactions').length > 0 && (
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              {kpiCards
                .filter((c) => c.key !== 'superadmin-transactions')
                .slice(0, 4)
                .map((card) => (
                  <KpiStatCard
                    key={card.key}
                    label={card.label}
                    value={card.value}
                    metrics={card.metrics}
                    sections={card.sections}
                    description={card.description}
                    href={card.href}
                    badge={card.badge}
                    loading={card.loading}
                    onClick={card.onClick}
                    className={card.className || ''}
                  />
                ))}
            </div>
          )}

          {(can('agent') || can('search')) && (
            <div className={`grid grid-cols-1 ${can('agent') && can('search') ? 'lg:grid-cols-2' : ''} gap-5`}>
              {can('agent') && (
                <div className="ds-card p-5 flex flex-col justify-between gap-3">
                  <div className="flex items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <Sparkles className="w-4 h-4 text-[#b7a990]" />
                      <h3 className="text-sm font-bold text-white tracking-tight">Ask AI anything</h3>
                    </div>
                    <button
                      type="button"
                      onClick={() => onNavigate && onNavigate('agent')}
                      title="Open AI Agent"
                      className="w-7 h-7 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 hover:border-[#b7a990]/50 flex items-center justify-center text-slate-300 hover:text-[#b7a990] transition-colors cursor-pointer"
                    >
                      <ArrowUpRight className="w-3.5 h-3.5" />
                    </button>
                  </div>
                  <form
                    onSubmit={handleAiQuickSubmit}
                    className="w-full bg-[#06111e]/80 focus-within:bg-[#0c1a2e] border border-white/15 focus-within:border-[#b7a990]/50 rounded-xl px-3 py-2 text-sm text-white flex items-center gap-2 transition-all"
                  >
                    <input
                      ref={aiFileRef}
                      type="file"
                      className="hidden"
                      onChange={handleAiFileChange}
                    />
                    <button
                      type="button"
                      onClick={() => aiFileRef.current?.click()}
                      title={aiAttachedFile ? `Attached: ${aiAttachedFile.name}` : 'Attach file'}
                      className={`p-1 rounded-lg transition-colors cursor-pointer shrink-0 ${
                        aiAttachedFile
                          ? 'text-emerald-400 bg-emerald-500/15'
                          : 'text-slate-400 hover:text-white hover:bg-white/10'
                      }`}
                    >
                      <Paperclip className="w-3.5 h-3.5" />
                    </button>
                    <input
                      type="text"
                      value={aiQuickInput}
                      onChange={(e) => setAiQuickInput(e.target.value)}
                      placeholder={
                        aiAttachedFile
                          ? `Attached ${aiAttachedFile.name} — ask AI...`
                          : 'Ask AI anything about owners, calls, listings...'
                      }
                      className="flex-1 min-w-0 bg-transparent text-sm text-white placeholder-slate-400 focus:outline-none"
                    />
                    <button
                      type="submit"
                      title="Send to AI Agent"
                      className="p-1 rounded-lg text-[#b7a990] hover:text-white hover:bg-white/10 transition-colors cursor-pointer shrink-0"
                    >
                      <ArrowUpRight className="w-4 h-4" />
                    </button>
                  </form>
                </div>
              )}

              {can('search') && (
                <div className="ds-card p-5 flex flex-col justify-between gap-3">
                  <div className="flex items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <Search className="w-4 h-4 text-blue-400" />
                      <h3 className="text-sm font-bold text-white tracking-tight">Search Anything</h3>
                    </div>
                    <button
                      type="button"
                      onClick={() => onNavigate && onNavigate('search')}
                      title="Open Search Engine"
                      className="w-7 h-7 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 hover:border-[#b7a990]/50 flex items-center justify-center text-slate-300 hover:text-[#b7a990] transition-colors cursor-pointer"
                    >
                      <ArrowUpRight className="w-3.5 h-3.5" />
                    </button>
                  </div>
                  <form
                    onSubmit={handleSearchQuickSubmit}
                    className="w-full bg-[#06111e]/80 focus-within:bg-[#0c1a2e] border border-white/15 focus-within:border-blue-400/50 rounded-xl px-3 py-2 text-sm text-white flex items-center gap-2 transition-all"
                  >
                    <input
                      type="text"
                      value={searchQuickInput}
                      onChange={(e) => setSearchQuickInput(e.target.value)}
                      placeholder="Search owners, phones, buildings..."
                      className="flex-1 min-w-0 bg-transparent text-sm text-white placeholder-slate-400 focus:outline-none"
                    />
                    <button
                      type="submit"
                      title="Search"
                      className="p-1 rounded-lg text-blue-400 hover:text-white hover:bg-white/10 transition-colors cursor-pointer shrink-0"
                    >
                      <ArrowUpRight className="w-4 h-4" />
                    </button>
                  </form>
                </div>
              )}
            </div>
          )}

          <InboundLeadsChart
            title="Outbound Leads (AI Voice Calling)"
            data={outboundLeads}
            loading={loadingOutboundLeads}
            period={outboundPeriod}
            onPeriodChange={onOutboundPeriodChange}
            className="flex-1"
          />
        </div>
      </div>

      {/* Asymmetric Bento: Compact Sub-Page KPIs (Left) + WhatsApp Leads Pie Chart (Right) */}
      {(can('transactions') || can('leads') || can('owners') || can('buildings') || can('workflows') || can('voice')) && (
        <div className="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
          <div className="xl:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-4 content-start">
            {isSuperAdmin && can('transactions') && (
              <KpiStatCard
                label="DLD Transactions"
                description="Dubai Land Department market & historical sales analytics."
                href={TRANSACTIONAL_DASHBOARD_URL}
              />
            )}

            {can('leads') && (
              <KpiStatCard
                label="Data Cleaning (This Week)"
                metrics={[
                  { label: 'Files Cleaned', value: Number(cleaningSummary?.totalFilesCleaned || 0).toLocaleString(), tone: 'default' },
                  { label: 'Clean Leads', value: Number(cleaningSummary?.totalCleanLeads || 0).toLocaleString(), tone: 'emerald' },
                ]}
                loading={loadingCleaning}
                onClick={() => onNavigate && onNavigate('leads')}
              />
            )}

            {can('buildings') && (
              <KpiStatCard
                label="Buildings"
                metrics={[
                  { label: 'Buildings', value: Number(portfolio?.buildingsCount || 0).toLocaleString(), tone: 'default' },
                  { label: 'Properties', value: Number(portfolio?.verifiedPropertiesCount || 0).toLocaleString(), tone: 'emerald' },
                ]}
                loading={loadingPortfolio}
                onClick={() => onNavigate && onNavigate('buildings')}
              />
            )}

            {can('workflows') && (
              <KpiStatCard
                label="Workflows"
                metrics={[
                  { label: 'Active', value: Number(n8nData?.summary?.activeWorkflows || 0).toLocaleString(), tone: 'default' },
                  { label: 'Runs Today', value: Number(n8nData?.summary?.totalExecutionsToday || 0).toLocaleString(), tone: 'emerald' },
                ]}
                loading={loadingN8n}
                onClick={() => onNavigate && onNavigate('workflows')}
              />
            )}

            {can('voice') && (
              <KpiStatCard
                label="Voice Agents (Today)"
                className="sm:col-span-2 min-h-[220px]"
                metrics={(voiceData?.agents || []).slice(0, 4).map((ag, idx) => ({
                  label: ag.name,
                  value: Number(ag.rawCalls ?? ag.calls ?? 0).toLocaleString(),
                  tone: idx % 2 === 1 ? 'emerald' : 'default',
                }))}
                onClick={() => onNavigate && onNavigate('voice')}
              />
            )}
          </div>

          <div className="xl:col-span-6 flex flex-col gap-5">
            <InboundLeadsChart
              title="WhatsApp Leads"
              data={whatsappLeads}
              loading={loadingWhatsappLeads}
              period={whatsappPeriod}
              onPeriodChange={onWhatsappPeriodChange}
              periodOptions={[
                { value: 'today', label: 'Today' },
                { value: 'this_week', label: 'This Week' },
                { value: 'this_month', label: 'This Month' },
                { value: 'this_year', label: 'This Year' },
                { value: 'overall', label: 'Overall' },
              ]}
              unitLabel="leads"
            />

            {showGovernanceCard && (
              <div className="ds-card p-4 flex flex-col justify-between mt-auto">
                <div className="flex items-center justify-between gap-3 mb-2.5 pb-2.5 border-b border-[#1b2b3d]">
                  <div className="flex items-center gap-2.5">
                    <div className="p-1.5 rounded-xl bg-[#122238] border border-[#b7a990]/30 text-[#b7a990]">
                      <ShieldAlert className="w-4 h-4" />
                    </div>
                    <h3 className="text-base font-bold text-white tracking-tight">
                      Team &amp; Roles
                    </h3>
                  </div>
                  {can('roles') && (
                    <button
                      type="button"
                      onClick={() => onNavigate && onNavigate('roles')}
                      className="ds-btn-secondary px-2.5 py-1 text-xs"
                    >
                      <span>Roles</span>
                      <ArrowUpRight className="w-3.5 h-3.5" />
                    </button>
                  )}
                </div>

                <div className="grid grid-cols-3 gap-2.5">
                  {[
                    { label: 'SuperAdmin', val: teamSummary?.superadmins ?? 0 },
                    { label: 'Admin', val: teamSummary?.admins ?? 0 },
                    { label: 'Agents', val: teamSummary?.agents ?? 0 },
                  ].map((r) => (
                    <div key={r.label} className="p-2.5 ds-subcard text-center">
                      <div className="text-[10px] font-bold uppercase tracking-wider text-slate-400">{r.label}</div>
                      <div className="text-xl font-extrabold text-white tabular-nums mt-0.5">
                        {loadingTeam ? '—' : r.val}
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            )}
          </div>
        </div>
      )}

      {/* Bottom Split: Outbound Calls + Owners Data (Left) + Recent Listings (Right) */}
      <div className="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch">
        {/* Left Column: Outbound Calls + Owners Data */}
        <div className={`${can('listing') ? 'xl:col-span-5' : 'xl:col-span-12'} flex flex-col gap-5`}>

          <InboundLeadsChart
            title="Outbound Calls"
            data={outboundCalls}
            loading={loadingOutboundCalls}
            period={outboundCallsPeriod}
            onPeriodChange={onOutboundCallsPeriodChange}
            compact
            unitLabel="calls"
          />

          {can('owners') && (
            <KpiStatCard
              label="Owners Data"
              metrics={[
                { label: 'Overall', value: Number(portfolio?.verifiedOwnersCount || 0).toLocaleString(), tone: 'default' },
              ]}
              loading={loadingPortfolio}
              onClick={() => onNavigate && onNavigate('owners')}
            />
          )}
        </div>

        {/* Right Half: Recent Listings (Top 10) */}
        {can('listing') && (
          <div className="xl:col-span-7 ds-card p-5 flex flex-col">
              <div className="flex items-center justify-between gap-3 mb-3.5 pb-3 border-b border-[#1b2b3d]">
                <h3 className="text-base font-bold text-white tracking-tight">Recent Listings</h3>
                <button
                  type="button"
                  onClick={() => onNavigate && onNavigate('listing')}
                  title="Open Listing Studio"
                  className="w-7 h-7 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 hover:border-[#b7a990]/50 flex items-center justify-center text-slate-300 hover:text-[#b7a990] transition-colors cursor-pointer"
                >
                  <ArrowUpRight className="w-3.5 h-3.5" />
                </button>
              </div>

              {loadingListings ? (
                <div className="py-8 text-center text-xs text-slate-400">Loading recent listings...</div>
              ) : (listings?.recentListings || []).length === 0 ? (
                <div className="py-8 text-center text-xs text-slate-400 ds-subcard">
                  No recent listings found.
                </div>
              ) : (
                <div className="flex-1 max-h-[520px] overflow-y-auto custom-scrollbar space-y-2 pr-1">
                  {(listings?.recentListings || []).slice(0, 10).map((item) => (
                    <div
                      key={item.id}
                      onClick={() => onSelectListing && onSelectListing(item.id)}
                      role="button"
                      tabIndex={0}
                      onKeyDown={(e) => {
                        if (e.key === 'Enter' || e.key === ' ') {
                          e.preventDefault();
                          onSelectListing && onSelectListing(item.id);
                        }
                      }}
                      className="ds-subcard ds-subcard-interactive px-3.5 py-2.5 flex items-center justify-between gap-3 cursor-pointer group"
                    >
                      <div className="min-w-0">
                        <div className="text-sm font-bold text-white group-hover:text-[#e2e0cc] truncate transition-colors">
                          {item.title}
                        </div>
                        <div className="text-xs text-slate-400 truncate mt-0.5">
                          {[item.propertyType, item.purpose, item.bedrooms ? `${item.bedrooms} BR` : null, item.price ? `AED ${Number(item.price).toLocaleString()}` : null]
                            .filter(Boolean)
                            .join(' · ')}
                        </div>
                      </div>
                      <ArrowUpRight className="w-4 h-4 text-slate-400 group-hover:text-[#b7a990] shrink-0 transition-colors" />
                    </div>
                  ))}
                </div>
              )}
            </div>
          )}
        </div>
    </div>
  );
}
