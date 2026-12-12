import { useCallback, useState } from 'react';
import { Alert, Pressable, Text, View } from 'react-native';
import { Stack, useFocusEffect } from 'expo-router';
import * as ImagePicker from 'expo-image-picker';
import { api } from '../lib/api';
import { useSession } from '../lib/session';
import { C, fmtDate } from '../lib/theme';
import { Btn, Card, Chips, Field, H2, Mut, Pill, Row, Screen } from '../components/ui';

const PROBLEMS = ['Battery not charging', 'Solar not charging', 'Display error code', 'No output / shutdown', 'Noise / heating', 'Other'];
export default function Complaint() {
  const { t, lang, user } = useSession();
  const [list, setList] = useState<any[]>([]);
  const [f, setF] = useState({ serial_no: '', problem: PROBLEMS[0], error_code: '', details: '', visit_slot: '' });
  const [photo, setPhoto] = useState<ImagePicker.ImagePickerAsset | null>(null);
  const [busy, setBusy] = useState(false);
  const load = useCallback(() => { api('/api/complaints').then(r => setList(r.complaints)).catch(() => {}); }, []);
  useFocusEffect(useCallback(() => { load(); }, [load]));
  const submit = async () => {
    setBusy(true);
    try {
      const fd = new FormData();
      Object.entries({ ...f, mobile: user?.mobile || '', name: user?.name || '' }).forEach(([k, v]) => fd.append(k, v));
      if (photo) fd.append('media[]', { uri: photo.uri, name: photo.fileName || 'photo.jpg', type: photo.mimeType || 'image/jpeg' } as any);
      const r = await api('/api/complaints', { form: fd });
      Alert.alert('✓', r.message); setF({ ...f, details: '', error_code: '' }); setPhoto(null); load();
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };
  const rate = async (id: number, rating: number) => { try { await api(`/api/complaints/${id}/rating`, { body: { rating } }); load(); } catch (e: any) { Alert.alert('', e.message); } };
  return (
    <Screen>
      <Stack.Screen options={{ title: t('complaint') }} />
      <H2>{t('new_complaint')}</H2>
      <Field label="S.N." value={f.serial_no} onChangeText={v => setF({ ...f, serial_no: v.toUpperCase() })} placeholder="JSE55-24-…" autoCapitalize="characters" />
      <Text style={{ fontWeight: '600', marginBottom: 6 }}>{t('problem')}</Text>
      <Chips value={f.problem} onChange={v => setF({ ...f, problem: v })} items={PROBLEMS.map(p => ({ key: p, label: p }))} />
      <Field label="Error code" value={f.error_code} onChangeText={v => setF({ ...f, error_code: v })} placeholder="E-04" />
      <Field label={t('details')} value={f.details} onChangeText={v => setF({ ...f, details: v })} multiline />
      <Field label={lang === 'hi' ? 'विज़िट का समय' : 'Preferred visit time'} value={f.visit_slot} onChangeText={v => setF({ ...f, visit_slot: v })} placeholder="Tomorrow 10 AM – 1 PM" />
      <Row style={{ marginBottom: 12 }}>
        <Btn small kind="outline" title={photo ? '✓ ' + (lang === 'hi' ? 'फोटो जुड़ी' : 'Photo added') : '📷 ' + (lang === 'hi' ? 'फोटो / वीडियो' : 'Photo / video')} onPress={async () => { const r = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images', 'videos'], quality: 0.6 }); if (!r.canceled) setPhoto(r.assets[0]); }} />
      </Row>
      <Btn title={t('submit')} kind="dark" onPress={submit} loading={busy} />
      {list.length > 0 && <H2 style={{ marginTop: 20 }}>{lang === 'hi' ? 'मेरी शिकायतें' : 'My complaints'}</H2>}
      {list.map(c => (
        <Card key={c.id}>
          <Row style={{ justifyContent: 'space-between' }}><Text style={{ fontWeight: '800' }}>{c.ticket_no}</Text><Pill status={['resolved', 'closed'].includes(c.status) ? 'resolved' : 'pending'} label={c.status.replace(/_/g, ' ')} /></Row>
          <Text style={{ marginTop: 4 }}>{c.problem}{c.error_code ? ' · ' + c.error_code : ''}</Text>
          <Mut>{c.serial_no || ''} · {fmtDate(c.created_at)}</Mut>
          {c.technician_name && <Mut>👷 {c.technician_name} {c.technician_mobile || ''}{c.visit_at ? ' · ' + fmtDate(c.visit_at) : ''}</Mut>}
          {c.report?.issue && <View style={{ backgroundColor: C.g50, padding: 10, borderRadius: 10, marginTop: 6 }}><Text style={{ fontWeight: '700' }}>Visit report</Text><Mut>{c.report.issue} → {c.report.action}</Mut></View>}
          {['resolved', 'closed'].includes(c.status) && !c.rating && <Row style={{ marginTop: 8 }}>{[1, 2, 3, 4, 5].map(n => <Pressable key={n} onPress={() => rate(c.id, n)}><Text style={{ fontSize: 26, color: C.amber }}>☆</Text></Pressable>)}</Row>}
          {c.rating ? <Text style={{ color: C.amber, marginTop: 4 }}>{'★'.repeat(c.rating)}</Text> : null}
        </Card>))}
    </Screen>
  );
}
