import { useEffect, useState } from 'react';
import { Image, Linking, Pressable, Text, View } from 'react-native';
import { router } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C } from '../../lib/theme';
import { Card, H1, H2, Kicker, Mut, Row, Screen } from '../../components/ui';
import { ProductCard } from '../../components/ProductCard';

export default function Home() {
  const { user, t, lang, config } = useSession();
  const [cats, setCats] = useState<any[]>([]);
  const [best, setBest] = useState<any[]>([]);
  useEffect(() => {
    api('/api/categories').then(r => setCats(r.categories)).catch(() => {});
    api('/api/products', { query: { category: 'inverters', bestseller: 1 } }).then(r => setBest(r.products.slice(0, 4))).catch(() => {});
  }, []);
  const quick = [
    { ic: '🧮', l: t('calculator'), go: () => router.push('/calculator') },
    { ic: '🛡', l: t('register_product'), go: () => router.push('/register-device') },
    { ic: '🔧', l: t('complaint'), go: () => router.push('/complaint') },
    { ic: '☎', l: t('call'), go: () => Linking.openURL('tel:' + String(config?.company?.toll_free || '18005704555').replace(/\s/g, '')) },
  ];
  return (
    <Screen>
      <Row style={{ justifyContent: 'space-between', marginBottom: 10 }}>
        <Row><Image source={require('../../../assets/icon.png')} style={{ width: 40, height: 40, borderRadius: 20 }} /><View><Text style={{ fontWeight: '800', color: C.g900 }}>JALON</Text><Text style={{ fontSize: 10, color: C.g700, letterSpacing: 2, fontWeight: '700' }}>SOLAR ENERGY</Text></View></Row>
        <Pressable onPress={() => router.push('/(customer)/shop')}><Text style={{ fontSize: 22 }}>🔍</Text></Pressable>
      </Row>
      <View style={{ backgroundColor: C.g800, borderRadius: 22, padding: 18, marginBottom: 14 }}>
        <Text style={{ color: '#bbf7d0', fontWeight: '800', fontSize: 11, letterSpacing: 1.5 }}>SOLAR + BATTERY + GRID</Text>
        <Text style={{ color: '#fff', fontSize: 24, fontWeight: '800', marginVertical: 6 }}>{lang === 'hi' ? 'बिजली जो कभी न जाए' : 'Power that never switches off'}</Text>
        <Text style={{ color: '#d1fae5' }}>{lang === 'hi' ? `नमस्ते ${user?.name || ''} — 1.5 से 12 KW हाइब्रिड इन्वर्टर, इनबिल्ट MPPT` : `Hi ${user?.name || ''} — 1.5 to 12 KW hybrid inverters with inbuilt MPPT`}</Text>
      </View>
      <Row style={{ gap: 8, marginBottom: 6 }}>
        {quick.map(q => <Card key={q.l} onPress={q.go} style={{ flex: 1, alignItems: 'center', padding: 10 }}><Text style={{ fontSize: 22 }}>{q.ic}</Text><Text style={{ fontSize: 11, fontWeight: '700', textAlign: 'center', marginTop: 4 }}>{q.l}</Text></Card>)}
      </Row>
      <Kicker>{lang === 'hi' ? 'कैटेगरी' : 'SHOP BY CATEGORY'}</Kicker>
      <Row style={{ flexWrap: 'wrap', gap: 8, marginBottom: 10 }}>
        {cats.map(c => <Card key={c.slug} onPress={() => router.push({ pathname: '/(customer)/shop', params: { category: c.slug } })} style={{ width: '48%', padding: 12, marginBottom: 0 }}>
          {c.image ? <Image source={{ uri: c.image }} style={{ height: 70 }} resizeMode="contain" /> : null}
          <Text style={{ fontWeight: '700', marginTop: 6 }}>{lang === 'hi' ? c.name_hi || c.name : c.name}</Text><Mut>{c.product_count} {lang === 'hi' ? 'प्रोडक्ट' : 'products'}</Mut></Card>)}
      </Row>
      <H2 style={{ marginTop: 8 }}>{lang === 'hi' ? 'बेस्टसेलर' : 'Bestsellers'}</H2>
      <Row style={{ flexWrap: 'wrap', justifyContent: 'space-between' }}>{best.map(p => <ProductCard key={p.id} p={p} />)}</Row>
    </Screen>
  );
}
