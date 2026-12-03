import { ADMIN_URL } from '../config/api';

import { useState, useEffect, useRef } from 'react';
import { NavLink, Link, useNavigate, useLocation } from 'react-router-dom';
import { Menu, UserRound, X, ShieldCheck, LogOut } from 'lucide-react';
import { useAuth } from '../context/AuthContext';
import { logoutUser } from '../utils/phpApiService';
import Logo from './Logo';

const navItems = [
  { to: '/', hash: 'beranda', label: 'Beranda', publicOnly: true },
  { to: '/latihan', hash: 'latihan', label: 'Latihan' },
  { to: '/program', hash: 'program', label: 'Program' },
  { to: '/kalkulator', hash: 'kalkulator', label: 'Kalkulator' },
  { to: '/nutrisi', hash: 'nutrisi', label: 'Nutrisi' },
];

export default function Navbar() {
  const [isOpen, setIsOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [showLogoutModal, setShowLogoutModal] = useState(false);
  const { user, isAdmin } = useAuth();
  const navigate = useNavigate();
  const { pathname, hash } = useLocation();

  const isHome = pathname === '/';

  const [activeSection, setActiveSection] = useState(() => {
    if (typeof window !== 'undefined' && window.location.hash) {
      const h = window.location.hash.replace('#', '');
      if (navItems.some((n) => n.hash === h)) return h;
    }
    return 'beranda';
  });

  const isManualScrollRef = useRef(false);
  const manualScrollTimeoutRef = useRef(null);

  useEffect(() => {
    const handleScroll = () => {
      setScrolled(window.scrollY > 20);

      if (!isHome || isManualScrollRef.current) return;

      if (window.scrollY < 80) {
        setActiveSection('beranda');
        return;
      }

      const isNearBottom =
        window.innerHeight + window.scrollY >=
        document.documentElement.scrollHeight - 100;

      if (isNearBottom) {
        setActiveSection('nutrisi');
        return;
      }

      const scrollOffset = 140;
      let current = 'beranda';

      for (const item of navItems) {
        const el = document.getElementById(item.hash);
        if (el && el.getBoundingClientRect().top <= scrollOffset) {
          current = item.hash;
        }
      }

      setActiveSection(current);
    };

    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();

    return () => {
      window.removeEventListener('scroll', handleScroll);
      if (manualScrollTimeoutRef.current) {
        clearTimeout(manualScrollTimeoutRef.current);
      }
    };
  }, [isHome]);

  useEffect(() => {
    if (isHome && hash) {
      const target = hash.replace('#', '');

      if (navItems.some((n) => n.hash === target)) {
        setActiveSection(target);

        setTimeout(() => {
          document.getElementById(target)?.scrollIntoView({
            behavior: 'smooth',
          });
        }, 150);
      }
    }
  }, [hash, isHome]);

  useEffect(() => {
    setIsOpen(false);
  }, [pathname]);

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

  const handleNavClick = (item) => {
    setIsOpen(false);

    if (item.publicOnly) {
      setActiveSection('beranda');

      if (isHome) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      } else {
        navigate('/');
      }
      return;
    }

    if (user) {
      navigate(item.to);
      return;
    }

    setActiveSection(item.hash);
    isManualScrollRef.current = true;

    if (manualScrollTimeoutRef.current) {
      clearTimeout(manualScrollTimeoutRef.current);
    }

    manualScrollTimeoutRef.current = setTimeout(() => {
      isManualScrollRef.current = false;
    }, 900);

    if (isHome) {
      document.getElementById(item.hash)?.scrollIntoView({
        behavior: 'smooth',
      });
    } else {
      navigate(`/#${item.hash}`);

      setTimeout(() => {
        document.getElementById(item.hash)?.scrollIntoView({
          behavior: 'smooth',
        });
      }, 150);
    }
  };

  const isItemActive = (item) => {
    if (isHome) return activeSection === item.hash;
    if (item.publicOnly) return pathname === '/';
    return pathname.startsWith(item.to);
  };

  return (
    <>
      <header
        className={`fixed top-0 left-0 right-0 z-50 transition-all duration-300 ${scrolled
            ? 'glass-dark border-b border-border shadow-lg'
            : 'bg-transparent'
          }`}
      >
        <div className="container-main">
          <div className="flex items-center h-16 gap-4 md:gap-6 lg:gap-8">
            <Link
              to="/"
              onClick={() => {
                if (isHome) {
                  setActiveSection('beranda');
                  window.scrollTo({ top: 0, behavior: 'smooth' });
                }
              }}
              className="flex shrink-0 items-center"
              aria-label="FitHome - Halaman Beranda"
            >
              <Logo size="md" />
            </Link>

            <nav
              className="hidden md:flex flex-1 items-center justify-center gap-1 lg:gap-2"
              aria-label="Navigasi utama"
            >
              {navItems.map((item) => {
                const active = isItemActive(item);
                const locked = !user && !item.publicOnly;

                return (
                  <button
                    key={item.label}
                    onClick={() => handleNavClick(item)}
                    className={`nav-link px-2 lg:px-3 text-xs lg:text-sm whitespace-nowrap transition-all duration-200 ${active
                        ? 'active text-accent'
                        : locked
                          ? 'opacity-70 hover:opacity-100'
                          : ''
                      }`}
                    title={
                      locked
                        ? `Login untuk mengakses ${item.label}`
                        : item.label
                    }
                  >
                    {item.label}
                  </button>
                );
              })}
            </nav>

            <div className="hidden md:flex shrink-0 items-center gap-2 lg:gap-3">
              {user ? (
                <>
                  {isAdmin && (
                    <a
                      href={ADMIN_URL}
                      className="flex items-center gap-1.5 rounded-lg border border-accent/30 bg-accent/10 px-3 py-1.5 text-xs font-semibold text-accent hover:bg-accent/20 transition-colors"
                    >
                      <ShieldCheck size={13} />
                      Dashboard Admin
                    </a>
                  )}

                  <Link
                    to="/profil"
                    className="btn-ghost max-w-36 lg:max-w-44 truncate text-xs lg:text-sm py-2 px-3 lg:px-4"
                    aria-label="Buka profil"
                  >
                    <UserRound size={15} />
                    <span className="truncate">
                      {user.displayName || user.email}
                    </span>
                  </Link>

                  <button
                    onClick={() => setShowLogoutModal(true)}
                    className="btn-secondary text-xs lg:text-sm py-2 px-3 lg:px-4"
                  >
                    Keluar
                  </button>
                </>
              ) : (
                <>
                  <Link
                    to="/login"
                    className="btn-ghost text-xs lg:text-sm py-2 px-3 lg:px-4"
                  >
                    Masuk
                  </Link>
                  <Link
                    to="/register"
                    className="btn-primary text-xs lg:text-sm py-2 px-4 lg:px-5"
                  >
                    Daftar Gratis
                  </Link>
                </>
              )}
            </div>

            <button
              className="md:hidden ml-auto p-2 rounded-lg hover:bg-bg-secondary transition-colors"
              onClick={() => setIsOpen(!isOpen)}
              aria-label={isOpen ? 'Tutup menu' : 'Buka menu'}
              aria-expanded={isOpen}
            >
              {isOpen ? (
                <X size={22} className="text-text-primary" />
              ) : (
                <Menu size={22} className="text-text-primary" />
              )}
            </button>
          </div>
        </div>

        {isOpen && (
          <div className="md:hidden glass-dark border-t border-border animate-slide-down">
            <nav
              className="container-main py-4 flex flex-col gap-1"
              aria-label="Navigasi mobile"
            >
              {navItems.map((item) => {
                const active = isItemActive(item);
                const locked = !user && !item.publicOnly;

                return (
                  <button
                    key={item.label}
                    onClick={() => handleNavClick(item)}
                    className={`flex w-full items-center justify-between px-3 py-2.5 rounded-lg font-body text-sm transition-all duration-200 ${active
                        ? 'text-accent bg-accent/15 font-semibold'
                        : locked
                          ? 'text-text-muted hover:bg-bg-secondary hover:text-text-secondary'
                          : 'text-text-secondary hover:text-text-primary hover:bg-bg-secondary'
                      }`}
                  >
                    <span className="flex items-center gap-2">
                      {active && (
                        <span className="w-1.5 h-1.5 rounded-full bg-accent animate-pulse" />
                      )}
                      {item.label}
                    </span>

                    {locked && (
                      <span className="text-[10px] font-semibold text-text-muted bg-bg-card border border-border rounded px-1.5 py-0.5">
                        Login
                      </span>
                    )}
                  </button>
                );
              })}

              <div className="mt-3 pt-3 border-t border-border">
                {user ? (
                  <div className="space-y-2">
                    {isAdmin && (
                      <a
                        href={ADMIN_URL}
                        onClick={() => setIsOpen(false)}
                        className="flex items-center justify-center gap-2 rounded-xl border border-accent/30 bg-accent/10 px-4 py-2.5 text-sm font-semibold text-accent hover:bg-accent/20 transition-colors w-full"
                      >
                        <ShieldCheck size={15} />
                        Panel Admin
                      </a>
                    )}

                    <Link
                      to="/profil"
                      onClick={() => setIsOpen(false)}
                      className="btn-secondary w-full justify-center text-sm"
                    >
                      <UserRound size={15} />
                      Profil saya
                    </Link>

                    <button
                      onClick={() => {
                        setIsOpen(false);
                        setShowLogoutModal(true);
                      }}
                      className="btn-secondary w-full justify-center text-sm"
                    >
                      Keluar
                    </button>
                  </div>
                ) : (
                  <div className="space-y-2">
                    <Link
                      to="/login"
                      onClick={() => setIsOpen(false)}
                      className="btn-ghost w-full justify-center text-sm"
                    >
                      Masuk
                    </Link>

                    <Link
                      to="/register"
                      onClick={() => setIsOpen(false)}
                      className="btn-primary w-full justify-center text-sm"
                    >
                      Daftar Gratis
                    </Link>
                  </div>
                )}
              </div>
            </nav>
          </div>
        )}
      </header>

      {showLogoutModal && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm animate-fade-in"
          onClick={() => setShowLogoutModal(false)}
        >
          <div
            className="relative w-full max-w-sm rounded-2xl bg-bg-card border border-border p-6 shadow-2xl animate-scale-up text-center"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="mx-auto w-12 h-12 rounded-full bg-error/15 text-error flex items-center justify-center mb-4">
              <LogOut size={22} />
            </div>

            <h3 className="font-heading font-bold text-lg text-text-primary mb-2">
              Konfirmasi Keluar
            </h3>

            <p className="text-text-secondary text-xs leading-relaxed mb-6">
              Apakah kamu yakin ingin keluar dari akun FitHome? Sesi login kamu
              akan diakhiri.
            </p>

            <div className="flex items-center gap-3">
              <button
                type="button"
                onClick={() => setShowLogoutModal(false)}
                className="flex-1 btn-secondary text-xs py-2.5 justify-center"
              >
                Batal
              </button>

              <button
                type="button"
                onClick={confirmLogout}
                className="flex-1 bg-error hover:bg-error/90 text-white font-heading font-bold text-xs py-2.5 px-4 rounded-xl transition-all shadow-lg shadow-error/20 flex items-center justify-center gap-1.5"
              >
                <LogOut size={14} />
                Ya, Keluar
              </button>
            </div>
          </div>
        </div>
      )}
    </>
  );
}
