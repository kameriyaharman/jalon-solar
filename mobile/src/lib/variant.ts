import Constants from 'expo-constants';
/** true in the "Jalon E-Warranty" build: installer / dealer warranty flow only. */
export const WARRANTY_ONLY = (Constants.expoConfig?.extra as any)?.variant === 'warranty';
