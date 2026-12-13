
import { useEffect, useState } from 'react';
import {
  Plus,
  Pencil,
  Trash2,
  Search,
  Dumbbell,
  X,
  Save,
  Loader2,
  ImagePlus,
} from 'lucide-react';
import {
  getExercises,
  createExercise,
  updateExercise,
  deleteExercise,
} from '../../utils/adminService';
import DeleteConfirmModal from '../../components/admin/DeleteConfirmModal';

const API_ORIGIN = 'https://saibara.tail8d9ed.ts.net/fithome/';

const DIFFICULTY_OPTIONS = [
  { value: 'beginner', label: 'Pemula' },
  { value: 'intermediate', label: 'Menengah' },
  { value: 'advanced', label: 'Lanjutan' },
];

const MUSCLE_GROUP_OPTIONS = [
  { value: 'chest', label: 'Dada' },
  { value: 'back', label: 'Punggung' },
  { value: 'shoulders', label: 'Bahu' },
  { value: 'arms', label: 'Lengan' },
  { value: 'core', label: 'Inti (Core)' },
  { value: 'legs', label: 'Kaki' },
  { value: 'glutes', label: 'Bokong' },
  { value: 'cardio', label: 'Kardio' },
];

const emptyForm = {
  name: '',
  nameId: '',
  slug: '',
  muscleGroup: 'chest',
  muscleGroupLabel: 'Dada',
  difficulty: 'beginner',
  difficultyLabel: 'Pemula',
  equipment: 'none',
  equipmentLabel: 'Tanpa Alat',
  sets: 3,
  reps: '10–12',
  restSeconds: 60,
  duration: '8–10 menit',
  image: '',
  description: '',
  instructions: '',
  commonMistakes: '',
  tips: '',
};

function getImageUrl(image) {
  if (!image) return '';

  if (/^https?:\/\//i.test(image) || image.startsWith('data:') || image.startsWith('blob:')) {
    return image;
  }

  return API_ORIGIN + image.replace(/^\/+/, '');
}

