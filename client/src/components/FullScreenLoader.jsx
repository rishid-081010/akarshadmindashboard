import React, { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';

export default function FullScreenLoader({
  loading = false,
  label = 'Loading...',
  cacheKey = 'page',
  initialOnly = false,
}) {
  const [visible, setVisible] = useState(Boolean(loading));
  const [fadingOut, setFadingOut] = useState(false);
  const [progress, setProgress] = useState(loading ? 6 : 100);

  const hasCompletedOnceRef = useRef(false);
  const wasLoadingRef = useRef(Boolean(loading));
  const loadStartRef = useRef(performance.now());
  const rafRef = useRef(null);
  const fadeTimerRef = useRef(null);
  const hideTimerRef = useRef(null);

  useEffect(() => {
    const clearTimers = () => {
      if (rafRef.current) {
        cancelAnimationFrame(rafRef.current);
        rafRef.current = null;
      }
      if (fadeTimerRef.current) {
        clearTimeout(fadeTimerRef.current);
        fadeTimerRef.current = null;
      }
      if (hideTimerRef.current) {
        clearTimeout(hideTimerRef.current);
        hideTimerRef.current = null;
      }
    };

    if (loading) {
      if (initialOnly && hasCompletedOnceRef.current) {
        return undefined;
      }
      clearTimers();
      wasLoadingRef.current = true;
      setFadingOut(false);
      setVisible(true);

      const startTime = performance.now();
      loadStartRef.current = startTime;
      let estimatedMs = 3500;
      try {
        const savedMs = Number(localStorage.getItem(`asquared_load_ms_${cacheKey}`));
        if (Number.isFinite(savedMs) && savedMs >= 600 && savedMs <= 25000) {
          estimatedMs = savedMs;
        }
      } catch {
        // ignore storage errors
      }

      let displayed = 6;
      setProgress(6);

      const tick = () => {
        const elapsed = performance.now() - startTime;
        const target = Math.min(99.2, (1 - Math.exp((-2.2 * elapsed) / estimatedMs)) * 99.2);
        displayed += (target - displayed) * 0.14;
        setProgress(displayed);
        rafRef.current = requestAnimationFrame(tick);
      };

      rafRef.current = requestAnimationFrame(tick);
      return clearTimers;
    }

    if (wasLoadingRef.current) {
      clearTimers();
      wasLoadingRef.current = false;
      hasCompletedOnceRef.current = true;
      setProgress(100);
      try {
        const actualMs = Math.round(performance.now() - loadStartRef.current);
        if (actualMs >= 400 && actualMs <= 25000) {
          localStorage.setItem(`asquared_load_ms_${cacheKey}`, String(actualMs));
        }
      } catch {
        // ignore storage errors
      }
      fadeTimerRef.current = setTimeout(() => {
        setFadingOut(true);
        hideTimerRef.current = setTimeout(() => {
          setVisible(false);
          setFadingOut(false);
        }, 180);
      }, 120);
    }

    return clearTimers;
  }, [loading, cacheKey, initialOnly]);

  if (!visible || typeof document === 'undefined') return null;

  return createPortal(
    <div
      className={`fixed inset-0 z-[9999] bg-black flex flex-col items-center justify-center p-6 select-none transition-opacity duration-200 ${
        fadingOut ? 'opacity-0 pointer-events-none' : 'opacity-100'
      }`}
    >
      <div className="w-64 sm:w-80 flex flex-col gap-2.5">
        <div className="flex items-center justify-between text-[11px] font-medium text-slate-400">
          <span>{label}</span>
          <span className="tabular-nums text-[#e2e0cc] font-semibold">
            {Math.round(progress)}%
          </span>
        </div>
        <div className="w-full h-1.5 rounded-full bg-white/[0.08] border border-white/10 overflow-hidden">
          <div
            className="h-full rounded-full"
            style={{
              width: `${progress.toFixed(2)}%`,
              background:
                'linear-gradient(90deg, rgba(183, 169, 144, 0.55) 0%, #b7a990 60%, #e2e0cc 100%)',
              boxShadow: '0 0 12px rgba(183, 169, 144, 0.4)',
            }}
          />
        </div>
      </div>
    </div>,
    document.body
  );
}
