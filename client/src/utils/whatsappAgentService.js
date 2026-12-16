import { sbFetch } from './supabaseClient';

function normalizePhoneKey(phone) {
  return String(phone || '').trim() || 'Unknown';
}

function classifyConversationStatus(enquiry, msgs) {
  const rawStatus = String(enquiry?.qualification_status || enquiry?.status || '').toLowerCase();
  if (rawStatus.includes('meeting') || rawStatus.includes('booked')) return 'meeting_booked';
  if (rawStatus.includes('human') || rawStatus.includes('handoff') || rawStatus.includes('escalat')) return 'handed_off';
  if (rawStatus.includes('qualified')) return 'qualified';
  if (rawStatus.includes('qualifying') || rawStatus.includes('active')) return 'qualifying';

  const hasInbound = msgs.some((m) => String(m.direction || '').toLowerCase() === 'inbound');
  return hasInbound ? 'qualifying' : 'texted';
}

export async function fetchWhatsAppAgentData() {
  const [v2Res, bayutRes, enquiriesRes, scheduledRes] = await Promise.allSettled([
    sbFetch('/v2_whatsapp_messages?select=id,lead_id,phone_number_normalized,direction,sender_name,message_type,message_body,delivery_status,created_at&order=created_at.asc&limit=1000', { noCache: true }),
    sbFetch('/bayut_chat_messages?select=id,enquiry_id,phone_number_normalized,direction,message_body,status,message_type,message_status,created_at&order=created_at.asc&limit=1000', { noCache: true }),
    sbFetch('/bayut_inbound_enquiries?select=*&limit=500', { noCache: true }),
    sbFetch('/scheduled_whatsapp_messages?select=id,status&limit=1', { noCache: true }),
  ]);

  const v2Msgs = v2Res.status === 'fulfilled' && Array.isArray(v2Res.value) ? v2Res.value : [];
  const bayutMsgs = bayutRes.status === 'fulfilled' && Array.isArray(bayutRes.value) ? bayutRes.value : [];
  const enquiries = enquiriesRes.status === 'fulfilled' && Array.isArray(enquiriesRes.value) ? enquiriesRes.value : [];

  const enquiryByPhone = new Map();
  for (const e of enquiries) {
    const key = normalizePhoneKey(e.phone_number_normalized || e.phone);
    if (key !== 'Unknown') enquiryByPhone.set(key, e);
  }

  const threadMap = new Map();
  const pushMsg = (phone, msg) => {
    const key = normalizePhoneKey(phone);
    if (!threadMap.has(key)) {
      threadMap.set(key, {
        id: key,
        phone: key,
        name: msg.sender_name || key,
        messages: [],
      });
    }
    const thread = threadMap.get(key);
    if (
      msg.direction === 'inbound' &&
      msg.sender_name &&
      (thread.name === thread.phone || !thread.hasInboundName)
    ) {
      thread.name = msg.sender_name;
      thread.hasInboundName = true;
    }
    thread.messages.push(msg);
  };

  for (const m of v2Msgs) {
    pushMsg(m.phone_number_normalized, {
      id: `v2-${m.id}`,
      direction: String(m.direction || 'outbound').toLowerCase(),
      body: m.message_body || '',
      sender_name: m.sender_name || '',
      status: m.delivery_status || '',
      created_at: m.created_at,
      source: 'v2',
    });
  }

  for (const m of bayutMsgs) {
    pushMsg(m.phone_number_normalized, {
      id: `bayut-${m.id}`,
      direction: String(m.direction || 'outbound').toLowerCase(),
      body: m.message_body || '',
      sender_name: '',
      status: m.message_status || m.status || '',
      created_at: m.created_at,
      source: 'bayut',
    });
  }

  const conversations = Array.from(threadMap.values())
    .map((t) => {
      t.messages.sort((a, b) => new Date(a.created_at || 0) - new Date(b.created_at || 0));
      const lastMsg = t.messages[t.messages.length - 1] || null;
      const enquiry = enquiryByPhone.get(t.phone) || null;
      const enquiryName =
        enquiry?.enquirer_name ||
        enquiry?.lead_name ||
        enquiry?.full_name ||
        enquiry?.name ||
        enquiry?.sender_name ||
        '';
      const resolvedName = (t.hasInboundName ? t.name : '') || enquiryName || t.name;

      let parsedAgentData = null;
      if (enquiry?.agent_data) {
        if (typeof enquiry.agent_data === 'string') {
          try {
            parsedAgentData = JSON.parse(enquiry.agent_data);
          } catch {}
        } else if (typeof enquiry.agent_data === 'object') {
          parsedAgentData = enquiry.agent_data;
        }
      }

      const humanAgent =
        parsedAgentData?.human_agent ||
        enquiry?.assigned_agent_name ||
        enquiry?.human_agent_name ||
        enquiry?.agent_name ||
        enquiry?.assigned_to_name ||
        enquiry?.assigned_to ||
        '';
      const humanAgentAssigned = Boolean(humanAgent && String(humanAgent).trim());
      const status = classifyConversationStatus(enquiry, t.messages);
      const aiCount = t.messages.filter((m) => m.direction !== 'inbound').length;
      const leadCount = t.messages.filter((m) => m.direction === 'inbound').length;
      const firstMsg = t.messages[0] || null;
      const enteredAt = enquiry?.created_at || firstMsg?.created_at || null;
      return {
        ...t,
        name: resolvedName,
        humanAgent: humanAgentAssigned ? String(humanAgent).trim() : '—',
        humanAgentStatus: humanAgentAssigned ? 'Assigned' : 'Not assigned yet',
        humanAgentAssigned,
        status,
        lastMessage: lastMsg?.body || '',
        enteredAt,
        lastAt: lastMsg?.created_at || null,
        messageCount: t.messages.length,
        aiCount,
        leadCount,
      };
    })
    .sort((a, b) => new Date(b.lastAt || 0) - new Date(a.lastAt || 0));

  const kpis = {
    totalConversions: conversations.length,
    currentlyQualifying: conversations.filter((c) => c.status === 'qualifying').length,
    leadsTexted: conversations.filter((c) => c.messages.some((m) => m.direction === 'outbound')).length,
    leadsQualified: conversations.filter((c) => c.status === 'qualified').length,
    meetingsBooked: conversations.filter((c) => c.status === 'meeting_booked').length,
    handedOff: conversations.filter((c) => c.status === 'handed_off').length,
  };

  return { kpis, conversations, scheduledAvailable: scheduledRes.status === 'fulfilled' };
}

