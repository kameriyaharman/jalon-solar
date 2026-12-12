import { useCallback, useState } from 'react';
import { Alert, Text, View } from 'react-native';
import { Stack, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C, fmtDate, money } from '../../lib/theme';
import { Btn, Card, Field, H2, KV, Loading, Mut, Row, Screen } from '../../components/ui';

const STEPS = [['placed', 'Order placed', 'ऑर्डर हुआ'], ['packed', 'Packed', 'पैक हुआ'], ['shipped', 'Shipped', 'भेजा गया'], ['out_for_delivery', 'Out for delivery', 'डिलीवरी पर'], ['delivered', 'Delivered', 'डिलीवर हुआ']];
export default function OrderDetail() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { lang } = useSession();
  const [o, setO] = useState<any>(null);
  const [slot, setSlot] = useState('');
  const load = useCallback(() => { api(`/api/orders/${id}`).then(r => { setO(r.order); setSlot(r.order.installation_slot || ''); }).catch(e => Alert.alert('', e.message)); }, [id]);
  useFocusEffect(useCallback(() => { load(); }, [load]));
  if (!o) return <Screen><Loading /></Screen>;
  const reached = STEPS.findIndex(s => s[0] === o.status);
  return (
    <Screen>
      <Stack.Screen options={{ title: o.order_no }} />
      <Card>
        {o.status === 'cancelled' ? <Text style={{ color: C.red, fontWeight: '800' }}>Cancelled</Text> : STEPS.map((s, i) => {
          const ev = (o.events || []).find((e: any) => e.status === s[0]);
          return <Row key={s[0]} style={{ paddingVertical: 6 }}>
            <View style={{ width: 22, height: 22, borderRadius: 11, backgroundColor: i <= reached ? C.g600 : '#fff', borderWidth: 2, borderColor: i <= reached ? C.g600 : C.line, alignItems: 'center', justifyContent: 'center' }}><Text style={{ color: '#fff', fontSize: 11 }}>{i <= reached ? '✓' : ''}</Text></View>
            <View><Text style={{ fontWeight: '700' }}>{lang === 'hi' ? s[2] : s[1]}</Text>{ev && <Mut>{fmtDate(ev.created_at)}</Mut>}</View></Row>;
        })}
        {o.awb ? <Mut style={{ marginTop: 6 }}>AWB {o.awb}{o.expected_delivery ? ' · ETA ' + fmtDate(o.expected_delivery) : ''}</Mut> : null}
      </Card>
      <Card>{o.items.map((i: any, k: number) => <KV key={k} k={`${i.name} × ${i.qty}`} v={money(i.line_total)} />)}<KV k={lang === 'hi' ? 'डिलीवरी' : 'Delivery'} v={o.delivery_charge ? money(o.delivery_charge) : 'Free'} /><KV k="Total" v={money(o.total)} bold />
        <Mut style={{ marginTop: 8 }}>{o.ship_name} · {o.ship_address} {o.ship_pincode}{'\n'}{String(o.payment_method).toUpperCase()} · {o.payment_status}</Mut></Card>
      <H2>🛠 {lang === 'hi' ? 'इंस्टॉलेशन बुक करें' : 'Book installation'}</H2>
      <Field value={slot} onChangeText={setSlot} placeholder="16 Dec · 10 AM – 1 PM" />
      <Btn title={lang === 'hi' ? 'बुक करें' : 'Book'} onPress={async () => { try { await api(`/api/orders/${id}/installation`, { body: { slot } }); Alert.alert('✓', lang === 'hi' ? 'इंस्टॉलेशन बुक हो गया' : 'Installation booked'); load(); } catch (e: any) { Alert.alert('', e.message); } }} disabled={!slot} />
    </Screen>
  );
}
