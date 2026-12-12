import Constants from 'expo-constants';
import * as SecureStore from 'expo-secure-store';

export const API_URL: string = ((Constants.expoConfig?.extra as any)?.apiUrl || 'http://10.0.2.2:8080').replace(/\/$/, '');
let token: string | null = null;
let lang: 'hi' | 'en' = 'hi';

export async function loadToken() { token = await SecureStore.getItemAsync('token'); return token; }
export async function saveToken(t: string | null) { token = t; if (t) await SecureStore.setItemAsync('token', t); else await SecureStore.deleteItemAsync('token'); }
export function setApiLang(l: 'hi' | 'en') { lang = l; }
export function getToken() { return token; }

export class ApiError extends Error { status: number; data: any; constructor(m: string, s: number, d: any) { super(m); this.status = s; this.data = d; } }

export async function api<T = any>(path: string, opts: { method?: string; body?: any; form?: FormData; raw?: BodyInit; query?: Record<string, any> } = {}): Promise<T> {
  let url = API_URL + path;
  if (opts.query) {
    const q = Object.entries(opts.query).filter(([, v]) => v !== undefined && v !== null && v !== '').map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`).join('&');
    if (q) url += (url.includes('?') ? '&' : '?') + q;
  }
  const headers: Record<string, string> = { Accept: 'application/json', 'X-Lang': lang };
  if (token) headers.Authorization = 'Bearer ' + token;
  let body: any;
  if (opts.form) body = opts.form;
  else if (opts.raw !== undefined) { body = opts.raw; headers['Content-Type'] = 'application/octet-stream'; }
  else if (opts.body !== undefined) { body = JSON.stringify(opts.body); headers['Content-Type'] = 'application/json'; }
  let res: Response;
  try {
    res = await fetch(url, { method: opts.method || (body !== undefined ? 'POST' : 'GET'), headers, body });
  } catch (e) {
    throw new ApiError(lang === 'hi' ? 'इंटरनेट कनेक्शन नहीं है / No internet' : 'No internet connection', 0, null);
  }
  let data: any = null;
  try { data = await res.json(); } catch { /* not json */ }
  if (!res.ok || !data || data.ok === false) throw new ApiError(data?.error || `Error ${res.status}`, res.status, data);
  return data as T;
}
