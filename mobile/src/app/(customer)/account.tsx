import { Text } from 'react-native';
import { router } from 'expo-router';
import { useSession } from '../../lib/session';
import { AccountCommon } from '../../components/AccountCommon';
import { Card, Screen } from '../../components/ui';
import { WARRANTY_ONLY } from '../../lib/variant';

export default function CustomerAccount() {
  const { t, lang } = useSession();
  const all = [['📦', t('orders'), '/orders'], ['🔧', lang === 'hi' ? 'मेरी शिकायतें' : 'My complaints', '/complaint'], ['🧮', t('calculator'), '/calculator'], ['🛡', t('register_product'), '/register-device']] as const;
  const links = WARRANTY_ONLY ? all.filter(l => l[2] === '/complaint' || l[2] === '/register-device') : all;
  return (
    <Screen>
      <AccountCommon>
        <Card>{links.map(([ic, l, href]) => <Text key={href} onPress={() => router.push(href as any)} style={{ paddingVertical: 10, fontSize: 15, fontWeight: '600' }}>{ic}  {l}  ›</Text>)}</Card>
      </AccountCommon>
    </Screen>
  );
}
