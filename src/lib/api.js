// Lapisan AJAX/JSON ke backend Laravel (fetch API).
// Dev: Vite meneruskan /api ke http://127.0.0.1:8000 (lihat vite.config.js), jadi cookie sesi satu origin.
const BASE = import.meta.env.VITE_API_BASE || '/api';

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

let unauthorizedHandler = null;
/** Dipanggil saat sesi berakhir (401) di tengah pemakaian; diatur di main.js. */
export function onUnauthorized(fn) {
  unauthorizedHandler = fn;
}

function readCookie(name) {
  const m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
  return m ? decodeURIComponent(m[1]) : null;
}

// Laravel mengirim cookie XSRF-TOKEN pada respons GET pertama; dikembalikan sebagai header X-XSRF-TOKEN.
async function ensureCsrfCookie() {
  if (readCookie('XSRF-TOKEN')) return;
  try {
    await fetch(`${BASE}/me`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
  } catch {
    /* diabaikan: error jaringan ditangani oleh request utama */
  }
}

const FALLBACK = {
  401: 'Sesi berakhir, silakan masuk lagi.',
  403: 'Anda tidak memiliki akses ke fitur ini.',
  404: 'Data tidak ditemukan.',
  419: 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.',
  429: 'Terlalu banyak percobaan. Coba lagi sebentar lagi.',
  500: 'Terjadi kesalahan di server. Coba lagi nanti.',
};
const GENERIC_ENGLISH = /^(Too Many Attempts|Unauthenticated|Server Error|CSRF token mismatch|Page Expired)/i;

export async function request(method, path, { params, body } = {}, retried = false) {
  const url = new URL(`${BASE}${path}`, window.location.origin);
  Object.entries(params || {}).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
  });

  const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
  if (method !== 'GET') {
    await ensureCsrfCookie();
    const token = readCookie('XSRF-TOKEN');
    if (token) headers['X-XSRF-TOKEN'] = token;
  }
  if (body !== undefined) headers['Content-Type'] = 'application/json';

  let res;
  try {
    res = await fetch(url, {
      method,
      headers,
      credentials: 'same-origin',
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError('Tidak dapat terhubung ke server. Pastikan backend Laravel sedang berjalan.', 0);
  }

  let data = null;
  try {
    data = await res.json();
  } catch {
    /* respons tanpa body */
  }

  if (res.ok) return data;

  // Token CSRF kedaluwarsa: Laravel sudah mengirim cookie baru di respons ini, coba sekali lagi.
  if (res.status === 419 && !retried) return request(method, path, { params, body }, true);

  const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
  const serverMsg = data?.message && !GENERIC_ENGLISH.test(data.message) ? data.message : null;
  const message = firstError || serverMsg || FALLBACK[res.status] || `Permintaan gagal (${res.status}).`;

  if (res.status === 401 && path !== '/me' && path !== '/login' && unauthorizedHandler) unauthorizedHandler();
  throw new ApiError(message, res.status, data?.errors || {});
}

export const api = {
  get: (path, params) => request('GET', path, { params }),
  post: (path, body = {}) => request('POST', path, { body }),
  put: (path, body = {}) => request('PUT', path, { body }),
  patch: (path, body = {}) => request('PATCH', path, { body }),
};
