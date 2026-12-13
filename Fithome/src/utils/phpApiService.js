
/**
 * phpApiService.js
 * Layanan API React Frontend ke Backend PHP FitHome.
 */

const API_BASE_URL = (
  import.meta.env.VITE_PHP_API_URL || 'https://saibara.tail8d9ed.ts.net/fithome/api'
).replace(/\/+$/, '');

/**
 * Helper request fetch terstandarisasi.
 * Mendukung JSON dan FormData.
 */
async function request(endpoint, options = {}) {
  const isFormData = options.body instanceof FormData;

  const headers = {
    ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
    ...options.headers,
  };

  // Browser harus menentukan Content-Type dan boundary untuk FormData.
  if (isFormData) {
    delete headers['Content-Type'];
    delete headers['content-type'];
  }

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

/**
 * Mengubah data latihan menjadi FormData jika terdapat file gambar.
 * Data tanpa file tetap dikirim sebagai JSON.
 */
function prepareExerciseData(data) {
  if (!(data.image instanceof File)) {
    return {
      body: JSON.stringify(data),
    };
  }

  const formData = new FormData();

  Object.entries(data).forEach(([key, value]) => {
    if (value === null || value === undefined) return;

    if (key === 'image' && value instanceof File) {
      formData.append('image', value);
    } else if (typeof value === 'object') {
      formData.append(key, JSON.stringify(value));
    } else {
      formData.append(key, String(value));
    }
  });

  return { body: formData };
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
    ...prepareExerciseData(data),
  });
}

export async function updateExercise(id, data) {
  const prepared = prepareExerciseData(data);

  if (prepared.body instanceof FormData) {
    prepared.body.append('_method', 'PUT');

    return request(
      `/exercises/detail.php?id=${encodeURIComponent(id)}`,
      {
        method: 'POST',
        ...prepared,
      }
    );
  }

  return request(
    `/exercises/detail.php?id=${encodeURIComponent(id)}`,
    {
      method: 'PUT',
      ...prepared,
    }
  );
}

export async function deleteExercise(id) {
  return request(`/exercises/detail.php?id=${encodeURIComponent(id)}`, {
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
  return request(`/articles/detail.php?id=${encodeURIComponent(id)}`, {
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

export async function updateProfileName(name, csrfToken) {
  return request('/auth/me.php', {
    method: 'POST',
    cache: 'no-store',
    headers: {
      'X-CSRF-Token': csrfToken,
    },
    body: JSON.stringify({ name }),
  });
}


export async function logoutUser() {
  return request('/auth/logout.php', {
    method: 'POST',
    cache: 'no-store',
  });
}
