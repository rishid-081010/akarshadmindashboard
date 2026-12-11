import React, { useState } from 'react';
import { CheckCircle2, Key, Server, LogOut, ExternalLink } from 'lucide-react';
import { authService } from '../utils/authService';

const CLIENT_PIPELINE_TOOLS = [
  {
    id: 'bitrix24',
    badge: 'CRM',
    badgeClass: 'bg-blue-500/20 text-blue-400',
    name: 'Bitrix24 CRM Pipeline',
    subtitle: 'https://crm.asquared.ae',
    url: 'https://crm.asquared.ae',
  },
  {
    id: 'supabase',
    badge: 'DB',
    badgeClass: 'bg-emerald-500/20 text-emerald-400',
    name: 'Supabase (PostgreSQL & Storage)',
    subtitle: 'Cloud Database, Auth & Edge Functions',
    url: 'https://supabase.com/dashboard/project/qgxgtavkovqklijfpnfl',
  },
  {
    id: 'n8n',
    badge: 'n8n',
    badgeClass: 'bg-orange-500/20 text-orange-400',
    name: 'n8n Automation Engine',
    subtitle: 'https://n8n.asquared.ae',
    url: 'https://n8n.asquared.ae',
  },
  {
    id: 'vapi',
    badge: 'AI',
    badgeClass: 'bg-purple-500/20 text-purple-400',
    name: 'Vapi Voice Agent Cluster',
    subtitle: 'Production Outbound Telephony Engine',
    url: 'https://dashboard.vapi.ai',
  },
  {
    id: 'openai',
    badge: 'GPT',
    badgeClass: 'bg-teal-500/20 text-teal-400',
    name: 'OpenAI Platform',
    subtitle: 'Listing Copy, QA & Document Intelligence',
    url: 'https://platform.openai.com',
  },
  {
    id: 'whatsapp',
    badge: 'WA',
    badgeClass: 'bg-green-500/20 text-green-400',
    name: 'WhatsApp Business Cloud API',
    subtitle: 'Meta Business Suite & Automated Outreach',
    url: 'https://business.facebook.com',
  },
  {
    id: 'hostinger',
    badge: 'WEB',
    badgeClass: 'bg-indigo-500/20 text-indigo-400',
    name: 'Hostinger Cloud Hosting',
    subtitle: 'Frontend Hosting & Domain Management',
    url: 'https://hpanel.hostinger.com',
  },
  {
    id: 'transactional',
    badge: 'DLD',
    badgeClass: 'bg-amber-500/20 text-amber-400',
    name: 'Transactional Dashboard',
    subtitle: 'https://transactionaldashboard.asquared.ae',
    url: 'https://transactionaldashboard.asquared.ae',
  },
];

