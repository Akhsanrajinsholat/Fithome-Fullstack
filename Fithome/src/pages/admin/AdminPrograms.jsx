import { useEffect, useState } from 'react';
import {
  Plus,
  Pencil,
  Trash2,
  Search,
  ClipboardList,
  X,
  Save,
  Loader2,
} from 'lucide-react';
import {
  getPrograms,
  createProgram,
  updateProgram,
  deleteProgram,
} from '../../utils/adminService';
import DeleteConfirmModal from '../../components/admin/DeleteConfirmModal';

const DIFFICULTY_OPTIONS = [
  { value: 'beginner', label: 'Pemula' },
  { value: 'intermediate', label: 'Menengah' },
  { value: 'advanced', label: 'Lanjutan' },
];

const emptyForm = {
  name: '',
  slug: '',
  subtitle: '',
  description: '',
  target: '',
  difficulty: 'beginner',
  difficultyLabel: 'Pemula',
  daysPerWeek: 3,
  sessionDuration: '30–40 menit',
  totalWeeks: 4,
  image: '',
  tags: '',
  goals: '',
};

function ProgramForm({ initial, onSave, onCancel, saving }) {
  const [form, setForm] = useState(() => {
    if (!initial) return emptyForm;
    return {
      ...initial,
      tags: Array.isArray(initial.tags) ? initial.tags.join(', ') : initial.tags || '',
      goals: Array.isArray(initial.goals) ? initial.goals.join(', ') : initial.goals || '',
    };
  });

  const set = (field) => (e) => {
    const val = e.target.value;
    setForm((prev) => {
      const updated = { ...prev, [field]: val };
      if (field === 'difficulty') {
        const opt = DIFFICULTY_OPTIONS.find((o) => o.value === val);
        updated.difficultyLabel = opt?.label || val;
      }
      return updated;
    });
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    const payload = {
      ...form,
      daysPerWeek: Number(form.daysPerWeek),
      totalWeeks: Number(form.totalWeeks),
      tags: form.tags ? form.tags.split(',').map((s) => s.trim()).filter(Boolean) : [],
      goals: form.goals ? form.goals.split(',').map((s) => s.trim()).filter(Boolean) : [],
    };
    onSave(payload);
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-5">
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Nama Program
          <input className="input-field mt-1" value={form.name} onChange={set('name')} placeholder="Full Body Starter" required />
        </label>
        <label className="block space-y-1.5 text-sm font-medium">
          Slug (URL)
          <input className="input-field mt-1" value={form.slug} onChange={set('slug')} placeholder="full-body-starter" required />
        </label>
      </div>

      <label className="block space-y-1.5 text-sm font-medium">
        Subtitle
        <input className="input-field mt-1" value={form.subtitle} onChange={set('subtitle')} placeholder="Mulai dari nol, bangun fondasi kekuatan." />
      </label>

      <label className="block space-y-1.5 text-sm font-medium">
        Deskripsi
        <textarea className="input-field mt-1 min-h-[80px] resize-y" value={form.description} onChange={set('description')} required />
      </label>

      <label className="block space-y-1.5 text-sm font-medium">
        Target Program
        <input className="input-field mt-1" value={form.target} onChange={set('target')} placeholder="Membangun kebiasaan latihan..." />
      </label>

      <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Tingkat
          <select className="input-field mt-1" value={form.difficulty} onChange={set('difficulty')}>
            {DIFFICULTY_OPTIONS.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
          </select>
        </label>
        <label className="block space-y-1.5 text-sm font-medium">
          Hari/Minggu
          <input className="input-field mt-1" type="number" min="1" max="7" value={form.daysPerWeek} onChange={set('daysPerWeek')} />
        </label>
        <label className="block space-y-1.5 text-sm font-medium">
          Total Minggu
          <input className="input-field mt-1" type="number" min="1" value={form.totalWeeks} onChange={set('totalWeeks')} />
        </label>
        <label className="block space-y-1.5 text-sm font-medium">
          Durasi Sesi
          <input className="input-field mt-1" value={form.sessionDuration} onChange={set('sessionDuration')} placeholder="30–40 menit" />
        </label>
      </div>

      <label className="block space-y-1.5 text-sm font-medium">
        URL Gambar
        <input className="input-field mt-1" value={form.image} onChange={set('image')} placeholder="https://..." />
      </label>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Tags (pisahkan dengan koma)
          <input className="input-field mt-1" value={form.tags} onChange={set('tags')} placeholder="Pemula, 3 Hari/Minggu, Full Body" />
        </label>
        <label className="block space-y-1.5 text-sm font-medium">
          Goals (pisahkan dengan koma)
          <input className="input-field mt-1" value={form.goals} onChange={set('goals')} placeholder="Kekuatan Dasar, Kebugaran Umum" />
        </label>
      </div>

      <div className="flex gap-3 pt-2">
        <button type="button" onClick={onCancel} className="btn-secondary flex-1 justify-center" disabled={saving}>
          <X size={15} /> Batal
        </button>
        <button type="submit" className="btn-primary flex-1 justify-center" disabled={saving}>
          {saving ? <Loader2 size={15} className="animate-spin" /> : <Save size={15} />}
          {saving ? 'Menyimpan...' : 'Simpan'}
        </button>
      </div>
    </form>
  );
}

export default function AdminPrograms() {
  const [programs, setPrograms] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [search, setSearch] = useState('');
  const [showForm, setShowForm] = useState(false);
  const [editItem, setEditItem] = useState(null);
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);

  const load = async () => {
    setLoading(true);
    try {
      setPrograms(await getPrograms());
    } catch (err) {
      setError('Gagal memuat data: ' + err.message);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { load(); }, []);

  const handleSave = async (data) => {
    setSaving(true);
    setError('');
    try {
      if (editItem) {
        await updateProgram(editItem.id, data);
        setSuccess('Program berhasil diperbarui!');
      } else {
        await createProgram(data);
        setSuccess('Program berhasil ditambahkan!');
      }
      setShowForm(false);
      setEditItem(null);
      await load();
    } catch (err) {
      setError('Gagal menyimpan: ' + err.message);
    } finally {
      setSaving(false);
      setTimeout(() => setSuccess(''), 3000);
    }
  };

  const handleDelete = async () => {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      await deleteProgram(deleteTarget.id);
      setSuccess('Program berhasil dihapus!');
      setDeleteTarget(null);
      await load();
    } catch (err) {
      setError('Gagal menghapus: ' + err.message);
    } finally {
      setDeleting(false);
      setTimeout(() => setSuccess(''), 3000);
    }
  };

  const filtered = programs.filter((p) =>
    p.name?.toLowerCase().includes(search.toLowerCase())
  );

  if (showForm) {
    return (
      <div>
        <div className="mb-6">
          <h1 className="font-heading font-black text-2xl text-text-primary">
            {editItem ? 'Edit Program' : 'Tambah Program Baru'}
          </h1>
        </div>
        {error && <div className="mb-4 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">{error}</div>}
        <div className="card p-6">
          <ProgramForm initial={editItem} onSave={handleSave} onCancel={() => { setShowForm(false); setEditItem(null); }} saving={saving} />
        </div>
      </div>
    );
  }

  return (
    <div>
      <div className="mb-6 flex flex-wrap items-center gap-4">
        <div>
          <h1 className="font-heading font-black text-2xl text-text-primary flex items-center gap-2">
            <ClipboardList size={22} className="text-blue-400" /> Kelola Program
          </h1>
          <p className="text-text-secondary text-sm mt-1">{programs.length} program terdaftar</p>
        </div>
        <button onClick={() => { setShowForm(true); setEditItem(null); }} className="btn-primary ml-auto">
          <Plus size={16} /> Tambah Program
        </button>
      </div>

      {error && <div className="mb-4 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">{error}</div>}
      {success && <div className="mb-4 rounded-xl border border-accent/30 bg-accent/10 px-4 py-3 text-sm text-accent font-medium">✓ {success}</div>}

      <div className="relative mb-5">
        <Search size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted" />
        <input className="input-field pl-10" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari nama program..." />
      </div>

      <div className="card overflow-hidden">
        {loading ? (
          <div className="flex items-center justify-center py-20"><Loader2 size={28} className="animate-spin text-accent" /></div>
        ) : filtered.length === 0 ? (
          <div className="flex flex-col items-center justify-center gap-3 py-20 text-text-muted">
            <ClipboardList size={40} className="opacity-30" />
            <p className="text-sm">{search ? 'Tidak ada hasil' : 'Belum ada program.'}</p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-border bg-bg-secondary/50">
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary">Program</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden md:table-cell">Tingkat</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden sm:table-cell">Jadwal</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden lg:table-cell">Durasi</th>
                  <th className="px-4 py-3 text-right font-semibold text-text-secondary">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {filtered.map((p, i) => (
                  <tr key={p.id} className={`border-b border-border/40 hover:bg-bg-secondary/30 ${i % 2 === 0 ? '' : 'bg-bg-secondary/10'}`}>
                    <td className="px-4 py-3">
                      <p className="font-semibold text-text-primary">{p.name}</p>
                      {p.subtitle && <p className="text-xs text-text-muted truncate max-w-xs">{p.subtitle}</p>}
                    </td>
                    <td className="px-4 py-3 hidden md:table-cell">
                      <span className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                        p.difficulty === 'beginner' ? 'bg-accent/10 text-accent border border-accent/20' :
                        p.difficulty === 'intermediate' ? 'bg-blue-400/10 text-blue-400 border border-blue-400/20' :
                        'bg-orange-400/10 text-orange-400 border border-orange-400/20'
                      }`}>
                        {p.difficultyLabel}
                      </span>
                    </td>
                    <td className="px-4 py-3 hidden sm:table-cell text-text-secondary">{p.daysPerWeek} hari/minggu</td>
                    <td className="px-4 py-3 hidden lg:table-cell text-text-secondary">{p.totalWeeks} minggu</td>
                    <td className="px-4 py-3 text-right">
                      <div className="flex items-center justify-end gap-2">
                        <button onClick={() => { setEditItem(p); setShowForm(true); }} className="rounded-lg border border-border p-1.5 text-text-secondary hover:border-accent/30 hover:text-accent transition-colors">
                          <Pencil size={14} />
                        </button>
                        <button onClick={() => setDeleteTarget(p)} className="rounded-lg border border-border p-1.5 text-text-secondary hover:border-error/30 hover:text-error transition-colors">
                          <Trash2 size={14} />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <DeleteConfirmModal isOpen={!!deleteTarget} onClose={() => setDeleteTarget(null)} onConfirm={handleDelete} loading={deleting} itemName={deleteTarget?.name} />
    </div>
  );
}

