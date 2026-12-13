import { useEffect, useMemo, useRef, useState } from 'react';
import {
  ArrowRight,
  CalendarDays,
  Camera,
  Clock3,
  Dumbbell,
  Flame,
  Mail,
  Pencil,
  Save,
  Trash2,
  Upload,
  UserRound,
  X,
} from 'lucide-react';
import { Link } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { readWorkoutHistory } from '../utils/workoutHistory';
import {
  getCurrentUser,
  updateProfileName,
} from '../utils/phpApiService';

const API_BASE_URL = (
  import.meta.env.VITE_PHP_API_URL || 'https://saibara.tail8d9ed.ts.net/fithome/api'
).replace(/\/+$/, '');
const BACKEND_URL = 'https://saibara.tail8d9ed.ts.net/fithome';
const MAX_AVATAR_BYTES = 5 * 1024 * 1024;
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

function normalizeAvatarUrl(url) {
  if (!url) return '';
  if (url.startsWith('/uploads/')) return `${BACKEND_URL}${url}`;
  return url;
}

function formatDuration(seconds = 0) {
  const minutes = Math.floor(seconds / 60);
  const remainingSeconds = seconds % 60;
  return minutes
    ? `${minutes} menit ${remainingSeconds} detik`
    : `${remainingSeconds} detik`;
}

