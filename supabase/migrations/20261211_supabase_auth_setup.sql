-- Supabase Auth Migration: link dashboard_users to auth.users and support username lookup
ALTER TABLE public.dashboard_users
    ADD COLUMN IF NOT EXISTS auth_user_id UUID UNIQUE,
    ADD COLUMN IF NOT EXISTS username TEXT UNIQUE;

ALTER TABLE public.dashboard_users
    ALTER COLUMN password DROP NOT NULL;

CREATE OR REPLACE FUNCTION public.resolve_login_email(p_identifier TEXT)
RETURNS TEXT
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public
AS $$
    SELECT email
    FROM public.dashboard_users
    WHERE LOWER(username) = LOWER(TRIM(p_identifier))
       OR LOWER(email) = LOWER(TRIM(p_identifier))
    LIMIT 1;
$$;

GRANT EXECUTE ON FUNCTION public.resolve_login_email(TEXT) TO anon, authenticated;
