/**
 * Konfigurasi URL backend FitHome.
 * Production diarahkan ke server pribadi; development tetap memakai PHP lokal.
 */
const PRODUCTION_BACKEND_URL = 'https://saibara.tail8d9ed.ts.net/fithome';
const DEVELOPMENT_BACKEND_URL = 'http://localhost:8000';

const configuredApiUrl = (import.meta.env.VITE_PHP_API_URL || '').trim();
const defaultBackendUrl = import.meta.env.PROD
  ? PRODUCTION_BACKEND_URL
  : DEVELOPMENT_BACKEND_URL;

function trimTrailingSlashes(value) {
  return value.replace(/\/+$/, '');
}

let configuredUrl = configuredApiUrl ? trimTrailingSlashes(configuredApiUrl) : '';

// Cegah konfigurasi localhost yang tertinggal di Environment Variables production.
if (import.meta.env.PROD && configuredUrl) {
  try {
    const configuredHost = new URL(configuredUrl).hostname;
    if (configuredHost === 'localhost' || configuredHost === '127.0.0.1') {
      configuredUrl = '';
    }
  } catch {
    configuredUrl = '';
  }
}

// Terima URL backend root maupun URL API; normalisasi agar selalu berakhiran /api.
const normalizedConfiguredUrl = configuredUrl && /\/api$/i.test(configuredUrl)
  ? configuredUrl
  : configuredUrl
    ? `${configuredUrl}/api`
    : '';

export const API_BASE_URL = normalizedConfiguredUrl || `${defaultBackendUrl}/api`;

// URL root backend untuk SSO, file upload, dan resource publik.
export const BACKEND_URL = API_BASE_URL.replace(/\/api$/i, '');

export function backendResourceUrl(path) {
  if (!path || typeof path !== 'string') return path;
  if (/^https?:\/\//i.test(path) || path.startsWith('data:') || path.startsWith('blob:')) {
    return path;
  }
  if (path.startsWith('/')) return `${BACKEND_URL}${path}`;
  return `${BACKEND_URL}/${path}`;
}
