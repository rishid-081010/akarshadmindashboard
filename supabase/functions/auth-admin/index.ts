import { createClient } from 'https://esm.sh/@supabase/supabase-js@2';

const corsHeaders = {
  'Access-Control-Allow-Origin': '*',
  'Access-Control-Allow-Headers': 'authorization, x-client-info, apikey, content-type',
  'Access-Control-Allow-Methods': 'POST, OPTIONS',
};

function json(data: unknown, status = 200) {
  return new Response(JSON.stringify(data), {
    status,
    headers: { ...corsHeaders, 'Content-Type': 'application/json' },
  });
}

Deno.serve(async (req) => {
  if (req.method === 'OPTIONS') {
    return new Response('ok', { headers: corsHeaders });
  }
  if (req.method !== 'POST') {
    return json({ success: false, error: 'Method not allowed' }, 405);
  }

  const supabaseUrl = Deno.env.get('SUPABASE_URL') ?? '';
  const serviceKey = Deno.env.get('SUPABASE_SERVICE_ROLE_KEY') ?? '';
  if (!supabaseUrl || !serviceKey) {
    return json({ success: false, error: 'Server auth configuration missing' }, 500);
  }

  const authHeader = req.headers.get('Authorization') ?? '';
  const token = authHeader.replace(/^Bearer\s+/i, '').trim();
  if (!token) {
    return json({ success: false, error: 'Missing Authorization token' }, 401);
  }

  const admin = createClient(supabaseUrl, serviceKey, {
    auth: { autoRefreshToken: false, persistSession: false },
  });

  // 1. Verify caller JWT
  const { data: callerData, error: callerErr } = await admin.auth.getUser(token);
  if (callerErr || !callerData?.user) {
    return json({ success: false, error: 'Invalid or expired session' }, 401);
  }

  const caller = callerData.user;
  let callerRole = String(caller.app_metadata?.role || '').toLowerCase();
  if (!callerRole) {
    const { data: duRow } = await admin
      .from('dashboard_users')
      .select('role')
      .eq('auth_user_id', caller.id)
      .maybeSingle();
    callerRole = String(duRow?.role || '').toLowerCase();
  }

  if (callerRole !== 'admin' && callerRole !== 'superadmin') {
    return json({ success: false, error: 'Forbidden: admin or superadmin role required' }, 403);
  }

  const body = await req.json().catch(() => ({}));
  const action = String(body.action || '');

  try {
    if (action === 'create_user') {
      const email = String(body.email || '').trim().toLowerCase();
      const password = String(body.password || '').trim();
      const name = String(body.name || '').trim() || email.split('@')[0];
      const role = String(body.role || 'agent').trim().toLowerCase();
      const username = body.username ? String(body.username).trim().toLowerCase() : null;

      if (!email || !password) {
        return json({ success: false, error: 'Email and password are required' }, 400);
      }
      if (password.length < 6) {
        return json({ success: false, error: 'Password must be at least 6 characters' }, 400);
      }

      const { data: created, error: createErr } = await admin.auth.admin.createUser({
        email,
        password,
        email_confirm: true,
        app_metadata: { role },
        user_metadata: { name },
      });
      if (createErr || !created?.user) {
        return json({ success: false, error: createErr?.message || 'Failed to create auth user' }, 400);
      }

      const authUserId = created.user.id;
      const insertPayload: Record<string, unknown> = {
        id: authUserId,
        auth_user_id: authUserId,
        email,
        name,
        role,
      };
      if (username) insertPayload.username = username;

      const { data: duRow, error: duErr } = await admin
        .from('dashboard_users')
        .insert(insertPayload)
        .select('id, auth_user_id, email, username, name, role, created_at, last_login')
        .single();

      if (duErr) {
        await admin.auth.admin.deleteUser(authUserId);
        return json({ success: false, error: duErr.message }, 400);
      }

      await admin.auth.admin.updateUserById(authUserId, {
        app_metadata: { role, dashboard_user_id: duRow.id },
      });

      return json({ success: true, user: duRow });
    }

    if (action === 'update_user') {
      const targetId = String(body.user_id || '').trim();
      const updates = body.updates && typeof body.updates === 'object' ? body.updates : {};
      if (!targetId) {
        return json({ success: false, error: 'user_id is required' }, 400);
      }

      const { data: duRow, error: findErr } = await admin
        .from('dashboard_users')
        .select('id, auth_user_id, email, role, name')
        .eq('id', targetId)
        .maybeSingle();

      if (findErr || !duRow) {
        return json({ success: false, error: 'User not found' }, 404);
      }

      const authUpdates: Record<string, unknown> = {};
      const dbUpdates: Record<string, unknown> = {};

      if (typeof updates.password === 'string' && updates.password.trim() !== '') {
        const pwd = updates.password.trim();
        if (pwd.length < 6) {
          return json({ success: false, error: 'Password must be at least 6 characters' }, 400);
        }
        authUpdates.password = pwd;
      }
      if (typeof updates.role === 'string' && updates.role.trim() !== '') {
        const nextRole = updates.role.trim().toLowerCase();
        dbUpdates.role = nextRole;
        authUpdates.app_metadata = { role: nextRole, dashboard_user_id: duRow.id };
      }
      if (typeof updates.name === 'string' && updates.name.trim() !== '') {
        dbUpdates.name = updates.name.trim();
        authUpdates.user_metadata = { name: updates.name.trim() };
      }
      if (typeof updates.username === 'string') {
        dbUpdates.username = updates.username.trim().toLowerCase() || null;
      }

      if (duRow.auth_user_id && Object.keys(authUpdates).length > 0) {
        const { error: authErr } = await admin.auth.admin.updateUserById(duRow.auth_user_id, authUpdates);
        if (authErr) {
          return json({ success: false, error: authErr.message }, 400);
        }
      }

      if (Object.keys(dbUpdates).length > 0) {
        const { data: updatedRow, error: updErr } = await admin
          .from('dashboard_users')
          .update(dbUpdates)
          .eq('id', targetId)
          .select('id, auth_user_id, email, username, name, role, created_at, last_login')
          .single();
        if (updErr) {
          return json({ success: false, error: updErr.message }, 400);
        }
        return json({ success: true, user: updatedRow });
      }

      return json({ success: true, user: duRow });
    }

    if (action === 'delete_user') {
      const targetId = String(body.user_id || '').trim();
      if (!targetId) {
        return json({ success: false, error: 'user_id is required' }, 400);
      }

      const { data: duRow } = await admin
        .from('dashboard_users')
        .select('id, auth_user_id')
        .eq('id', targetId)
        .maybeSingle();

      const { error: delErr } = await admin.from('dashboard_users').delete().eq('id', targetId);
      if (delErr) {
        return json({ success: false, error: delErr.message }, 400);
      }

      if (duRow?.auth_user_id) {
        await admin.auth.admin.deleteUser(duRow.auth_user_id);
      }

      return json({ success: true });
    }

    return json({ success: false, error: `Unknown action: ${action}` }, 400);
  } catch (err) {
    return json({ success: false, error: err instanceof Error ? err.message : 'Internal error' }, 500);
  }
});
