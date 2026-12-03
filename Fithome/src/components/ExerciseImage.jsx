/**
 * ExerciseImage — komponen gambar latihan dengan fallback placeholder otomatis.
 * Jika URL gambar gagal dimuat (tidak ada internet, Unsplash down, dsb),
 * akan tampil placeholder SVG dengan ikon & warna berdasarkan muscleGroup.
 */

import { useState } from 'react';
import { BACKEND_BASE_URL } from '../config/api';

// Warna & ikon per muscle group
const MUSCLE_CONFIG = {
  chest: { color: '#ef4444', label: 'Dada', icon: '💪' },
  back: { color: '#3b82f6', label: 'Punggung', icon: '🦾' },
  shoulders: { color: '#8b5cf6', label: 'Bahu', icon: '🏋️' },
  arms: { color: '#f59e0b', label: 'Lengan', icon: '💪' },
  legs: { color: '#10b981', label: 'Kaki', icon: '🦵' },
  core: { color: '#06b6d4', label: 'Inti', icon: '🎯' },
  cardio: { color: '#f97316', label: 'Kardio', icon: '❤️' },
  full_body: { color: '#6366f1', label: 'Full Body', icon: '🏃' },
  glutes: { color: '#ec4899', label: 'Glutes', icon: '🍑' },
  default: { color: '#6b7280', label: 'Latihan', icon: '🏋️' },
};

function Placeholder({ muscleGroup, name, className = '' }) {
  const cfg = MUSCLE_CONFIG[muscleGroup] || MUSCLE_CONFIG.default;

  return (
    <div
      className={`flex flex-col items-center justify-center w-full h-full ${className}`}
      style={{
        background: `linear-gradient(135deg, ${cfg.color}22 0%, ${cfg.color}11 100%)`,
        border: `1px solid ${cfg.color}33`,
      }}
    >
      {/* Lingkaran latar ikon */}
      <div
        className="rounded-full flex items-center justify-center mb-2 text-3xl"
        style={{
          width: '56px',
          height: '56px',
          background: `${cfg.color}22`,
          border: `2px solid ${cfg.color}44`,
        }}
      >
        {cfg.icon}
      </div>

      {/* Label otot */}
      <span
        className="text-xs font-semibold uppercase tracking-widest"
        style={{ color: cfg.color }}
      >
        {cfg.label}
      </span>

      {/* Nama latihan (opsional, jika ingin ditampilkan) */}
      {name && (
        <span className="text-[10px] text-center px-3 mt-1 text-gray-400 line-clamp-2">
          {name}
        </span>
      )}
    </div>
  );
}

/**
 * Props:
 * - src          : URL gambar (dari data latihan)
 * - alt          : teks alt
 * - muscleGroup  : string muscle group untuk warna placeholder
 * - name         : nama latihan (opsional, tampil di placeholder)
 * - className    : class tambahan untuk wrapper <div>
 * - imgClassName : class tambahan untuk tag <img>
 * - showName     : tampilkan nama latihan di placeholder (default: false)
 */
export default function ExerciseImage({
  src,
  alt,
  muscleGroup,
  name,
  className = '',
  imgClassName = 'w-full h-full object-cover',
  showName = false,
}) {
  const [failed, setFailed] = useState(false);
  const [loaded, setLoaded] = useState(false);

  // Normalisasi URL jika path lokal uploads dari backend PHP
  let imageSrc = src;
  if (imageSrc && typeof imageSrc === 'string') {
    if (imageSrc.startsWith('/uploads/')) {
      imageSrc = `${BACKEND_BASE_URL}${imageSrc}`;
    }
  }

  // Jika tidak ada src atau sudah gagal, langsung tampilkan placeholder
    if (!imageSrc || failed) {
      return (
        <div className={`relative overflow-hidden ${className}`}>
          <Placeholder muscleGroup={muscleGroup} name={showName ? name : null} />
        </div>
      );
    }

    return (
      <div className={`relative overflow-hidden ${className}`}>
        {/* Placeholder tampil dulu sampai gambar load */}
        {!loaded && (
          <div className="absolute inset-0">
            <Placeholder muscleGroup={muscleGroup} name={showName ? name : null} />
          </div>
        )}

        <img
          src={imageSrc}
          alt={alt || name}
          className={`${imgClassName} transition-opacity duration-300 ${loaded ? 'opacity-100' : 'opacity-0'}`}
          loading="lazy"
          onLoad={() => setLoaded(true)}
          onError={() => setFailed(true)}
        />
      </div>
    );
  }

