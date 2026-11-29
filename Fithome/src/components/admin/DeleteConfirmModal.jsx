// Komponen reusable untuk konfirmasi hapus data

import { Trash2, AlertTriangle } from 'lucide-react';

export default function DeleteConfirmModal({ isOpen, onClose, onConfirm, loading, itemName }) {
  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div
        className="absolute inset-0 bg-black/60 backdrop-blur-sm"
        onClick={onClose}
      />
      <div className="relative z-10 w-full max-w-sm rounded-2xl border border-border bg-bg-card p-6 shadow-2xl">
        <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-error/10 border border-error/20 mx-auto mb-4">
          <AlertTriangle size={22} className="text-error" />
        </div>
        <h3 className="font-heading font-bold text-lg text-text-primary text-center mb-2">
          Konfirmasi Hapus
        </h3>
        <p className="text-sm text-text-secondary text-center mb-6">
          Apakah kamu yakin ingin menghapus{' '}
          <span className="font-semibold text-text-primary">&quot;{itemName}&quot;</span>?
          <br />
          Tindakan ini tidak dapat dibatalkan.
        </p>
        <div className="flex gap-3">
          <button
            onClick={onClose}
            disabled={loading}
            className="btn-secondary flex-1 justify-center disabled:opacity-50"
          >
            Batal
          </button>
          <button
            onClick={onConfirm}
            disabled={loading}
            className="flex flex-1 items-center justify-center gap-2 rounded-xl bg-error px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-error/80 disabled:opacity-50"
          >
            <Trash2 size={15} />
            {loading ? 'Menghapus...' : 'Hapus'}
          </button>
        </div>
      </div>
    </div>
  );
}

