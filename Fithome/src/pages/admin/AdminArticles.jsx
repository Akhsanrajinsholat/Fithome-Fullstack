import { useEffect, useState } from 'react';
import {
  Plus,
  Pencil,
  Trash2,
  Search,
  BookOpen,
  X,
  Save,
  Loader2,
} from 'lucide-react';
import {
  getArticles,
  createArticle,
  updateArticle,
  deleteArticle,
} from '../../utils/adminService';
import DeleteConfirmModal from '../../components/admin/DeleteConfirmModal';

const CATEGORY_OPTIONS = [
  { value: 'protein', label: 'Protein' },
  { value: 'carbs', label: 'Karbohidrat' },
  { value: 'fats', label: 'Lemak' },
  { value: 'recovery', label: 'Pemulihan' },
  { value: 'nutrition', label: 'Nutrisi' },
  { value: 'workout', label: 'Latihan' },
  { value: 'lifestyle', label: 'Gaya Hidup' },
];

const emptyForm = {
  title: '',
  slug: '',
  category: 'nutrition',
  categoryLabel: 'Nutrisi',
  summary: '',
  image: '',
  readTime: '3 menit',
  content: '',
};

function ArticleForm({ initial, onSave, onCancel, saving }) {
  const [form, setForm] = useState(() => {
    if (!initial) return emptyForm;
    return {
      ...initial,
      content: Array.isArray(initial.content)
        ? initial.content.map((c) => `## ${c.heading}\n${c.body}`).join('\n\n')
        : initial.content || '',
    };
  });

  const set = (field) => (e) => {
    const val = e.target.value;
    setForm((prev) => {
      const updated = { ...prev, [field]: val };
      if (field === 'category') {
        const opt = CATEGORY_OPTIONS.find((o) => o.value === val);
        updated.categoryLabel = opt?.label || val;
      }
      return updated;
    });
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    // Parse content sebagai array sections jika menggunakan format ## heading
    let parsedContent = form.content;
    if (form.content.includes('## ')) {
      const sections = form.content.split(/^## /m).filter(Boolean);
      parsedContent = sections.map((s) => {
        const lines = s.trim().split('\n');
        const heading = lines[0].trim();
        const body = lines.slice(1).join('\n').trim();
        return { heading, body };
      });
    }
    onSave({ ...form, content: parsedContent });
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-5">
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Judul Artikel
          <input className="input-field mt-1" value={form.title} onChange={set('title')} placeholder="Judul artikel..." required />
        </label>
        <label className="block space-y-1.5 text-sm font-medium">
          Slug (URL)
          <input className="input-field mt-1" value={form.slug} onChange={set('slug')} placeholder="judul-artikel" required />
        </label>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Kategori
          <select className="input-field mt-1" value={form.category} onChange={set('category')}>
            {CATEGORY_OPTIONS.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
          </select>
        </label>
        <label className="block space-y-1.5 text-sm font-medium">
          Waktu Baca
          <input className="input-field mt-1" value={form.readTime} onChange={set('readTime')} placeholder="3 menit" />
        </label>
      </div>

      <label className="block space-y-1.5 text-sm font-medium">
        URL Gambar
        <input className="input-field mt-1" value={form.image} onChange={set('image')} placeholder="https://..." />
      </label>

      <label className="block space-y-1.5 text-sm font-medium">
        Ringkasan
        <textarea className="input-field mt-1 min-h-[70px] resize-y" value={form.summary} onChange={set('summary')} required />
      </label>

      <label className="block space-y-1.5 text-sm font-medium">
        Konten Artikel
        <span className="block text-xs text-text-muted font-normal mt-0.5 mb-1">
          Gunakan format: <code className="bg-bg-secondary px-1 rounded">## Judul Bagian</code> diikuti isi paragraf. Pisahkan bagian dengan baris kosong.
        </span>
        <textarea
          className="input-field mt-1 min-h-[200px] resize-y font-mono text-xs"
          value={form.content}
          onChange={set('content')}
          placeholder={"## Bagian Pertama\nIsi paragraf pertama...\n\n## Bagian Kedua\nIsi paragraf kedua..."}
          required
        />
      </label>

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

export default function AdminArticles() {
  const [articles, setArticles] = useState([]);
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
      setArticles(await getArticles());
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
        await updateArticle(editItem.id, data);
        setSuccess('Artikel berhasil diperbarui!');
      } else {
        await createArticle(data);
        setSuccess('Artikel berhasil ditambahkan!');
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
      await deleteArticle(deleteTarget.id);
      setSuccess('Artikel berhasil dihapus!');
      setDeleteTarget(null);
      await load();
    } catch (err) {
      setError('Gagal menghapus: ' + err.message);
    } finally {
      setDeleting(false);
      setTimeout(() => setSuccess(''), 3000);
    }
  };

  const filtered = articles.filter((a) =>
    a.title?.toLowerCase().includes(search.toLowerCase()) ||
    a.categoryLabel?.toLowerCase().includes(search.toLowerCase())
  );

  if (showForm) {
    return (
      <div>
        <div className="mb-6">
          <h1 className="font-heading font-black text-2xl text-text-primary">
            {editItem ? 'Edit Artikel' : 'Tambah Artikel Baru'}
          </h1>
        </div>
        {error && <div className="mb-4 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">{error}</div>}
        <div className="card p-6">
          <ArticleForm initial={editItem} onSave={handleSave} onCancel={() => { setShowForm(false); setEditItem(null); }} saving={saving} />
        </div>
      </div>
    );
  }

  return (
    <div>
      <div className="mb-6 flex flex-wrap items-center gap-4">
        <div>
          <h1 className="font-heading font-black text-2xl text-text-primary flex items-center gap-2">
            <BookOpen size={22} className="text-purple-400" /> Kelola Artikel
          </h1>
          <p className="text-text-secondary text-sm mt-1">{articles.length} artikel terdaftar</p>
        </div>
        <button onClick={() => { setShowForm(true); setEditItem(null); }} className="btn-primary ml-auto">
          <Plus size={16} /> Tambah Artikel
        </button>
      </div>

      {error && <div className="mb-4 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">{error}</div>}
      {success && <div className="mb-4 rounded-xl border border-accent/30 bg-accent/10 px-4 py-3 text-sm text-accent font-medium">✓ {success}</div>}

      <div className="relative mb-5">
        <Search size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted" />
        <input className="input-field pl-10" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Cari judul atau kategori..." />
      </div>

      <div className="card overflow-hidden">
        {loading ? (
          <div className="flex items-center justify-center py-20"><Loader2 size={28} className="animate-spin text-accent" /></div>
        ) : filtered.length === 0 ? (
          <div className="flex flex-col items-center justify-center gap-3 py-20 text-text-muted">
            <BookOpen size={40} className="opacity-30" />
            <p className="text-sm">{search ? 'Tidak ada hasil' : 'Belum ada artikel.'}</p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-border bg-bg-secondary/50">
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary">Judul</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden md:table-cell">Kategori</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden lg:table-cell">Waktu Baca</th>
                  <th className="px-4 py-3 text-right font-semibold text-text-secondary">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {filtered.map((a, i) => (
                  <tr key={a.id} className={`border-b border-border/40 hover:bg-bg-secondary/30 ${i % 2 === 0 ? '' : 'bg-bg-secondary/10'}`}>
                    <td className="px-4 py-3">
                      <p className="font-semibold text-text-primary">{a.title}</p>
                      {a.summary && <p className="text-xs text-text-muted truncate max-w-xs mt-0.5">{a.summary}</p>}
                    </td>
                    <td className="px-4 py-3 hidden md:table-cell">
                      <span className="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold bg-purple-400/10 text-purple-400 border border-purple-400/20">
                        {a.categoryLabel}
                      </span>
                    </td>
                    <td className="px-4 py-3 hidden lg:table-cell text-text-secondary">{a.readTime}</td>
                    <td className="px-4 py-3 text-right">
                      <div className="flex items-center justify-end gap-2">
                        <button onClick={() => { setEditItem(a); setShowForm(true); }} className="rounded-lg border border-border p-1.5 text-text-secondary hover:border-accent/30 hover:text-accent transition-colors">
                          <Pencil size={14} />
                        </button>
                        <button onClick={() => setDeleteTarget(a)} className="rounded-lg border border-border p-1.5 text-text-secondary hover:border-error/30 hover:text-error transition-colors">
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

      <DeleteConfirmModal isOpen={!!deleteTarget} onClose={() => setDeleteTarget(null)} onConfirm={handleDelete} loading={deleting} itemName={deleteTarget?.title} />
    </div>
  );
}

