import axios from 'axios';

const isLocalHost = typeof window !== 'undefined' && (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1');
const CHAT_API_ENDPOINTS = isLocalHost
  ? [
      'http://127.0.0.1:8088/api_ai_chats.php',
      './api_ai_chats.php'
    ]
  : [
      './api_ai_chats.php',
      '/dashboard/api_ai_chats.php'
    ];

let cachedWorkingEndpoint = null;

export function createClientUuid() {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }
  return 'cli_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
}

export function formatMessageDisplayTime(isoOrDisplay) {
  if (!isoOrDisplay) {
    return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }
  const d = new Date(isoOrDisplay);
  if (!Number.isNaN(d.getTime())) {
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }
  return String(isoOrDisplay);
}

export function normalizeDbMessage(row) {
  if (!row) return null;
  const displayTime = row.metadata?.display_time || formatMessageDisplayTime(row.created_at);
  return {
    id: row.id,
    employeeId: row.employee_id || null,
    userId: row.user_id || null,
    clientMessageId: row.client_message_id || null,
    role: row.role,
    content: row.content,
    timestamp: displayTime,
    createdAt: row.created_at || new Date().toISOString(),
    executionId: row.execution_id || null,
    modelUsed: row.model_used || null,
    latencyMs: row.latency_ms !== undefined && row.latency_ms !== null ? Number(row.latency_ms) : null,
    pipelineEvents: Array.isArray(row.pipeline_events) ? row.pipeline_events : [],
    toolCalls: Array.isArray(row.tool_calls) ? row.tool_calls : [],
    uiDirectives: Array.isArray(row.ui_directives) ? row.ui_directives : [],
    isError: Boolean(row.is_error)
  };
}

export function normalizeDbPrompt(row) {
  if (!row) return null;
  return {
    id: row.id,
    userId: row.user_id || null,
    userEmail: row.user_email || null,
    title: row.title || 'Saved Prompt',
    text: row.prompt_text || row.text || '',
    isShared: Boolean(row.is_shared),
    clientPromptId: row.client_prompt_id || null,
    sortOrder: Number(row.sort_order ?? 100),
    createdAt: row.created_at || null
  };
}

export function normalizeDbConversation(conv, messages = null) {
  if (!conv) return null;
  return {
    id: conv.id,
    clientSessionId: conv.client_session_id || null,
    title: conv.title || 'New Chat',
    messageCount: Number(conv.message_count || 0),
    firstMessageId: conv.first_message_id || null,
    lastMessageId: conv.last_message_id || null,
    lastMessagePreview: conv.last_message_preview || '',
    lastMessageAt: conv.last_message_at || conv.updated_at || conv.created_at,
    createdAt: conv.created_at,
    updatedAt: conv.updated_at || conv.last_message_at || conv.created_at,
    isArchived: Boolean(conv.is_archived),
    isSynced: true,
    messages: Array.isArray(messages) ? messages.map(normalizeDbMessage).filter(Boolean) : undefined
  };
}

function buildUserPayload(user) {
  if (!user) return {};
  return {
    user_id: user.id || null,
    user_email: user.email || null,
    user_name: user.name || '',
    employee_id: user.employee_id || user.id || null
  };
}

async function callChatApi(method, action, { params = {}, body = {} } = {}) {
  const orderedEndpoints = cachedWorkingEndpoint
    ? [cachedWorkingEndpoint, ...CHAT_API_ENDPOINTS.filter((e) => e !== cachedWorkingEndpoint)]
    : CHAT_API_ENDPOINTS;

  let lastError = null;

  for (const ep of orderedEndpoints) {
    try {
      const res =
        method === 'GET'
          ? await axios.get(ep, { params: { action, ...params }, timeout: 12000 })
          : await axios.post(ep, { action, ...body }, { timeout: 15000 });

      if (res.data && typeof res.data === 'object' && typeof res.data.success === 'boolean') {
        if (!res.data.success) {
          throw new Error(res.data.error || `Chat API returned failure for ${action}`);
        }
        cachedWorkingEndpoint = ep;
        return res.data;
      }
    } catch (err) {
      // Stop immediately on explicit 4xx validation/auth errors from real backend JSON
      if (err.response && err.response.data && typeof err.response.data === 'object' && err.response.data.error) {
        cachedWorkingEndpoint = ep;
        throw new Error(err.response.data.error);
      }
      lastError = err;
      if (ep === cachedWorkingEndpoint) {
        cachedWorkingEndpoint = null;
      }
    }
  }

  throw lastError || new Error('Unable to reach AI chat storage backend.');
}

