import { useEffect, useState } from 'react';
import { Alert, Image, Linking, Text, View } from 'react-native';
import { Stack, router, useLocalSearchParams } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C, money } from '../../lib/theme';
import { Btn, Card, H1, H2, KV, Loading, Mut, Row, Screen } from '../../components/ui';
import { ProductCard } from '../../components/ProductCard';

export default function Product() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const { t, lang, addToCart, config } = useSession();
  const [d, setD] = useState<any>(null);
  const [qty, setQty] = useState(1);
  useEffect(() => { api(`/api/products/${slug}`).then(setD).catch(e => Alert.alert('', e.message)); }, [slug]);
  if (!d) return <Screen><Loading /></Screen>;
  const p = d.product;
  const priced = !p.price_on_request && p.your_price != null;
  const add = (go: boolean) => { addToCart({ id: p.id, name: p.name, price: p.your_price, image: p.image }, qty); if (go) router.push('/(customer)/cart'); else Alert.alert('✓', lang === 'hi' ? 'कार्ट में जोड़ा गया' : 'Added to cart'); };
  return (
    <Screen>
      <Stack.Screen options={{ title: p.name }} />
      <View style={{ backgroundColor: '#fff', borderRadius: 20, height: 260, alignItems: 'center', justifyContent: 'center', borderWidth: 1, borderColor: C.line }}>
        {p.image && <Image source={{ uri: p.image }} style={{ width: '80%', height: 230 }} resizeMode="contain" />}
      </View>
      {p.badge ? <Text style={{ color: C.g700, fontWeight: '800', marginTop: 12 }}>{p.badge}</Text> : null}
      <H1 style={{ marginTop: 6 }}>{lang === 'hi' && p.name_hi ? p.name_hi : p.name}</H1>
      <Mut>{lang === 'hi' ? p.tagline_hi || p.tagline : p.tagline}</Mut>
      <Text style={{ fontSize: 26, fontWeight: '800', marginVertical: 8 }}>{priced ? money(p.your_price) : t('price_on_request')}{p.unit ? <Text style={{ fontSize: 14, color: C.mut }}> / {p.unit}</Text> : null}</Text>
      {p.dealer_price != null && p.mrp ? <Mut>MRP {money(p.mrp)} · Dealer price</Mut> : <Mut>{lang === 'hi' ? 'GST सहित' : 'Inclusive of GST'}</Mut>}
      <Row style={{ flexWrap: 'wrap', gap: 6, marginVertical: 10 }}>{(p.features || []).map((f: string) => <Text key={f} style={{ backgroundColor: C.g50, color: C.g800, paddingHorizontal: 10, paddingVertical: 5, borderRadius: 14, fontSize: 12, fontWeight: '600' }}>{f}</Text>)}</Row>
      {priced ? <>
        <Row style={{ marginBottom: 10 }}>
          <Btn small kind="outline" title="−" onPress={() => setQty(Math.max(1, qty - 1))} /><Text style={{ fontSize: 18, fontWeight: '800', minWidth: 30, textAlign: 'center' }}>{qty}</Text><Btn small kind="outline" title="+" onPress={() => setQty(qty + 1)} />
        </Row>
        <Row style={{ gap: 8 }}><Btn kind="dark" title={t('add_to_cart')} style={{ flex: 1 }} onPress={() => add(false)} /><Btn title={lang === 'hi' ? 'अभी खरीदें' : 'Buy now'} style={{ flex: 1 }} onPress={() => add(true)} /></Row>
      </> : null}
      <Btn kind="wa" title="💬 WhatsApp" style={{ marginTop: 10 }} onPress={() => Linking.openURL(`https://wa.me/${config?.company?.whatsapp || '919286800955'}?text=${encodeURIComponent('Hello, I want to know about ' + p.name)}`)} />
      <Card style={{ marginTop: 14 }}>
        <KV k={lang === 'hi' ? 'डिलीवरी' : 'Delivery'} v="3–5 days" />
        {p.warranty_months ? <KV k={lang === 'hi' ? 'वारंटी' : 'Warranty'} v={`${p.warranty_months} ${lang === 'hi' ? 'महीने' : 'months'}`} /> : null}
        {Object.entries(p.specs || {}).map(([k, v]) => <KV key={k} k={k} v={String(v)} />)}
      </Card>
      {d.related?.length > 0 && <><H2>{lang === 'hi' ? 'यह भी देखें' : 'You may also need'}</H2><Row style={{ flexWrap: 'wrap', justifyContent: 'space-between', gap: 0 }}>{d.related.slice(0, 4).map((r: any) => <ProductCard key={r.id} p={r} />)}</Row></>}
    </Screen>
  );
}
