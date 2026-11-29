
import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard,
  Dumbbell,
  ClipboardList,
  BookOpen,
  Users,
  LogOut,
  ChevronRight,
  ShieldCheck,
  Menu,
} from 'lucide-react';
import { useState } from 'react';
import { useAuth } from '../context/AuthContext';
import { logoutUser } from '../utils/phpApiService';
import Logo from '../components/Logo';

const navItems = [
  { to: '/admin', label: 'Dashboard', icon: LayoutDashboard, end: true },
  { to: '/admin/latihan', label: 'Latihan', icon: Dumbbell },
  { to: '/admin/program', label: 'Program', icon: ClipboardList },
  { to: '/admin/artikel', label: 'Artikel', icon: BookOpen },
  { to: '/admin/pengguna', label: 'Pengguna', icon: Users },
];

export default function AdminLayout() {
  const { user } = useAuth();
  const navigate = useNavigate();
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [showLogoutModal, setShowLogoutModal] = useState(false);

  const confirmLogout = async () => {
    try {
      await logoutUser();
      setShowLogoutModal(false);
      navigate('/');
    } catch (error) {
      console.error('Logout gagal:', error);
      alert(error.message || 'Gagal keluar. Silakan coba lagi.');
    }
  };

  const SidebarContent = () => (
    <div className="flex h-full flex-col">
      <div className="flex items-center gap-3 border-b border-border px-6 py-5">
        <Logo size="sm" />
        <div>
          <p className="text-[10px] font-semibold uppercase tracking-widest text-accent">
            Admin Panel
          </p>
        </div>
      </div>

      <nav
        className="flex-1 overflow-y-auto px-3 py-4"
        aria-label="Admin navigation"
      >
        <ul className="space-y-1">
          {navItems.map(({ to, label, icon: Icon, end }) => (
            <li key={to}>
              <NavLink
                to={to}
                end={end}
                onClick={() => setSidebarOpen(false)}
                className={({ isActive }) =>
                  `flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium transition-all duration-150 ${isActive
                    ? 'bg-accent/10 text-accent border border-accent/20'
                    : 'text-text-secondary hover:bg-bg-secondary hover:text-text-primary'
                  }`
                }
              >
                <Icon size={17} />
                {label}
                <ChevronRight size={14} className="ml-auto opacity-40" />
              </NavLink>
            </li>
          ))}
        </ul>
      </nav>

      <div className="border-t border-border px-4 py-4">
        <div className="mb-3 flex items-center gap-3 rounded-xl bg-bg-secondary px-3 py-2.5">
          <span className="flex h-8 w-8 items-center justify-center rounded-full bg-accent/20 text-xs font-bold text-accent">
            {user?.displayName?.[0]?.toUpperCase() ||
              user?.email?.[0]?.toUpperCase() ||
              'A'}
          </span>

          <div className="min-w-0 flex-1">
            <p className="truncate text-xs font-semibold text-text-primary">
              {user?.displayName || 'Admin'}
            </p>
            <p className="truncate text-[10px] text-text-muted">
              {user?.email}
            </p>
          </div>

          <ShieldCheck size={14} className="shrink-0 text-accent" />
        </div>

        <button
          onClick={() => setShowLogoutModal(true)}
          className="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-text-secondary transition-colors hover:bg-error/10 hover:text-error"
        >
          <LogOut size={15} />
          Keluar
        </button>
      </div>
    </div>
  );

  return (
    <div className="flex min-h-screen bg-bg-primary text-text-primary">
      {/* Desktop Sidebar */}
      <aside className="hidden w-64 shrink-0 flex-col border-r border-border bg-bg-card lg:flex">
        <SidebarContent />
      </aside>

      {/* Mobile Sidebar */}
      {sidebarOpen && (
        <div className="fixed inset-0 z-40 lg:hidden">
          <div
            className="absolute inset-0 bg-black/60 backdrop-blur-sm"
            onClick={() => setSidebarOpen(false)}
          />

          <aside className="absolute left-0 top-0 z-50 h-full w-64 border-r border-border bg-bg-card">
            <SidebarContent />
          </aside>
        </div>
      )}

      {/* Main Content */}
      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex items-center gap-4 border-b border-border bg-bg-card px-4 py-3 lg:hidden">
          <button
            onClick={() => setSidebarOpen(true)}
            className="rounded-lg p-1.5 text-text-secondary hover:bg-bg-secondary hover:text-text-primary"
            aria-label="Buka sidebar"
          >
            <Menu size={20} />
          </button>

          <Logo size="sm" />

          <span className="ml-auto text-xs font-semibold uppercase tracking-widest text-accent">
            Admin
          </span>
        </header>

        <main className="flex-1 overflow-auto p-4 md:p-6 lg:p-8">
          <Outlet />
        </main>
      </div>

      {/* Logout Modal */}
      {showLogoutModal && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm animate-fade-in"
          onClick={() => setShowLogoutModal(false)}
        >
          <div
            className="relative w-full max-w-sm rounded-2xl border border-border bg-bg-card p-6 text-center shadow-2xl animate-scale-up"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-error/15 text-error">
              <LogOut size={22} />
            </div>

            <h3 className="mb-2 text-lg font-bold text-text-primary">
              Konfirmasi Keluar
            </h3>

            <p className="mb-6 text-xs leading-relaxed text-text-secondary">
              Apakah kamu yakin ingin keluar dari panel admin?
            </p>

            <div className="flex items-center gap-3">
              <button
                type="button"
                onClick={() => setShowLogoutModal(false)}
                className="btn-secondary flex-1 justify-center py-2.5 text-xs"
              >
                Batal
              </button>

              <button
                type="button"
                onClick={confirmLogout}
                className="flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-error px-4 py-2.5 text-xs font-bold text-white shadow-lg shadow-error/20 transition-all hover:bg-error/90"
              >
                <LogOut size={14} />
                Ya, Keluar
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