function ExerciseForm({ initial, onSave, onCancel, saving }) {
  const [form, setForm] = useState(initial || emptyForm);
  const [imageFile, setImageFile] = useState(null);
  const [preview, setPreview] = useState(getImageUrl(initial?.image));

  useEffect(() => {
    return () => {
      if (preview?.startsWith('blob:')) {
        URL.revokeObjectURL(preview);
      }
    };
  }, [preview]);

  const set = (field) => (e) => {
    const val = e.target.value;

    setForm((prev) => {
      const updated = { ...prev, [field]: val };

      if (field === 'muscleGroup') {
        const opt = MUSCLE_GROUP_OPTIONS.find((o) => o.value === val);
        updated.muscleGroupLabel = opt?.label || val;
      }

      if (field === 'difficulty') {
        const opt = DIFFICULTY_OPTIONS.find((o) => o.value === val);
        updated.difficultyLabel = opt?.label || val;
      }

      return updated;
    });
  };

  const handleImageChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!allowedTypes.includes(file.type)) {
      alert('Format gambar harus JPG, PNG, atau WEBP.');
      e.target.value = '';
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      alert('Ukuran gambar maksimal 5 MB.');
      e.target.value = '';
      return;
    }

    setImageFile(file);
    setPreview(URL.createObjectURL(file));
  };

  const handleSubmit = (e) => {
    e.preventDefault();

    const payload = {
      ...form,
      image: imageFile || form.image || '',
      sets: Number(form.sets),
      restSeconds: Number(form.restSeconds),
      instructions: form.instructions
        ? form.instructions.split('\n').map((s) => s.trim()).filter(Boolean)
        : [],
      commonMistakes: form.commonMistakes
        ? form.commonMistakes.split('\n').map((s) => s.trim()).filter(Boolean)
        : [],
      tips: form.tips
        ? form.tips.split('\n').map((s) => s.trim()).filter(Boolean)
        : [],
    };

    onSave(payload);
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-5">
      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Nama Latihan (EN)
          <input
            className="input-field mt-1"
            value={form.name}
            onChange={set('name')}
            placeholder="Push-Up"
            required
          />
        </label>

        <label className="block space-y-1.5 text-sm font-medium">
          Nama Latihan (ID)
          <input
            className="input-field mt-1"
            value={form.nameId}
            onChange={set('nameId')}
            placeholder="Push-Up"
          />
        </label>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Slug (URL)
          <input
            className="input-field mt-1"
            value={form.slug}
            onChange={set('slug')}
            placeholder="push-up"
            required
          />
        </label>

        <div className="space-y-2 text-sm font-medium">
          <label htmlFor="exercise-image" className="block">
            Gambar Latihan
          </label>

          <label
            htmlFor="exercise-image"
            className="flex items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-bg-secondary/40 px-4 py-4 cursor-pointer hover:border-accent transition-colors"
          >
            <ImagePlus size={19} className="text-accent" />
            <span className="text-text-secondary">
              {imageFile ? imageFile.name : 'Pilih gambar dari komputer'}
            </span>
          </label>

          <input
            id="exercise-image"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            onChange={handleImageChange}
            className="hidden"
          />

          <p className="text-xs text-text-muted font-normal">
            JPG, PNG, atau WEBP. Maksimal 5 MB.
          </p>

          {preview && (
            <div className="relative w-full max-w-xs">
              <img
                src={preview}
                alt="Preview gambar latihan"
                className="w-full h-40 object-cover rounded-xl border border-border"
                onError={(e) => {
                  e.currentTarget.style.display = 'none';
                }}
              />
              <button
                type="button"
                onClick={() => {
                  setImageFile(null);
                  setForm((prev) => ({ ...prev, image: '' }));
                  setPreview('');
                  const input = document.getElementById('exercise-image');
                  if (input) input.value = '';
                }}
                className="absolute top-2 right-2 rounded-full bg-black/70 text-white p-1.5"
                title="Hapus gambar pilihan"
              >
                <X size={14} />
              </button>
            </div>
          )}
        </div>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Kelompok Otot
          <select className="input-field mt-1" value={form.muscleGroup} onChange={set('muscleGroup')}>
            {MUSCLE_GROUP_OPTIONS.map((o) => (
              <option key={o.value} value={o.value}>{o.label}</option>
            ))}
          </select>
        </label>

        <label className="block space-y-1.5 text-sm font-medium">
          Tingkat Kesulitan
          <select className="input-field mt-1" value={form.difficulty} onChange={set('difficulty')}>
            {DIFFICULTY_OPTIONS.map((o) => (
              <option key={o.value} value={o.value}>{o.label}</option>
            ))}
          </select>
        </label>

        <label className="block space-y-1.5 text-sm font-medium">
          Peralatan
          <input
            className="input-field mt-1"
            value={form.equipmentLabel}
            onChange={set('equipmentLabel')}
            placeholder="Tanpa Alat"
          />
        </label>
      </div>

      <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <label className="block space-y-1.5 text-sm font-medium">
          Set
          <input className="input-field mt-1" type="number" min="1" value={form.sets} onChange={set('sets')} />
        </label>

        <label className="block space-y-1.5 text-sm font-medium">
          Reps
          <input className="input-field mt-1" value={form.reps} onChange={set('reps')} placeholder="10–12" />
        </label>

        <label className="block space-y-1.5 text-sm font-medium">
          Istirahat (det)
          <input className="input-field mt-1" type="number" min="0" value={form.restSeconds} onChange={set('restSeconds')} />
        </label>

        <label className="block space-y-1.5 text-sm font-medium">
          Durasi
          <input className="input-field mt-1" value={form.duration} onChange={set('duration')} placeholder="8–10 menit" />
        </label>
      </div>

      <label className="block space-y-1.5 text-sm font-medium">
        Deskripsi Singkat
        <textarea
          className="input-field mt-1 min-h-[70px] resize-y"
          value={form.description}
          onChange={set('description')}
          placeholder="Deskripsi singkat latihan..."
          required
        />
      </label>

      <label className="block space-y-1.5 text-sm font-medium">
        Instruksi (satu per baris)
        <textarea
          className="input-field mt-1 min-h-[100px] resize-y font-mono text-xs"
          value={form.instructions}
          onChange={set('instructions')}
          placeholder={'Langkah pertama...\nLangkah kedua...\nLangkah ketiga...'}
        />
      </label>

      <label className="block space-y-1.5 text-sm font-medium">
        Kesalahan Umum (satu per baris)
        <textarea
          className="input-field mt-1 min-h-[80px] resize-y font-mono text-xs"
          value={form.commonMistakes}
          onChange={set('commonMistakes')}
          placeholder={'Kesalahan pertama...\nKesalahan kedua...'}
        />
      </label>

      <label className="block space-y-1.5 text-sm font-medium">
        Tips (satu per baris)
        <textarea
          className="input-field mt-1 min-h-[80px] resize-y font-mono text-xs"
          value={form.tips}
          onChange={set('tips')}
          placeholder={'Tip pertama...\nTip kedua...'}
        />
      </label>

      <div className="flex gap-3 pt-2">
        <button
          type="button"
          onClick={onCancel}
          className="btn-secondary flex-1 justify-center"
          disabled={saving}
        >
          <X size={15} /> Batal
        </button>

        <button
          type="submit"
          className="btn-primary flex-1 justify-center"
          disabled={saving}
        >
          {saving ? <Loader2 size={15} className="animate-spin" /> : <Save size={15} />}
          {saving ? 'Menyimpan...' : 'Simpan'}
        </button>
      </div>
    </form>
  );
}