export default function Profile() {
  const { user, loading, setUser, setIsAdmin } = useAuth();

  const [editing, setEditing] = useState(false);
  const [displayName, setDisplayName] = useState('');
  const [avatarUrl, setAvatarUrl] = useState('');
  const [selectedFile, setSelectedFile] = useState(null);
  const [previewUrl, setPreviewUrl] = useState('');
  const [removeAvatar, setRemoveAvatar] = useState(false);
  const [history, setHistory] = useState([]);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  const fileInputRef = useRef(null);

  useEffect(() => {
    if (!user) {
      setDisplayName('');
      setAvatarUrl('');
      setHistory([]);
      return;
    }

    setDisplayName(user.name || '');
    setAvatarUrl(normalizeAvatarUrl(user.avatar || ''));
    setHistory(readWorkoutHistory(user.id));
  }, [user]);

  useEffect(() => {
    return () => {
      if (previewUrl) URL.revokeObjectURL(previewUrl);
    };
  }, [previewUrl]);

  const totals = useMemo(
    () =>
      history.reduce(
        (sum, workout) => ({
          sessions: sum.sessions + 1,
          minutes: sum.minutes + Math.floor((workout.durationSeconds || 0) / 60),
          calories: sum.calories + (workout.caloriesBurned || 0),
        }),
        { sessions: 0, minutes: 0, calories: 0 }
      ),
    [history]
  );

  const handleFileChange = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    if (!ALLOWED_TYPES.includes(file.type)) {
      setError('Format foto tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF.');
      event.target.value = '';
      return;
    }

    if (file.size > MAX_AVATAR_BYTES) {
      setError('Ukuran file foto maksimal 5 MB.');
      event.target.value = '';
      return;
    }

    if (previewUrl) URL.revokeObjectURL(previewUrl);

    setSelectedFile(file);
    setPreviewUrl(URL.createObjectURL(file));
    setRemoveAvatar(false);
    setEditing(true);
    setError('');
    setMessage('');
  };

  const handleRemovePhoto = () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);

    setSelectedFile(null);
    setPreviewUrl('');
    setRemoveAvatar(true);

    if (fileInputRef.current) {
      fileInputRef.current.value = '';
    }
  };

  const handleCancelEdit = () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);

    setEditing(false);
    setDisplayName(user?.name || '');
    setSelectedFile(null);
    setPreviewUrl('');
    setRemoveAvatar(false);
    setError('');

    if (fileInputRef.current) {
      fileInputRef.current.value = '';
    }
  };

  const handleSaveProfile = async (event) => {
    event.preventDefault();

    if (!user) return;

    const nextName = displayName.trim();

    if (!nextName) {
      setError('Nama profil tidak boleh kosong.');
      return;
    }

    if (nextName.length > 60) {
      setError('Nama maksimal 60 karakter.');
      return;
    }

    setSaving(true);
    setError('');
    setMessage('');

    try {
      let updatedUser = { ...user };
      let nextAvatarUrl = avatarUrl;

      // Perbarui nama saja
      if (!selectedFile && !removeAvatar) {
        const sessionData = await getCurrentUser();
        const csrfToken =
          sessionData?.csrf_token ||
          sessionData?.data?.csrf_token;

        if (!csrfToken) {
          throw new Error(
            'Token keamanan tidak ditemukan. Silakan muat ulang halaman.'
          );
        }

        const result = await updateProfileName(nextName, csrfToken);

        updatedUser = result?.user || result?.data?.user;

        if (!updatedUser) {
          throw new Error('Data profil dari server tidak valid.');
        }

        nextAvatarUrl = normalizeAvatarUrl(updatedUser.avatar || '');
      } else {
        // Upload atau hapus foto profil
        const formData = new FormData();
        formData.append('name', nextName);

        if (removeAvatar) {
          formData.append('action', 'remove');
        } else {
          formData.append('action', 'upload');
          formData.append('avatar', selectedFile);
        }

        const response = await fetch(`${API_BASE_URL}/users/avatar.php`, {
          method: 'POST',
          credentials: 'include',
          body: formData,
        });

        const json = await response.json();

        if (!response.ok || json?.status !== 'success') {
          throw new Error(
            json?.message || 'Gagal memperbarui foto profil.'
          );
        }

        updatedUser = json?.data?.user || {
          ...user,
          name: nextName,
        };

        nextAvatarUrl = normalizeAvatarUrl(
          json?.data?.url || updatedUser.avatar || ''
        );
      }

      setUser(updatedUser);
      setIsAdmin(updatedUser.role === 'admin');
      setAvatarUrl(nextAvatarUrl);

      if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
      }

      setSelectedFile(null);
      setPreviewUrl('');
      setRemoveAvatar(false);
      setEditing(false);
      setMessage('Profil berhasil diperbarui.');

      if (fileInputRef.current) {
        fileInputRef.current.value = '';
      }
    } catch (err) {
      setError(
        err?.message ||
        'Profil belum dapat diperbarui. Silakan coba lagi.'
      );
    } finally {
      setSaving(false);
    }
  };



  if (loading) {
    return (
      <div className="section">
        <div className="container-main">
          <p className="text-center text-text-secondary">Memuat profil...</p>
        </div>
      </div>
    );
  }

  if (!user) {
    return (
      <section className="section">
        <div className="container-main max-w-xl">
          <div className="card p-8 text-center sm:p-10">
            <div className="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-accent/10 text-accent">
              <UserRound size={26} />
            </div>
            <p className="mb-2 font-mono text-xs uppercase tracking-[0.2em] text-accent">
              Profil FitHome
            </p>
            <h1 className="text-3xl font-black">Masuk untuk melihat profil</h1>
            <p className="mt-3 text-sm leading-6 text-text-secondary">
              Informasi akun dan catatan latihan tersimpan pada profilmu.
              Masuk atau buat akun untuk melanjutkan.
            </p>
            <div className="mt-6 flex flex-wrap justify-center gap-3">
              <Link to="/register" className="btn-primary justify-center shadow-glow">
                Daftar Akun Baru <ArrowRight size={16} />
              </Link>
              <Link to="/login" className="btn-secondary justify-center">
                Masuk ke Akun
              </Link>
            </div>
          </div>
        </div>
      </section>
    );
  }

  const joinedDate = user.created_at
    ? new Date(user.created_at).toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    })
    : '—';

  const displayedPhoto = removeAvatar ? '' : previewUrl || avatarUrl;

  console.log({
    userAvatar: user?.avatar,
    avatarUrl,
    displayedPhoto,
  });

  return (
    <section className="section">
      <div className="container-main max-w-5xl">
        <div className="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
          <div>
            <p className="mb-2 font-mono text-xs uppercase tracking-[0.22em] text-accent">
              Area anggota
            </p>
            <h1 className="text-4xl font-black sm:text-5xl">
              Profil <span className="text-accent">Saya</span>
            </h1>
            <p className="mt-2 text-sm text-text-secondary">
              Kelola informasi akun dan lihat perjalanan latihanmu.
            </p>
          </div>
          <Link to="/program" className="btn-secondary self-start text-sm sm:self-auto">
            Jelajahi program <ArrowRight size={15} />
          </Link>
        </div>

        {message && (
          <p role="status" className="mb-4 rounded-xl border border-accent/30 bg-accent/10 px-4 py-3 text-sm text-accent">
            {message}
          </p>
        )}

        {error && (
          <p role="alert" className="mb-4 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">
            {error}
          </p>
        )}

        <div className="grid gap-6 lg:grid-cols-[0.85fr_1.15fr]">
          <section className="card p-6 sm:p-7">
            <input
              ref={fileInputRef}
              type="file"
              accept="image/png,image/jpeg,image/webp,image/gif"
              onChange={handleFileChange}
              className="hidden"
              aria-label="Pilih foto profil dari file lokal"
            />

            <div className="mb-6 flex items-start justify-between gap-4">
              <div className="flex min-w-0 items-center gap-4">
                <div className="relative shrink-0">
                  <div className="flex h-16 w-16 items-center justify-center overflow-hidden rounded-2xl border border-accent/25 bg-accent/10 text-2xl font-black text-accent">
                    {displayedPhoto ? (
                      <img
                        src={displayedPhoto}
                        alt="Foto profil"
                        className="h-full w-full object-cover"
                        onError={(event) => {
                          console.error('Foto gagal dimuat:', event.currentTarget.src);
                        }}
                      />
                    ) : (
                      (user.name || user.email || 'A').charAt(0).toUpperCase()
                    )}
                  </div>
                  <button
                    type="button"
                    onClick={() => fileInputRef.current?.click()}
                    title="Ganti foto profil"
                    aria-label="Ganti foto profil"
                    className="absolute -bottom-1.5 -right-1.5 flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-border bg-bg-card text-accent shadow-md transition hover:border-accent hover:bg-accent hover:text-bg-primary"
                  >
                    <Camera size={13} />
                  </button>
                </div>

                <div className="min-w-0">
                  <h2 className="truncate text-xl font-bold">
                    {user.name || 'Atlet FitHome'}
                  </h2>
                  <p className="truncate text-sm text-text-secondary">{user.email}</p>
                </div>
              </div>

              {!editing && (
                <button
                  type="button"
                  onClick={() => {
                    setDisplayName(user.name || '');
                    setEditing(true);
                    setMessage('');
                    setError('');
                  }}
                  className="btn-ghost shrink-0 px-3 py-2 text-xs"
                  aria-label="Edit profil"
                >
                  <Pencil size={14} /> Edit
                </button>
              )}
            </div>

            {editing ? (
              <form onSubmit={handleSaveProfile} className="space-y-4 border-t border-border pt-5">
                <label className="block space-y-2 text-sm font-medium">
                  Nama profil
                  <input
                    className="input-field"
                    type="text"
                    value={displayName}
                    onChange={(event) => setDisplayName(event.target.value)}
                    maxLength={60}
                    autoComplete="name"
                    required
                  />
                </label>

                <div className="space-y-2">
                  <span className="block text-sm font-medium">Foto Profil</span>
                  <div className="flex flex-wrap items-center gap-2">
                    <button
                      type="button"
                      onClick={() => fileInputRef.current?.click()}
                      className="btn-secondary px-3.5 py-2 text-xs"
                    >
                      <Upload size={14} />
                      {displayedPhoto ? 'Ganti Foto' : 'Pilih Foto'}
                    </button>

                    {displayedPhoto && (
                      <button
                        type="button"
                        onClick={handleRemovePhoto}
                        className="btn-ghost px-3 py-2 text-xs text-error hover:text-error"
                      >
                        <Trash2 size={14} /> Hapus Foto
                      </button>
                    )}
                  </div>

                  {selectedFile ? (
                    <p className="truncate text-xs text-accent">
                      File dipilih: {selectedFile.name} ({(selectedFile.size / 1024).toFixed(1)} KB)
                    </p>
                  ) : (
                    <p className="text-xs text-text-muted">
                      Pilih gambar JPG, PNG, WEBP, atau GIF. Maksimal 5 MB.
                    </p>
                  )}
                </div>

                <div className="flex gap-2 pt-1">
                  <button
                    type="submit"
                    disabled={saving}
                    className="btn-primary flex-1 justify-center text-sm disabled:opacity-50"
                  >
                    <Save size={15} />
                    {saving ? 'Menyimpan...' : 'Simpan'}
                  </button>

                  <button
                    type="button"
                    onClick={handleCancelEdit}
                    disabled={saving}
                    className="btn-secondary justify-center text-sm"
                  >
                    <X size={15} /> Batal
                  </button>
                </div>
              </form>
            ) : (
              <div className="space-y-3 border-t border-border pt-5">
                <div className="flex items-center gap-3 text-sm">
                  <UserRound size={16} className="text-accent" />
                  <span className="text-text-secondary">Nama</span>
                  <strong className="ml-auto text-right">{user.name || 'Belum diatur'}</strong>
                </div>
                <div className="flex items-center gap-3 text-sm">
                  <Mail size={16} className="text-accent" />
                  <span className="text-text-secondary">Email</span>
                  <strong className="ml-auto max-w-[60%] truncate text-right">{user.email}</strong>
                </div>
                <div className="flex items-center gap-3 text-sm">
                  <CalendarDays size={16} className="text-accent" />
                  <span className="text-text-secondary">Bergabung</span>
                  <strong className="ml-auto text-right">{joinedDate}</strong>
                </div>
              </div>
            )}
          </section>

          <section className="grid grid-cols-1 gap-3 sm:grid-cols-3">
            {[
              { label: 'Sesi selesai', value: totals.sessions, icon: Dumbbell },
              { label: 'Total menit', value: totals.minutes, icon: Clock3 },
              { label: 'Estimasi kalori', value: totals.calories, icon: Flame },
            ].map(({ label, value, icon: Icon }) => (
              <div key={label} className="card flex items-center gap-4 p-5 sm:flex-col sm:items-start sm:justify-center sm:gap-5">
                <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-accent/10 text-accent">
                  <Icon size={19} />
                </span>
                <div>
                  <p className="font-heading text-2xl font-black">
                    {value.toLocaleString('id-ID')}
                  </p>
                  <p className="text-xs text-text-secondary">{label}</p>
                </div>
              </div>
            ))}
          </section>
        </div>

        <section className="mt-8">
          <div className="mb-4">
            <h2 className="text-2xl font-black">Riwayat Latihan</h2>
            <p className="text-sm text-text-secondary">
              Sesi workout yang telah kamu selesaikan.
            </p>
          </div>

          {history.length === 0 ? (
            <div className="card p-8 text-center">
              <p className="text-base font-semibold">
                Belum ada riwayat latihan tersimpan.
              </p>
              <p className="mt-1 text-sm text-text-secondary">
                Mulai salah satu program latihan dan selesaikan sesimu untuk melihat progres di sini.
              </p>
              <Link to="/program" className="btn-primary mt-5 inline-flex text-sm">
                Mulai Program Latihan <ArrowRight size={15} />
              </Link>
            </div>
          ) : (
            <div className="grid gap-3 md:grid-cols-2">
              {history.map((item) => (
                <article key={item.id} className="card flex items-center justify-between gap-4 p-4">
                  <div className="min-w-0">
                    <p className="truncate font-heading font-bold">{item.programName}</p>
                    <p className="text-xs text-text-secondary">
                      {item.dayLabel} • {new Date(item.completedAt).toLocaleDateString('id-ID', {
                        day: 'numeric',
                        month: 'short',
                        year: 'numeric',
                      })}
                    </p>
                  </div>
                  <div className="shrink-0 text-right">
                    <p className="font-mono text-xs font-bold text-accent">
                      {formatDuration(item.durationSeconds)}
                    </p>
                    <p className="text-xs text-text-muted">{item.caloriesBurned} kkal</p>
                  </div>
                </article>
              ))}
            </div>
          )}
        </section>
      </div>
    </section>
  );
}
