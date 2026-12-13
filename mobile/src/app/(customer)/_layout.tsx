import { Tabs } from 'expo-router/js-tabs';
import { Text } from 'react-native';
import { Redirect } from 'expo-router';
import { useSession } from '../../lib/session';
import { C } from '../../lib/theme';
import { WARRANTY_ONLY } from '../../lib/variant';

const icon = (e: string) => ({ focused }: { focused: boolean }) => <Text style={{ fontSize: 20, opacity: focused ? 1 : 0.55 }}>{e}</Text>;
export default function CustomerTabs() {
  const { user, t, cart } = useSession();
  if (!user) return <Redirect href="/login" />;
  const n = cart.reduce((s, l) => s + l.qty, 0);
  return (
    <Tabs screenOptions={{ headerShown: false, tabBarActiveTintColor: C.g700, tabBarStyle: { height: 64, paddingBottom: 8 }, tabBarLabelStyle: { fontWeight: '700' } }}>
      <Tabs.Screen name="home" options={{ title: t('home'), tabBarIcon: icon('🏠'), href: WARRANTY_ONLY ? null : undefined }} />
      <Tabs.Screen name="shop" options={{ title: t('shop'), tabBarIcon: icon('🛍'), href: WARRANTY_ONLY ? null : undefined }} />
      <Tabs.Screen name="cart" options={{ title: t('cart'), tabBarIcon: icon('🛒'), tabBarBadge: n || undefined, href: WARRANTY_ONLY ? null : undefined }} />
      <Tabs.Screen name="devices" options={{ title: t('devices'), tabBarIcon: icon('🛡') }} />
      <Tabs.Screen name="account" options={{ title: t('account'), tabBarIcon: icon('👤') }} />
    </Tabs>
  );
}
