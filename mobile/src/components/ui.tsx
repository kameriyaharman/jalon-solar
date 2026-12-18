import React from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, TextInput, TextInputProps, View, ViewStyle, RefreshControl } from 'react-native';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import { C } from '../lib/theme';

/** Client: "JALON SOLAR ENERGY INDIA CO." at the top of every page. Pages with the big E-Warranty banner pass brand={false}. */
function BrandBar() {
  return <Text style={{ color: C.g800, fontWeight: '900', fontSize: 15, letterSpacing: 1.5, textAlign: 'center', marginBottom: 10 }}>JALON SOLAR ENERGY INDIA CO.</Text>;
}
export function Screen({ children, scroll = true, refreshing, onRefresh, style, brand = true }: { children: React.ReactNode; scroll?: boolean; refreshing?: boolean; onRefresh?: () => void; style?: ViewStyle; brand?: boolean }) {
  const insets = useSafeAreaInsets();
  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: C.bg }} edges={['top']}>
      {scroll ? (
        <ScrollView contentContainerStyle={[{ padding: 16, paddingBottom: 40 + insets.bottom }, style]} keyboardShouldPersistTaps="handled"
          refreshControl={onRefresh ? <RefreshControl refreshing={!!refreshing} onRefresh={onRefresh} colors={[C.g700]} /> : undefined}>{brand && <BrandBar />}{children}</ScrollView>
      ) : <View style={[{ flex: 1, padding: 16, paddingBottom: 16 + insets.bottom }, style]}>{brand && <BrandBar />}{children}</View>}
    </SafeAreaView>
  );
}
export const H1 = ({ children, style }: any) => <Text style={[{ fontSize: 24, fontWeight: '800', color: C.ink, marginBottom: 6 }, style]}>{children}</Text>;
export const H2 = ({ children, style }: any) => <Text style={[{ fontSize: 17, fontWeight: '700', color: C.ink, marginBottom: 8 }, style]}>{children}</Text>;
export const Mut = ({ children, style }: any) => <Text style={[{ color: C.mut, fontSize: 13 }, style]}>{children}</Text>;
export const Kicker = ({ children }: any) => <Text style={{ color: C.g700, fontSize: 11, fontWeight: '800', letterSpacing: 1.5, marginBottom: 4 }}>{children}</Text>;

export function Card({ children, style, onPress }: { children: React.ReactNode; style?: ViewStyle | ViewStyle[]; onPress?: () => void }) {
  const st = [s.card, style as any];
  return onPress ? <Pressable onPress={onPress} style={({ pressed }) => [...st, pressed && { opacity: 0.85 }]}>{children}</Pressable> : <View style={st}>{children}</View>;
}

export function Btn({ title, onPress, kind = 'primary', loading, disabled, style, small }: { title: string; onPress?: () => void; kind?: 'primary' | 'dark' | 'outline' | 'danger' | 'wa' | 'ghost'; loading?: boolean; disabled?: boolean; style?: ViewStyle; small?: boolean }) {
  const bg = { primary: C.g700, dark: C.g900, outline: C.white, danger: C.red, wa: C.wa, ghost: 'transparent' }[kind];
  const fg = kind === 'outline' || kind === 'ghost' ? C.g700 : C.white;
  return (
    <Pressable disabled={disabled || loading} onPress={onPress}
      style={({ pressed }) => [{ backgroundColor: bg, borderRadius: 14, paddingVertical: small ? 9 : 14, paddingHorizontal: small ? 14 : 18, alignItems: 'center', justifyContent: 'center', flexDirection: 'row', borderWidth: kind === 'outline' ? 1.5 : 0, borderColor: C.g700, opacity: disabled ? 0.45 : pressed ? 0.85 : 1 }, style]}>
      {loading ? <ActivityIndicator color={fg} /> : <Text style={{ color: fg, fontWeight: '700', fontSize: small ? 13 : 15 }}>{title}</Text>}
    </Pressable>
  );
}

export function Field({ label, style, ...p }: TextInputProps & { label?: string }) {
  return (
    <View style={{ marginBottom: 12 }}>
      {label ? <Text style={{ fontSize: 13, fontWeight: '600', color: C.ink, marginBottom: 5 }}>{label}</Text> : null}
      <TextInput placeholderTextColor="#94a3b8" style={[s.input, p.multiline && { minHeight: 80, textAlignVertical: 'top' }, style]} {...p} />
    </View>
  );
}

export function Pill({ status, label }: { status: string; label?: string }) {
  const m: Record<string, [string, string]> = { verified: [C.g700, C.g100], active: [C.g700, C.g100], delivered: [C.g700, C.g100], resolved: [C.g700, C.g100], pending: [C.amber, C.amberBg], expiring: [C.amber, C.amberBg], invalid: [C.red, C.redBg], expired: [C.red, C.redBg], cancelled: [C.red, C.redBg] };
  const [fg, bg] = m[status] || [C.blue, C.blueBg];
  return <View style={{ backgroundColor: bg, borderRadius: 20, paddingHorizontal: 10, paddingVertical: 3, alignSelf: 'flex-start' }}><Text style={{ color: fg, fontSize: 12, fontWeight: '700' }}>{label || status}</Text></View>;
}

export const Row = ({ children, style }: any) => <View style={[{ flexDirection: 'row', alignItems: 'center', gap: 10 }, style]}>{children}</View>;
export const KV = ({ k, v, bold }: { k: string; v: any; bold?: boolean }) => (
  <View style={{ flexDirection: 'row', justifyContent: 'space-between', paddingVertical: 8, borderBottomWidth: 1, borderColor: C.line }}>
    <Text style={{ color: C.mut, flex: 1 }}>{k}</Text><Text style={{ fontWeight: bold ? '800' : '600', color: C.ink, flex: 1.3, textAlign: 'right' }}>{v ?? '—'}</Text>
  </View>
);
export const Loading = () => <View style={{ padding: 40, alignItems: 'center' }}><ActivityIndicator color={C.g700} size="large" /></View>;
export const Empty = ({ text }: { text: string }) => <View style={{ padding: 30, alignItems: 'center' }}><Text style={{ fontSize: 34 }}>🌤</Text><Mut style={{ marginTop: 8, textAlign: 'center' }}>{text}</Mut></View>;
export function Chips({ items, value, onChange }: { items: { key: string; label: string }[]; value: string; onChange: (k: string) => void }) {
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 12, flexGrow: 0 }} contentContainerStyle={{ gap: 8 }}>
      {items.map(i => (
        <Pressable key={i.key} onPress={() => onChange(i.key)} style={{ paddingHorizontal: 14, paddingVertical: 8, borderRadius: 20, borderWidth: 1.5, borderColor: value === i.key ? C.g700 : C.line, backgroundColor: value === i.key ? C.g50 : C.white }}>
          <Text style={{ fontWeight: '700', color: value === i.key ? C.g700 : C.ink, fontSize: 13 }}>{i.label}</Text>
        </Pressable>
      ))}
    </ScrollView>
  );
}
const s = StyleSheet.create({
  card: { backgroundColor: C.white, borderRadius: 18, padding: 16, borderWidth: 1, borderColor: C.line, marginBottom: 12 },
  input: { borderWidth: 1.5, borderColor: C.line, borderRadius: 12, paddingHorizontal: 14, paddingVertical: 11, fontSize: 15, backgroundColor: C.white, color: C.ink },
});