export const aiChatStorageService = {
  async listConversations(user, { limit = 50, offset = 0, search = '', archivedOnly = false, includeArchived = false } = {}) {
    if (!user?.id && !user?.email) return [];
    const data = await callChatApi('GET', 'list_conversations', {
      params: {
        ...buildUserPayload(user),
        limit,
        offset,
        ...(search ? { search } : {}),
        ...(archivedOnly ? { archived_only: true } : {}),
        ...(includeArchived ? { include_archived: true } : {})
      }
    });
    return (data.conversations || []).map((c) => normalizeDbConversation(c)).filter(Boolean);
  },

  async getConversation(user, conversationId) {
    if ((!user?.id && !user?.email) || !conversationId) return null;
    const data = await callChatApi('GET', 'get_conversation', {
      params: {
        ...buildUserPayload(user),
        conversation_id: conversationId
      }
    });
    return normalizeDbConversation(data.conversation, data.messages || []);
  },

  async createConversation(user, { title = 'New Chat', clientSessionId = null } = {}) {
    const data = await callChatApi('POST', 'create_conversation', {
      body: {
        ...buildUserPayload(user),
        title,
        client_session_id: clientSessionId
      }
    });
    return normalizeDbConversation(data.conversation, []);
  },

  async saveTurn(user, { conversationId = null, messages = [], title = null, clientSessionId = null }) {
    if (!user?.id && !user?.email) return null;
    const resolvedEmployeeId = user.employee_id || user.id || null;
    const resolvedUserId = user.id || null;
    const payloadMsgs = messages.map((m) => ({
      role: m.role,
      content: m.content,
      client_message_id: m.clientMessageId || null,
      employee_id: m.employeeId || resolvedEmployeeId,
      user_id: m.userId || resolvedUserId,
      execution_id: m.executionId || null,
      model_used: m.modelUsed || null,
      latency_ms: m.latencyMs !== undefined && m.latencyMs !== null ? Number(m.latencyMs) : null,
      pipeline_events: m.pipelineEvents || [],
      tool_calls: m.toolCalls || [],
      ui_directives: m.uiDirectives || [],
      is_error: Boolean(m.isError),
      metadata: m.timestamp ? { display_time: m.timestamp } : {}
    }));

    const data = await callChatApi('POST', 'save_turn', {
      body: {
        ...buildUserPayload(user),
        conversation_id: conversationId,
        client_session_id: clientSessionId,
        title,
        messages: payloadMsgs
      }
    });

    return {
      conversation: normalizeDbConversation(data.conversation),
      messages: (data.messages || []).map(normalizeDbMessage).filter(Boolean)
    };
  },

  async renameConversation(user, conversationId, title) {
    const data = await callChatApi('POST', 'rename_conversation', {
      body: {
        ...buildUserPayload(user),
        conversation_id: conversationId,
        title
      }
    });
    return normalizeDbConversation(data.conversation);
  },

  async archiveConversation(user, conversationId, isArchived = true) {
    const data = await callChatApi('POST', 'archive_conversation', {
      body: {
        ...buildUserPayload(user),
        conversation_id: conversationId,
        is_archived: isArchived
      }
    });
    return normalizeDbConversation(data.conversation);
  },

  async unarchiveConversation(user, conversationId) {
    const data = await callChatApi('POST', 'unarchive_conversation', {
      body: {
        ...buildUserPayload(user),
        conversation_id: conversationId
      }
    });
    return normalizeDbConversation(data.conversation);
  },

  async deleteConversation(user, conversationId) {
    await callChatApi('POST', 'delete_conversation', {
      body: {
        ...buildUserPayload(user),
        conversation_id: conversationId
      }
    });
    return true;
  },

  async clearAllConversations(user) {
    await callChatApi('POST', 'clear_conversations', {
      body: {
        ...buildUserPayload(user)
      }
    });
    return true;
  },

  async syncLegacySessions(user, legacySessions) {
    if ((!user?.id && !user?.email) || !Array.isArray(legacySessions) || legacySessions.length === 0) {
      return { importedSessions: 0, conversations: [] };
    }
    const data = await callChatApi('POST', 'sync_legacy_sessions', {
      body: {
        ...buildUserPayload(user),
        sessions: legacySessions
      }
    });
    return {
      importedSessions: Number(data.imported_sessions || 0),
      conversations: (data.conversations || []).map((c) => normalizeDbConversation(c)).filter(Boolean)
    };
  },

  async listSavedPrompts(user) {
    if (!user?.id && !user?.email) return [];
    const data = await callChatApi('GET', 'list_saved_prompts', {
      params: { ...buildUserPayload(user) }
    });
    return (data.prompts || []).map(normalizeDbPrompt).filter(Boolean);
  },

  async createSavedPrompt(user, { title, text, isShared = false, clientPromptId = null }) {
    const data = await callChatApi('POST', 'create_saved_prompt', {
      body: {
        ...buildUserPayload(user),
        title,
        prompt_text: text,
        is_shared: Boolean(isShared),
        client_prompt_id: clientPromptId
      }
    });
    return normalizeDbPrompt(data.prompt);
  },

  async deleteSavedPrompt(user, promptId) {
    await callChatApi('POST', 'delete_saved_prompt', {
      body: {
        ...buildUserPayload(user),
        prompt_id: promptId
      }
    });
    return true;
  },

  async updateSavedPrompt(user, promptId, { title, text, isShared = null }) {
    const data = await callChatApi('POST', 'update_saved_prompt', {
      body: {
        ...buildUserPayload(user),
        prompt_id: promptId,
        title,
        prompt_text: text,
        ...(isShared !== null ? { is_shared: Boolean(isShared) } : {})
      }
    });
    return normalizeDbPrompt(data.prompt);
  },

  async syncLegacySavedPrompts(user, legacyPrompts) {
    if ((!user?.id && !user?.email) || !Array.isArray(legacyPrompts) || legacyPrompts.length === 0) {
      return { importedPrompts: 0, prompts: [] };
    }
    const data = await callChatApi('POST', 'sync_legacy_saved_prompts', {
      body: {
        ...buildUserPayload(user),
        prompts: legacyPrompts
      }
    });
    return {
      importedPrompts: Number(data.imported_prompts || 0),
      prompts: (data.prompts || []).map(normalizeDbPrompt).filter(Boolean)
    };
  }
};
