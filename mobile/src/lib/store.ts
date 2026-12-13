import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';
// SecureStore on Android; localStorage when previewed in a browser.
const web = Platform.OS === 'web';
export const kv = {
  get: async (k: string) => (web ? globalThis.localStorage?.getItem(k) ?? null : SecureStore.getItemAsync(k)),
  set: async (k: string, v: string) => { if (web) globalThis.localStorage?.setItem(k, v); else await SecureStore.setItemAsync(k, v); },
  del: async (k: string) => { if (web) globalThis.localStorage?.removeItem(k); else await SecureStore.deleteItemAsync(k); },
};
