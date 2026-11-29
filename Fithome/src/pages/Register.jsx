
import { useEffect, useState } from 'react';
import {
  ArrowLeft,
  ArrowRight,
  CheckCircle2,
  Eye,
  EyeOff,
  Lock,
  Mail,
  ShieldCheck,
  Sparkles,
  UserRound,
} from 'lucide-react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { registerUser } from '../utils/phpApiService';
import { useAuth } from '../context/AuthContext';
import Logo from '../components/Logo';

const freeBenefits = [
  'Akses 50+ variasi gerakan calisthenics & panduan teknik form',
  '3 level program latihan terstruktur (Pemula, Menengah, Lanjutan)',
  'Kalkulator BMI, estimasi kalori harian, dan target berat badan',
  'Pencatatan riwayat sesi latihan & statistik konsistensi mandiri',
];

export default function Register() {
  const navigate = useNavigate();
  const location = useLocation();
  const from = location.state?.from?.pathname || '/';

  const { user, loading: authLoading, setUser, setIsAdmin } = useAuth();

  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [agreeTerms, setAgreeTerms] = useState(true);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    if (!authLoading && user) {
      navigate(from, { replace: true });
    }
  }, [user, authLoading, navigate, from]);

  const getPasswordStrength = (pwd) => {
    if (!pwd) return { score: 0, label: '', color: '' };

    let score = 0;
    if (pwd.length >= 6) score += 1;
    if (pwd.length >= 8) score += 1;
    if (/[0-9]/.test(pwd)) score += 1;
    if (/[a-zA-Z]/.test(pwd) && /[^a-zA-Z0-9]/.test(pwd)) score += 1;

    if (score <= 1) return { score: 1, label: 'Lemah', color: 'bg-error' };
    if (score <= 2) return { score: 2, label: 'Sedang', color: 'bg-warning' };
    return { score: 3, label: 'Kuat', color: 'bg-accent' };
  };

  const strength = getPasswordStrength(password);

  const handleSubmit = async (event) => {
    event.preventDefault();
    setError('');

    if (!name.trim()) {
      setError('Nama lengkap wajib diisi.');
      return;
    }

    if (password.length < 6) {
      setError('Kata sandi minimal harus 6 karakter.');
      return;
    }

    if (password !== confirmPassword) {
      setError('Konfirmasi kata sandi tidak cocok dengan kata sandi.');
      return;
    }

    if (!agreeTerms) {
      setError('Kamu perlu menyetujui komitmen latihan untuk mendaftar.');
      return;
    }

    setLoading(true);

    try {
      const data = await registerUser(
        name.trim(),
        email.trim(),
        password
      );

      const currentUser = data?.user ?? data;

      if (!currentUser) {
        throw new Error('Data akun tidak ditemukan dari server.');
      }

      setUser(currentUser);
      setIsAdmin(currentUser.role === 'admin');

      navigate(from, { replace: true });
    } catch (err) {
      setError(err.message || 'Gagal mendaftarkan akun. Silakan coba lagi.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <section className="relative isolate flex min-h-[calc(100dvh-4rem)] items-center overflow-hidden py-12 md:py-16">
      <div className="pointer-events-none absolute -left-40 top-12 -z-10 h-96 w-96 rounded-full bg-accent/10 blur-[130px]" />
      <div className="pointer-events-none absolute -right-32 bottom-0 -z-10 h-80 w-80 rounded-full bg-accent/5 blur-[110px]" />

      <div className="container-main grid w-full items-center gap-10 lg:grid-cols-[1fr_0.9fr] lg:gap-16">
        <div className="hidden lg:block">
          <Link
            to="/"
            className="mb-10 inline-flex items-center gap-2 text-sm text-text-secondary transition-colors hover:text-text-primary"
          >
            <ArrowLeft size={16} /> Kembali ke beranda
          </Link>

          <div className="mb-5 inline-flex items-center gap-2 rounded-full border border-accent/25 bg-accent/10 px-3.5 py-1">
            <Sparkles size={14} className="text-accent" />
            <span className="font-mono text-xs font-semibold uppercase tracking-[0.22em] text-accent">
              100% Gratis Selamanya
            </span>
          </div>

          <h1 className="max-w-xl text-5xl font-black leading-[1.08] tracking-tight xl:text-6xl">
            Mulai Transformasi <span className="text-accent text-glow">Fisikmu</span> Hari Ini.
          </h1>

          <p className="mt-5 max-w-lg text-base leading-relaxed text-text-secondary">
            Bergabunglah dengan komunitas kebugaran rumahan. Dapatkan akses ke program latihan, panduan calisthenics, dan kalkulator kesehatan tanpa biaya.
          </p>

          <div className="mt-8 max-w-lg space-y-3.5">
            {freeBenefits.map((benefit) => (
              <div key={benefit} className="flex items-start gap-3">
                <div className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-accent/15 text-accent">
                  <CheckCircle2 size={13} />
                </div>
                <span className="text-sm text-text-secondary">{benefit}</span>
              </div>
            ))}
          </div>

          <div className="mt-10 flex items-center gap-3 text-xs text-text-muted">
            <span className="flex h-9 w-9 items-center justify-center rounded-xl border border-border bg-bg-card text-accent">
              <ShieldCheck size={18} />
            </span>
            <span>Data akun dikelola melalui PHP dan MySQL.</span>
          </div>
        </div>

        <div className="card mx-auto w-full max-w-lg border border-border/80 p-6 shadow-2xl sm:p-9">
          <Link
            to="/"
            className="mb-6 inline-flex items-center gap-2 text-sm text-text-secondary hover:text-text-primary lg:hidden"
          >
            <ArrowLeft size={16} /> Kembali
          </Link>

          <div className="mb-6">
            <Logo size="lg" />
            <p className="mt-2 text-xs text-text-muted">Pendaftaran Akun Pengguna Baru</p>
          </div>

          <div className="mb-6">
            <p className="mb-1 font-mono text-[11px] font-semibold uppercase tracking-[0.2em] text-accent">
              Langkah Pertama
            </p>
            <h2 className="text-2xl font-bold tracking-tight text-text-primary sm:text-3xl">
              Buat Akun Baru
            </h2>
            <p className="mt-1.5 text-xs text-text-secondary sm:text-sm">
              Isi data di bawah untuk membuka semua fitur dan program latihan.
            </p>
          </div>

          {error && (
            <div
              role="alert"
              className="mb-5 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error"
            >
              {error}
            </div>
          )}

          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-text-secondary">
                Nama Lengkap
              </label>
              <div className="relative">
                <UserRound size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted" />
                <input
                  className="input-field pl-10"
                  type="text"
                  autoComplete="name"
                  placeholder="Masukkan nama lengkapmu"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  required
                />
              </div>
            </div>

            <div>
              <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-text-secondary">
                Alamat Email
              </label>
              <div className="relative">
                <Mail size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted" />
                <input
                  className="input-field pl-10"
                  type="email"
                  autoComplete="email"
                  placeholder="nama@email.com"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  required
                />
              </div>
            </div>

            <div>
              <div className="mb-1.5 flex items-center justify-between">
                <label className="text-xs font-semibold uppercase tracking-wider text-text-secondary">
                  Kata Sandi
                </label>
                {password && (
                  <span className="text-[11px] font-semibold text-text-muted">
                    Kekuatan: <span className="text-text-primary">{strength.label}</span>
                  </span>
                )}
              </div>

              <div className="relative">
                <Lock size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted" />
                <input
                  className="input-field pl-10 pr-11"
                  type={showPassword ? 'text' : 'password'}
                  autoComplete="new-password"
                  placeholder="Minimal 6 karakter"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  minLength={6}
                  required
                />
                <button
                  type="button"
                  onClick={() => setShowPassword(!showPassword)}
                  className="absolute right-3 top-1/2 -translate-y-1/2 rounded-md p-1 text-text-muted hover:text-text-primary"
                  aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                >
                  {showPassword ? <EyeOff size={17} /> : <Eye size={17} />}
                </button>
              </div>

              {password && (
                <div className="mt-2 flex gap-1.5">
                  {[1, 2, 3].map((level) => (
                    <div
                      key={level}
                      className={`h-1 flex-1 rounded-full transition-colors ${strength.score >= level ? strength.color : 'bg-border'
                        }`}
                    />
                  ))}
                </div>
              )}
            </div>

            <div>
              <label className="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-text-secondary">
                Konfirmasi Kata Sandi
              </label>
              <div className="relative">
                <Lock size={17} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted" />
                <input
                  className={`input-field pl-10 pr-11 ${confirmPassword && confirmPassword !== password
                      ? 'border-error focus:border-error focus:ring-error'
                      : ''
                    }`}
                  type={showConfirmPassword ? 'text' : 'password'}
                  autoComplete="new-password"
                  placeholder="Ulangi kata sandi"
                  value={confirmPassword}
                  onChange={(e) => setConfirmPassword(e.target.value)}
                  minLength={6}
                  required
                />
                <button
                  type="button"
                  onClick={() => setShowConfirmPassword(!showConfirmPassword)}
                  className="absolute right-3 top-1/2 -translate-y-1/2 rounded-md p-1 text-text-muted hover:text-text-primary"
                  aria-label={showConfirmPassword ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'}
                >
                  {showConfirmPassword ? <EyeOff size={17} /> : <Eye size={17} />}
                </button>
              </div>

              {confirmPassword && confirmPassword !== password && (
                <p className="mt-1 text-[11px] text-error">Kata sandi belum cocok</p>
              )}
            </div>

            <label className="flex cursor-pointer select-none items-start gap-2.5 pt-1 text-xs text-text-secondary">
              <input
                type="checkbox"
                checked={agreeTerms}
                onChange={(e) => setAgreeTerms(e.target.checked)}
                className="mt-0.5 rounded border-border bg-bg-secondary text-accent focus:ring-accent"
              />
              <span>
                Saya berkomitmen untuk melatih disiplin diri dan mengikuti panduan latihan dengan aman.
              </span>
            </label>

            <button
              type="submit"
              disabled={loading || authLoading}
              className="btn-primary mt-2 w-full justify-center py-3 text-sm font-semibold shadow-glow disabled:cursor-not-allowed disabled:opacity-50"
            >
              {loading ? 'Mendaftarkan akun...' : 'Daftar Akun Sekarang'}
              {!loading && <ArrowRight size={17} />}
            </button>
          </form>

          <div className="mt-6 border-t border-border/60 pt-5 text-center text-sm text-text-secondary">
            Sudah memiliki akun?{' '}
            <Link
              to="/login"
              className="font-semibold text-accent transition-colors hover:text-accent-hover"
            >
              Masuk di sini
            </Link>
          </div>
        </div>
      </div>
    </section>
  );
}
