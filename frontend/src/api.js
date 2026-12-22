// Konfigurasi API terpusat
const BASE = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api';

export const token = {
  get: () => localStorage.getItem('token'),
  set: (t) => localStorage.setItem('token', t),
  clear: () => localStorage.removeItem('token'),
};

export async function api(path, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' };
  if (token.get()) headers.Authorization = `Bearer ${token.get()}`;
  // FormData: biarkan browser yang mengisi Content-Type (beserta boundary)
  if (body && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(body);
  }
  let res;
  try {
    res = await fetch(BASE + path, { method, headers, body });
  } catch {
    throw new Error('Tidak bisa terhubung ke server. Cek API dan CORS.');
  }
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const err = new Error(data.errors ? Object.values(data.errors).flat().join(' ') : data.message || `Gagal (${res.status})`);
    err.status = res.status;
    throw err;
  }
  return data;
}
