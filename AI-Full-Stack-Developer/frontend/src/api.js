import { endpoints } from './endpoints.js';
import axios from 'axios';

// Semua panggilan jaringan ke REST API PHP (api/v1) lewat satu instance Axios.
const api = axios.create({
  baseURL: endpoints(import.meta.env).apiBase,
  timeout: 8000,
  headers: { Accept: 'application/json' },
});

// Ubah kegagalan jaringan menjadi pesan yang jelas untuk pengguna.
export function pesanError(err) {
  if (err.code === 'ECONNABORTED') return 'Server terlalu lama menjawab. Coba muat ulang sebentar lagi.';
  if (!err.response) return 'Tidak bisa terhubung ke server. Periksa koneksi internet, lalu coba lagi.';
  const apiMsg = err.response.data && err.response.data.error && err.response.data.error.message;
  if (apiMsg) return apiMsg;
  if (err.response.status >= 500) return 'Server sedang bermasalah. Coba lagi beberapa menit lagi.';
  return 'Permintaan gagal (kode ' + err.response.status + ').';
}

export async function getMenu() {
  const res = await api.get('/menu');
  return res.data; // { data: [...], updated_at: '...' }
}

// ---- Endpoint publik (tanpa API key, dibatasi laju per IP) ----

/** GET /health — cek server hidup. */
export async function getHealth() {
  const res = await api.get('/health');
  return res.data; // { status, service, version, time }
}

/** POST /intent — klasifikasi niat pesan. */
export async function postIntent(text) {
  const res = await api.post('/intent', { text });
  return res.data.data;
}

/** POST /sentiment — sentimen satu teks (string) atau banyak teks (array, maks. 50). */
export async function postSentiment(textOrTexts) {
  const body = Array.isArray(textOrTexts) ? { texts: textOrTexts } : { text: textOrTexts };
  const res = await api.post('/sentiment', body);
  return res.data.data;
}

