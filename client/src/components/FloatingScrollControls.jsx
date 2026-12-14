import React, { useRef, useEffect } from 'react';
import { ChevronUp, ChevronDown } from 'lucide-react';

function findScrollTarget(rootEl) {
  if (!rootEl) return null;
  if (rootEl.scrollHeight > rootEl.clientHeight + 2) {
    const style = window.getComputedStyle(rootEl);
    if (style.overflowY === 'auto' || style.overflowY === 'scroll') {
      return rootEl;
    }
  }
  const candidates = rootEl.querySelectorAll('*');
  let best = null;
  let bestRange = 0;
  for (const el of candidates) {
    const range = el.scrollHeight - el.clientHeight;
    if (range > 8) {
      const style = window.getComputedStyle(el);
      if ((style.overflowY === 'auto' || style.overflowY === 'scroll') && range > bestRange) {
        best = el;
        bestRange = range;
      }
    }
  }
  return best || rootEl;
}

export default function FloatingScrollControls({ containerRef }) {
  const rafRef = useRef(null);

  const stopScroll = () => {
    if (rafRef.current) {
      cancelAnimationFrame(rafRef.current);
      rafRef.current = null;
    }
  };

  useEffect(() => stopScroll, []);

  const startScroll = (direction) => {
    stopScroll();
    const target = findScrollTarget(containerRef?.current);
    if (!target) return;

    let lastTime = performance.now();
    const speedPxPerSec = 520;

    const step = (now) => {
      const dt = Math.min(50, now - lastTime) / 1000;
      lastTime = now;
      target.scrollTop += direction * speedPxPerSec * dt;
      rafRef.current = requestAnimationFrame(step);
    };

    rafRef.current = requestAnimationFrame(step);
  };

  return (
    <div className="absolute right-3 top-1/2 -translate-y-1/2 z-40 flex flex-col gap-2">
      <button
        type="button"
        onPointerDown={() => startScroll(-1)}
        onPointerUp={stopScroll}
        onPointerLeave={stopScroll}
        onPointerCancel={stopScroll}
        title="Hold to Scroll Up"
        aria-label="Scroll Up"
        className="w-10 h-10 rounded-2xl bg-[#132642]/80 hover:bg-[#1a3357]/90 backdrop-blur-xl border border-white/25 hover:border-[#b7a990]/70 text-white shadow-xl shadow-black/50 flex items-center justify-center transition-all cursor-pointer active:scale-95 select-none"
      >
        <ChevronUp className="w-5 h-5" />
      </button>
      <button
        type="button"
        onPointerDown={() => startScroll(1)}
        onPointerUp={stopScroll}
        onPointerLeave={stopScroll}
        onPointerCancel={stopScroll}
        title="Hold to Scroll Down"
        aria-label="Scroll Down"
        className="w-10 h-10 rounded-2xl bg-[#132642]/80 hover:bg-[#1a3357]/90 backdrop-blur-xl border border-white/25 hover:border-[#b7a990]/70 text-white shadow-xl shadow-black/50 flex items-center justify-center transition-all cursor-pointer active:scale-95 select-none"
      >
        <ChevronDown className="w-5 h-5" />
      </button>
    </div>
  );
}
