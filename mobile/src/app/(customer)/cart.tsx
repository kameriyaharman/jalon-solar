import { useCallback, useState } from 'react';
import { Alert, Image, Pressable, Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C, money } from '../../lib/theme';
import { Btn, Card, Chips, Empty, Field, H1, H2, KV, Mut, Row, Screen } from '../../components/ui';

export default function Cart() {
  const { t, lang, cart, setQty, clearCart, user } = useSession();
  const [addresses, setAddresses] = useState<any[]>([]);
  const [addrId, setAddrId] = useState<number | null>(null);
  const [a, setA] = useState({ name: user?.name || '', line: '', city: user?.city || '', pincode: user?.pincode || '' });
  const [pay, setPay] = useState('cod');
  const [gstin, setGstin] = useState('');
  const [busy, setBusy] = useState(false);
  useFocusEffect(useCallback(() => { api('/api/addresses').then(r => { setAddresses(r.addresses); if (r.addresses[0]) setAddrId(r.addresses[0].id); }).catch(() => {}); }, []));
  const sub = cart.reduce((s, l) => s + l.price * l.qty, 0);
  const delivery = sub >= 25000 ? 0 : sub > 0 ? 350 : 0;
  const place = async () => {
    if (!addrId && (!a.name || !a.line || a.pincode.length !== 6)) return Alert.alert('', lang === 'hi' ? 'पता पूरा भरें' : 'Fill the full address');
    setBusy(true);
    try {
      const r = await api('/api/orders', { body: { items: cart.map(l => ({ product_id: l.id, qty: l.qty })), address_id: addrId || undefined, address: addrId ? undefined : { ...a, mobile: user?.mobile }, payment_method: pay, gstin: gstin || undefined } });
      if (!addrId) api('/api/addresses', { body: { ...a, mobile: user?.mobile } }).catch(() => {});
      clearCart();
      Alert.alert('✓', `${lang === 'hi' ? 'ऑर्डर हो गया' : 'Order placed'}: ${r.order.order_no}`, [{ text: 'OK', onPress: () => router.push(`/order/${r.order.id}`) }]);
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };
  if (!cart.length) return <Screen><H1>{t('cart')}</H1><Empty text={t('empty_cart')} /><Btn title={t('shop')} onPress={() => router.push('/(customer)/shop')} /></Screen>;
  return (
    <Screen>
      <H1>{t('cart')}</H1>
      {cart.map(l => (
        <Card key={l.id}><Row>
          {l.image ? <Image source={{ uri: l.image }} style={{ width: 56, height: 56 }} resizeMode="contain" /> : null}
          <View style={{ flex: 1 }}><Text style={{ fontWeight: '700' }}>{l.name}</Text><Text style={{ fontWeight: '800', marginTop: 2 }}>{money(l.price * l.qty)}</Text></View>
          <Row style={{ gap: 6 }}><Pressable onPress={() => setQty(l.id, l.qty - 1)}><Text style={{ fontSize: 22, paddingHorizontal: 8 }}>−</Text></Pressable><Text style={{ fontWeight: '800' }}>{l.qty}</Text><Pressable onPress={() => setQty(l.id, l.qty + 1)}><Text style={{ fontSize: 22, paddingHorizontal: 8 }}>+</Text></Pressable></Row>
        </Row></Card>))}
      <H2>{t('address')}</H2>
      {addresses.length > 0 && <Chips value={String(addrId ?? 'new')} onChange={k => setAddrId(k === 'new' ? null : Number(k))} items={[...addresses.map(x => ({ key: String(x.id), label: `${x.label}: ${x.line.slice(0, 18)}` })), { key: 'new', label: '+ New' }]} />}
      {!addrId && <Card>
        <Field label={t('name')} value={a.name} onChangeText={v => setA({ ...a, name: v })} />
        <Field label={t('address')} value={a.line} onChangeText={v => setA({ ...a, line: v })} />
        <Row style={{ gap: 10 }}><View style={{ flex: 1 }}><Field label={t('city')} value={a.city} onChangeText={v => setA({ ...a, city: v })} /></View><View style={{ flex: 1 }}><Field label={t('pincode')} value={a.pincode} keyboardType="number-pad" maxLength={6} onChangeText={v => setA({ ...a, pincode: v })} /></View></Row>
      </Card>}
      <Field label={lang === 'hi' ? 'GSTIN (वैकल्पिक)' : 'GSTIN (optional)'} value={gstin} onChangeText={setGstin} autoCapitalize="characters" />
      <H2>{lang === 'hi' ? 'भुगतान' : 'Payment'}</H2>
      <Chips value={pay} onChange={setPay} items={[{ key: 'cod', label: 'Cash on delivery' }, { key: 'upi', label: 'UPI' }, { key: 'card', label: 'Card' }]} />
      {pay !== 'cod' && <Mut style={{ marginBottom: 8 }}>{lang === 'hi' ? 'ऑनलाइन भुगतान का लिंक ऑर्डर के बाद मिलेगा।' : 'Online payment link is shared after the order.'}</Mut>}
      <Card><KV k="Subtotal" v={money(sub)} /><KV k={t('delivery')} v={delivery ? money(delivery) : t('free')} /><KV k={t('total')} v={money(sub + delivery)} bold /></Card>
      <Btn title={`${t('place_order')} · ${money(sub + delivery)}`} onPress={place} loading={busy} />
    </Screen>
  );
}
