import React, { useState, useRef, useEffect } from 'react';
import { createPortal } from 'react-dom';
import { Send, CornerDownLeft, Trash2, ArrowUpRight, ArrowUp, ArrowRight, Plus, X, Bookmark, Play, ExternalLink, RefreshCw, Download, FileText, Volume2, Table, Loader2, Workflow, CheckCircle2, ShieldAlert, AlertCircle, Clock, ChevronDown, ChevronUp, MessageSquare, PanelLeft, PanelLeftClose, PanelLeftOpen, Search, Maximize2, Minimize2, Code2, Copy, Check, Pencil, Archive, ArchiveRestore } from 'lucide-react';
import { sendAgentMessage } from '../utils/aiAgentService';
import { aiChatStorageService, createClientUuid, normalizeDbMessage } from '../utils/aiChatStorageService';
import { downloadOrGenerateAuditPdf } from '../utils/clientAuditPdfGenerator';
import { authService } from '../utils/authService';

function ExecutionPipelineCard({ pipelineEvents, isLive = false }) {
  const [expanded, setExpanded] = useState(false);
  if (!pipelineEvents || pipelineEvents.length === 0) return null;

  const totalSteps = pipelineEvents.length;
  const hasBlocked = pipelineEvents.some(p => p.status === 'blocked');

  return (
    <div className="mb-3 rounded-xl border border-[#233549] bg-[#050e1a]/90 overflow-hidden shadow-md">
      {/* Header / Toggle */}
      <button
        onClick={() => setExpanded(!expanded)}
        className="w-full px-3.5 py-2.5 flex items-center justify-between hover:bg-[#0c1a2d] transition-colors text-left cursor-pointer"
      >
        <div className="flex items-center gap-2 text-xs font-mono">
          <div className="w-5 h-5 rounded flex items-center justify-center bg-blue-500/15 text-blue-400">
            {isLive ? <Loader2 className="w-3 h-3 animate-spin" /> : <Workflow className="w-3 h-3" />}
          </div>
          <span className="font-semibold text-slate-200">
            Capability Execution Pipeline
          </span>
          <span className="text-[10px] px-1.5 py-0.5 rounded bg-[#10243d] text-slate-300 border border-[#1e3a5f]">
            {totalSteps} Steps
          </span>
          {hasBlocked && (
            <span className="text-[10px] px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300 border border-amber-500/30 flex items-center gap-1">
              <ShieldAlert className="w-2.5 h-2.5" /> High-Impact Guardrail
            </span>
          )}
        </div>
        <div className="flex items-center gap-1 text-[11px] text-slate-400 font-mono">
          <span>{expanded ? 'Hide Details' : 'View Pipeline'}</span>
          {expanded ? <ChevronUp className="w-3.5 h-3.5" /> : <ChevronDown className="w-3.5 h-3.5" />}
        </div>
      </button>

      {/* Stepper Details */}
      {expanded && (
        <div className="p-3 pt-1 border-t border-[#1b2b3d]/70 space-y-2">
          {pipelineEvents.map((step, sIdx) => {
            const isCompleted = step.status === 'completed';
            const isBlocked = step.status === 'blocked';
            const isFailed = step.status === 'failed';
            const isRunning = step.status === 'running';

            return (
              <div key={sIdx} className="flex items-start gap-2.5 text-xs">
                <div className="mt-0.5 shrink-0">
                  {isCompleted && <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400" />}
                  {isBlocked && <ShieldAlert className="w-3.5 h-3.5 text-amber-400" />}
                  {isFailed && <AlertCircle className="w-3.5 h-3.5 text-rose-400" />}
                  {isRunning && <Loader2 className="w-3.5 h-3.5 text-blue-400 animate-spin" />}
                  {!isCompleted && !isBlocked && !isFailed && !isRunning && (
                    <Clock className="w-3.5 h-3.5 text-slate-500" />
                  )}
                </div>
                <div className="flex-1 min-w-0">
                  <div className="flex items-center justify-between gap-2">
                    <span className="font-medium text-slate-200 font-mono text-[11.5px]">
                      {step.title || step.step}
                    </span>
                    {step.duration_ms && (
                      <span className="text-[10px] font-mono text-slate-500 shrink-0">
                        {step.duration_ms}ms
                      </span>
                    )}
                  </div>
                  {step.detail && (
                    <div className="text-[11px] text-slate-400 truncate">
                      {step.detail}
                    </div>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}

const SUGGESTED_PROMPTS = [
  'Download today\'s call audit PDF',
  'Get latest call recording audio',
  'Export 5 Marina owners to CSV',
  'Average 2-bed price in Business Bay',
  'Check n8n workflow health and errors'
];

const DEFAULT_SAVED_PROMPTS = [
  { id: 'sp-1', title: 'Daily Call Audit', text: 'Download today\'s call audit PDF' },
  { id: 'sp-2', title: 'Marina Owners Export', text: 'Export 5 Marina owners to CSV' },
  { id: 'sp-3', title: 'Business Bay 2BR Avg', text: 'Average 2-bed price in Business Bay' },
  { id: 'sp-4', title: 'n8n Health Check', text: 'Check n8n workflow health and errors' }
];

function AudioPlayerCard({ label, url }) {
  const [audioError, setAudioError] = useState(false);
  const filename = url.split('/').pop()?.split('?')[0] || 'call_recording.wav';
  return (
    <div className="my-2.5 p-3.5 bg-[#06111e] border border-blue-500/30 rounded-xl flex flex-col gap-2.5 shadow-lg shadow-black/30">
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-2.5">
          <div className="w-8 h-8 rounded-lg bg-blue-500/15 border border-blue-500/30 flex items-center justify-center text-blue-400 shrink-0">
            <Volume2 className="w-4 h-4" />
          </div>
          <div>
            <div className="text-xs font-bold text-white tracking-wide">
              {label || 'AI Telephony Call Recording'}
            </div>
            <div className="text-[11px] font-mono text-slate-400 truncate max-w-xs sm:max-w-md">
              {filename}
            </div>
          </div>
        </div>
        <span className="px-2 py-0.5 rounded text-[10px] font-mono bg-blue-500/15 text-blue-300 border border-blue-500/25 shrink-0">
          Stereo WAV
        </span>
      </div>

      <audio
        controls
        src={url}
        onError={() => setAudioError(true)}
        className="w-full h-8 accent-blue-500 rounded bg-[#0a1829]"
      />

      {audioError && (
        <div className="text-[11px] text-amber-300 bg-amber-500/10 border border-amber-500/20 px-2.5 py-1.5 rounded-lg">
          Audio stream is restricted by provider storage policy (private cloud bucket).
        </div>
      )}

      <div className="flex items-center gap-2 pt-1 border-t border-[#1b2b3d]/60">
        <a
          href={url}
          download={filename}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold transition-all shadow-md shadow-blue-600/25 cursor-pointer"
        >
          <Download className="w-3.5 h-3.5" />
          <span>Download Audio (.wav)</span>
        </a>
        <a
          href={url}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#0c1829] hover:bg-[#152538] text-slate-300 hover:text-white border border-[#233549] text-xs transition-colors cursor-pointer"
        >
          <ExternalLink className="w-3 h-3" />
          <span>Open Direct</span>
        </a>
      </div>
    </div>
  );
}

function PdfAuditCard({ label, url }) {
  const filename = url.split('/').pop()?.split('?')[0] || 'AS_PROPERTIES_DAILY_CALL_AUDIT.pdf';
  const [downloading, setDownloading] = useState(false);

  const handlePdfDownload = async (e) => {
    e.preventDefault();
    setDownloading(true);
    try {
      const match = filename.match(/\d{8}/);
      const dateStr = match ? `${match[0].slice(0, 4)}-${match[0].slice(4, 6)}-${match[0].slice(6, 8)}` : '2026-10-15';
      await downloadOrGenerateAuditPdf(dateStr);
    } catch (err) {
      console.warn('Direct download error, opening link:', err);
      window.open(url, '_blank');
    } finally {
      setDownloading(false);
    }
  };

  return (
    <div className="my-2.5 p-3.5 bg-[#06111e] border border-rose-500/30 rounded-xl flex flex-col gap-2.5 shadow-lg shadow-black/30">
      <div className="flex items-start justify-between gap-2">
        <div className="flex items-start gap-2.5">
          <div className="w-8 h-8 rounded-lg bg-rose-500/15 border border-rose-500/30 flex items-center justify-center text-rose-400 shrink-0 mt-0.5">
            <FileText className="w-4 h-4" />
          </div>
          <div>
            <div className="text-xs font-bold text-white tracking-wide">
              {label || 'Daily Telephony Call Audit Report'}
            </div>
            <div className="text-[11px] font-mono text-slate-400 mt-0.5 truncate max-w-xs sm:max-w-md">
              {filename}
            </div>
          </div>
        </div>
        <span className="px-2 py-0.5 rounded text-[10px] font-mono bg-rose-500/15 text-rose-300 border border-rose-500/25 shrink-0">
          Official Audit PDF
        </span>
      </div>

      <div className="flex items-center gap-2 pt-1 border-t border-[#1b2b3d]/60">
        <button
          onClick={handlePdfDownload}
          disabled={downloading}
          className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold transition-all shadow-md shadow-rose-600/25 cursor-pointer"
        >
          {downloading ? (
            <Loader2 className="w-3.5 h-3.5 animate-spin" />
          ) : (
            <Download className="w-3.5 h-3.5" />
          )}
          <span>{downloading ? 'Downloading...' : 'Download Audit (PDF)'}</span>
        </button>
        <a
          href={url}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#0c1829] hover:bg-[#152538] text-slate-300 hover:text-white border border-[#233549] text-xs transition-colors cursor-pointer"
        >
          <ExternalLink className="w-3 h-3" />
          <span>View in Browser</span>
        </a>
      </div>
    </div>
  );
}

function CsvExportCard({ label, url }) {
  const filename = url.split('/').pop()?.split('?')[0] || 'asquared_owners_export.csv';
  return (
    <div className="my-2.5 p-3.5 bg-[#06111e] border border-emerald-500/30 rounded-xl flex flex-col gap-2.5 shadow-lg shadow-black/30">
      <div className="flex items-start justify-between gap-2">
        <div className="flex items-start gap-2.5">
          <div className="w-8 h-8 rounded-lg bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-400 shrink-0 mt-0.5">
            <Table className="w-4 h-4" />
          </div>
          <div>
            <div className="text-xs font-bold text-white tracking-wide">
              {label || 'Exported Real Estate Dataset'}
            </div>
            <div className="text-[11px] font-mono text-slate-400 mt-0.5 truncate max-w-xs sm:max-w-md">
              {filename}
            </div>
          </div>
        </div>
        <span className="px-2 py-0.5 rounded text-[10px] font-mono bg-emerald-500/15 text-emerald-300 border border-emerald-500/25 shrink-0">
          CSV Export
        </span>
      </div>

      <div className="flex items-center gap-2 pt-1 border-t border-[#1b2b3d]/60">
        <a
          href={url}
          download={filename}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold transition-all shadow-md shadow-emerald-600/25 cursor-pointer"
        >
          <Download className="w-3.5 h-3.5" />
          <span>Download CSV (.csv)</span>
        </a>
        <a
          href={url}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#0c1829] hover:bg-[#152538] text-slate-300 hover:text-white border border-[#233549] text-xs transition-colors cursor-pointer"
        >
          <ExternalLink className="w-3 h-3" />
          <span>Open Direct</span>
        </a>
      </div>
    </div>
  );
}

function CodeBlock({ code, language }) {
  const [copied, setCopied] = useState(false);

  const handleCopy = () => {
    navigator.clipboard.writeText(code);
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  const displayLang = (language || 'code').toUpperCase();

  return (
    <div className="my-3.5 rounded-2xl border border-white/10 bg-[#28292d] overflow-hidden shadow-lg w-full">
      <div className="flex items-center justify-between px-4 py-2 bg-[#202124] border-b border-white/10 text-xs font-mono">
        <div className="flex items-center gap-1.5 text-slate-300">
          <Code2 className="w-3.5 h-3.5 text-slate-400" />
          <span className="font-semibold text-[11px] tracking-wide text-slate-200">{displayLang}</span>
        </div>
        <button
          onClick={handleCopy}
          type="button"
          className="flex items-center gap-1 text-[11px] text-slate-400 hover:text-white transition-colors cursor-pointer px-2 py-0.5 rounded hover:bg-white/5"
          title="Copy code"
        >
          {copied ? (
            <>
              <Check className="w-3.5 h-3.5 text-emerald-400" />
              <span className="text-emerald-400 font-medium">Copied</span>
            </>
          ) : (
            <>
              <Copy className="w-3.5 h-3.5" />
              <span>Copy</span>
            </>
          )}
        </button>
      </div>
      <pre className="p-4 text-[13px] font-mono leading-relaxed text-[#f1f5f9] overflow-x-auto custom-scrollbar select-text">
        <code>{code}</code>
      </pre>
    </div>
  );
}

function ImageGuideCard({ label, url }) {
  return (
    <div className="my-2.5 p-3 bg-[#06111e] border border-blue-500/30 rounded-xl flex flex-col gap-2 shadow-lg shadow-black/30 max-w-xl">
      <div className="flex items-center justify-between gap-2">
        <span className="text-xs font-semibold text-white truncate">{label || 'Dashboard UI Reference'}</span>
        <a
          href={url}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-1 px-2 py-1 rounded bg-[#0c1829] hover:bg-[#152538] text-slate-300 hover:text-white border border-[#233549] text-[11px] shrink-0"
        >
          <ExternalLink className="w-3 h-3" />
          <span>Full Size</span>
        </a>
      </div>
      <a href={url} target="_blank" rel="noopener noreferrer" className="block overflow-hidden rounded-lg border border-white/10 bg-black/40">
        <img src={url} alt={label || 'Dashboard Guide'} className="w-full h-auto max-h-80 object-contain" loading="lazy" />
      </a>
    </div>
  );
}

function detectMedia(line) {
  if (!line || line.trim().startsWith('|')) return null;

  const classifyUrl = (raw) => {
    const clean = raw.split('?')[0].toLowerCase();
    if (clean.endsWith('.png') || clean.endsWith('.jpg') || clean.endsWith('.jpeg') || clean.endsWith('.webp') || clean.includes('dashboard-guide')) return 'image';
    if (clean.endsWith('.wav') || clean.endsWith('.mp3') || clean.endsWith('.ogg') || clean.endsWith('.m4a') || clean.includes('call_recordings') || clean.includes('hipaa-recordings')) return 'audio';
    if (clean.endsWith('.pdf') || clean.includes('/audits/')) return 'pdf';
    if (clean.endsWith('.csv') || clean.includes('/exports/') || raw.startsWith('data:text/csv')) return 'csv';
    return null;
  };

  // Check markdown image or link: ![label](url) or [label](url)
  const mdMatch = line.match(/!?\[([^\]]+)\]\((https?:\/\/[^\)]+|\/[^\)]+|data:[^\)]+)\)/);
  if (mdMatch) {
    const label = mdMatch[1];
    const url = mdMatch[2];
    const type = line.includes('![') ? 'image' : classifyUrl(url);
    if (type) return { type, label, url };
  }

  // Check bare URL
  const rawMatch = line.match(/(https?:\/\/[^\s\)\]>]+)/);
  if (rawMatch) {
    const url = rawMatch[1].replace(/[.,;:>]+$/, '');
    const type = classifyUrl(url);
    if (type === 'image') return { type: 'image', label: 'Dashboard UI Reference', url };
    if (type === 'audio') return { type: 'audio', label: 'Call Recording (WAV)', url };
    if (type === 'pdf') return { type: 'pdf', label: 'Daily Call Audit (PDF)', url };
    if (type === 'csv') return { type: 'csv', label: 'Owners Dataset (CSV)', url };
  }
  return null;
}

// Tokenize inline markdown (bold, italic, code, links)
function renderInline(text) {
  if (!text) return null;
  const regex = /(\*\*([^*]+)\*\*|\*([^*]+)\*|`([^`]+)`|\[([^\]]+)\]\(([^)]+)\))/g;
  const parts = [];
  let lastIndex = 0;
  let match;
  let idx = 0;

  while ((match = regex.exec(text)) !== null) {
    if (match.index > lastIndex) {
      parts.push(<span key={idx++}>{text.substring(lastIndex, match.index)}</span>);
    }
    if (match[2]) {
      parts.push(<strong key={idx++} className="text-white font-semibold">{match[2]}</strong>);
    } else if (match[3]) {
      parts.push(<em key={idx++} className="italic text-slate-300">{match[3]}</em>);
    } else if (match[4]) {
      parts.push(
        <code key={idx++} className="font-mono text-[12.5px] px-1.5 py-0.5 rounded-md bg-[#25262c] text-slate-100 border border-white/10 select-all">
          {match[4]}
        </code>
      );
    } else if (match[5] && match[6]) {
      const label = match[5];
      const url = match[6];
      const isAudio = url.endsWith('.wav') || url.endsWith('.mp3') || url.includes('call_recordings');
      const isPdf = url.endsWith('.pdf') || url.includes('/audits/');

      if (isAudio) {
        parts.push(
          <a
            key={idx++}
            href={url}
            download="recording.wav"
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-blue-500/15 text-blue-300 hover:bg-blue-600 hover:text-white border border-blue-500/30 text-xs font-medium transition-colors my-0.5"
          >
            <Download className="w-3 h-3" />
            <span>{label}</span>
          </a>
        );
      } else if (isPdf) {
        parts.push(
          <a
            key={idx++}
            href={url}
            download={url.split('/').pop()}
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-rose-500/15 text-rose-300 hover:bg-rose-600 hover:text-white border border-rose-500/30 text-xs font-medium transition-colors my-0.5"
          >
            <Download className="w-3 h-3" />
            <span>{label}</span>
          </a>
        );
      } else if (url.endsWith('.csv') || url.includes('/exports/') || url.startsWith('data:text/csv')) {
        parts.push(
          <a
            key={idx++}
            href={url}
            download={url.split('/').pop() || 'dataset.csv'}
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-300 hover:bg-emerald-600 hover:text-white border border-emerald-500/30 text-xs font-medium transition-colors my-0.5"
          >
            <Download className="w-3 h-3" />
            <span>{label}</span>
          </a>
        );
      } else {
        parts.push(
          <a
            key={idx++}
            href={url}
            target="_blank"
            rel="noopener noreferrer"
            className="text-blue-400 hover:text-blue-300 underline font-medium inline-flex items-center gap-0.5"
          >
            <span>{label}</span>
            <ExternalLink className="w-3 h-3 inline" />
          </a>
        );
      }
    }
    lastIndex = regex.lastIndex;
  }
  if (lastIndex < text.length) {
    parts.push(<span key={idx++}>{text.substring(lastIndex)}</span>);
  }
  return parts;
}

// Block markdown formatter
function FormattedMessage({ content }) {
  if (!content) return null;
  const lines = content.split('\n');
  const elements = [];
  let currentList = null;
  let currentOrderedList = null;
  let currentTable = null;
  let elKey = 0;

  const flushList = () => {
    if (currentList) {
      elements.push(
        <div key={elKey++} className="space-y-2 my-2.5 pl-0.5">
          {currentList.map((item, i) => (
            <div key={i} className="flex items-start gap-2.5 text-[14px] sm:text-[14.5px] text-slate-100 leading-relaxed">
              <span className="w-1.5 h-1.5 rounded-full bg-blue-400 mt-2 shrink-0" />
              <div className="flex-1">{renderInline(item)}</div>
            </div>
          ))}
        </div>
      );
      currentList = null;
    }
  };

  const flushOrderedList = () => {
    if (currentOrderedList) {
      elements.push(
        <div key={elKey++} className="space-y-2.5 my-3 pl-0.5">
          {currentOrderedList.map((item, i) => (
            <div key={i} className="flex items-start gap-2.5 text-[14px] sm:text-[14.5px] text-slate-100 leading-relaxed">
              <span className="font-semibold text-white font-mono shrink-0">{item.num}.</span>
              <div className="flex-1">
                {item.isHeading ? (
                  <strong className="text-white font-semibold">{renderInline(item.text)}</strong>
                ) : (
                  renderInline(item.text)
                )}
              </div>
            </div>
          ))}
        </div>
      );
      currentOrderedList = null;
    }
  };

  const flushTable = () => {
    if (currentTable) {
      const headerRow = currentTable[0];
      const bodyRows = currentTable.slice(1);
      elements.push(
        <div key={elKey++} className="my-3.5 overflow-x-auto rounded-xl border border-white/10 bg-[#16181d] shadow-sm">
          <table className="w-full text-left text-xs border-collapse">
            {headerRow && (
              <thead>
                <tr className="border-b border-white/10 bg-[#202228]">
                  {headerRow.map((cell, cIdx) => (
                    <th key={cIdx} className="px-3.5 py-2.5 font-semibold text-slate-200">
                      {renderInline(cell)}
                    </th>
                  ))}
                </tr>
              </thead>
            )}
            <tbody>
              {bodyRows.map((row, rIdx) => (
                <tr key={rIdx} className="border-b border-white/5 hover:bg-white/[0.02]">
                  {row.map((cell, cIdx) => (
                    <td key={cIdx} className="px-3.5 py-2.5 text-slate-300">
                      {renderInline(cell)}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      );
      currentTable = null;
    }
  };

  for (let i = 0; i < lines.length; i++) {
    const rawLine = lines[i];
    const line = rawLine.trim();

    if (!line) {
      flushList();
      flushOrderedList();
      flushTable();
      continue;
    }

    // Fenced Code Block: ```lang ... ```
    if (line.startsWith('```')) {
      flushList();
      flushOrderedList();
      flushTable();
      const lang = line.slice(3).trim();
      const codeLines = [];
      i++;
      while (i < lines.length && !lines[i].trim().startsWith('```')) {
        codeLines.push(lines[i]);
        i++;
      }
      elements.push(
        <CodeBlock
          key={elKey++}
          code={codeLines.join('\n')}
          language={lang}
        />
      );
      continue;
    }

    // Markdown Table row
    if (line.startsWith('|') && line.endsWith('|')) {
      flushList();
      flushOrderedList();
      if (/^\|[\s\-:|]+\|$/.test(line)) {
        continue;
      }
      const cells = line.slice(1, -1).split('|').map(c => c.trim());
      if (!currentTable) currentTable = [];
      currentTable.push(cells);
      continue;
    } else {
      flushTable();
    }

    // Headings
    if (line.startsWith('### ')) {
      flushList();
      flushOrderedList();
      elements.push(
        <h4 key={elKey++} className="text-[15px] font-bold text-white tracking-wide mt-4 mb-2 pb-1 border-b border-white/10">
          {renderInline(line.replace(/^###\s+/, ''))}
        </h4>
      );
      continue;
    }
    if (line.startsWith('## ')) {
      flushList();
      flushOrderedList();
      elements.push(
        <h3 key={elKey++} className="text-[16px] font-bold text-white tracking-wide mt-4.5 mb-2 pb-1 border-b border-white/10">
          {renderInline(line.replace(/^##\s+/, ''))}
        </h3>
      );
      continue;
    }
    if (line.startsWith('# ')) {
      flushList();
      flushOrderedList();
      elements.push(
        <h2 key={elKey++} className="text-lg font-bold text-white tracking-tight mt-5 mb-2.5">
          {renderInline(line.replace(/^#\s+/, ''))}
        </h2>
      );
      continue;
    }

    // Media Card Detection (Audio Recordings, Daily Audit PDFs & CSV Exports)
    const media = detectMedia(line);
    if (media) {
      flushList();
      flushOrderedList();
      if (media.type === 'image') {
        elements.push(<ImageGuideCard key={elKey++} label={media.label} url={media.url} />);
      } else if (media.type === 'audio') {
        elements.push(<AudioPlayerCard key={elKey++} label={media.label} url={media.url} />);
      } else if (media.type === 'pdf') {
        elements.push(<PdfAuditCard key={elKey++} label={media.label} url={media.url} />);
      } else if (media.type === 'csv') {
        elements.push(<CsvExportCard key={elKey++} label={media.label} url={media.url} />);
      }
      continue;
    }

    // Numbered Item (e.g. 1. Heading or 1. Item)
    const numMatch = line.match(/^(\d+)\.\s+(.+)$/);
    if (numMatch) {
      flushList();
      const num = numMatch[1];
      const text = numMatch[2];
      const isHeading = text.length > 0 && !text.endsWith('.') && text.length < 120;
      if (!currentOrderedList) currentOrderedList = [];
      currentOrderedList.push({ num, text, isHeading });
      continue;
    } else {
      flushOrderedList();
    }

    // Bullet List Item (*, -, •)
    const bulletMatch = line.match(/^(\*|-|•)\s+(.+)$/);
    if (bulletMatch) {
      if (!currentList) currentList = [];
      currentList.push(bulletMatch[2]);
      continue;
    } else {
      flushList();
    }

    // Regular paragraph
    elements.push(
      <p key={elKey++} className="text-[14px] sm:text-[14.5px] leading-relaxed text-slate-100 my-2.5">
        {renderInline(line)}
      </p>
    );
  }

  flushList();
  flushOrderedList();
  flushTable();

  return <div className="space-y-1">{elements}</div>;
}

const SESSIONS_STORAGE_KEY = 'maya_ai_chat_sessions_v1';
const LEGACY_PROMPTS_STORAGE_KEY = 'maya_ai_saved_prompts';
const isValidUuid = (val) => typeof val === 'string' && /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(val.trim());
const getUserIdentityKey = (user) => (user?.id || user?.email || 'anon').toString().toLowerCase().trim();
const getUserSessionsCacheKey = (user) => `maya_ai_chat_sessions_v2_${getUserIdentityKey(user)}`;
const getUserMigrationFlagKey = (user) => `maya_ai_v1_migrated_${getUserIdentityKey(user)}`;
const getUserPromptsCacheKey = (user) => `maya_ai_saved_prompts_v2_${getUserIdentityKey(user)}`;
const getUserPromptsMigrationFlagKey = (user) => `maya_ai_prompts_v1_migrated_${getUserIdentityKey(user)}`;
const isUserAdminRole = (user) => (user?.role || '').toString().toLowerCase().replace(/[\s_-]+/g, '').includes('admin');

export default function AIAgent({ currentUser, setActiveTab, onRefresh, isRefreshing = false }) {
  const activeUser = currentUser || authService.getCurrentUser();
  const activeUserKey = (activeUser?.id || activeUser?.email || '').toString().toLowerCase().trim();
  const userCacheKey = getUserSessionsCacheKey(activeUser);
  const userPromptsCacheKey = getUserPromptsCacheKey(activeUser);
  const isAdmin = isUserAdminRole(activeUser);
  const rawName = activeUser?.name || 'Melanie';
  const firstName = rawName.trim().split(' ')[0] || 'Melanie';
  const displayName = firstName.charAt(0).toUpperCase() + firstName.slice(1);

  const [sessions, setSessions] = useState(() => {
    try {
      const raw = localStorage.getItem(userCacheKey);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed)) return parsed;
      }
    } catch {}
    return [];
  });
  const [archivedSessions, setArchivedSessions] = useState([]);
  const [sidebarTab, setSidebarTab] = useState('recent'); // 'recent' | 'archived'
  const [loadingArchived, setLoadingArchived] = useState(false);
  const [activeSessionId, setActiveSessionId] = useState(null);
  const [sidebarOpen, setSidebarOpen] = useState(true);
  const [sessionSearch, setSessionSearch] = useState('');
  const [isFullscreen, setIsFullscreen] = useState(false);
  const [historyLoading, setHistoryLoading] = useState(false);
  const [loadingConversation, setLoadingConversation] = useState(false);
  const activeSessionRef = useRef(null);
  const prevUserKeyRef = useRef(activeUserKey);

  const toggleFullscreen = () => {
    setIsFullscreen((prev) => !prev);
  };

  useEffect(() => {
    activeSessionRef.current = activeSessionId;
  }, [activeSessionId]);

  useEffect(() => {
    const handleKeyDown = (e) => {
      if (e.key === 'Escape' && isFullscreen) {
        setIsFullscreen(false);
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [isFullscreen]);

  const [messages, setMessages] = useState([]);
  const [input, setInput] = useState('');
  const [loading, setLoading] = useState(false);
  const [savedPromptsOpen, setSavedPromptsOpen] = useState(false);
  const [savedPrompts, setSavedPrompts] = useState(() => {
    try {
      const raw = localStorage.getItem(userPromptsCacheKey);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed) && parsed.length > 0) return parsed;
      }
    } catch {}
    return DEFAULT_SAVED_PROMPTS;
  });
  const [showAddPromptForm, setShowAddPromptForm] = useState(false);
  const [newPromptTitle, setNewPromptTitle] = useState('');
  const [newPromptText, setNewPromptText] = useState('');
  const [newPromptIsShared, setNewPromptIsShared] = useState(false);
  const [editingPromptId, setEditingPromptId] = useState(null);
  const [editPromptTitle, setEditPromptTitle] = useState('');
  const [editPromptText, setEditPromptText] = useState('');
  const [editPromptIsShared, setEditPromptIsShared] = useState(false);

  const messagesEndRef = useRef(null);
  const inputRef = useRef(null);
  const savedPromptsRef = useRef(null);

  useEffect(() => {
    if (prevUserKeyRef.current !== activeUserKey) return;
    try {
      localStorage.setItem(userPromptsCacheKey, JSON.stringify(savedPrompts));
    } catch {}
  }, [savedPrompts, userPromptsCacheKey, activeUserKey]);

  // Write user-scoped local cache on session updates
  useEffect(() => {
    if (prevUserKeyRef.current !== activeUserKey) return;
    try {
      localStorage.setItem(userCacheKey, JSON.stringify(sessions));
    } catch {}
  }, [sessions, userCacheKey, activeUserKey]);

  // Load conversations & saved prompts from Postgres backend + one-time legacy localStorage migration
  useEffect(() => {
    if (prevUserKeyRef.current !== activeUserKey) {
      prevUserKeyRef.current = activeUserKey;
      activeSessionRef.current = null;
      setActiveSessionId(null);
      setMessages([]);
      try {
        const raw = localStorage.getItem(userCacheKey);
        setSessions(raw ? (JSON.parse(raw) || []) : []);
      } catch {
        setSessions([]);
      }
      try {
        const rawPrompts = localStorage.getItem(userPromptsCacheKey);
        const parsedPrompts = rawPrompts ? JSON.parse(rawPrompts) : [];
        setSavedPrompts(Array.isArray(parsedPrompts) && parsedPrompts.length > 0 ? parsedPrompts : DEFAULT_SAVED_PROMPTS);
      } catch {
        setSavedPrompts(DEFAULT_SAVED_PROMPTS);
      }
    }

    if (!activeUser?.id && !activeUser?.email) return;

    let cancelled = false;
    const syncAndLoad = async () => {
      setHistoryLoading(true);
      try {
        const migrationKey = getUserMigrationFlagKey(activeUser);
        const alreadyMigrated = localStorage.getItem(migrationKey) === '1';

        if (!alreadyMigrated) {
          try {
            const legacyRaw = localStorage.getItem(SESSIONS_STORAGE_KEY);
            const legacyParsed = legacyRaw ? JSON.parse(legacyRaw) : [];
            const unsynced = Array.isArray(legacyParsed)
              ? legacyParsed.filter((s) => s && !isValidUuid(s.id) && Array.isArray(s.messages) && s.messages.length > 0)
              : [];
            if (unsynced.length > 0) {
              await aiChatStorageService.syncLegacySessions(activeUser, unsynced);
            }
            localStorage.setItem(migrationKey, '1');
          } catch (migErr) {
            console.warn('Legacy AI chat migration deferred:', migErr);
          }
        }

        const promptsMigrationKey = getUserPromptsMigrationFlagKey(activeUser);
        const promptsMigrated = localStorage.getItem(promptsMigrationKey) === '1';
        if (!promptsMigrated) {
          try {
            const legacyPromptsRaw = localStorage.getItem(LEGACY_PROMPTS_STORAGE_KEY);
            const legacyPrompts = legacyPromptsRaw ? JSON.parse(legacyPromptsRaw) : [];
            const customLegacyPrompts = Array.isArray(legacyPrompts)
              ? legacyPrompts.filter((p) => p && !['sp-1', 'sp-2', 'sp-3', 'sp-4'].includes(p.id) && !isValidUuid(p.id))
              : [];
            if (customLegacyPrompts.length > 0) {
              await aiChatStorageService.syncLegacySavedPrompts(activeUser, customLegacyPrompts);
            }
            localStorage.setItem(promptsMigrationKey, '1');
          } catch (pmErr) {
            console.warn('Legacy saved prompts migration deferred:', pmErr);
          }
        }

        const [remoteConvs, remoteArchived, remotePrompts] = await Promise.all([
          aiChatStorageService.listConversations(activeUser, { limit: 60 }),
          aiChatStorageService.listConversations(activeUser, { archivedOnly: true, limit: 60 }),
          aiChatStorageService.listSavedPrompts(activeUser)
        ]);
        if (cancelled) return;

        if (Array.isArray(remoteArchived)) {
          setArchivedSessions(remoteArchived);
        }

        setSessions((prev) => {
          const prevMap = new Map(prev.map((s) => [s.id, s]));
          const remoteIds = new Set(remoteConvs.map((c) => c.id));
          const merged = remoteConvs.map((rc) => {
            const existing = prevMap.get(rc.id);
            return existing?.messages
              ? { ...rc, messages: existing.messages }
              : rc;
          });
          // Retain any unsynced local-only sessions created offline
          for (const localSess of prev) {
            if (!remoteIds.has(localSess.id) && !isValidUuid(localSess.id)) {
              merged.push(localSess);
            }
          }
          return merged;
        });

        if (Array.isArray(remotePrompts) && remotePrompts.length > 0) {
          setSavedPrompts(remotePrompts);
        }
      } catch (err) {
        console.warn('Failed to fetch AI chat/prompts from backend (using local cache):', err);
      } finally {
        if (!cancelled) {
          setHistoryLoading(false);
        }
      }
    };

    syncAndLoad();
    return () => {
      cancelled = true;
    };
  }, [activeUserKey]);

  useEffect(() => {
    const handleClickOutside = (e) => {
      if (savedPromptsRef.current && !savedPromptsRef.current.contains(e.target)) {
        setSavedPromptsOpen(false);
      }
    };
    if (savedPromptsOpen) {
      document.addEventListener('mousedown', handleClickOutside);
    }
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, [savedPromptsOpen]);

  const handleSavePrompt = async (e) => {
    e.preventDefault();
    const title = newPromptTitle.trim() || newPromptText.trim().slice(0, 28);
    const text = newPromptText.trim();
    if (!text) return;

    const shareFlag = isAdmin && newPromptIsShared;
    const tempId = 'sp-' + Date.now();
    const optimisticPrompt = {
      id: tempId,
      title,
      text,
      isShared: shareFlag,
      userId: activeUser?.id || null
    };

    setSavedPrompts((prev) => [optimisticPrompt, ...prev]);
    setNewPromptTitle('');
    setNewPromptText('');
    setNewPromptIsShared(false);
    setShowAddPromptForm(false);

    if (activeUser?.id || activeUser?.email) {
      try {
        const saved = await aiChatStorageService.createSavedPrompt(activeUser, {
          title,
          text,
          isShared: shareFlag,
          clientPromptId: tempId
        });
        if (saved) {
          setSavedPrompts((prev) => prev.map((p) => (p.id === tempId ? saved : p)));
        }
      } catch (err) {
        console.warn('Failed to save prompt to backend:', err);
      }
    }
  };

  const handleStartEditPrompt = (prompt, e) => {
    e.stopPropagation();
    setEditingPromptId(prompt.id);
    setEditPromptTitle(prompt.title || '');
    setEditPromptText(prompt.text || '');
    setEditPromptIsShared(Boolean(prompt.isShared));
    setShowAddPromptForm(false);
  };

  const handleCancelEditPrompt = (e) => {
    if (e) e.stopPropagation();
    setEditingPromptId(null);
    setEditPromptTitle('');
    setEditPromptText('');
    setEditPromptIsShared(false);
  };

  const handleUpdatePrompt = async (e) => {
    e.preventDefault();
    if (!editingPromptId) return;

    const title = editPromptTitle.trim() || editPromptText.trim().slice(0, 28);
    const text = editPromptText.trim();
    if (!text) return;

    const shareFlag = isAdmin ? editPromptIsShared : false;
    const targetId = editingPromptId;

    // Optimistically update prompt in local state
    setSavedPrompts((prev) =>
      prev.map((p) =>
        p.id === targetId
          ? { ...p, title, text, isShared: shareFlag }
          : p
      )
    );

    setEditingPromptId(null);
    setEditPromptTitle('');
    setEditPromptText('');
    setEditPromptIsShared(false);

    if (isValidUuid(targetId) && (activeUser?.id || activeUser?.email)) {
      try {
        const updated = await aiChatStorageService.updateSavedPrompt(activeUser, targetId, {
          title,
          text,
          isShared: shareFlag
        });
        if (updated) {
          setSavedPrompts((prev) =>
            prev.map((p) => (p.id === targetId ? updated : p))
          );
        }
      } catch (err) {
        console.warn('Failed to update saved prompt on backend:', err);
      }
    }
  };

  const handleDeletePrompt = async (id, e) => {
    e.stopPropagation();
    if (editingPromptId === id) {
      setEditingPromptId(null);
    }
    setSavedPrompts((prev) => prev.filter((p) => p.id !== id));
    if (isValidUuid(id) && (activeUser?.id || activeUser?.email)) {
      try {
        await aiChatStorageService.deleteSavedPrompt(activeUser, id);
      } catch (err) {
        console.warn('Failed to delete saved prompt on backend:', err);
      }
    }
  };

  const scrollToBottom = () => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  };

  useEffect(() => {
    scrollToBottom();
  }, [messages, loading]);

  const handleNewChat = () => {
    activeSessionRef.current = null;
    setActiveSessionId(null);
    setLoadingConversation(false);
    setMessages([]);
    setInput('');
    setTimeout(() => inputRef.current?.focus(), 50);
  };

  const handleSelectSession = async (sessionId) => {
    const sess = sessions.find((s) => s.id === sessionId) || archivedSessions.find((s) => s.id === sessionId);
    if (!sess) return;

    activeSessionRef.current = sessionId;
    setActiveSessionId(sessionId);
    const cachedMsgs = Array.isArray(sess.messages) ? sess.messages : [];
    setMessages(cachedMsgs);
    setInput('');

    if (isValidUuid(sessionId) && (activeUser?.id || activeUser?.email)) {
      if (cachedMsgs.length === 0) {
        setLoadingConversation(true);
      }
      try {
        const fullConv = await aiChatStorageService.getConversation(activeUser, sessionId);
        if (fullConv && activeSessionRef.current === sessionId) {
          const loadedMsgs = fullConv.messages || [];
          setMessages(loadedMsgs);
          if (archivedSessions.some((s) => s.id === sessionId)) {
            setArchivedSessions((prev) =>
              prev.map((s) => (s.id === sessionId ? { ...s, ...fullConv, messages: loadedMsgs } : s))
            );
          } else {
            setSessions((prev) =>
              prev.map((s) => (s.id === sessionId ? { ...s, ...fullConv, messages: loadedMsgs } : s))
            );
          }
        }
      } catch (err) {
        console.warn('Could not load conversation messages from backend:', err);
      } finally {
        if (activeSessionRef.current === sessionId) {
          setLoadingConversation(false);
        }
      }
    }

    setTimeout(() => inputRef.current?.focus(), 50);
  };

  const handleArchiveSession = async (sessionId, e) => {
    e.stopPropagation();
    const target = sessions.find((s) => s.id === sessionId);
    setSessions((prev) => prev.filter((s) => s.id !== sessionId));
    if (target) {
      setArchivedSessions((prev) => [{ ...target, isArchived: true }, ...prev.filter((s) => s.id !== sessionId)]);
    }
    if (isValidUuid(sessionId) && (activeUser?.id || activeUser?.email)) {
      try {
        await aiChatStorageService.archiveConversation(activeUser, sessionId, true);
      } catch (err) {
        console.warn('Backend archive conversation failed:', err);
      }
    }
  };

  const handleUnarchiveSession = async (sessionId, e) => {
    e.stopPropagation();
    const target = archivedSessions.find((s) => s.id === sessionId);
    setArchivedSessions((prev) => prev.filter((s) => s.id !== sessionId));
    if (target) {
      setSessions((prev) => [{ ...target, isArchived: false }, ...prev.filter((s) => s.id !== sessionId)]);
    }
    if (isValidUuid(sessionId) && (activeUser?.id || activeUser?.email)) {
      try {
        await aiChatStorageService.unarchiveConversation(activeUser, sessionId);
      } catch (err) {
        console.warn('Backend unarchive conversation failed:', err);
      }
    }
  };

  const handleDeleteSession = async (sessionId, e) => {
    e.stopPropagation();
    setSessions((prev) => prev.filter((s) => s.id !== sessionId));
    if (activeSessionRef.current === sessionId || activeSessionId === sessionId) {
      activeSessionRef.current = null;
      setActiveSessionId(null);
      setMessages([]);
      setLoadingConversation(false);
    }
    if (isValidUuid(sessionId) && (activeUser?.id || activeUser?.email)) {
      try {
        await aiChatStorageService.deleteConversation(activeUser, sessionId);
      } catch (err) {
        console.warn('Backend delete conversation failed:', err);
      }
    }
  };

  const handleDeleteArchivedSession = async (sessionId, e) => {
    e.stopPropagation();
    if (!window.confirm('Permanently delete this archived conversation and all its messages from the database? This cannot be undone.')) {
      return;
    }
    setArchivedSessions((prev) => prev.filter((s) => s.id !== sessionId));
    if (activeSessionRef.current === sessionId || activeSessionId === sessionId) {
      activeSessionRef.current = null;
      setActiveSessionId(null);
      setMessages([]);
      setLoadingConversation(false);
    }
    if (isValidUuid(sessionId) && (activeUser?.id || activeUser?.email)) {
      try {
        await aiChatStorageService.deleteConversation(activeUser, sessionId);
      } catch (err) {
        console.warn('Backend delete archived conversation failed:', err);
      }
    }
  };

  const handleClearAllArchivedSessions = async () => {
    if (!window.confirm('Permanently delete ALL archived conversations and their messages from the database? This cannot be undone.')) {
      return;
    }
    const toDelete = [...archivedSessions];
    setArchivedSessions([]);
    if (toDelete.some((s) => s.id === activeSessionId)) {
      activeSessionRef.current = null;
      setActiveSessionId(null);
      setMessages([]);
      setLoadingConversation(false);
    }
    if (activeUser?.id || activeUser?.email) {
      for (const s of toDelete) {
        if (isValidUuid(s.id)) {
          try {
            await aiChatStorageService.deleteConversation(activeUser, s.id);
          } catch (err) {
            console.warn('Failed deleting archived conversation:', err);
          }
        }
      }
    }
  };

  const handleSend = async (textToSend) => {
    const query = (textToSend || input).trim();
    if (!query || loading) return;

    const nowDisplay = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const userClientMessageId = createClientUuid();
    const assistantClientMessageId = createClientUuid();
    const historyForRequest = [...messages];

    const userMsg = {
      clientMessageId: userClientMessageId,
      role: 'user',
      content: query,
      timestamp: nowDisplay
    };

    const originSessionId = activeSessionId;
    const isExistingBackendConv = isValidUuid(originSessionId);
    const clientSessionId = isExistingBackendConv ? null : (originSessionId || createClientUuid());
    const tempSessionId = originSessionId || clientSessionId;
    const derivedTitle = query.length > 56 ? query.slice(0, 56).trim() + '...' : query;

    if (!originSessionId) {
      const newSession = {
        id: tempSessionId,
        clientSessionId,
        title: derivedTitle,
        createdAt: new Date().toISOString(),
        updatedAt: new Date().toISOString(),
        lastMessageAt: new Date().toISOString(),
        messages: [userMsg]
      };
      activeSessionRef.current = tempSessionId;
      setActiveSessionId(tempSessionId);
      setSessions((prev) => [newSession, ...prev]);
    } else {
      setSessions((prev) =>
        prev.map((s) =>
          s.id === originSessionId
            ? {
                ...s,
                updatedAt: new Date().toISOString(),
                lastMessageAt: new Date().toISOString(),
                messages: [...(s.messages || historyForRequest), userMsg]
              }
            : s
        )
      );
    }

    setMessages((prev) => [...prev, userMsg]);
    setInput('');
    setLoading(true);

    const finalizeTurnInState = (replyMsg, persistedConv = null, persistedMsgs = []) => {
      const targetId = persistedConv?.id || tempSessionId;
      const normalizedSaved = (persistedMsgs || []).map(normalizeDbMessage).filter(Boolean);
      const nextUserMsg = normalizedSaved.find((m) => m.clientMessageId === userClientMessageId) || userMsg;
      const nextAssistantMsg = normalizedSaved.find((m) => m.clientMessageId === assistantClientMessageId) || replyMsg;

      setSessions((prev) => {
        let found = false;
        const updatedList = prev.map((s) => {
          if (s.id === tempSessionId || s.id === targetId) {
            found = true;
            const baseMsgs = (s.messages || []).filter(
              (m) => m.clientMessageId !== userClientMessageId && m.clientMessageId !== assistantClientMessageId
            );
            return {
              ...s,
              ...(persistedConv || {}),
              id: targetId,
              title: persistedConv?.title || s.title || derivedTitle,
              updatedAt: persistedConv?.updatedAt || new Date().toISOString(),
              lastMessageAt: persistedConv?.lastMessageAt || new Date().toISOString(),
              messages: [...baseMsgs, nextUserMsg, nextAssistantMsg]
            };
          }
          return s;
        });

        if (!found) {
          updatedList.unshift({
            ...(persistedConv || {}),
            id: targetId,
            title: persistedConv?.title || derivedTitle,
            updatedAt: persistedConv?.updatedAt || new Date().toISOString(),
            lastMessageAt: persistedConv?.lastMessageAt || new Date().toISOString(),
            messages: [nextUserMsg, nextAssistantMsg]
          });
        }
        return updatedList;
      });

      if (activeSessionRef.current === tempSessionId || activeSessionRef.current === targetId) {
        activeSessionRef.current = targetId;
        setActiveSessionId(targetId);
        setMessages((prev) => {
          const base = prev.filter((m) => m.clientMessageId !== userClientMessageId && m.clientMessageId !== assistantClientMessageId);
          return [...base, nextUserMsg, nextAssistantMsg];
        });
      }
    };

    try {
      const canPersist = Boolean(activeUser?.id || activeUser?.email);
      const res = await sendAgentMessage(query, historyForRequest, {
        persist: canPersist,
        conversationId: isExistingBackendConv ? originSessionId : null,
        clientSessionId,
        user: activeUser,
        userClientMessageId,
        assistantClientMessageId,
        title: derivedTitle
      });

      const assistantMsg = {
        clientMessageId: assistantClientMessageId,
        role: 'assistant',
        content: res.content,
        executionId: res.executionId || null,
        modelUsed: res.modelUsed || null,
        latencyMs: res.latencyMs ?? null,
        pipelineEvents: res.pipelineEvents || [],
        toolCalls: res.toolCalls || [],
        uiDirectives: res.uiDirectives || [],
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
      };

      let persistedConv = res.conversation ? { ...res.conversation, isSynced: true } : null;
      let persistedMsgs = res.savedMessages || [];

      if (canPersist && !res.persisted) {
        try {
          const saved = await aiChatStorageService.saveTurn(activeUser, {
            conversationId: isExistingBackendConv ? originSessionId : null,
            clientSessionId,
            title: derivedTitle,
            messages: [userMsg, assistantMsg]
          });
          if (saved?.conversation) {
            persistedConv = saved.conversation;
            persistedMsgs = saved.messages || [];
          }
        } catch (saveErr) {
          console.warn('Fallback backend save_turn failed (retained locally):', saveErr);
        }
      }

      finalizeTurnInState(assistantMsg, persistedConv, persistedMsgs);

      // Handle UI directives if instructed by the AI
      if (res.uiDirectives && res.uiDirectives.length > 0) {
        for (const dir of res.uiDirectives) {
          if (dir.action === 'NAVIGATE' && dir.tab && setActiveTab) {
            setTimeout(() => {
              setActiveTab(dir.tab);
            }, 1200);
          }
        }
      }
    } catch (err) {
      const errorMsg = {
        clientMessageId: assistantClientMessageId,
        role: 'assistant',
        content: 'Unable to complete request. Please verify network or database connection.',
        isError: true,
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
      };

      let persistedConv = null;
      let persistedMsgs = [];
      if (activeUser?.id || activeUser?.email) {
        try {
          const saved = await aiChatStorageService.saveTurn(activeUser, {
            conversationId: isExistingBackendConv ? originSessionId : null,
            clientSessionId,
            title: derivedTitle,
            messages: [userMsg, errorMsg]
          });
          if (saved?.conversation) {
            persistedConv = saved.conversation;
            persistedMsgs = saved.messages || [];
          }
        } catch {}
      }

      finalizeTurnInState(errorMsg, persistedConv, persistedMsgs);
    } finally {
      setLoading(false);
      setTimeout(() => inputRef.current?.focus(), 50);
    }
  };

  const handleKeyDown = (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      handleSend();
    }
  };

  const isWelcomeState = messages.length === 0 && !loading && !loadingConversation;

  const filteredSessions = sessions.filter((s) => {
    if (!sessionSearch.trim()) return true;
    return (s.title || '').toLowerCase().includes(sessionSearch.toLowerCase().trim());
  });

  const filteredArchivedSessions = archivedSessions.filter((s) => {
    if (!sessionSearch.trim()) return true;
    return (s.title || '').toLowerCase().includes(sessionSearch.toLowerCase().trim());
  });

  const renderSavedPromptsPopover = () => {
    if (!savedPromptsOpen) return null;
    return (
      <div className="absolute bottom-full left-0 right-0 sm:right-auto sm:w-[440px] mb-2 bg-[#0c1829] border border-[#233549] rounded-2xl shadow-2xl shadow-black/80 overflow-hidden z-40">
        {/* Popover Header */}
        <div className="px-4 py-3 border-b border-[#1b2b3d] bg-[#071322] flex items-center justify-between">
          <div className="flex items-center gap-2">
            <Bookmark className="w-3.5 h-3.5 text-blue-400" />
            <span className="text-xs font-semibold text-white tracking-wide">Saved Prompts</span>
            <span className="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#183153] text-slate-300 border border-[#233549]">
              {savedPrompts.length}
            </span>
          </div>

          <div className="flex items-center gap-1.5">
            {input.trim() && !showAddPromptForm && (
              <button
                type="button"
                onClick={() => {
                  setNewPromptTitle(input.trim().slice(0, 28));
                  setNewPromptText(input.trim());
                  setShowAddPromptForm(true);
                  setEditingPromptId(null);
                }}
                className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-medium bg-[#183153] hover:bg-blue-600 text-blue-200 hover:text-white rounded-lg transition-colors cursor-pointer"
              >
                <Plus className="w-3 h-3" />
                <span>Save input</span>
              </button>
            )}
            <button
              type="button"
              onClick={() => {
                setShowAddPromptForm((v) => !v);
                setEditingPromptId(null);
              }}
              className="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-medium bg-[#0c1829] hover:bg-[#183153] text-slate-300 hover:text-white border border-[#233549] rounded-lg transition-colors cursor-pointer"
            >
              <Plus className="w-3 h-3" />
              <span>New</span>
            </button>
            <button
              type="button"
              onClick={() => {
                setSavedPromptsOpen(false);
                setEditingPromptId(null);
              }}
              className="p-1 text-slate-400 hover:text-white rounded-lg transition-colors cursor-pointer"
              title="Close"
            >
              <X className="w-3.5 h-3.5" />
            </button>
          </div>
        </div>

        {/* Inline Add Prompt Form */}
        {showAddPromptForm && (
          <form
            onSubmit={handleSavePrompt}
            className="p-3 bg-[#06111e] border-b border-[#1b2b3d] space-y-2"
          >
            <input
              type="text"
              value={newPromptTitle}
              onChange={(e) => setNewPromptTitle(e.target.value)}
              placeholder="Prompt title (e.g. Marina High-Net-Worth)"
              className="w-full bg-[#0c1829] border border-[#233549] focus:border-blue-500/60 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-none"
            />
            <textarea
              rows={2}
              value={newPromptText}
              onChange={(e) => setNewPromptText(e.target.value)}
              placeholder="Enter the exact prompt text..."
              required
              className="w-full bg-[#0c1829] border border-[#233549] focus:border-blue-500/60 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-none resize-none"
            />
            <div className="flex items-center justify-between gap-2 pt-0.5">
              {isAdmin ? (
                <label className="inline-flex items-center gap-1.5 text-[11px] text-slate-300 cursor-pointer select-none">
                  <input
                    type="checkbox"
                    checked={newPromptIsShared}
                    onChange={(e) => setNewPromptIsShared(e.target.checked)}
                    className="rounded border-[#233549] bg-[#0c1829] text-blue-500 focus:ring-0"
                  />
                  <span>Share with team</span>
                </label>
              ) : (
                <span />
              )}
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => {
                    setShowAddPromptForm(false);
                    setNewPromptIsShared(false);
                  }}
                  className="px-2.5 py-1 text-[11px] text-slate-400 hover:text-white cursor-pointer"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={!newPromptText.trim()}
                  className="px-3 py-1 text-[11px] font-semibold bg-blue-600 hover:bg-blue-500 text-white rounded-lg transition-colors cursor-pointer disabled:opacity-40"
                >
                  Save Prompt
                </button>
              </div>
            </div>
          </form>
        )}

        {/* Saved Prompts List */}
        <div className="max-h-60 overflow-y-auto custom-scrollbar divide-y divide-[#1b2b3d]/50">
          {savedPrompts.length === 0 ? (
            <div className="p-5 text-center text-xs text-slate-400">
              No saved prompts yet. Click <strong className="text-white">+ New</strong> to save one.
            </div>
          ) : (
            savedPrompts.map((p) => {
              const canEdit = !p.isShared || isAdmin || (p.userId && p.userId === activeUser?.id);
              const canDelete = !p.isShared || isAdmin || (p.userId && p.userId === activeUser?.id);
              const isEditing = editingPromptId === p.id;

              if (isEditing) {
                return (
                  <form
                    key={p.id}
                    onSubmit={handleUpdatePrompt}
                    onClick={(e) => e.stopPropagation()}
                    className="p-3 bg-[#06111e] space-y-2 border-l-2 border-amber-400"
                  >
                    <div className="flex items-center justify-between text-[11px] font-semibold text-slate-300">
                      <span className="flex items-center gap-1.5 text-amber-300">
                        <Pencil className="w-3 h-3" />
                        <span>Edit Saved Prompt</span>
                      </span>
                      <button
                        type="button"
                        onClick={handleCancelEditPrompt}
                        className="p-0.5 text-slate-400 hover:text-white rounded"
                        title="Cancel editing"
                      >
                        <X className="w-3.5 h-3.5" />
                      </button>
                    </div>
                    <input
                      type="text"
                      value={editPromptTitle}
                      onChange={(e) => setEditPromptTitle(e.target.value)}
                      placeholder="Prompt title"
                      className="w-full bg-[#0c1829] border border-[#233549] focus:border-amber-400/60 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-none"
                    />
                    <textarea
                      rows={2}
                      value={editPromptText}
                      onChange={(e) => setEditPromptText(e.target.value)}
                      placeholder="Enter the exact prompt text..."
                      required
                      className="w-full bg-[#0c1829] border border-[#233549] focus:border-amber-400/60 rounded-lg px-2.5 py-1.5 text-xs text-white placeholder-slate-500 focus:outline-none resize-none"
                    />
                    <div className="flex items-center justify-between gap-2 pt-0.5">
                      {isAdmin ? (
                        <label className="inline-flex items-center gap-1.5 text-[11px] text-slate-300 cursor-pointer select-none">
                          <input
                            type="checkbox"
                            checked={editPromptIsShared}
                            onChange={(e) => setEditPromptIsShared(e.target.checked)}
                            className="rounded border-[#233549] bg-[#0c1829] text-amber-500 focus:ring-0"
                          />
                          <span>Share with team</span>
                        </label>
                      ) : (
                        <span />
                      )}
                      <div className="flex items-center gap-2">
                        <button
                          type="button"
                          onClick={handleCancelEditPrompt}
                          className="px-2.5 py-1 text-[11px] text-slate-400 hover:text-white cursor-pointer"
                        >
                          Cancel
                        </button>
                        <button
                          type="submit"
                          disabled={!editPromptText.trim()}
                          className="px-3 py-1 text-[11px] font-semibold bg-amber-600 hover:bg-amber-500 text-white rounded-lg transition-colors cursor-pointer disabled:opacity-40"
                        >
                          Save Changes
                        </button>
                      </div>
                    </div>
                  </form>
                );
              }

              return (
                <div
                  key={p.id}
                  onClick={() => {
                    setInput(p.text);
                    setSavedPromptsOpen(false);
                    setTimeout(() => inputRef.current?.focus(), 30);
                  }}
                  className="px-4 py-2.5 hover:bg-[#071322] transition-colors cursor-pointer flex items-center justify-between gap-3 group"
                >
                  <div className="min-w-0 flex-1">
                    <div className="flex items-center gap-1.5 min-w-0">
                      <span className="text-xs font-medium text-white truncate group-hover:text-blue-300 transition-colors">
                        {p.title}
                      </span>
                      {p.isShared && (
                        <span className="shrink-0 text-[9px] font-mono uppercase px-1.5 py-0.5 rounded bg-blue-500/15 text-blue-300 border border-blue-500/25">
                          Team
                        </span>
                      )}
                    </div>
                    <div className="text-[11px] text-slate-400 truncate">
                      {p.text}
                    </div>
                  </div>

                  <div className="flex items-center gap-1 shrink-0">
                    <button
                      type="button"
                      onClick={(e) => {
                        e.stopPropagation();
                        setSavedPromptsOpen(false);
                        handleSend(p.text);
                      }}
                      className="p-1.5 text-slate-400 hover:text-blue-400 hover:bg-[#183153] rounded-lg transition-colors cursor-pointer"
                      title="Run prompt immediately"
                    >
                      <ArrowUp className="w-3.5 h-3.5" />
                    </button>
                    {canEdit && (
                      <button
                        type="button"
                        onClick={(e) => handleStartEditPrompt(p, e)}
                        className="p-1.5 text-slate-400 hover:text-amber-400 hover:bg-amber-500/10 rounded-lg transition-colors cursor-pointer"
                        title="Edit saved prompt"
                      >
                        <Pencil className="w-3.5 h-3.5" />
                      </button>
                    )}
                    {canDelete && (
                      <button
                        type="button"
                        onClick={(e) => handleDeletePrompt(p.id, e)}
                        className="p-1.5 text-slate-500 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition-colors cursor-pointer"
                        title="Delete saved prompt"
                      >
                        <Trash2 className="w-3.5 h-3.5" />
                      </button>
                    )}
                  </div>
                </div>
              );
            })
          )}
        </div>
      </div>
    );
  };

  const renderInputCard = () => (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        handleSend();
      }}
      className="bg-[#071322] border border-[#233549] focus-within:border-blue-500/60 rounded-2xl px-4 py-3 shadow-xl shadow-black/40 transition-colors w-full"
    >
      <input
        ref={inputRef}
        type="text"
        value={input}
        onChange={(e) => setInput(e.target.value)}
        onKeyDown={handleKeyDown}
        placeholder="Ask Maya AI anything..."
        disabled={loading}
        className="w-full bg-transparent text-sm text-white placeholder-slate-500 focus:outline-none py-1.5 disabled:opacity-50"
      />

      <div className="flex items-center justify-between pt-2.5 mt-2 border-t border-[#1b2b3d]/50">
        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => {
              setSavedPromptsOpen(true);
              setShowAddPromptForm(true);
              if (input.trim()) {
                setNewPromptTitle(input.trim().slice(0, 28));
                setNewPromptText(input.trim());
              }
            }}
            className="p-1.5 text-slate-400 hover:text-white hover:bg-[#0c1829] rounded-lg transition-colors cursor-pointer"
            title="Add new saved prompt"
          >
            <Plus className="w-4 h-4" />
          </button>

          <button
            type="button"
            onClick={() => setSavedPromptsOpen((v) => !v)}
            className={`inline-flex items-center gap-1.5 text-xs transition-colors cursor-pointer px-2.5 py-1 rounded-lg ${
              savedPromptsOpen
                ? 'bg-[#183153] text-white'
                : 'text-slate-300 hover:text-white hover:bg-[#0c1829]'
            }`}
          >
            <Bookmark className="w-3.5 h-3.5 text-blue-400" />
            <span>Saved prompts</span>
          </button>
        </div>

        <button
          type="submit"
          disabled={loading || !input.trim()}
          className="w-8 h-8 rounded-full bg-blue-600 hover:bg-blue-500 text-white flex items-center justify-center transition-colors shrink-0 cursor-pointer disabled:opacity-35 disabled:cursor-not-allowed shadow-md shadow-blue-600/25"
          title="Send message"
        >
          <ArrowRight className="w-4 h-4" />
        </button>
      </div>
    </form>
  );

  const chatContent = (
    <div
      className={`flex text-white font-sans select-text overflow-hidden transition-all ${
        isFullscreen
          ? 'fixed inset-0 z-[999999] w-screen h-screen bg-[#070d18]'
          : 'w-full h-full bg-[#0c1829] border border-[#233549] rounded-2xl shadow-xl shadow-black/40'
      }`}
    >
      {/* ─── Left Sidebar: Full Drawer or Slim Icon Rail (ChatGPT Style) ─── */}
      {sidebarOpen ? (
        <aside className="w-64 sm:w-72 shrink-0 border-r border-[#1b2b3d] bg-[#050e1a]/95 flex flex-col h-full z-20">
          {/* Top Bar: Collapse */}
          <div className="p-3 border-b border-[#1b2b3d] flex items-center justify-between">
            <span className="text-xs font-semibold text-slate-400 uppercase tracking-wider px-1">Chats</span>
            <button
              onClick={() => setSidebarOpen(false)}
              className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-[#10243e] transition-colors cursor-pointer"
              title="Close chat history"
            >
              <PanelLeftClose className="w-4 h-4" />
            </button>
          </div>

          {/* New Chat Pill Button */}
          <div className="p-3 pb-2">
            <button
              onClick={handleNewChat}
              className="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-[#10243e] hover:bg-[#18355a] text-white border border-[#23456e]/60 hover:border-blue-400/60 text-xs font-semibold transition-all shadow-sm group cursor-pointer"
            >
              <Plus className="w-4 h-4 text-blue-400 group-hover:scale-110 transition-transform" />
              <span>New chat</span>
            </button>
          </div>

          {/* Recent vs Archived Tabs */}
          <div className="px-3 pb-2 flex items-center gap-1.5">
            <button
              onClick={() => setSidebarTab('recent')}
              className={`flex-1 flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg text-xs font-medium transition-all cursor-pointer ${
                sidebarTab === 'recent'
                  ? 'bg-blue-600/20 text-blue-400 border border-blue-500/30 shadow-sm'
                  : 'text-slate-400 hover:text-white hover:bg-[#0c1829]'
              }`}
            >
              <MessageSquare className="w-3.5 h-3.5" />
              <span>Recent ({sessions.length})</span>
            </button>
            <button
              onClick={() => {
                setSidebarTab('archived');
                loadArchivedSessions();
              }}
              className={`flex-1 flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg text-xs font-medium transition-all cursor-pointer ${
                sidebarTab === 'archived'
                  ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30 shadow-sm'
                  : 'text-slate-400 hover:text-white hover:bg-[#0c1829]'
              }`}
            >
              <Archive className="w-3.5 h-3.5" />
              <span>Archived ({archivedSessions.length})</span>
            </button>
          </div>

          {/* Search filter if 3+ sessions */}
          {(sidebarTab === 'recent' ? sessions.length >= 3 : archivedSessions.length >= 3) && (
            <div className="px-3 pb-2">
              <div className="relative">
                <Search className="w-3.5 h-3.5 text-slate-500 absolute left-2.5 top-2.5" />
                <input
                  type="text"
                  value={sessionSearch}
                  onChange={(e) => setSessionSearch(e.target.value)}
                  placeholder={`Search ${sidebarTab === 'recent' ? 'recent' : 'archived'} chats...`}
                  className="w-full bg-[#0c1829] text-xs text-white placeholder-slate-500 rounded-lg pl-8 pr-2.5 py-1.5 border border-[#1b2b3d] focus:outline-none focus:border-blue-500/60 transition-colors"
                />
              </div>
            </div>
          )}

          {/* Chat History List */}
          <div className="flex-1 min-h-0 overflow-y-auto px-2 py-1 custom-scrollbar space-y-1">
            <div className="px-2 pt-2 pb-1 text-[11px] font-semibold text-slate-400 uppercase tracking-wider flex items-center justify-between">
              <span>{sidebarTab === 'recent' ? 'Recent Chats' : 'Archived Chats'}</span>
              {(sidebarTab === 'recent' ? historyLoading : loadingArchived) ? (
                <Loader2 className="w-3 h-3 animate-spin text-blue-400" />
              ) : (
                <span className="text-[10px] text-slate-500 font-mono">
                  {sidebarTab === 'recent' ? sessions.length : archivedSessions.length}
                </span>
              )}
            </div>

            {sidebarTab === 'recent' ? (
              filteredSessions.length === 0 ? (
                <div className="px-3 py-6 text-center text-xs text-slate-500">
                  {historyLoading
                    ? 'Loading chat history...'
                    : (sessions.length === 0 ? 'No chat history yet. Start a new conversation!' : 'No chats found.')}
                </div>
              ) : (
                filteredSessions.map((sess) => {
                  const isActive = sess.id === activeSessionId;
                  return (
                    <div
                      key={sess.id}
                      onClick={() => handleSelectSession(sess.id)}
                      className={`group relative flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all cursor-pointer ${
                        isActive
                          ? 'bg-[#183153] text-white font-medium border border-blue-500/40 shadow-sm'
                          : 'text-slate-300 hover:bg-[#0c1a2d] hover:text-white'
                      }`}
                    >
                      <div className="flex items-center gap-2.5 min-w-0 flex-1 pr-1">
                        <MessageSquare className={`w-3.5 h-3.5 shrink-0 ${isActive ? 'text-blue-400' : 'text-slate-500 group-hover:text-slate-300'}`} />
                        <span className="truncate">{sess.title || 'Untitled conversation'}</span>
                      </div>
                      <div className="flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity shrink-0">
                        <button
                          onClick={(e) => handleArchiveSession(sess.id, e)}
                          title="Archive chat"
                          className="p-1 text-slate-400 hover:text-amber-400 hover:bg-amber-500/10 rounded-md transition-all cursor-pointer"
                        >
                          <Archive className="w-3.5 h-3.5" />
                        </button>
                      </div>
                    </div>
                  );
                })
              )
            ) : (
              filteredArchivedSessions.length === 0 ? (
                <div className="px-3 py-6 text-center text-xs text-slate-500">
                  {loadingArchived
                    ? 'Loading archived chats...'
                    : (archivedSessions.length === 0 ? 'No archived chats.' : 'No archived chats match search.')}
                </div>
              ) : (
                filteredArchivedSessions.map((sess) => {
                  const isActive = sess.id === activeSessionId;
                  return (
                    <div
                      key={sess.id}
                      onClick={() => handleSelectSession(sess.id)}
                      className={`group relative flex items-center justify-between px-3 py-2 rounded-xl text-xs transition-all cursor-pointer ${
                        isActive
                          ? 'bg-[#183153] text-amber-200 font-medium border border-amber-500/40 shadow-sm'
                          : 'text-slate-300 hover:bg-[#0c1a2d] hover:text-white'
                      }`}
                    >
                      <div className="flex items-center gap-2.5 min-w-0 flex-1 pr-1">
                        <Archive className={`w-3.5 h-3.5 shrink-0 ${isActive ? 'text-amber-400' : 'text-slate-500 group-hover:text-amber-300'}`} />
                        <span className="truncate">{sess.title || 'Untitled conversation'}</span>
                      </div>
                      <div className="flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity shrink-0">
                        <button
                          onClick={(e) => handleUnarchiveSession(sess.id, e)}
                          title="Restore to Recent"
                          className="p-1 text-slate-400 hover:text-emerald-400 hover:bg-emerald-500/10 rounded-md transition-all cursor-pointer"
                        >
                          <ArchiveRestore className="w-3.5 h-3.5" />
                        </button>
                        <button
                          onClick={(e) => handleDeleteArchivedSession(sess.id, e)}
                          title="Permanently delete"
                          className="p-1 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-md transition-all cursor-pointer"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                        </button>
                      </div>
                    </div>
                  );
                })
              )
            )}
          </div>

          {/* Footer: Permanently delete all archived history */}
          {sidebarTab === 'archived' && archivedSessions.length > 0 && (
            <div className="p-2 border-t border-[#1b2b3d] shrink-0">
              <button
                onClick={handleClearAllArchivedSessions}
                className="w-full flex items-center justify-center gap-1.5 py-1.5 text-[11px] text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition-colors cursor-pointer"
              >
                <Trash2 className="w-3 h-3" />
                <span>Permanently delete all archived</span>
              </button>
            </div>
          )}
        </aside>
      ) : (
        <aside className="w-[52px] shrink-0 border-r border-[#1b2b3d] bg-[#050e1a]/95 flex flex-col items-center py-3.5 justify-between h-full z-20">
          <div className="flex flex-col items-center gap-3">
            <button
              onClick={() => setSidebarOpen(true)}
              className="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-white hover:bg-[#10243e] transition-colors cursor-pointer"
              title="Open chat history"
            >
              <PanelLeftOpen className="w-5 h-5" />
            </button>

            <button
              onClick={handleNewChat}
              className="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-white hover:bg-[#10243e] transition-colors cursor-pointer"
              title="New chat"
            >
              <Plus className="w-5 h-5 text-blue-400" />
            </button>

            <button
              onClick={() => setSidebarOpen(true)}
              className="w-9 h-9 rounded-xl flex items-center justify-center text-slate-400 hover:text-white hover:bg-[#10243e] transition-colors cursor-pointer"
              title="Recent chats"
            >
              <MessageSquare className="w-4 h-4" />
            </button>
          </div>

          {/* Bottom Avatar Monogram */}
          <div
            className="w-8 h-8 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-500 text-white text-xs font-semibold flex items-center justify-center shadow-md shadow-blue-500/20"
            title={displayName}
          >
            {displayName.charAt(0)}
          </div>
        </aside>
      )}

      {/* ─── Right Area: Main Viewport (Header, Centered Hero or Stream/Bottom Dock) ─── */}
      <div className="flex-1 flex flex-col min-w-0 h-full relative">
        {/* Top Header */}
        <div className="shrink-0 px-4 sm:px-5 py-3 border-b border-[#1b2b3d] bg-[#071322]/80 flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            {!sidebarOpen && (
              <button
                onClick={() => setSidebarOpen(true)}
                title="Open chat history"
                className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-[#183153] border border-[#233549] transition-colors cursor-pointer"
              >
                <PanelLeftOpen className="w-4 h-4" />
              </button>
            )}
            <span className="text-sm font-semibold text-white tracking-tight">Maya AI</span>
          </div>

          <div className="flex items-center gap-2">
            {onRefresh && (
              <button
                type="button"
                onClick={onRefresh}
                disabled={isRefreshing}
                className="ds-btn-secondary"
              >
                <RefreshCw className={`w-3.5 h-3.5 text-[#b7a990] ${isRefreshing ? 'animate-spin' : ''}`} />
                <span>{isRefreshing ? 'Syncing...' : 'Refresh'}</span>
              </button>
            )}
            <button
              type="button"
              onClick={toggleFullscreen}
              className="flex items-center gap-1.5 px-3 py-1.5 text-xs text-slate-300 hover:text-white bg-[#0c1829] hover:bg-[#183153] border border-[#233549] hover:border-blue-500/40 rounded-xl transition-colors cursor-pointer shadow-sm"
              title={isFullscreen ? 'Exit full screen (Esc)' : 'Enter full screen'}
            >
              {isFullscreen ? (
                <>
                  <Minimize2 className="w-3.5 h-3.5 text-blue-400" />
                  <span>Exit full screen</span>
                  <span className="text-[10px] text-slate-500 font-mono ml-0.5">Esc</span>
                </>
              ) : (
                <>
                  <Maximize2 className="w-3.5 h-3.5 text-blue-400" />
                  <span>Enter full screen</span>
                </>
              )}
            </button>
          </div>
        </div>

        {/* ─── Archived Conversation Notice Banner ─── */}
        {archivedSessions.some((s) => s.id === activeSessionId) && (
          <div className="shrink-0 px-4 py-2 bg-amber-500/10 border-b border-amber-500/20 flex items-center justify-between text-xs text-amber-300">
            <div className="flex items-center gap-2">
              <Archive className="w-3.5 h-3.5 shrink-0" />
              <span>You are viewing an <strong>archived conversation</strong>.</span>
            </div>
            <button
              onClick={(e) => handleUnarchiveSession(activeSessionId, e)}
              className="px-2.5 py-1 bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 border border-amber-500/30 rounded-lg text-xs font-medium transition-colors cursor-pointer flex items-center gap-1.5"
            >
              <ArchiveRestore className="w-3.5 h-3.5" />
              <span>Restore to Recent</span>
            </button>
          </div>
        )}

        {/* ─── Main Viewport Body ─── */}
        {isWelcomeState ? (
          /* Centered ChatGPT-style layout */
          <div className="flex-1 flex flex-col items-center justify-center px-4 sm:px-6 w-full max-w-3xl mx-auto -mt-10">
            <h1 className="text-3xl sm:text-4xl font-semibold text-white tracking-tight text-center mb-6">
              Hi {displayName}, welcome back
            </h1>

            {/* Centered Input Card */}
            <div className="w-full relative" ref={savedPromptsRef}>
              {renderSavedPromptsPopover()}
              {renderInputCard()}

              {/* Suggested prompt pills directly under input box */}
              <div className="mt-4 flex flex-wrap items-center justify-center gap-2">
                {SUGGESTED_PROMPTS.map((promptText, pIdx) => (
                  <button
                    key={pIdx}
                    type="button"
                    onClick={() => handleSend(promptText)}
                    disabled={loading}
                    className="px-3.5 py-1.5 text-xs bg-[#071322] hover:bg-[#183153] border border-[#233549] hover:border-blue-500/40 text-slate-300 hover:text-white rounded-full transition-colors cursor-pointer disabled:opacity-40"
                  >
                    {promptText}
                  </button>
                ))}
              </div>
            </div>
          </div>
        ) : (
          /* Active Chat Stream + Anchored Bottom Dock */
          <>
            <div className="flex-1 min-h-0 overflow-y-auto px-4 sm:px-6 py-5 custom-scrollbar">
              <div className="max-w-3xl mx-auto space-y-4">
                {loadingConversation && messages.length === 0 && (
                  <div className="flex items-center justify-center py-12 text-xs text-slate-400 gap-2">
                    <Loader2 className="w-4 h-4 text-blue-400 animate-spin" />
                    <span className="font-mono">Loading conversation...</span>
                  </div>
                )}

                {messages.map((msg, idx) => {
                  const isUser = msg.role === 'user';
                  return (
                    <div
                      key={idx}
                      className={`flex flex-col ${isUser ? 'items-end my-1.5' : 'items-start w-full my-2'} max-w-full`}
                    >
                      {/* Message Header: Role label + timestamp */}
                      <div className="flex items-center gap-2 mb-1 px-1 text-[11px] font-mono text-slate-400">
                        <span className="font-semibold text-slate-300">
                          {isUser ? 'You' : 'Maya AI'}
                        </span>
                        <span>·</span>
                        <span>{msg.timestamp}</span>
                      </div>

                      {/* Message Content: User bubble preserved; Maya AI output unboxed ChatGPT/Claude style */}
                      {isUser ? (
                        <div className="rounded-2xl p-4 text-[13.5px] leading-relaxed max-w-[92%] sm:max-w-[85%] shadow-sm bg-[#183153] text-white border border-white/10 rounded-tr-sm">
                          <div className="select-text font-normal whitespace-pre-wrap">{msg.content}</div>
                        </div>
                      ) : (
                        <div className="w-full text-[14px] sm:text-[14.5px] leading-relaxed text-slate-100 select-text font-normal pt-0.5 pb-2">
                          <FormattedMessage content={msg.content} />
                        </div>
                      )}
                    </div>
                  );
                })}

                {/* Loading indicator */}
                {loading && (
                  <div className="flex flex-col items-start w-full my-2">
                    <div className="flex items-center gap-2 mb-1 px-1 text-[11px] font-mono text-slate-400">
                      <span className="font-semibold text-slate-300">Maya AI</span>
                    </div>
                    <div className="flex items-center gap-2.5 text-xs text-slate-400 font-mono py-1">
                      <RefreshCw className="w-3.5 h-3.5 text-blue-400 animate-spin" />
                      <span>Maya AI is thinking...</span>
                    </div>
                  </div>
                )}

                <div ref={messagesEndRef} />
              </div>
            </div>

            {/* Bottom Dock: Unified Input Box (Pills removed once conversation starts) */}
            <div className="shrink-0 w-full max-w-3xl mx-auto px-4 sm:px-6 pb-5 pt-2 relative" ref={savedPromptsRef}>
              {renderSavedPromptsPopover()}
              {renderInputCard()}
            </div>
          </>
        )}

      </div>
    </div>
  );

  if (isFullscreen) {
    return createPortal(chatContent, document.body);
  }

  return chatContent;
}
