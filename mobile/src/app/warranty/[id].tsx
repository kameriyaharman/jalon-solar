import { useCallback, useState } from 'react';
import { Alert, Linking, Pressable, Text, View } from 'react-native';
import { Stack, useFocusEffect, useLocalSearchParams } from 'expo-router';
import * as WebBrowser from 'expo-web-browser';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C, dur, fmtDate } from '../../lib/theme';
import { Btn, Card, H2, KV, Loading, Mut, Pill, Row, Screen } from '../../components/ui';
import { VideoUploader } from '../../components/VideoPicker';
import { EwcHeader } from '../../components/EwcHeader';
import { Congrats } from '../../components/WrRow';

export default function WarrantyDetail() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { t, lang, config } = useSession();
  const [data, setData] = useState<any>(null);
  const [resub, setResub] = useState(false);
  const [uploadId, setUploadId] = useState<string | null>(null);
  const [checks, setChecks] = useState<Record<string, boolean>>({});
  const [busy, setBusy] = useState(false);
  const load = useCallback(async () => { try { setData(await api(`/api/warranty/${id}`)); } catch (e: any) { Alert.alert('', e.message); } }, [id]);
  useFocusEffect(useCallback(() => { load(); }, [load]));
  if (!data) return <Screen brand={false}><Loading /></Screen>;
  const w = data.warranty;
  const L = (hi: string, en: string) => (lang === 'hi' ? hi : en);
  // JSESD solar drive: no mandatory checklist (client, 21 Dec).
  const checklist: any[] = /^JSESD/.test(String(w.serial_no || '').toUpperCase()) ? [] : config?.checklist || [];
  const allYes = checklist.length === 0 || checklist.every(c => checks[c.key]);

  const doResubmit = async () => {
    setBusy(true);
    try {
      const body: any = { upload_id: uploadId };
      checklist.forEach(c => { body[c.key] = 1; });
      const r = await api(`/api/warranty/${id}/resubmit`, { body });
      Alert.alert('✓', r.message); setResub(false); setUploadId(null); load();
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };

  return (
    <Screen brand={false}>
      <Stack.Screen options={{ title: 'E-Warranty Card' }} />
      {w.status !== 'verified' && <EwcHeader sub={w.wr_no} />}
      {w.status === 'verified' ? (
        <View style={{ backgroundColor: C.g800, borderRadius: 20, padding: 18, marginBottom: 12 }}>
          <Text numberOfLines={1} adjustsFontSizeToFit style={{ color: '#fde68a', fontSize: 20, fontWeight: '900', letterSpacing: 1 }}>JALON SOLAR ENERGY INDIA CO.</Text>
          <Text style={{ color: '#fff', fontSize: 26, letterSpacing: 1, fontWeight: '900' }}>E-WARRANTY CARD</Text>
          <Text style={{ color: '#bbf7d0', fontSize: 15, fontWeight: '800' }}>ई-वारंटी कार्ड · {w.wr_no}</Text>
          <Text style={{ color: '#fff', fontSize: 20, fontWeight: '800', marginVertical: 6 }}>{w.item_name} {w.capacity}</Text>
          <Text style={{ color: '#d1fae5' }}>S.N. {w.serial_no} · {w.volt}</Text>
          <Row style={{ justifyContent: 'space-between', marginTop: 14 }}>
            <View><Text style={{ color: '#bbf7d0', fontSize: 11 }}>{t('customer').toUpperCase()}</Text><Text style={{ color: '#fff', fontWeight: '700' }}>{w.customer_name}</Text></View>
            <View style={{ alignItems: 'flex-end' }}><Text style={{ color: '#bbf7d0', fontSize: 11 }}>{t('valid_till').toUpperCase()}</Text><Text style={{ color: '#fff', fontWeight: '700' }}>{fmtDate(w.warranty_end)}</Text></View>
          </Row>
          <Congrats wrNo={w.wr_no} hi={lang === 'hi'} />
        </View>
      ) : (
        <Card style={{ borderWidth: 2, borderColor: w.status === 'invalid' ? C.red : C.amber, backgroundColor: w.status === 'invalid' ? C.redBg : C.amberBg }}>
          <Pill status={w.status} label={t(w.status)} />
          <Text style={{ fontWeight: '800', fontSize: 17, marginTop: 8 }}>{w.status === 'pending' ? L('हेड ऑफिस वेरिफिकेशन बाकी', 'Waiting for head office verification') : L('रजिस्ट्रेशन इनवैलिड', 'Registration invalid')}</Text>
          {w.status === 'invalid' && <Text style={{ color: C.red, marginTop: 6, fontSize: 15 }}>{t('reason')}: {lang === 'hi' ? w.invalid_reason_hi || w.invalid_reason_en : w.invalid_reason_en}</Text>}
          {w.status === 'invalid' && !w.resubmit_allowed && <Mut style={{ marginTop: 6 }}>{L('दोबारा भेजने की अनुमति नहीं है। हेड ऑफिस से संपर्क करें।', 'Resubmission not allowed. Contact head office.')}</Mut>}
        </Card>
      )}
      {w.card_url && <Row style={{ gap: 8, marginBottom: 12 }}>
        <Btn title={'⬇ ' + t('warranty_card')} style={{ flex: 1 }} onPress={() => WebBrowser.openBrowserAsync(w.card_url)} />
        <Btn kind="wa" title="WhatsApp" style={{ flex: 1 }} onPress={() => Linking.openURL(`https://wa.me/91${w.customer_whatsapp}?text=${encodeURIComponent('Jalon warranty card: ' + w.card_url)}`)} />
      </Row>}

      {w.resubmit_allowed && !resub && <Btn title={'🔁 ' + t('resubmit') + ' — ' + L('नया वीडियो', 'new video')} kind="danger" onPress={() => setResub(true)} style={{ marginBottom: 12 }} />}
      {resub && <Card style={{ borderColor: C.g600, borderWidth: 2 }}>
        <H2>{t('resubmit')}</H2>
        <Mut style={{ marginBottom: 8 }}>{L('कमी ठीक करें, फिर पाँचों चेक दोबारा कन्फर्म करें और नया वीडियो भेजें।', 'Fix the issue, confirm all 5 checks again and send a new video.')}</Mut>
        {checklist.map(c => (
          <Pressable key={c.key} onPress={() => setChecks(p => ({ ...p, [c.key]: !p[c.key] }))} style={{ flexDirection: 'row', alignItems: 'center', gap: 10, paddingVertical: 8 }}>
            <View style={{ width: 24, height: 24, borderRadius: 6, borderWidth: 2, borderColor: C.g700, backgroundColor: checks[c.key] ? C.g700 : '#fff', alignItems: 'center', justifyContent: 'center' }}><Text style={{ color: '#fff', fontWeight: '800' }}>{checks[c.key] ? '✓' : ''}</Text></View>
            <Text style={{ flex: 1 }}>{lang === 'hi' ? c.hi : c.en}</Text>
          </Pressable>))}
        <View style={{ marginTop: 10 }}><VideoUploader onUploaded={id2 => setUploadId(id2)} /></View>
        <Row style={{ gap: 8, marginTop: 12 }}>
          <Btn kind="outline" title={t('back')} onPress={() => setResub(false)} style={{ flex: 1 }} />
          <Btn title={t('submit')} onPress={doResubmit} loading={busy} disabled={!uploadId || !allYes} style={{ flex: 2 }} />
        </Row>
      </Card>}

      <Card>
        <KV k="S.N." v={w.serial_no} bold /><KV k={t('item')} v={`${w.item_name} ${w.capacity ?? ''} ${w.volt ?? ''}`} />
        <KV k={t('customer_name')} v={w.customer_name} /><KV k="WhatsApp" v={w.customer_whatsapp} /><KV k={t('pincode')} v={w.customer_pincode} />
        <KV k={t('dealer')} v={w.dealer_name_place} /><KV k={L('वीडियो', 'Video')} v={dur(w.video_duration_sec)} /><KV k={L('जमा', 'Submitted')} v={fmtDate(w.submitted_at)} />
        {w.warranty_start && <KV k={L('वारंटी शुरू', 'Warranty start')} v={fmtDate(w.warranty_start)} />}
        <KV k={L('वारंटी', 'Warranty')} v={`${w.warranty_months} ${L('महीने', 'months')}`} />
      </Card>
      <H2>{t('history')}</H2>
      <Card>
        {(data.history || []).map((h: any, i: number) => (
          <Row key={i} style={{ alignItems: 'flex-start', paddingVertical: 6 }}>
            <View style={{ width: 10, height: 10, borderRadius: 5, backgroundColor: h.event === 'invalid' ? C.red : C.g600, marginTop: 5 }} />
            <View style={{ flex: 1 }}><Text style={{ fontWeight: '600' }}>{h.note || h.event}</Text><Mut>{fmtDate(h.created_at)} · {h.created_at?.slice(11, 16)}</Mut></View>
          </Row>))}
      </Card>
    </Screen>
  );
}
