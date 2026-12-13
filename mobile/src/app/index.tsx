import { Redirect } from 'expo-router';
import { Image, View } from 'react-native';
import { useSession } from '../lib/session';
import { Loading } from '../components/ui';
import { WARRANTY_ONLY } from '../lib/variant';

export default function Index() {
  const { ready, user } = useSession();
  if (!ready) return <View style={{ flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#fff' }}><Image source={require('../../assets/icon.png')} style={{ width: 120, height: 120 }} /><Loading /></View>;
  if (!user) return <Redirect href="/login" />;
  if (user.role === 'installer' || user.role === 'dealer') return <Redirect href="/(partner)/home" />;
  return <Redirect href={WARRANTY_ONLY ? '/(customer)/devices' : '/(customer)/home'} />;
}
