import { useEffect, useState } from 'react';
import { Users, ShieldCheck, ShieldOff, Search, Loader2, RefreshCw, UserRound } from 'lucide-react';
import { getUsers, setAdminRole } from '../../utils/adminService';
import { useAuth } from '../../context/AuthContext';

function formatDate(ts) {
  if (!ts) return '—';
  const d = ts.toDate ? ts.toDate() : new Date(ts);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

export default function AdminUsers() {
  const { user: currentUser } = useAuth();
  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [search, setSearch] = useState('');
  const [togglingId, setTogglingId] = useState(null);

  const load = async () => {
    setLoading(true);
    setError('');
    try {
      setUsers(await getUsers());
    } catch (err) {
      setError('Gagal memuat pengguna: ' + err.message);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { load(); }, []);

  const toggleAdmin = async (uid, currentIsAdmin, displayName) => {
    if (Number(uid) === Number(currentUser?.id)) {
      setError('Tidak dapat mengubah role diri sendiri.');
      setTimeout(() => setError(''), 3000);
      return;
    }
    setTogglingId(uid);
    try {
      await setAdminRole(uid, !currentIsAdmin);
      setSuccess(`${displayName || 'Pengguna'} berhasil ${!currentIsAdmin ? 'dijadikan' : 'dihapus sebagai'} admin.`);
      await load();
    } catch (err) {
      setError('Gagal mengubah role: ' + err.message);
    } finally {
      setTogglingId(null);
      setTimeout(() => setSuccess(''), 3000);
    }
  };

  const filtered = users.filter((u) => {
    const q = search.toLowerCase();
    return (
      u.displayName?.toLowerCase().includes(q) ||
      u.email?.toLowerCase().includes(q)
    );
  });

  const adminCount = users.filter((u) => u.isAdmin).length;

  return (
    <div>
      {/* Header */}
      <div className="mb-6 flex flex-wrap items-center gap-4">
        <div>
          <h1 className="font-heading font-black text-2xl text-text-primary flex items-center gap-2">
            <Users size={22} className="text-orange-400" /> Kelola Pengguna
          </h1>
          <p className="text-text-secondary text-sm mt-1">
            {users.length} pengguna · {adminCount} admin
          </p>
        </div>
        <button
          onClick={load}
          disabled={loading}
          className="ml-auto flex items-center gap-2 rounded-xl border border-border px-3 py-2 text-sm text-text-secondary hover:bg-bg-secondary hover:text-text-primary transition-colors disabled:opacity-50"
        >
          <RefreshCw size={14} className={loading ? 'animate-spin' : ''} />
          Refresh
        </button>
      </div>

      {error && (
        <div className="mb-4 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">{error}</div>
      )}
      {success && (
        <div className="mb-4 rounded-xl border border-accent/30 bg-accent/10 px-4 py-3 text-sm text-accent font-medium">✓ {success}</div>
      )}

      {/* Info box */}
      <div className="mb-5 rounded-xl border border-border bg-bg-card/60 px-4 py-3 flex items-start gap-3">
        <ShieldCheck size={16} className="text-accent mt-0.5 shrink-0" />
        <p className="text-xs text-text-secondary leading-relaxed">
          Pengguna harus sudah <strong className="text-text-primary">mendaftar</strong> terlebih dahulu agar muncul di sini.
          Setelah mendaftar, profil mereka otomatis tersimpan di database MySQL.
          Admin dapat menetapkan atau mencabut hak akses admin untuk setiap pengguna.
        </p>
      </div>

      {/* Search */}
      <div className="relative mb-5">
        <Search size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted" />
        <input
          className="input-field pl-10"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Cari nama atau email..."
        />
      </div>

      {/* Table */}
      <div className="card overflow-hidden">
        {loading ? (
          <div className="flex items-center justify-center py-20">
            <Loader2 size={28} className="animate-spin text-accent" />
          </div>
        ) : filtered.length === 0 ? (
          <div className="flex flex-col items-center justify-center gap-3 py-20 text-text-muted">
            <UserRound size={40} className="opacity-30" />
            <p className="text-sm">{search ? 'Tidak ada hasil pencarian' : 'Belum ada pengguna terdaftar.'}</p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-border bg-bg-secondary/50">
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary">Pengguna</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden md:table-cell">Email</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden lg:table-cell">Bergabung</th>
                  <th className="px-4 py-3 text-center font-semibold text-text-secondary">Role</th>
                  <th className="px-4 py-3 text-right font-semibold text-text-secondary">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {filtered.map((u, i) => {
                  const isSelf = Number(u.id) === Number(currentUser?.id);
                  const isTogglingThis = togglingId === u.id;
                  return (
                    <tr key={u.id} className={`border-b border-border/40 hover:bg-bg-secondary/30 ${i % 2 === 0 ? '' : 'bg-bg-secondary/10'}`}>
                      <td className="px-4 py-3">
                        <div className="flex items-center gap-3">
                          <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-bg-secondary border border-border text-xs font-bold text-accent">
                            {u.displayName?.[0]?.toUpperCase() || u.email?.[0]?.toUpperCase() || '?'}
                          </span>
                          <div>
                            <p className="font-semibold text-text-primary">
                              {u.displayName || 'Tanpa Nama'}
                              {isSelf && <span className="ml-1.5 text-[10px] text-accent font-normal">(Anda)</span>}
                            </p>
                            <p className="text-xs text-text-muted md:hidden">{u.email}</p>
                          </div>
                        </div>
                      </td>
                      <td className="px-4 py-3 hidden md:table-cell text-text-secondary">{u.email}</td>
                      <td className="px-4 py-3 hidden lg:table-cell text-text-secondary">{formatDate(u.createdAt)}</td>
                      <td className="px-4 py-3 text-center">
                        {u.isAdmin ? (
                          <span className="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold bg-accent/10 text-accent border border-accent/20">
                            <ShieldCheck size={11} /> Admin
                          </span>
                        ) : (
                          <span className="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold bg-bg-secondary text-text-muted border border-border">
                            User
                          </span>
                        )}
                      </td>
                      <td className="px-4 py-3 text-right">
                        <button
                          onClick={() => toggleAdmin(u.id, u.isAdmin, u.displayName)}
                          disabled={isSelf || isTogglingThis}
                          title={isSelf ? 'Tidak dapat mengubah diri sendiri' : u.isAdmin ? 'Cabut akses admin' : 'Jadikan admin'}
                          className={`flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed ${u.isAdmin
                            ? 'border-error/30 text-error hover:bg-error/10'
                            : 'border-accent/30 text-accent hover:bg-accent/10'
                            }`}
                        >
                          {isTogglingThis ? (
                            <Loader2 size={12} className="animate-spin" />
                          ) : u.isAdmin ? (
                            <ShieldOff size={12} />
                          ) : (
                            <ShieldCheck size={12} />
                          )}
                          {isTogglingThis ? '...' : u.isAdmin ? 'Cabut Admin' : 'Jadikan Admin'}
                        </button>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}

