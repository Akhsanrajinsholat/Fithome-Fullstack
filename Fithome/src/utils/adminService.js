
/**
 * adminService.js
 * Seluruh layanan admin menggunakan PHP API dan MySQL.
 */

import {
  getExercises as phpGetExercises,
  createExercise as phpCreateExercise,
  updateExercise as phpUpdateExercise,
  deleteExercise as phpDeleteExercise,

  getPrograms as phpGetPrograms,
  createProgram as phpCreateProgram,
  updateProgram as phpUpdateProgram,
  deleteProgram as phpDeleteProgram,

  getArticles as phpGetArticles,
  createArticle as phpCreateArticle,
  updateArticle as phpUpdateArticle,
  deleteArticle as phpDeleteArticle,
} from './phpApiService';

const API_BASE_URL =
  import.meta.env.VITE_PHP_API_URL || 'https://saibara.tail8d9ed.ts.net/fithome/api/';

async function adminRequest(endpoint, options = {}) {
  const response = await fetch(`${API_BASE_URL}${endpoint}`, {
    ...options,
    headers: {
      'Content-Type': 'application/json',
      ...options.headers,
    },
    credentials: 'include',
  });

  const result = await response.json();

  if (!response.ok) {
    throw new Error(result.message || 'Gagal memproses permintaan.');
  }

  return result.data;
}

// ==================== EXERCISES ====================

export async function getExercises() {
  return phpGetExercises();
}

export async function getExerciseById(id) {
  const exercises = await getExercises();
  const exercise = exercises.find((item) => String(item.id) === String(id));

  if (!exercise) throw new Error('Latihan tidak ditemukan.');

  return exercise;
}

export async function createExercise(data) {
  return phpCreateExercise(data);
}

export async function updateExercise(id, data) {
  return phpUpdateExercise(id, data);
}

export async function deleteExercise(id) {
  return phpDeleteExercise(id);
}

// ==================== PROGRAMS ====================

export async function getPrograms() {
  return phpGetPrograms();
}

export async function createProgram(data) {
  return phpCreateProgram(data);
}

export async function updateProgram(id, data) {
  return phpUpdateProgram(id, data);
}

export async function deleteProgram(id) {
  return phpDeleteProgram(id);
}

// ==================== ARTICLES ====================

export async function getArticles() {
  return phpGetArticles();
}

export async function createArticle(data) {
  return phpCreateArticle(data);
}

export async function updateArticle(id, data) {
  return phpUpdateArticle(id, data);
}

export async function deleteArticle(id) {
  return phpDeleteArticle(id);
}

// ==================== USERS ====================

export async function getUsers() {
  const users = await adminRequest('/users/index.php');

  return users.map((user) => ({
    ...user,
    id: Number(user.id),
    displayName: user.name,
    createdAt: user.created_at,
    isAdmin: user.role === 'admin' || user.isAdmin === true,
  }));
}

export async function setAdminRole(id, isAdmin) {
  return adminRequest(`/users/detail.php?id=${encodeURIComponent(id)}`, {
    method: 'PUT',
    body: JSON.stringify({
      isAdmin,
    }),
  });
}

export async function getUserProfile(id) {
  return adminRequest(`/users/detail.php?id=${encodeURIComponent(id)}`);
}

// Tidak diperlukan lagi karena registrasi ditangani PHP.
export async function upsertUserProfile() {
  return null;
}

// ==================== DASHBOARD ====================

export async function getDashboardStats() {
  return adminRequest('/stats.php');
}
