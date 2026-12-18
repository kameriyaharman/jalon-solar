import { Text, View } from 'react-native';
import { C } from '../lib/theme';

/** "JALON SOLAR ENERGY INDIA CO." + "E-Warranty Card" banner — client asked for it written big on every warranty page. */
export function EwcHeader({ page, sub }: { page?: string; sub?: string }) {
  return (
    <View style={{ backgroundColor: C.g800, borderRadius: 16, paddingVertical: 12, paddingHorizontal: 16, marginBottom: 12 }}>
      <Text numberOfLines={1} adjustsFontSizeToFit style={{ color: '#fde68a', fontSize: 20, fontWeight: '900', letterSpacing: 1 }}>JALON SOLAR ENERGY INDIA CO.</Text>
      <Text style={{ color: '#fff', fontSize: 26, fontWeight: '900', letterSpacing: 1 }}>E-WARRANTY CARD</Text>
      <Text style={{ color: '#bbf7d0', fontSize: 16, fontWeight: '800' }}>ई-वारंटी कार्ड{page ? `  ·  ${page}` : ''}</Text>
      {sub ? <Text style={{ color: '#d1fae5', marginTop: 2 }}>{sub}</Text> : null}
    </View>
  );
}
