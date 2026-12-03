/**
 * Konfigurasi URL backend FitHome.
 * Production diarahkan ke server pribadi Saibara.
 */
const DEFAULT_API_BASE_URL = 'https://saibara.tail8d9ed.ts.net/fithome/api/';

const configuredApiUrl = import.meta.env.VITE_PHP_API_URL || DEFAULT_API_BASE_URL;

export const API_BASE_URL = configuredApiUrl.replace(/\/+$/, '');
export const BACKEND_BASE_URL = API_BASE_URL.replace(/\/api$/, '');
export const ADMIN_URL = `${BACKEND_BASE_URL}/admin/index.php`;
