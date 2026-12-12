import { useState } from 'react';
import { Alert, Image } from 'react-native';
import { Stack, router } from 'expo-router';
import * as ImagePicker from 'expo-image-picker';
import { api } from '../lib/api';
import { useSession } from '../lib/session';
import { Btn, Field, Mut, Row, Screen } from '../components/ui';
import { Scanner } from '../components/Scanner';
import { EwcHeader } from '../components/EwcHeader';

export default function RegisterDevice() {
  const { t, lang, user } = useSession();
  const [f, setF] = useState({ serial_no: '', purchase_date: '', dealer_name_place: '', customer_name: user?.name || '', customer_address: '', customer_pincode: user?.pincode || '' });
  const [bill, setBill] = useState<ImagePicker.ImagePickerAsset | null>(null);
  const [scan, setScan] = useState(true);
  const [busy, setBusy] = useState(false);
  const set = (k: string) => (v: string) => setF(p => ({ ...p, [k]: v }));
  const submit = async () => {
    if (!bill) return Alert.alert('', t('bill_photo'));
    setBusy(true);
    try {
      const fd = new FormData();
      Object.entries({ ...f, lang }).forEach(([k, v]) => fd.append(k, v));
      fd.append('bill_photo', { uri: bill.uri, name: bill.fileName || 'bill.jpg', type: bill.mimeType || 'image/jpeg' } as any);
      const r = await api('/api/devices/register', { form: fd });
      Alert.alert('✓', r.message, [{ text: 'OK', onPress: () => router.back() }]);
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen>
      <Stack.Screen options={{ title: 'E-Warranty Card' }} />
      <EwcHeader sub={t('register_product')} />
      <Mut style={{ marginBottom: 12 }}>{lang === 'hi' ? 'आमतौर पर इंस्टॉलर वीडियो के साथ रजिस्टर करता है। अगर नहीं हुआ है तो बिल फोटो से यहाँ करें।' : 'Usually your installer registers it with the video. If not, register here with the bill photo.'}</Mut>
      <Row style={{ alignItems: 'flex-end' }}><Field label="S.N." value={f.serial_no} onChangeText={v => set('serial_no')(v.toUpperCase())} autoCapitalize="characters" style={{ minWidth: 200 }} /><Btn small kind="outline" title="📷" onPress={() => setScan(true)} style={{ marginBottom: 12 }} /></Row>
      <Field label={lang === 'hi' ? 'खरीद की तारीख (YYYY-MM-DD)' : 'Purchase date (YYYY-MM-DD)'} value={f.purchase_date} onChangeText={set('purchase_date')} placeholder="2026-12-01" />
      <Field label={t('dealer_name')} value={f.dealer_name_place} onChangeText={set('dealer_name_place')} />
      <Field label={t('name')} value={f.customer_name} onChangeText={set('customer_name')} />
      <Field label={t('address')} value={f.customer_address} onChangeText={set('customer_address')} />
      <Field label={t('pincode')} value={f.customer_pincode} onChangeText={set('customer_pincode')} keyboardType="number-pad" maxLength={6} />
      {bill && <Image source={{ uri: bill.uri }} style={{ height: 160, borderRadius: 12, marginBottom: 10 }} resizeMode="cover" />}
      <Row style={{ gap: 8, marginBottom: 12 }}>
        <Btn small kind="outline" title={'📷 ' + t('bill_photo')} onPress={async () => { const p = await ImagePicker.requestCameraPermissionsAsync(); if (!p.granted) return; const r = await ImagePicker.launchCameraAsync({ quality: 0.6 }); if (!r.canceled) setBill(r.assets[0]); }} />
        <Btn small kind="outline" title="🖼 Gallery" onPress={async () => { const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 0.6 }); if (!r.canceled) setBill(r.assets[0]); }} />
      </Row>
      <Btn title={t('submit')} onPress={submit} loading={busy} disabled={!f.serial_no} />
      <Scanner visible={scan} onClose={() => setScan(false)} onCode={c => set('serial_no')(c.trim().toUpperCase())} />
    </Screen>
  );
}
