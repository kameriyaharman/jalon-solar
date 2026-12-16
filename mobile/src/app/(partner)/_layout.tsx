import { Tabs } from 'expo-router/js-tabs';
import { Text } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Redirect } from 'expo-router';
import { useSession } from '../../lib/session';
import { C } from '../../lib/theme';
import { WARRANTY_ONLY } from '../../lib/variant';

const icon = (e: string) => ({ focused }: { focused: boolean }) => <Text style={{ fontSize: 20, opacity: focused ? 1 : 0.55 }}>{e}</Text>;

export default function PartnerTabs() {
  // Keep the tab bar above Android's 3-button / gesture navigation bar.
  const insets = useSafeAreaInsets();
  const { user, t } = useSession();
  if (!user) return <Redirect href="/login" />;
  const dealer = user.role === 'dealer';
  return (
    <Tabs screenOptions={{ headerShown: false, tabBarActiveTintColor: C.g700, tabBarStyle: { height: 64 + insets.bottom, paddingBottom: 8 + insets.bottom }, tabBarLabelStyle: { fontWeight: '700' } }}>
      <Tabs.Screen name="home" options={{ title: t('home'), tabBarIcon: icon('🏠') }} />
      <Tabs.Screen name="registrations" options={{ title: t('registrations'), tabBarIcon: icon('🛡') }} />
      <Tabs.Screen name="business" options={{ title: t('orders'), tabBarIcon: icon('📦'), href: dealer && !WARRANTY_ONLY ? undefined : null }} />
      <Tabs.Screen name="account" options={{ title: t('account'), tabBarIcon: icon('👤') }} />
    </Tabs>
  );
}
