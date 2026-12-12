import { Image, Pressable, Text, View } from 'react-native';
import { router } from 'expo-router';
import { useSession } from '../lib/session';
import { C, money } from '../lib/theme';

export function ProductCard({ p, width }: { p: any; width?: number | `${number}%` }) {
  const { t, lang, addToCart } = useSession();
  return (
    <Pressable onPress={() => router.push(`/product/${p.slug}`)} style={{ width: width ?? '48%', backgroundColor: '#fff', borderRadius: 16, borderWidth: 1, borderColor: C.line, padding: 10, marginBottom: 12 }}>
      <View style={{ backgroundColor: '#f6f8f7', borderRadius: 12, height: 120, alignItems: 'center', justifyContent: 'center' }}>
        {p.image ? <Image source={{ uri: p.image }} style={{ width: '90%', height: 110 }} resizeMode="contain" /> : <Text style={{ fontSize: 30 }}>☀</Text>}
        {p.badge ? <Text style={{ position: 'absolute', top: 6, left: 6, backgroundColor: C.g700, color: '#fff', fontSize: 10, fontWeight: '800', paddingHorizontal: 7, paddingVertical: 2, borderRadius: 8 }}>{p.badge}</Text> : null}
      </View>
      <Text numberOfLines={2} style={{ fontWeight: '700', marginTop: 8, minHeight: 36 }}>{lang === 'hi' && p.name_hi ? p.name_hi : p.name}</Text>
      <Text numberOfLines={1} style={{ color: C.mut, fontSize: 12 }}>{(lang === 'hi' ? p.tagline_hi : p.tagline) || p.capacity || ''}</Text>
      <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 6 }}>
        <Text style={{ fontWeight: '800', fontSize: 15 }}>{p.price_on_request || p.your_price == null ? t('price_on_request') : money(p.your_price)}</Text>
        {!p.price_on_request && p.your_price != null && <Pressable hitSlop={8} onPress={() => addToCart({ id: p.id, name: p.name, price: p.your_price, image: p.image })} style={{ backgroundColor: C.g900, borderRadius: 10, paddingHorizontal: 10, paddingVertical: 5 }}><Text style={{ color: '#fff', fontWeight: '800' }}>＋</Text></Pressable>}
      </View>
    </Pressable>
  );
}
