import { useEffect, useState } from 'react';
import { Alert, Text, View } from 'react-native';
import { Stack, router } from 'expo-router';
import { api } from '../lib/api';
import { useSession } from '../lib/session';
import { C, money } from '../lib/theme';
import { Btn, Card, KV, Mut, Row, Screen } from '../components/ui';

const APPS: [string, string, number, number][] = [['💡', 'LED bulb', 9, 8], ['🌀', 'Ceiling fan', 75, 4], ['📺', 'TV', 100, 1], ['🧊', 'Fridge', 200, 1], ['❄', 'AC 1.5 ton', 1500, 0], ['🚰', 'Water pump 1 HP', 750, 1], ['💻', 'Laptop', 80, 0], ['🧺', 'Washing machine', 500, 0]];
export default function Calculator() {
  const { t, lang, addToCart } = useSession();
  const [q, setQ] = useState(APPS.map(a => a[3]));
  const [r, setR] = useState<any>(null);
  useEffect(() => {
    const h = setTimeout(() => api('/api/calculator', { body: { appliances: APPS.map((a, i) => ({ watts: a[2], qty: q[i] })) } }).then(x => setR(x.result)).catch(() => {}), 250);
    return () => clearTimeout(h);
  }, [q]);
  return (
    <Screen>
      <Stack.Screen options={{ title: t('calculator') }} />
      <Card>
        {APPS.map((a, i) => (
          <Row key={a[1]} style={{ paddingVertical: 8, borderBottomWidth: 1, borderColor: C.line }}>
            <Text style={{ fontSize: 22 }}>{a[0]}</Text><Text style={{ flex: 1, fontWeight: '600' }}>{a[1]} <Text style={{ color: C.mut, fontSize: 12 }}>{a[2]} W</Text></Text>
            <Btn small kind="outline" title="−" onPress={() => setQ(q.map((v, k) => k === i ? Math.max(0, v - 1) : v))} />
            <Text style={{ minWidth: 26, textAlign: 'center', fontWeight: '800' }}>{q[i]}</Text>
            <Btn small kind="outline" title="+" onPress={() => setQ(q.map((v, k) => k === i ? v + 1 : v))} />
          </Row>))}
      </Card>
      {r?.recommended && <View style={{ backgroundColor: C.g900, borderRadius: 20, padding: 18 }}>
        <Text style={{ color: '#86efac', fontWeight: '800', fontSize: 11, letterSpacing: 1.5 }}>{lang === 'hi' ? 'आपके लिए सही' : 'YOUR RECOMMENDATION'}</Text>
        <Text style={{ color: '#fff', fontSize: 22, fontWeight: '800', marginVertical: 6 }}>{r.recommended.name}</Text>
        <Text style={{ color: '#bbf7d0' }}>Load {r.total_load} W + 30% margin · {money(r.recommended.your_price)}</Text>
        {[['Battery', r.battery], ['Solar panels', r.panels], ['Backup', r.backup], ['Bill saving', r.saving]].map(([k, v]) => <Row key={k} style={{ justifyContent: 'space-between', paddingVertical: 6 }}><Text style={{ color: '#bbf7d0' }}>{k}</Text><Text style={{ color: '#fff', fontWeight: '700' }}>{v}</Text></Row>)}
        <Row style={{ gap: 8, marginTop: 10 }}>
          <Btn small title={t('add_to_cart')} onPress={() => { addToCart({ id: r.recommended.id, name: r.recommended.name, price: r.recommended.your_price, image: r.recommended.image }); Alert.alert('✓', 'Added'); }} />
          <Btn small kind="outline" title="View" onPress={() => router.push(`/product/${r.recommended.slug}`)} />
        </Row>
        <Mut style={{ color: '#9fc2a9', marginTop: 8 }}>{r.note}</Mut>
      </View>}
    </Screen>
  );
}
