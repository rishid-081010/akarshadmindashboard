import React, { useState, useEffect, useRef } from 'react';
import { X } from 'lucide-react';
import SmoothSelect from '../SmoothSelect';

const PERIOD_OPTIONS = [
  { value: 'today', label: 'Today' },
  { value: 'this_week', label: 'This Week' },
  { value: 'this_month', label: 'This Month' },
  { value: 'overall', label: 'Overall' },
];

export default function InboundLeadsChart({
  title = 'Inbound Leads',
  data,
  loading = false,
  period = 'overall',
  onPeriodChange,
  periodOptions = PERIOD_OPTIONS,
  compact = false,
  unitLabel = 'leads',
  className = '',
}) {
  const [hoveredKey, setHoveredKey] = useState(null);
  const [selectedKey, setSelectedKey] = useState(null);
  const [animProgress, setAnimProgress] = useState(0);
  const [showLoader, setShowLoader] = useState(loading);
  const [loadPct, setLoadPct] = useState(loading ? 10 : 100);
  const rafRef = useRef(null);
  const prevLoadingRef = useRef(loading);

  useEffect(() => {
    let progressTimer = null;
    let finishTimer = null;

    if (loading) {
      setShowLoader(true);
      if (!prevLoadingRef.current) {
        setLoadPct(10);
      }
      progressTimer = setInterval(() => {
        setLoadPct((prev) => {
          if (prev >= 92) return prev;
          const step = Math.max(0.8, (92 - prev) * 0.1);
          return Math.min(92, prev + step);
        });
      }, 90);
    } else if (prevLoadingRef.current || showLoader) {
      setLoadPct(100);
      finishTimer = setTimeout(() => {
        setShowLoader(false);
      }, 220);
    }

    prevLoadingRef.current = loading;
    return () => {
      if (progressTimer) clearInterval(progressTimer);
      if (finishTimer) clearTimeout(finishTimer);
    };
  }, [loading]);

  const channels = Array.isArray(data?.channels) ? data.channels : [];
  const totalInbound = Number(data?.totalInbound || 0);
  const nonZero = channels.filter((c) => c.count > 0);

  const selectedChannel = selectedKey
    ? channels.find((c) => c.key === selectedKey) || null
    : null;

  useEffect(() => {
    if (rafRef.current) {
      cancelAnimationFrame(rafRef.current);
      rafRef.current = null;
    }

    if (!selectedChannel) {
      setAnimProgress(0);
      return;
    }

    setAnimProgress(0);
    const duration = 780;
    const start = performance.now();

    const tick = (now) => {
      const elapsed = now - start;
      const t = Math.min(1, elapsed / duration);
      const eased = 1 - Math.pow(1 - t, 3);
      setAnimProgress(eased);
      if (t < 1) {
        rafRef.current = requestAnimationFrame(tick);
      } else {
        rafRef.current = null;
      }
    };

    rafRef.current = requestAnimationFrame(tick);
    return () => {
      if (rafRef.current) {
        cancelAnimationFrame(rafRef.current);
        rafRef.current = null;
      }
    };
  }, [selectedKey, selectedChannel?.count, totalInbound, period]);

  const cx = 140;
  const cy = 140;
  const radius = 120;
  const circumference = 2 * Math.PI * radius;
  let cumulativePct = 0;

  const slices = nonZero.map((ch) => {
    const pct = totalInbound > 0 ? ch.count / totalInbound : 0;
    const dashLength = pct * circumference;
    const dashOffset = -cumulativePct * circumference;
    cumulativePct += pct;
    return {
      ...ch,
      pct: (pct * 100).toFixed(1),
      dashLength,
      dashOffset,
    };
  });

  const hoveredSlice = hoveredKey ? slices.find((s) => s.key === hoveredKey) : null;

  const targetRatio =
    selectedChannel && totalInbound > 0 ? selectedChannel.count / totalInbound : 0;
  const currentRatio = targetRatio * animProgress;
  const currentPctText = (currentRatio * 100).toFixed(1);
  const currentCountText = selectedChannel
    ? Math.round(selectedChannel.count * animProgress).toLocaleString()
    : '0';

  const arcLength = Math.max(0, currentRatio * circumference);
  const startAngleDeg = -90;
  const tipAngleRad = ((startAngleDeg + currentRatio * 360) * Math.PI) / 180;
  const tipX = cx + radius * Math.cos(tipAngleRad);
  const tipY = cy + radius * Math.sin(tipAngleRad);

  const handleTogglePortal = (key) => {
    setSelectedKey((prev) => (prev === key ? null : key));
  };

  return (
    <div className={`ds-card ${compact ? 'p-4 gap-2' : 'p-5 gap-2.5'} flex flex-col justify-between bg-white/[0.04] backdrop-blur-2xl border border-white/15 ${className}`}>
      <div className="flex items-center justify-between gap-3 pb-2 border-b border-white/10">
        <h3 className={`${compact ? 'text-sm' : 'text-base'} font-bold text-white tracking-tight`}>{title}</h3>

        <SmoothSelect
          value={period}
          onChange={(val) => onPeriodChange && onPeriodChange(val)}
          menuAlign="right"
          className={compact ? 'min-w-[110px]' : 'min-w-[122px]'}
          options={periodOptions}
        />
      </div>

      {showLoader ? (
        <div className={`flex-1 ${compact ? 'min-h-[200px]' : 'min-h-[260px]'} flex flex-col items-center justify-center gap-2.5`}>
          <div className="w-44 sm:w-52 flex items-center justify-between text-[11px] font-medium text-slate-400">
            <span>Loading...</span>
            <span className="tabular-nums text-[#e2e0cc] font-semibold">{Math.round(loadPct)}%</span>
          </div>
          <div className="w-44 sm:w-52 h-1.5 rounded-full bg-white/[0.08] border border-white/10 overflow-hidden">
            <div
              className="h-full rounded-full transition-[width] duration-200 ease-out"
              style={{
                width: `${Math.round(loadPct)}%`,
                background: 'linear-gradient(90deg, rgba(183, 169, 144, 0.55) 0%, #b7a990 60%, #e2e0cc 100%)',
                boxShadow: '0 0 10px rgba(183, 169, 144, 0.35)',
              }}
            />
          </div>
        </div>
      ) : (
        <div className={`flex-1 flex flex-col sm:flex-row items-center ${compact ? 'gap-4' : 'gap-6'}`}>
          {/* Left: Donut / Portal Gauge */}
          <div className="relative flex items-center justify-center shrink-0">
            {selectedChannel && (
              <button
                type="button"
                onClick={() => setSelectedKey(null)}
                title="Back to all channels"
                aria-label="Back to all channels"
                className="absolute -top-1 -right-1 w-7 h-7 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 hover:border-white/25 text-slate-400 hover:text-white flex items-center justify-center transition-colors cursor-pointer z-10"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            )}

            <div className={`relative ${compact ? 'w-60 h-60 sm:w-64 sm:h-64' : 'w-52 h-52 sm:w-56 sm:h-56 xl:w-60 xl:h-60'} shrink-0 flex items-center justify-center`}>
              {selectedChannel ? (
                <>
                  <svg viewBox="0 0 280 280" className="w-full h-full">
                    <defs>
                      <linearGradient id={`gauge-grad-${selectedChannel.key}`} x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stopColor={selectedChannel.color} stopOpacity="0.78" />
                        <stop offset="100%" stopColor={selectedChannel.color} stopOpacity="1" />
                      </linearGradient>
                    </defs>

                    <circle
                      cx={cx}
                      cy={cy}
                      r={radius}
                      fill="transparent"
                      stroke="rgba(255,255,255,0.07)"
                      strokeWidth="20"
                    />

                    {currentRatio > 0.001 && (
                      <circle
                        cx={cx}
                        cy={cy}
                        r={radius}
                        fill="transparent"
                        stroke={`url(#gauge-grad-${selectedChannel.key})`}
                        strokeWidth="20"
                        strokeLinecap="round"
                        strokeDasharray={`${arcLength} ${circumference}`}
                        transform={`rotate(-90 ${cx} ${cy})`}
                      />
                    )}

                    {currentRatio > 0.005 && (
                      <circle
                        cx={tipX}
                        cy={tipY}
                        r="6"
                        fill="#0c1829"
                        stroke="#ffffff"
                        strokeWidth="2.5"
                      />
                    )}
                  </svg>

                  <div className={`absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none ${compact ? 'px-8' : 'px-10'}`}>
                    <span className={`${compact ? 'text-[11px] max-w-[104px]' : 'text-xs max-w-[144px]'} font-medium text-slate-400 truncate`}>
                      {selectedChannel.name}
                    </span>
                    <span
                      className={`${compact ? 'text-2xl' : 'text-3xl sm:text-4xl'} font-bold font-sans tabular-nums tracking-tight leading-none mt-1`}
                      style={{ color: selectedChannel.color }}
                    >
                      {currentPctText}%
                    </span>
                    <span className={`${compact ? 'text-[11px]' : 'text-xs'} font-semibold text-slate-300 tabular-nums mt-1`}>
                      {currentCountText} {unitLabel}
                    </span>
                  </div>
                </>
              ) : (
                <>
                  <svg viewBox="0 0 280 280" className="w-full h-full -rotate-90">
                    <circle
                      cx={cx}
                      cy={cy}
                      r={radius}
                      fill="transparent"
                      stroke="rgba(255,255,255,0.07)"
                      strokeWidth="24"
                    />
                    {slices.map((s) => (
                      <circle
                        key={s.key}
                        cx={cx}
                        cy={cy}
                        r={radius}
                        fill="transparent"
                        stroke={s.color}
                        strokeOpacity={hoveredKey && hoveredKey !== s.key ? 0.35 : 0.92}
                        strokeWidth={hoveredKey === s.key ? '28' : '24'}
                        strokeDasharray={`${s.dashLength} ${circumference}`}
                        strokeDashoffset={s.dashOffset}
                        className="transition-all duration-200 cursor-pointer"
                        onMouseEnter={() => setHoveredKey(s.key)}
                        onMouseLeave={() => setHoveredKey(null)}
                        onClick={() => handleTogglePortal(s.key)}
                      />
                    ))}
                  </svg>

                  <div className={`absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none ${compact ? 'px-8' : 'px-10'}`}>
                    {hoveredSlice ? (
                      <>
                        <span className={`${compact ? 'text-[11px] max-w-[104px]' : 'text-xs max-w-[144px]'} font-medium text-slate-400 truncate`}>
                          {hoveredSlice.name}
                        </span>
                        <span className={`${compact ? 'text-2xl' : 'text-3xl sm:text-4xl'} font-bold text-white font-sans tabular-nums tracking-tight leading-tight mt-0.5`}>
                          {hoveredSlice.count.toLocaleString()}
                        </span>
                        <span className={`${compact ? 'text-[11px]' : 'text-xs'} text-[#e2e0cc] font-semibold tabular-nums mt-0.5`}>{hoveredSlice.pct}%</span>
                      </>
                    ) : (
                      <>
                        <span className={`${compact ? 'text-2xl' : 'text-3xl sm:text-4xl'} font-bold text-white font-sans tabular-nums tracking-tight leading-none`}>
                          {totalInbound.toLocaleString()}
                        </span>
                        <span className={`${compact ? 'text-[11px]' : 'text-xs'} font-medium text-slate-400 mt-1`}>Total</span>
                      </>
                    )}
                  </div>
                </>
              )}
            </div>
          </div>

          {/* Right: Stacked Channel List */}
          <div className={`flex-1 w-full flex flex-col ${compact ? 'gap-2.5' : 'gap-1.5'} min-w-0`}>
            {channels.map((ch) => {
              const pct = totalInbound > 0 ? ((ch.count / totalInbound) * 100).toFixed(1) : '0.0';
              const isSelected = selectedKey === ch.key;
              const isHovered = hoveredKey === ch.key;
              return (
                <button
                  key={ch.key}
                  type="button"
                  onMouseEnter={() => setHoveredKey(ch.key)}
                  onMouseLeave={() => setHoveredKey(null)}
                  onClick={() => handleTogglePortal(ch.key)}
                  className={`w-full rounded-lg ${compact ? 'px-2 py-1 text-[11px]' : 'px-3 py-2'} flex items-center justify-between gap-2 border transition-colors cursor-pointer text-left ${
                    isSelected
                      ? 'bg-white/[0.11] border-[#b7a990]/50'
                      : isHovered
                        ? 'bg-white/[0.08] border-white/20'
                        : 'bg-white/[0.03] border-white/10'
                  }`}
                >
                  <div className="flex items-center gap-2 min-w-0">
                    <span
                      className="w-2 h-2 rounded-full shrink-0"
                      style={{ backgroundColor: ch.color }}
                    />
                    <span className={`${compact ? 'text-[11px]' : 'text-xs'} font-medium text-slate-200 truncate`}>{ch.name}</span>
                  </div>
                  <div className="flex items-center gap-2 shrink-0 tabular-nums">
                    <span className={`${compact ? 'text-[11px]' : 'text-xs'} font-bold text-white`}>
                      {ch.count.toLocaleString()}
                    </span>
                    {!compact && (
                      <span className="text-[11px] text-slate-400 w-10 text-right">{pct}%</span>
                    )}
                  </div>
                </button>
              );
            })}
          </div>
        </div>
      )}
    </div>
  );
}