function getWhatsAppPeriodStartMs(period) {
  if (!period || period === 'overall') return 0;
  const dubaiToday = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai' }).format(new Date());
  const [y, m, d] = dubaiToday.split('-').map(Number);
  if (period === 'today') return new Date(`${dubaiToday}T00:00:00+04:00`).getTime();
  if (period === 'this_week') {
    const dt = new Date(Date.UTC(y, m - 1, d - 6));
    return new Date(`${dt.toISOString().split('T')[0]}T00:00:00+04:00`).getTime();
  }
  if (period === 'this_month') {
    return new Date(`${String(y).padStart(4, '0')}-${String(m).padStart(2, '0')}-01T00:00:00+04:00`).getTime();
  }
  if (period === 'this_year') {
    return new Date(`${String(y).padStart(4, '0')}-01-01T00:00:00+04:00`).getTime();
  }
  return 0;
}

export async function fetchWhatsAppOverviewSummary(period = 'overall') {
  const { conversations } = await fetchWhatsAppAgentData();
  const startMs = getWhatsAppPeriodStartMs(period);
  const filtered = startMs
    ? conversations.filter((c) => new Date(c.lastAt || c.enteredAt || 0).getTime() >= startMs)
    : conversations;

  const counts = {
    qualifying: 0,
    qualified: 0,
    meeting_booked: 0,
    handed_off: 0,
    texted: 0,
  };
  for (const c of filtered) {
    if (counts[c.status] !== undefined) counts[c.status] += 1;
    else counts.texted += 1;
  }

  const channels = [
    { key: 'qualifying', name: 'Qualifying', color: '#60a5fa', count: counts.qualifying },
    { key: 'qualified', name: 'Qualified', color: '#10b981', count: counts.qualified },
    { key: 'meeting_booked', name: 'Meetings Booked', color: '#b7a990', count: counts.meeting_booked },
    { key: 'handed_off', name: 'Human Handoff', color: '#f59e0b', count: counts.handed_off },
  ].sort((a, b) => b.count - a.count);

  return {
    period,
    totalInbound: filtered.length,
    channels,
  };
}
