import { useEffect, useState } from 'react';
import { Alert, Text, TextInput, View } from 'react-native';
import { Stack, router } from 'expo-router';
import { api } from '../lib/api';
import { useSession } from '../lib/session';
import { C, money } from '../lib/theme';
import { Btn, Card, Loading, Mut, Row, Screen } from '../components/ui';

export default function BulkOrder() {
  const { t, lang } = useSession();
  const [items, setItems] = useState<any[] | null>(null);
  const [qty, setQty] = useState<Record<number, string>>({});
  const [busy, setBusy] = useState(false);
  useEffect(() => { api('/api/products').then(r => setItems(r.products.filter((p: any) => !p.price_on_request && p.your_price != null))).catch(() => setItems([])); }, []);
  const total = (items || []).reduce((s, p) => s + (parseInt(qty[p.id] || '0', 10) || 0) * p.your_price, 0);
  const place = async () => {
    const list = Object.entries(qty).map(([id, q]) => ({ product_id: Number(id), qty: parseInt(q, 10) || 0 })).filter(x => x.qty > 0);
    setBusy(true);
    try {
      const r = await api('/api/orders', { body: { items: list, payment_method: 'credit' } });
      Alert.alert('✓', `${lang === 'hi' ? 'ऑर्डर हो गया' : 'Order placed'}: ${r.order.order_no}`, [{ text: 'OK', onPress: () => router.replace(`/order/${r.order.id}`) }]);
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen>
      <Stack.Screen options={{ title: t('bulk_order') }} />
      <Mut style={{ marginBottom: 10 }}>{lang === 'hi' ? 'डीलर कीमत (GST सहित) · लेजर में क्रेडिट पर' : 'Dealer price (incl. GST) · billed on credit to your ledger'}</Mut>
      {items === null ? <Loading /> : items.map(p => (
        <Card key={p.id} style={{ paddingVertical: 10 }}><Row>
          <View style={{ flex: 1 }}><Text style={{ fontWeight: '700' }}>{p.name}</Text><Text><Text style={{ fontWeight: '800' }}>{money(p.your_price)}</Text>{p.mrp && p.mrp > p.your_price ? <Text style={{ color: C.mut, textDecorationLine: 'line-through' }}>  {money(p.mrp)}</Text> : null}</Text></View>
          <TextInput value={qty[p.id] || ''} onChangeText={v => setQty({ ...qty, [p.id]: v.replace(/\D/g, '') })} keyboardType="number-pad" placeholder="0" style={{ width: 64, borderWidth: 1.5, borderColor: C.line, borderRadius: 10, padding: 8, textAlign: 'center', fontWeight: '800' }} />
        </Row></Card>))}
      <Btn title={`${t('place_order')} · ${money(total)}`} onPress={place} loading={busy} disabled={total <= 0} style={{ marginTop: 8 }} />
    </Screen>
  );
}
