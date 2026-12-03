import { useState, useEffect } from 'react';
import { useAuth } from '../../context/AuthContext';
import { Link } from 'react-router-dom';
import {
  ExternalLink,
  ArrowLeft,
  RefreshCw,
  ShieldCheck,
  AlertCircle
} from 'lucide-react';

const BACKEND_URL = 'https://saibara.tail8d9ed.ts.net/fithome/';
const ADMIN_URL = `${BACKEND_URL}/admin/index.php`;
const HEALTH_URL = `${BACKEND_URL}/api/stats.php`;

export default function PhpAdminFrame() {
  const { user } = useAuth();
  const [iframeKey, setIframeKey] = useState(0);
  const [isBackendUp, setIsBackendUp] = useState(true);

  const adminEmail = user?.email || '';

  useEffect(() => {
    let active = true;
    fetch(HEALTH_URL, { method: 'GET', mode: 'cors', credentials: 'include' })
      .then((res) => {
        if (active) setIsBackendUp(res.ok);
      })
      .catch(() => {
        if (active) setIsBackendUp(false);
      });
    return () => { active = false; };
  }, [iframeKey]);

  return (
    <div className="flex flex-col h-screen w-full bg-[#0a0f1d] text-white overflow-hidden">
      <header className="h-14 bg-dark-900 border-b border-slate-800 px-4 md:px-6 flex items-center justify-between shrink-0 z-20">
        <div className="flex items-center gap-3 min-w-0">
          <Link
            to="/"
            className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold transition shrink-0"
          >
            <ArrowLeft size={14} />
            Kembali ke Web
          </Link>
          <div className="h-4 w-px bg-slate-700 hidden sm:block" />
          <div className="flex items-center gap-2 min-w-0">
            <span className="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-xs font-bold whitespace-nowrap">
              <ShieldCheck size={13} />
              Panel Admin FitHome (PHP)
            </span>
            {adminEmail && (
              <span className="text-xs text-slate-400 hidden md:inline truncate">
                Login sebagai: <strong className="text-white">{adminEmail}</strong>
              </span>
            )}
          </div>
        </div>

        <div className="flex items-center gap-2 shrink-0">
          <button
            onClick={() => setIframeKey((k) => k + 1)}
            title="Muat ulang panel"
            className="p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs transition"
          >
            <RefreshCw size={14} />
          </button>
          <a
            href={ADMIN_URL}
            target="_blank"
            rel="noopener noreferrer"
            className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-black text-xs font-bold transition shadow-sm"
          >
            <ExternalLink size={13} />
            Buka Tab Baru
          </a>
        </div>
      </header>

      {!isBackendUp && (
        <div className="bg-amber-500/10 border-b border-amber-500/20 px-6 py-2.5 flex items-center justify-between text-xs text-amber-300 shrink-0">
          <div className="flex items-center gap-2">
            <AlertCircle size={15} className="shrink-0 text-amber-400" />
            <span>Server backend belum dapat dijangkau di <code>{BACKEND_URL}</code>.</span>
          </div>
          <button
            onClick={() => setIframeKey((k) => k + 1)}
            className="underline font-bold hover:text-white"
          >
            Coba Lagi
          </button>
        </div>
      )}

      <div className="flex-1 w-full relative bg-[#020617]">
        <iframe
          key={iframeKey}
          src={ADMIN_URL}
          title="FitHome PHP Admin Panel"
          className="w-full h-full border-0 absolute inset-0"
          allow="fullscreen"
        />
      </div>
    </div>
  );
}
