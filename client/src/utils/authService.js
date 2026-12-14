import {
  supabase,
  SUPABASE_FUNCTIONS_URL,
  SUPABASE_KEY,
} from './supabaseClient';

export const AUTH_STORAGE_KEY = 'asq_dashboard_user';
export const IMPERSONATION_STORAGE_KEY = 'asq_impersonation_original';
export const IMPERSONATION_EVENT = 'asq-impersonation-changed';
export const REVOCATION_NOTICE_KEY = 'asq_revocation_notice';

async function callAuthAdmin(action, payload = {}) {
  const { data: sessionData } = await supabase.auth.getSession();
  const accessToken = sessionData?.session?.access_token;
  if (!accessToken) {
    throw new Error('Authentication session required for admin actions. Please sign in again.');
  }

  const res = await fetch(`${SUPABASE_FUNCTIONS_URL}/auth-admin`, {
    method: 'POST',
    headers: {
      'apikey': SUPABASE_KEY,
      'Authorization': `Bearer ${accessToken}`,
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({ action, ...payload }),
  });

  const data = await res.json().catch(() => ({}));
  if (!res.ok || !data?.success) {
    throw new Error(data?.error || `Admin auth error (${res.status})`);
  }
  return data;
}

async function fetchDashboardProfile(authUser) {
  if (!authUser) return null;
  const email = (authUser.email || '').trim().toLowerCase();

  const { data: byAuthId } = await supabase
    .from('dashboard_users')
    .select('id, auth_user_id, email, username, name, role, created_at, last_login')
    .eq('auth_user_id', authUser.id)
    .maybeSingle();

  if (byAuthId) return byAuthId;

  if (email) {
    const { data: byEmail } = await supabase
      .from('dashboard_users')
      .select('id, auth_user_id, email, username, name, role, created_at, last_login')
      .eq('email', email)
      .maybeSingle();
    if (byEmail) return byEmail;
  }

  return {
    id: authUser.app_metadata?.dashboard_user_id || authUser.id,
    auth_user_id: authUser.id,
    email,
    username: null,
    name: authUser.user_metadata?.name || email.split('@')[0] || 'User',
    role: authUser.app_metadata?.role || 'agent',
    last_login: new Date().toISOString(),
  };
}

function toSessionUser(profile, authUser, lastLoginIso) {
  const email = (profile?.email || authUser?.email || '').trim().toLowerCase();
  return {
    id: profile?.id || authUser?.app_metadata?.dashboard_user_id || authUser?.id,
    authUserId: authUser?.id || profile?.auth_user_id || null,
    email,
    username: profile?.username || null,
    name: profile?.name || authUser?.user_metadata?.name || (email ? email.split('@')[0] : 'User'),
    role: profile?.role || authUser?.app_metadata?.role || 'agent',
    lastLogin: lastLoginIso || profile?.last_login || new Date().toISOString(),
  };
}

export const authService = {
  // Synchronous session read for UI components
  getCurrentUser() {
    try {
      const stored = localStorage.getItem(AUTH_STORAGE_KEY);
      if (!stored) return null;
      return JSON.parse(stored);
    } catch (e) {
      console.error('Failed to parse auth user', e);
      return null;
    }
  },

  // Keep local cached user synced with Supabase Auth JWT lifecycle
  initAuthListener(onAuthChange) {
    supabase.auth.getSession().then(async ({ data }) => {
      if (this.isImpersonating()) return;
      if (!data?.session?.user) {
        if (localStorage.getItem(AUTH_STORAGE_KEY)) {
          localStorage.removeItem(AUTH_STORAGE_KEY);
          if (onAuthChange) onAuthChange(null);
        }
        return;
      }
      const profile = await fetchDashboardProfile(data.session.user);
      const sessionUser = toSessionUser(profile, data.session.user);
      localStorage.setItem(AUTH_STORAGE_KEY, JSON.stringify(sessionUser));
      if (onAuthChange) onAuthChange(sessionUser);
    }).catch(() => {});

    const { data: sub } = supabase.auth.onAuthStateChange(async (event, session) => {
      if (this.isImpersonating()) return;
      if (event === 'SIGNED_OUT' || !session?.user) {
        localStorage.removeItem(AUTH_STORAGE_KEY);
        if (onAuthChange) onAuthChange(null);
        return;
      }
      if (event === 'TOKEN_REFRESHED' || event === 'USER_UPDATED') {
        const profile = await fetchDashboardProfile(session.user);
        const sessionUser = toSessionUser(profile, session.user);
        localStorage.setItem(AUTH_STORAGE_KEY, JSON.stringify(sessionUser));
        if (onAuthChange) onAuthChange(sessionUser);
      }
    });

    return () => sub?.subscription?.unsubscribe();
  },

  // Login with email OR assigned username + password via Supabase Auth
  async login(identifier, password) {
    const cleanInput = (identifier || '').trim().toLowerCase();
    const cleanPassword = (password || '').trim();

    if (!cleanInput || !cleanPassword) {
      return { success: false, error: 'Please enter both email/username and password.' };
    }

    try {
      let targetEmail = cleanInput;
      if (!cleanInput.includes('@')) {
        const { data: resolvedEmail, error: rpcErr } = await supabase.rpc('resolve_login_email', {
          p_identifier: cleanInput,
        });
        if (rpcErr || !resolvedEmail) {
          return { success: false, error: 'No account found with this username or email.' };
        }
        targetEmail = String(resolvedEmail).trim().toLowerCase();
      }

      const { data, error } = await supabase.auth.signInWithPassword({
        email: targetEmail,
        password: cleanPassword,
      });

      if (error || !data?.user) {
        const msg = (error?.message || '').toLowerCase();
        if (msg.includes('invalid login credentials')) {
          return { success: false, error: 'Invalid email/username or password.' };
        }
        return { success: false, error: error?.message || 'Authentication failed.' };
      }

      const nowIso = new Date().toISOString();
      const profile = await fetchDashboardProfile(data.user);

      // Record last_login in background using authenticated JWT
      if (profile?.id) {
        supabase
          .from('dashboard_users')
          .update({ last_login: nowIso })
          .eq('id', profile.id)
          .then(() => {})
          .catch((err) => console.warn('Non-blocking last_login update failed', err));
      }

      const sessionUser = toSessionUser(profile, data.user, nowIso);
      localStorage.setItem(AUTH_STORAGE_KEY, JSON.stringify(sessionUser));
      return { success: true, user: sessionUser };
    } catch (err) {
      console.error('Login error:', err);
      return { success: false, error: err.message || 'Network error while authenticating.' };
    }
  },

  // Admin: create new user in both Supabase Auth and dashboard_users
  async register(identifier, password, name = '', role = 'agent', username = null) {
    const cleanInput = (identifier || '').trim().toLowerCase();
    const cleanPassword = (password || '').trim();

    if (!cleanInput || !cleanPassword) {
      return { success: false, error: 'Please enter both email/username and password.' };
    }
    if (cleanPassword.length < 6) {
      return { success: false, error: 'Password must be at least 6 characters.' };
    }

    let targetEmail = cleanInput;
    let targetUsername = username ? String(username).trim().toLowerCase() : null;
    if (!cleanInput.includes('@')) {
      const sanitized = cleanInput.replace(/[^a-z0-9._-]/g, '');
      if (!sanitized) {
        return { success: false, error: 'Username must contain letters or numbers.' };
      }
      targetUsername = targetUsername || sanitized;
      targetEmail = `${sanitized}@asquared.local`;
    }

    try {
      const res = await callAuthAdmin('create_user', {
        email: targetEmail,
        password: cleanPassword,
        name: (name || '').trim() || targetUsername || targetEmail.split('@')[0],
        role,
        username: targetUsername,
      });
      return { success: true, user: res.user };
    } catch (err) {
      console.error('Register error:', err);
      return { success: false, error: err.message || 'Failed to create user.' };
    }
  },

  // Get all users from Supabase (never selects password)
  async getUsers() {
    try {
      const { data, error } = await supabase
        .from('dashboard_users')
        .select('id, auth_user_id, email, username, name, role, created_at, last_login')
        .order('created_at', { ascending: true });

      if (error) throw new Error(error.message);
      return { success: true, users: data || [] };
    } catch (err) {
      console.error('getUsers error:', err);
      return { success: false, error: err.message, users: [] };
    }
  },

  // Update a user's role, password, name, or username
  async updateUser(id, updates) {
    try {
      const current = this.getCurrentUser();
      const isSelfPasswordOnly =
        current &&
        !this.isImpersonating() &&
        id === current.id &&
        typeof updates.password === 'string' &&
        Object.keys(updates).length === 1;

      if (isSelfPasswordOnly) {
        const cleanPwd = updates.password.trim();
        if (cleanPwd.length < 6) {
          return { success: false, error: 'Password must be at least 6 characters.' };
        }
        const { error } = await supabase.auth.updateUser({ password: cleanPwd });
        if (error) return { success: false, error: error.message };
        return { success: true, user: current };
      }

      const res = await callAuthAdmin('update_user', { user_id: id, updates });
      return { success: true, user: res.user };
    } catch (err) {
      console.error('updateUser error:', err);
      return { success: false, error: err.message };
    }
  },

  // Delete a user from both Supabase Auth and dashboard_users
  async deleteUser(id) {
    try {
      await callAuthAdmin('delete_user', { user_id: id });
      return { success: true };
    } catch (err) {
      console.error('deleteUser error:', err);
      return { success: false, error: err.message };
    }
  },

  // Logout (clears Supabase Auth JWT + local storage)
  logout() {
    try {
      localStorage.removeItem(AUTH_STORAGE_KEY);
      localStorage.removeItem(IMPERSONATION_STORAGE_KEY);
      sessionStorage.removeItem(AUTH_STORAGE_KEY);
      localStorage.removeItem('asq_user');
      localStorage.removeItem('supabase.auth.token');
      for (const k of Object.keys(localStorage)) {
        if (k.startsWith('sb-') && k.endsWith('-auth-token')) {
          localStorage.removeItem(k);
        }
      }
      supabase.auth.signOut().catch(() => {});
    } catch (e) {
      console.error('Error during logout:', e);
    }
  },

  // ─── "VIEW AS" USER IMPERSONATION ENGINE ─────────────────────────────────
  startImpersonation(targetUser) {
    try {
      const current = this.getCurrentUser();
      if (!current) return { success: false, error: 'No active session.' };

      if (!this.isImpersonating()) {
        localStorage.setItem(IMPERSONATION_STORAGE_KEY, JSON.stringify(current));
      }

      const impersonatedSession = {
        id: targetUser.id,
        authUserId: targetUser.auth_user_id || null,
        email: targetUser.email,
        username: targetUser.username || null,
        name: targetUser.name || targetUser.email.split('@')[0],
        role: targetUser.role || 'agent',
        isImpersonated: true,
        impersonatedBy: current.email,
        lastLogin: current.lastLogin || new Date().toISOString(),
      };

      localStorage.setItem(AUTH_STORAGE_KEY, JSON.stringify(impersonatedSession));
      window.dispatchEvent(new CustomEvent(IMPERSONATION_EVENT, { detail: impersonatedSession }));
      return { success: true, user: impersonatedSession };
    } catch (e) {
      console.error('startImpersonation error:', e);
      return { success: false, error: e.message };
    }
  },

  stopImpersonation() {
    try {
      const original = localStorage.getItem(IMPERSONATION_STORAGE_KEY);
      if (!original) return { success: false, error: 'No original session to restore.' };

      const parsedOriginal = JSON.parse(original);
      localStorage.setItem(AUTH_STORAGE_KEY, JSON.stringify(parsedOriginal));
      localStorage.removeItem(IMPERSONATION_STORAGE_KEY);

      window.dispatchEvent(new CustomEvent(IMPERSONATION_EVENT, { detail: null }));
      return { success: true, user: parsedOriginal };
    } catch (e) {
      console.error('stopImpersonation error:', e);
      return { success: false, error: e.message };
    }
  },

  isImpersonating() {
    try {
      return Boolean(localStorage.getItem(IMPERSONATION_STORAGE_KEY));
    } catch (e) {
      return false;
    }
  },

  getOriginalSuperAdmin() {
    try {
      const stored = localStorage.getItem(IMPERSONATION_STORAGE_KEY);
      return stored ? JSON.parse(stored) : null;
    } catch (e) {
      return null;
    }
  },

  // ─── REMOTE SESSION REVOCATION & FORCE LOGOUT ───────────────────────────
  async revokeUserSession(targetUserId, targetUserEmail, adminName = 'SuperAdmin') {
    try {
      const nowIso = new Date().toISOString();
      const { data: rows } = await supabase
        .from('asq_dashboard_state')
        .select('key,value')
        .eq('key', 'revoked_sessions')
        .limit(1);

      let currentVal = { revoked_user_ids: [], revoked_emails: [], revoked_all_agents_at: null, history: [] };
      if (rows && rows[0]?.value) {
        currentVal = rows[0].value;
      }

      const userIds = Array.from(new Set([...(currentVal.revoked_user_ids || []), targetUserId]));
      const emails = Array.from(new Set([...(currentVal.revoked_emails || []), targetUserEmail.toLowerCase()]));
      const history = [
        {
          user_id: targetUserId,
          email: targetUserEmail,
          revoked_at: nowIso,
          revoked_by: adminName,
        },
        ...(currentVal.history || []).slice(0, 49),
      ];

      const { error } = await supabase.from('asq_dashboard_state').upsert({
        key: 'revoked_sessions',
        value: { ...currentVal, revoked_user_ids: userIds, revoked_emails: emails, history },
        updated_at: nowIso,
      });
      if (error) throw new Error(error.message);

      return { success: true };
    } catch (err) {
      console.error('revokeUserSession error:', err);
      return { success: false, error: err.message };
    }
  },

  async revokeAllAgentSessions(adminName = 'SuperAdmin') {
    try {
      const nowIso = new Date().toISOString();
      const { data: rows } = await supabase
        .from('asq_dashboard_state')
        .select('key,value')
        .eq('key', 'revoked_sessions')
        .limit(1);

      let currentVal = { revoked_user_ids: [], revoked_emails: [], revoked_all_agents_at: null, history: [] };
      if (rows && rows[0]?.value) {
        currentVal = rows[0].value;
      }

      const { error } = await supabase.from('asq_dashboard_state').upsert({
        key: 'revoked_sessions',
        value: {
          ...currentVal,
          revoked_all_agents_at: nowIso,
          history: [
            { target: 'ALL_AGENTS', revoked_at: nowIso, revoked_by: adminName },
            ...(currentVal.history || []).slice(0, 49),
          ],
        },
        updated_at: nowIso,
      });
      if (error) throw new Error(error.message);

      return { success: true };
    } catch (err) {
      console.error('revokeAllAgentSessions error:', err);
      return { success: false, error: err.message };
    }
  },

  async checkSessionRevocation(user) {
    if (!user || user.isImpersonated) return { isRevoked: false };
    try {
      const { data: rows } = await supabase
        .from('asq_dashboard_state')
        .select('key,value')
        .eq('key', 'revoked_sessions')
        .limit(1);

      if (rows && rows[0]?.value) {
        const val = rows[0].value;
        const userEmail = (user.email || '').toLowerCase();
        const isDirectlyRevoked =
          (val.revoked_user_ids && val.revoked_user_ids.includes(user.id)) ||
          (val.revoked_emails && val.revoked_emails.includes(userEmail));

        let isGlobalAgentRevoked = false;
        if (user.role === 'agent' && val.revoked_all_agents_at) {
          const loginTime = user.lastLogin ? new Date(user.lastLogin).getTime() : 0;
          const revokedTime = new Date(val.revoked_all_agents_at).getTime();
          if (revokedTime > loginTime) {
            isGlobalAgentRevoked = true;
          }
        }

        if (isDirectlyRevoked || isGlobalAgentRevoked) {
          const nextEmails = (val.revoked_emails || []).filter((e) => e !== userEmail);
          const nextUserIds = (val.revoked_user_ids || []).filter((id) => id !== user.id);
          supabase
            .from('asq_dashboard_state')
            .upsert({
              key: 'revoked_sessions',
              value: { ...val, revoked_emails: nextEmails, revoked_user_ids: nextUserIds },
              updated_at: new Date().toISOString(),
            })
            .then(() => {})
            .catch((e) => console.warn(e));

          sessionStorage.setItem(
            REVOCATION_NOTICE_KEY,
            'Your session was remotely terminated by an administrator. Please log in again.'
          );
          this.logout();
          return { isRevoked: true };
        }
      }
    } catch (e) {
      console.warn('Session revocation check skipped due to network/offline:', e);
    }
    return { isRevoked: false };
  },
};
