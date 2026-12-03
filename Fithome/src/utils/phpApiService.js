/**
 * phpApiService.js — Layanan API untuk menghubungkan React Frontend ke Backend PHP FitHome
 * Menggunakan base URL http://localhost/backend-fithome atau http://localhost:8000
 */

const API_BASE_URL = (
  import.meta.env.VITE_PHP_API_URL || 'https://saibara.tail8d9ed.ts.net/fithome/api'
).replace(/\/+$/, '');

/**
 * Helper request fetch terstandarisasi
 */
async function request(endpoint, options = {}) {
  const headers = {
    'Content-Type': 'application/json',
    ...options.headers,
  };

  const response = await fetch(`${API_BASE_URL}${endpoint}`, {
    ...options,
    headers,
    credentials: 'include',
  });

  const resJson = await response.json();

  if (!response.ok) {
    throw new Error(resJson.message || 'Terjadi kesalahan saat memproses data.');
  }

  return resJson.data;
}


// ═══════════════════════════════════════════════════════════════
// EXERCISES API
// ═══════════════════════════════════════════════════════════════
export async function getExercises(filters = {}) {
  const params = new URLSearchParams(filters).toString();
  return request(`/exercises/index.php${params ? `?${params}` : ''}`);
}

export async function getExerciseBySlug(slug) {
  return request(`/exercises/detail.php?slug=${encodeURIComponent(slug)}`);
}

export async function createExercise(data) {
  return request('/exercises/index.php', {
    method: 'POST',
    body: JSON.stringify(data),
  });
}

export async function updateExercise(id, data) {
  return request(`/exercises/detail.php?id=${id}`, {
    method: 'PUT',
    body: JSON.stringify(data),
  });
}

export async function deleteExercise(id) {
  return request(`/exercises/detail.php?id=${id}`, {
    method: 'DELETE',
  });
}

// ═══════════════════════════════════════════════════════════════
// PROGRAMS API
// ═══════════════════════════════════════════════════════════════
export async function getPrograms() {
  return request('/programs/index.php');
}

export async function getProgramById(id) {
  return request(`/programs/detail.php?id=${encodeURIComponent(id)}`);
}

export async function createProgram(data) {
  return request('/programs/index.php', {
    method: 'POST',
    body: JSON.stringify(data),
  });
}

export async function updateProgram(id, data) {
  return request(`/programs/detail.php?id=${encodeURIComponent(id)}`, {
    method: 'PUT',
    body: JSON.stringify(data),
  });
}

export async function deleteProgram(id) {
  return request(`/programs/detail.php?id=${encodeURIComponent(id)}`, {
    method: 'DELETE',
  });
}

// ═══════════════════════════════════════════════════════════════
// ARTICLES API
// ═══════════════════════════════════════════════════════════════
export async function getArticles(filters = {}) {
  const params = new URLSearchParams(filters).toString();
  return request(`/articles/index.php${params ? `?${params}` : ''}`);
}

export async function getArticleBySlug(slug) {
  return request(`/articles/detail.php?slug=${encodeURIComponent(slug)}`);
}

export async function createArticle(data) {
  return request('/articles/index.php', {
    method: 'POST',
    body: JSON.stringify(data),
  });
}

export async function updateArticle(id, data) {
  return request(`/articles/detail.php?id=${id}`, {
    method: 'PUT',
    body: JSON.stringify(data),
  });
}

export async function deleteArticle(id) {
  return request(`/articles/detail.php?id=${id}`, {
    method: 'DELETE',
  });
}

// ═══════════════════════════════════════════════════════════════
// AUTH & USERS API
// ═══════════════════════════════════════════════════════════════
export async function loginUser(email, password) {
  return request('/auth/login.php', {
    method: 'POST',
    cache: 'no-store',
    headers: {
      'Content-Type': 'text/plain',
    },
    body: JSON.stringify({ email, password }),
  });
}

export async function registerUser(name, email, password) {
  return request('/auth/register.php', {
    method: 'POST',
    cache: 'no-store',
    body: JSON.stringify({ name, email, password }),
  });
}

export async function getCurrentUser() {
  return request('/auth/me.php', {
    method: 'GET',
    cache: 'no-store',
  });
}

export async function logoutUser() {
  return request('/auth/logout.php', {
    method: 'POST',
    cache: 'no-store',
  });
}