export default function AdminExercises() {
  const [exercises, setExercises] = useState([]);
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
      const data = await getExercises();
      setExercises(data);
    } catch (err) {
      setError('Gagal memuat data: ' + err.message);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
  }, []);

  const handleSave = async (data) => {
    setSaving(true);
    setError('');

    try {
      if (editItem) {
        await updateExercise(editItem.id, data);
        setSuccess('Latihan berhasil diperbarui!');
      } else {
        await createExercise(data);
        setSuccess('Latihan berhasil ditambahkan!');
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
      await deleteExercise(deleteTarget.id);
      setSuccess('Latihan berhasil dihapus!');
      setDeleteTarget(null);
      await load();
    } catch (err) {
      setError('Gagal menghapus: ' + err.message);
    } finally {
      setDeleting(false);
      setTimeout(() => setSuccess(''), 3000);
    }
  };

  const openEdit = (item) => {
    setEditItem({
      ...item,
      instructions: Array.isArray(item.instructions) ? item.instructions.join('\n') : item.instructions || '',
      commonMistakes: Array.isArray(item.commonMistakes) ? item.commonMistakes.join('\n') : item.commonMistakes || '',
      tips: Array.isArray(item.tips) ? item.tips.join('\n') : item.tips || '',
    });

    setShowForm(true);
  };

  const filtered = exercises.filter((e) =>
    e.name?.toLowerCase().includes(search.toLowerCase()) ||
    e.muscleGroupLabel?.toLowerCase().includes(search.toLowerCase())
  );

  if (showForm) {
    return (
      <div>
        <div className="mb-6">
          <h1 className="font-heading font-black text-2xl text-text-primary">
            {editItem ? 'Edit Latihan' : 'Tambah Latihan Baru'}
          </h1>
          <p className="text-text-secondary text-sm mt-1">
            {editItem ? `Memperbarui: ${editItem.name}` : 'Isi detail latihan baru'}
          </p>
        </div>

        {error && (
          <div className="mb-4 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">
            {error}
          </div>
        )}

        <div className="card p-6">
          <ExerciseForm
            key={editItem?.id || 'new-exercise'}
            initial={editItem}
            onSave={handleSave}
            onCancel={() => {
              setShowForm(false);
              setEditItem(null);
            }}
            saving={saving}
          />
        </div>
      </div>
    );
  }

  return (
    <div>
      <div className="mb-6 flex flex-wrap items-center gap-4">
        <div>
          <h1 className="font-heading font-black text-2xl text-text-primary flex items-center gap-2">
            <Dumbbell size={22} className="text-accent" /> Kelola Latihan
          </h1>
          <p className="text-text-secondary text-sm mt-1">
            {exercises.length} latihan terdaftar
          </p>
        </div>

        <button
          onClick={() => {
            setShowForm(true);
            setEditItem(null);
          }}
          className="btn-primary ml-auto"
        >
          <Plus size={16} /> Tambah Latihan
        </button>
      </div>

      {error && (
        <div className="mb-4 rounded-xl border border-error/30 bg-error/10 px-4 py-3 text-sm text-error">
          {error}
        </div>
      )}

      {success && (
        <div className="mb-4 rounded-xl border border-accent/30 bg-accent/10 px-4 py-3 text-sm text-accent font-medium">
          ✓ {success}
        </div>
      )}

      <div className="relative mb-5">
        <Search size={16} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted" />
        <input
          className="input-field pl-10"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Cari nama latihan atau kelompok otot..."
        />
      </div>

      <div className="card overflow-hidden">
        {loading ? (
          <div className="flex items-center justify-center py-20">
            <Loader2 size={28} className="animate-spin text-accent" />
          </div>
        ) : filtered.length === 0 ? (
          <div className="flex flex-col items-center justify-center gap-3 py-20 text-text-muted">
            <Dumbbell size={40} className="opacity-30" />
            <p className="text-sm">
              {search ? 'Tidak ada hasil pencarian' : 'Belum ada latihan. Tambahkan yang pertama!'}
            </p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-border bg-bg-secondary/50">
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary">Gambar</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary">Nama</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden md:table-cell">Otot</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden sm:table-cell">Tingkat</th>
                  <th className="px-4 py-3 text-left font-semibold text-text-secondary hidden lg:table-cell">Set × Reps</th>
                  <th className="px-4 py-3 text-right font-semibold text-text-secondary">Aksi</th>
                </tr>
              </thead>

              <tbody>
                {filtered.map((ex, i) => (
                  <tr
                    key={ex.id}
                    className={`border-b border-border/40 transition-colors hover:bg-bg-secondary/30 ${i % 2 === 0 ? '' : 'bg-bg-secondary/10'}`}
                  >
                    <td className="px-4 py-3">
                      {ex.image ? (
                        <img
                          src={getImageUrl(ex.image)}
                          alt={ex.name}
                          className="w-14 h-14 rounded-lg object-cover border border-border"
                          onError={(e) => {
                            e.currentTarget.style.display = 'none';
                          }}
                        />
                      ) : (
                        <div className="w-14 h-14 rounded-lg bg-bg-secondary flex items-center justify-center">
                          <ImagePlus size={20} className="text-text-muted" />
                        </div>
                      )}
                    </td>

                    <td className="px-4 py-3">
                      <div>
                        <p className="font-semibold text-text-primary">{ex.name}</p>
                        {ex.nameId && ex.nameId !== ex.name && (
                          <p className="text-xs text-text-muted">{ex.nameId}</p>
                        )}
                      </div>
                    </td>

                    <td className="px-4 py-3 hidden md:table-cell text-text-secondary">
                      {ex.muscleGroupLabel}
                    </td>

                    <td className="px-4 py-3 hidden sm:table-cell">
                      <span className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold ${ex.difficulty === 'beginner' ? 'bg-accent/10 text-accent border border-accent/20' :
                        ex.difficulty === 'intermediate' ? 'bg-blue-400/10 text-blue-400 border border-blue-400/20' :
                          'bg-orange-400/10 text-orange-400 border border-orange-400/20'
                        }`}>
                        {ex.difficultyLabel}
                      </span>
                    </td>

                    <td className="px-4 py-3 hidden lg:table-cell text-text-secondary">
                      {ex.sets} × {ex.reps}
                    </td>

                    <td className="px-4 py-3 text-right">
                      <div className="flex items-center justify-end gap-2">
                        <button
                          onClick={() => openEdit(ex)}
                          className="rounded-lg border border-border p-1.5 text-text-secondary hover:border-accent/30 hover:text-accent transition-colors"
                          title="Edit"
                        >
                          <Pencil size={14} />
                        </button>

                        <button
                          onClick={() => setDeleteTarget(ex)}
                          className="rounded-lg border border-border p-1.5 text-text-secondary hover:border-error/30 hover:text-error transition-colors"
                          title="Hapus"
                        >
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

      <DeleteConfirmModal
        isOpen={!!deleteTarget}
        onClose={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        loading={deleting}
        itemName={deleteTarget?.name}
      />
    </div>
  );
}