export default function AccountSettings({ currentUser, onLogout, onUpdateUser }) {
  // Change Password State
  const [isChangingPassword, setIsChangingPassword] = useState(false);
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [passwordLoading, setPasswordLoading] = useState(false);
  const [passwordMsg, setPasswordMsg] = useState(null);
  const [passwordError, setPasswordError] = useState(null);

  const handleSignOut = () => {
    if (onLogout) {
      onLogout();
    } else {
      authService.logout();
      window.location.reload();
    }
  };

  const handleChangePassword = async (e) => {
    if (e) e.preventDefault();
    setPasswordMsg(null);
    setPasswordError(null);

    const cleanPass = newPassword.trim();
    if (!cleanPass) {
      setPasswordError('Please enter a new password.');
      return;
    }

    if (cleanPass !== confirmPassword.trim()) {
      setPasswordError('Passwords do not match. Please re-enter.');
      return;
    }

    if (!currentUser?.id) {
      setPasswordError('User ID not found. Please log in again.');
      return;
    }

    setPasswordLoading(true);
    try {
      const res = await authService.updateUser(currentUser.id, { password: cleanPass });
      if (res.success) {
        setPasswordMsg('Password successfully updated in Supabase!');
        setNewPassword('');
        setConfirmPassword('');
        setTimeout(() => {
          setIsChangingPassword(false);
          setPasswordMsg(null);
        }, 2500);
      } else {
        setPasswordError(res.error || 'Failed to update password in database.');
      }
    } catch (err) {
      setPasswordError(err.message || 'Error updating password.');
    } finally {
      setPasswordLoading(false);
    }
  };

  return (
    <div className="w-full flex flex-col h-full animate-fade-in text-white/80 overflow-y-auto custom-scrollbar pr-1 -mr-1">
      {/* Sub-tab Navigation Header with direct link to #roles */}
      <div className="flex items-center justify-between mb-6 border-b border-white/[0.08] pb-3 shrink-0 flex-wrap gap-2">
        <div className="flex items-center gap-2">
          <span className="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-[#183153] text-white border border-white/20 shadow-md">
            Account &amp; Integrations
          </span>
          <button
            type="button"
            onClick={() => {
              window.location.hash = '#roles';
            }}
            className="px-3.5 py-1.5 rounded-xl text-xs font-semibold tracking-wide text-slate-400 hover:text-white hover:bg-white/[0.06] transition-all flex items-center gap-1.5 border border-transparent hover:border-white/10 cursor-pointer"
            title="Navigate to dedicated Roles & Permissions directory"
          >
            <span>Manage Roles &amp; Team</span>
            <ExternalLink className="w-3.5 h-3.5 text-blue-400" />
          </button>
        </div>
      </div>

      {/* Header */}
      <div className="flex items-center justify-between mb-8 shrink-0">
        <div>
          <h1 className="ds-page-title">
            Account &amp; Settings
          </h1>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6 pb-8">
        {/* Left Column: Dynamic User Profile & Security Card */}
        <div className="ds-card p-6 flex flex-col justify-between">
          <div>
            <div className="flex items-center gap-4 mb-6">
              <div className="w-16 h-16 rounded-2xl bg-[#070e1c] border border-[#1b2b3d] flex items-center justify-center text-[#e2e0cc] text-2xl font-bold uppercase">
                {currentUser?.name ? currentUser.name.slice(0, 2) : 'AS'}
              </div>
              <div className="min-w-0">
                <h3 className="text-lg font-bold text-white truncate">{currentUser?.name || 'Administrator'}</h3>
                <span className="text-xs text-[#b7a990] font-semibold uppercase tracking-wider">
                  {currentUser?.role === 'superadmin' ? 'Super Administrator' : (currentUser?.role || 'Administrator')}
                </span>
              </div>
            </div>

            <div className="space-y-3 border-t border-[#1b2b3d] pt-4 text-xs">
              <div className="flex justify-between py-1.5">
                <span className="text-slate-400">Email:</span>
                <span className="text-white font-sans tabular-nums truncate max-w-[190px]">{currentUser?.email || 'admin@asquared.ae'}</span>
              </div>
              <div className="flex justify-between py-1.5">
                <span className="text-slate-400">Role:</span>
                <span className={`px-2 py-0.5 rounded-full font-semibold text-[10px] uppercase border ${
                  currentUser?.role === 'superadmin'
                    ? 'bg-purple-500/15 text-purple-300 border-purple-500/30'
                    : 'bg-blue-500/15 text-blue-300 border-blue-500/30'
                }`}>
                  {currentUser?.role || 'admin'}
                </span>
              </div>
              <div className="flex justify-between py-1.5">
                <span className="text-slate-400">Access Level:</span>
                <span className="text-emerald-400 font-semibold">
                  {currentUser?.role === 'superadmin' ? 'Full Executive & Roles Control' : 'Database & Operations Access'}
                </span>
              </div>
            </div>

            {/* Change Password Section (Real-time Supabase update) */}
            <div className="mt-6 pt-5 border-t border-[#1b2b3d]">
              <div className="flex items-center justify-between mb-3">
                <h4 className="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-1.5">
                  <Key className="w-3.5 h-3.5 text-blue-400" />
                  <span>Security & Password</span>
                </h4>
                <button
                  type="button"
                  onClick={() => {
                    setIsChangingPassword(!isChangingPassword);
                    setPasswordMsg(null);
                    setPasswordError(null);
                  }}
                  className="text-[11px] text-blue-400 hover:text-blue-300 font-medium transition-colors cursor-pointer"
                >
                  {isChangingPassword ? 'Cancel' : 'Change Password'}
                </button>
              </div>

              {isChangingPassword ? (
                <form onSubmit={handleChangePassword} className="space-y-3 ds-subcard p-3.5">
                  {passwordMsg && (
                    <div className="p-2 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] flex items-center gap-1.5">
                      <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
                      <span>{passwordMsg}</span>
                    </div>
                  )}
                  {passwordError && (
                    <div className="p-2 rounded-lg bg-rose-500/15 border border-rose-500/30 text-rose-300 text-[11px]">
                      {passwordError}
                    </div>
                  )}

                  <div>
                    <label className="block text-[10px] uppercase font-semibold text-slate-400 mb-1">New Password</label>
                    <input
                      type="password"
                      value={newPassword}
                      onChange={(e) => setNewPassword(e.target.value)}
                      placeholder="Enter new password"
                      required
                      className="ds-input font-sans tabular-nums"
                    />
                  </div>

                  <div>
                    <label className="block text-[10px] uppercase font-semibold text-slate-400 mb-1">Confirm Password</label>
                    <input
                      type="password"
                      value={confirmPassword}
                      onChange={(e) => setConfirmPassword(e.target.value)}
                      placeholder="Re-enter new password"
                      required
                      className="ds-input font-sans tabular-nums"
                    />
                  </div>

                  <button
                    type="submit"
                    disabled={passwordLoading}
                    className="ds-btn-primary w-full"
                  >
                    {passwordLoading ? 'Updating in Supabase...' : 'Save New Password'}
                  </button>
                </form>
              ) : (
                <div className="text-[11px] text-slate-400 ds-subcard p-3 flex items-center justify-between">
                  <span>Password: <span className="font-sans tabular-nums text-slate-300">••••••••••••</span></span>
                  <button
                    type="button"
                    onClick={() => setIsChangingPassword(true)}
                    className="text-blue-400 hover:text-white transition-colors cursor-pointer"
                  >
                    Edit
                  </button>
                </div>
              )}
            </div>

            {/* Direct Sign Out Button */}
            <div className="mt-5 pt-4 border-t border-[#1b2b3d]">
              <button
                type="button"
                onClick={handleSignOut}
                className="ds-btn-danger w-full py-2.5"
              >
                <LogOut className="w-3.5 h-3.5" />
                <span>Sign Out from Dashboard</span>
              </button>
            </div>
          </div>
        </div>

        {/* Middle & Right Column: Connected Integrations & Preferences */}
        <div className="lg:col-span-2 space-y-6">
          {/* Connected Integrations Card */}
          <div className="ds-card p-6">
            <h3 className="text-base font-bold text-white mb-4 flex items-center gap-2">
              <Server className="w-4 h-4 text-blue-400" /> Connected Services &amp; APIs
            </h3>

            <div className="space-y-3">
              {CLIENT_PIPELINE_TOOLS.map((tool) => (
                <div key={tool.id} className="flex items-center justify-between gap-3 p-4 ds-subcard">
                  <div className="flex items-center gap-3 min-w-0">
                    <div className={`w-10 h-10 rounded-xl flex items-center justify-center font-bold text-xs shrink-0 ${tool.badgeClass}`}>
                      {tool.badge}
                    </div>
                    <div className="min-w-0">
                      <h4 className="text-sm font-semibold text-white truncate">{tool.name}</h4>
                      <p className="text-xs text-slate-400 font-sans tabular-nums truncate">{tool.subtitle}</p>
                    </div>
                  </div>
                  <div className="flex items-center gap-2.5 shrink-0">
                    <span className="px-2.5 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-400 text-[11px] font-medium flex items-center gap-1.5">
                      <span className="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Active
                    </span>
                    <a
                      href={tool.url}
                      target="_blank"
                      rel="noreferrer"
                      title={`Open ${tool.name}`}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/[0.05] hover:bg-white/[0.12] border border-white/10 hover:border-[#b7a990]/40 text-xs font-semibold text-[#e2e0cc] hover:text-white transition-all"
                    >
                      <span>Open</span>
                      <ExternalLink className="w-3.5 h-3.5 text-[#b7a990]" />
                    </a>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
