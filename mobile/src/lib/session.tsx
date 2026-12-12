import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import * as SecureStore from 'expo-secure-store';
import { api, loadToken, saveToken, setApiLang } from './api';
import { dict } from './i18n';

export type User = { id: number; role: 'customer' | 'dealer' | 'installer' | 'admin' | 'verifier'; name: string | null; mobile: string; email?: string | null; city?: string | null; pincode?: string | null; lang?: string; dealer?: any };
export type CartLine = { id: number; name: string; price: number; qty: number; image?: string | null };
type Ctx = {
  ready: boolean; user: User | null; lang: 'hi' | 'en'; t: (k: string) => string; setLang: (l: 'hi' | 'en') => void;
  signIn: (token: string, user: User) => Promise<void>; signOut: () => Promise<void>; refresh: () => Promise<void>;
  cart: CartLine[]; addToCart: (l: Omit<CartLine, 'qty'>, qty?: number) => void; setQty: (id: number, qty: number) => void; clearCart: () => void;
  config: any;
};
const SessionCtx = createContext<Ctx>(null as any);
export const useSession = () => useContext(SessionCtx);

export function SessionProvider({ children }: { children: React.ReactNode }) {
  const [ready, setReady] = useState(false);
  const [user, setUser] = useState<User | null>(null);
  const [lang, setLangState] = useState<'hi' | 'en'>('hi');
  const [cart, setCart] = useState<CartLine[]>([]);
  const [config, setConfig] = useState<any>(null);

  const setLang = useCallback((l: 'hi' | 'en') => { setLangState(l); setApiLang(l); SecureStore.setItemAsync('lang', l); }, []);

  useEffect(() => {
    (async () => {
      const l = (await SecureStore.getItemAsync('lang')) as 'hi' | 'en' | null;
      if (l) { setLangState(l); setApiLang(l); }
      api('/api/config').then(setConfig).catch(() => {});
      if (await loadToken()) {
        try { const r = await api('/api/me'); setUser(r.user); } catch (e: any) { if (e.status === 401) await saveToken(null); }
      }
      setReady(true);
    })();
  }, []);

  const value = useMemo<Ctx>(() => ({
    ready, user, lang, config, setLang,
    t: (k: string) => dict[lang][k] ?? dict.en[k] ?? k,
    signIn: async (token, u) => { await saveToken(token); setUser(u); },
    signOut: async () => { try { await api('/api/auth/logout', { method: 'POST', body: {} }); } catch {} await saveToken(null); setUser(null); setCart([]); },
    refresh: async () => { const r = await api('/api/me'); setUser(r.user); },
    cart,
    addToCart: (l, qty = 1) => setCart(c => { const ex = c.find(x => x.id === l.id); return ex ? c.map(x => x.id === l.id ? { ...x, qty: x.qty + qty } : x) : [...c, { ...l, qty }]; }),
    setQty: (id, qty) => setCart(c => qty <= 0 ? c.filter(x => x.id !== id) : c.map(x => x.id === id ? { ...x, qty } : x)),
    clearCart: () => setCart([]),
  }), [ready, user, lang, cart, config, setLang]);

  return <SessionCtx.Provider value={value}>{children}</SessionCtx.Provider>;
}
