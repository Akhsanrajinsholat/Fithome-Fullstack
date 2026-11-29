import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Dumbbell,
  ClipboardList,
  BookOpen,
  Users,
  ShieldCheck,
  TrendingUp,
  ArrowRight,
  RefreshCw,
} from 'lucide-react';
import { getDashboardStats } from '../../utils/adminService';
import { useAuth } from '../../context/AuthContext';

const statCards = [
  {
    key: 'exercises',
    label: 'Total Latihan',
    icon: Dumbbell,
    link: '/admin/latihan',
    color: 'text-accent',
    bg: 'bg-accent/10',
    border: 'border-accent/20',
  },
  {
    key: 'programs',
    label: 'Total Program',
    icon: ClipboardList,
    link: '/admin/program',
    color: 'text-blue-400',
    bg: 'bg-blue-400/10',
    border: 'border-blue-400/20',
  },
  {
    key: 'articles',
    label: 'Total Artikel',
    icon: BookOpen,
    link: '/admin/artikel',
    color: 'text-purple-400',
    bg: 'bg-purple-400/10',
    border: 'border-purple-400/20',
  },
  {
    key: 'users',
    label: 'Total Pengguna',
    icon: Users,
    link: '/admin/pengguna',
    color: 'text-orange-400',
    bg: 'bg-orange-400/10',
    border: 'border-orange-400/20',
  },
];

const quickActions = [
  { label: 'Tambah Latihan', to: '/admin/latihan?action=new', icon: Dumbbell },
  { label: 'Tambah Program', to: '/admin/program?action=new', icon: ClipboardList },
  { label: 'Tambah Artikel', to: '/admin/artikel?action=new', icon: BookOpen },
  { label: 'Kelola Pengguna', to: '/admin/pengguna', icon: Users },
];

export default function AdminDashboard() {
  const { user } = useAuth();
  const [stats, setStats] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const loadStats = async () => {
    setLoading(true);
    setError('');
    try {
      const data = await getDashboardStats();
      setStats(data);
    } catch (err) {
      setError('Gagal memuat statistik: ' + err.message);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadStats();
  }, []);

  return (
    <div>
      {/* Header */}
      <div className="mb-8">
        <div className="flex items-center gap-3 mb-2">
          <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-accent/10 border border-accent/20 text-accent">
            <ShieldCheck size={18} />
          </span>
          <div>
            <h1 className="font-heading font-black text-2xl md:text-3xl text-text-primary">
              Dashboard Admin
            </h1>
            <p className="text-text-secondary text-sm mt-0.5">
              Selamat datang, {user?.displayName || 'Admin'} 👋
            </p>
          </div>
          <button
            onClick={loadStats}
            disabled={loading}
            className="ml-auto flex items-center gap-2 rounded-xl border border-border px-3 py-2 text-sm text-text-secondary hover:bg-bg-secondary hover:text-text-primary transition-colors disabled:opacity-50"
          >
            <RefreshCw size={14} className={loading ? 'animate-spin' : ''} />
            Refresh
          </button>
        </div>
      </div>

      {error && (
        <div className="mb-6 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">
          {error}
        </div>
      )}

      {/* Stats Grid */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        {statCards.map(({ key, label, icon: Icon, link, color, bg, border }) => (
          <Link
            key={key}
            to={link}
            className="card p-5 hover:border-accent/30 hover:-translate-y-0.5 transition-all duration-200 group"
          >
            <div className={`flex h-10 w-10 items-center justify-center rounded-xl ${bg} border ${border} ${color} mb-4`}>
              <Icon size={18} />
            </div>
            <p className="font-heading font-black text-3xl text-text-primary tabular-nums">
              {loading ? (
                <span className="inline-block h-8 w-12 animate-pulse rounded bg-bg-secondary" />
              ) : (
                stats?.[key] ?? '—'
              )}
            </p>
            <p className="text-text-secondary text-sm mt-1">{label}</p>
            <div className={`mt-3 flex items-center gap-1 text-xs font-semibold ${color} opacity-0 group-hover:opacity-100 transition-opacity`}>
              Kelola <ArrowRight size={12} />
            </div>
          </Link>
        ))}
      </div>

      {/* Admin Count Badge */}
      {stats && (
        <div className="mb-8 flex items-center gap-3 rounded-2xl border border-border bg-bg-card/60 px-5 py-4">
          <ShieldCheck size={18} className="text-accent shrink-0" />
          <div>
            <p className="text-sm font-semibold text-text-primary">
              {stats.admins} Administrator Aktif
            </p>
            <p className="text-xs text-text-secondary">
              dari {stats.users} total pengguna terdaftar
            </p>
          </div>
          <TrendingUp size={16} className="ml-auto text-text-muted" />
        </div>
      )}

      {/* Quick Actions */}
      <div>
        <h2 className="font-heading font-bold text-lg text-text-primary mb-4">
          Aksi Cepat
        </h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          {quickActions.map(({ label, to, icon: Icon }) => (
            <Link
              key={label}
              to={to}
              className="flex items-center gap-3 rounded-xl border border-border bg-bg-card px-4 py-3.5 text-sm font-medium text-text-secondary hover:border-accent/30 hover:bg-accent/5 hover:text-accent transition-all duration-150"
            >
              <Icon size={16} />
              {label}
              <ArrowRight size={13} className="ml-auto" />
            </Link>
          ))}
        </div>
      </div>
    </div>
  );
}

