import { useState } from 'react';
import { Alert, Pressable, Text, View } from 'react-native';
import { Stack, router } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C } from '../../lib/theme';
import { Btn, Card, Field, H2, KV, Mut, Row, Screen } from '../../components/ui';
import { Scanner } from '../../components/Scanner';
import { VideoUploader } from '../../components/VideoPicker';
import { PickedVideo } from '../../lib/upload';

const STEPS = ['step_lang', 'step_sn', 'step_details', 'step_check', 'step_video', 'step_submit'];

export default function NewWarranty() {
  const { t, lang: appLang, user, config } = useSession();
  const [step, setStep] = useState(0);
  const [lang, setLang] = useState<'hi' | 'en'>(appLang);
  const [sn, setSn] = useState('');
  const [lookup, setLookup] = useState<any>(null);
  const [scan, setScan] = useState(false);
  const [busy, setBusy] = useState(false);
  const d0 = user?.dealer;
  const [f, setF] = useState<Record<string, string>>({ customer_name: '', customer_address: '', customer_pincode: '', customer_whatsapp: '', item_name: '', capacity: '', volt: '', dealer_name_place: d0 ? `${d0.business_name}, ${d0.place || d0.city || ''}` : '', dealer_pincode: d0?.pincode || '', dealer_whatsapp: d0?.whatsapp || '' });
  const [checks, setChecks] = useState<Record<string, boolean | null>>({});
  const [uploadId, setUploadId] = useState<string | null>(null);
  const [video, setVideo] = useState<PickedVideo | null>(null);
  const L = (hi: string, en: string) => (lang === 'hi' ? hi : en);
  const set = (k: string) => (v: string) => setF(p => ({ ...p, [k]: v }));
  const checklist: { key: string; hi: string; en: string }[] = config?.checklist || [
    { key: 'chk_acdb', hi: 'ACDB बॉक्स लगा हुआ है?', en: 'ACDB box installed?' }, { key: 'chk_dcdb', hi: 'DCDB बॉक्स लगा हुआ है?', en: 'DCDB box installed?' },
    { key: 'chk_protector', hi: 'वोल्टेज प्रोटेक्टर लगा है?', en: 'Voltage protector installed?' }, { key: 'chk_dc_mcb', hi: 'DC MCB लगा है?', en: 'DC MCB installed?' }, { key: 'chk_earthing', hi: 'अर्थिंग किट लगी है?', en: 'Earthing kit installed?' }];

  const doLookup = async (val = sn) => {
    const v = val.trim().toUpperCase();
    if (!v) return;
    setSn(v); setBusy(true);
    try {
      const r = await api('/api/warranty/lookup', { query: { sn: v } });
      setLookup(r.lookup);
      const p = r.lookup.product;
      if (p) setF(x => ({ ...x, item_name: p.item_name || x.item_name, capacity: p.capacity || x.capacity, volt: p.volt || x.volt }));
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };

  const allYes = checklist.every(c => checks[c.key] === true);
  const anyNo = checklist.some(c => checks[c.key] === false);
  const detailsOk = f.customer_name.trim().length > 1 && f.customer_whatsapp.replace(/\D/g, '').length >= 10 && f.customer_pincode.replace(/\D/g, '').length === 6 && f.item_name.trim() !== '';
  const canNext = [true, !!lookup && !lookup.blocked, detailsOk, allYes, !!uploadId, true][step];

  const submit = async () => {
    setBusy(true);
    try {
      const body: any = { ...f, serial_no: sn, lang, upload_id: uploadId };
      checklist.forEach(c => { body[c.key] = 1; });
      const r = await api('/api/warranty', { body });
      Alert.alert('✓', `${t('submitted')}\n${r.warranty.wr_no}`, [{ text: 'OK', onPress: () => router.replace(`/warranty/${r.warranty.id}`) }]);
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };

  return (
    <Screen>
      <Stack.Screen options={{ title: t('new_reg') }} />
      <Row style={{ gap: 4, marginBottom: 6 }}>{STEPS.map((s, i) => <View key={s} style={{ flex: 1, height: 5, borderRadius: 3, backgroundColor: i <= step ? C.g600 : C.line }} />)}</Row>
      <Mut style={{ marginBottom: 12 }}>{step + 1}/{STEPS.length} · {t(STEPS[step])}</Mut>

      {step === 0 && <>
        <H2>{L('ग्राहक को WhatsApp किस भाषा में भेजें?', 'Language for customer WhatsApp?')}</H2>
        {(['hi', 'en'] as const).map(l => (
          <Card key={l} onPress={() => setLang(l)} style={{ borderWidth: 2, borderColor: lang === l ? C.g700 : C.line, backgroundColor: lang === l ? C.g50 : '#fff' }}>
            <Row style={{ justifyContent: 'space-between' }}><Text style={{ fontSize: 18, fontWeight: '700' }}>{l === 'hi' ? 'हिंदी' : 'English'}</Text><Text style={{ color: C.g700, fontSize: 18 }}>{lang === l ? '●' : '○'}</Text></Row>
          </Card>))}
        <Mut>{L('वारंटी कार्ड हिंदी + अंग्रेज़ी दोनों में बनता है।', 'The warranty card is always bilingual (Hindi + English).')}</Mut>
      </>}

      {step === 1 && <>
        <H2>{L('इन्वर्टर का सीरियल नंबर', 'Inverter serial number')}</H2>
        <Row style={{ alignItems: 'flex-start' }}>
          <View style={{ flex: 1 }}><Field value={sn} onChangeText={v => { setSn(v.toUpperCase()); setLookup(null); }} autoCapitalize="characters" placeholder="JSE55-24-2612-0802" onSubmitEditing={() => doLookup()} /></View>
          <Btn title={'📷 ' + t('scan')} kind="outline" onPress={() => setScan(true)} />
        </Row>
        <Btn title={t('check_sn')} onPress={() => doLookup()} loading={busy} disabled={!sn.trim()} />
        {lookup && (
          <Card style={{ marginTop: 14, borderWidth: 2, borderColor: lookup.blocked ? C.red : lookup.check === 'valid' ? C.g600 : C.amber, backgroundColor: lookup.blocked ? C.redBg : lookup.check === 'valid' ? C.g50 : C.amberBg }}>
            <Text style={{ fontWeight: '800', fontSize: 16, color: lookup.blocked ? C.red : lookup.check === 'valid' ? C.g700 : C.amber }}>{lookup.blocked ? '✕ ' : lookup.check === 'valid' ? '✓ ' : '⚠ '}{lookup.message}</Text>
            {lookup.product && <><KV k={L('मॉडल', 'Model')} v={lookup.product.model} /><KV k={L('वारंटी', 'Warranty')} v={`${lookup.product.warranty_months} ${L('महीने', 'months')}`} />{lookup.product.batch ? <KV k="Batch" v={lookup.product.batch} /> : null}</>}
            {lookup.existing && <Mut style={{ marginTop: 6 }}>{L('पहले से रजिस्टर्ड', 'Already registered')}: {lookup.existing.wr_no} ({lookup.existing.status})</Mut>}
          </Card>
        )}
        <Scanner visible={scan} onClose={() => setScan(false)} onCode={c => { const v = c.trim().toUpperCase(); setSn(v); doLookup(v); }} />
      </>}

      {step === 2 && <>
        <H2>{L('ग्राहक', 'Customer')}</H2>
        <Field label={t('customer_name') + ' *'} value={f.customer_name} onChangeText={set('customer_name')} />
        <Field label={t('customer_wa') + ' *'} value={f.customer_whatsapp} onChangeText={set('customer_whatsapp')} keyboardType="phone-pad" maxLength={13} placeholder="98XXXXXXXX" />
        <Field label={t('customer_address')} value={f.customer_address} onChangeText={set('customer_address')} multiline />
        <Field label={t('pincode') + ' *'} value={f.customer_pincode} onChangeText={set('customer_pincode')} keyboardType="number-pad" maxLength={6} />
        <H2 style={{ marginTop: 6 }}>{t('item')}</H2>
        <Field label={L('आइटम', 'Item') + ' *'} value={f.item_name} onChangeText={set('item_name')} />
        <Row style={{ gap: 10 }}><View style={{ flex: 1 }}><Field label={L('क्षमता', 'Capacity')} value={f.capacity} onChangeText={set('capacity')} /></View><View style={{ flex: 1 }}><Field label={L('वोल्ट', 'Volt')} value={f.volt} onChangeText={set('volt')} /></View></Row>
        <H2 style={{ marginTop: 6 }}>{t('dealer')}</H2>
        <Field label={t('dealer_name')} value={f.dealer_name_place} onChangeText={set('dealer_name_place')} />
        <Row style={{ gap: 10 }}><View style={{ flex: 1 }}><Field label={t('pincode')} value={f.dealer_pincode} onChangeText={set('dealer_pincode')} keyboardType="number-pad" maxLength={6} /></View><View style={{ flex: 1.3 }}><Field label={t('dealer_wa')} value={f.dealer_whatsapp} onChangeText={set('dealer_whatsapp')} keyboardType="phone-pad" /></View></Row>
        {!detailsOk && <Mut>{L('* वाले खाने भरें (WhatsApp 10 अंक, पिनकोड 6 अंक)', 'Fill fields marked * (WhatsApp 10 digits, pincode 6 digits)')}</Mut>}
      </>}

      {step === 3 && <>
        <H2>{L('इंस्टॉलेशन चेक लिस्ट (ज़रूरी)', 'Installation checklist (mandatory)')}</H2>
        {checklist.map((c, i) => (
          <Card key={c.key} style={{ borderColor: checks[c.key] === false ? C.red : checks[c.key] ? C.g600 : C.line, borderWidth: 1.5 }}>
            <Text style={{ fontWeight: '700', fontSize: 15, marginBottom: 10 }}>{i + 1}. {lang === 'hi' ? c.hi : c.en}</Text>
            <Row>
              {[true, false].map(v => (
                <Pressable key={String(v)} onPress={() => setChecks(p => ({ ...p, [c.key]: v }))} style={{ flex: 1, paddingVertical: 12, borderRadius: 12, alignItems: 'center', borderWidth: 1.5, borderColor: checks[c.key] === v ? (v ? C.g700 : C.red) : C.line, backgroundColor: checks[c.key] === v ? (v ? C.g700 : C.red) : '#fff' }}>
                  <Text style={{ fontWeight: '800', color: checks[c.key] === v ? '#fff' : C.ink }}>{v ? '✓ ' + L('हाँ', 'Yes') : '✕ ' + L('नहीं', 'No')}</Text>
                </Pressable>))}
            </Row>
          </Card>))}
        {anyNo && <Card style={{ backgroundColor: C.redBg, borderColor: C.red }}><Text style={{ color: C.red, fontWeight: '700' }}>⛔ {t('check_block')}</Text></Card>}
      </>}

      {step === 4 && <>
        <H2>{t('step_video')}</H2>
        <VideoUploader onUploaded={(id, v) => { setUploadId(id); setVideo(v); }} />
      </>}

      {step === 5 && <>
        <H2>{L('जाँच कर जमा करें', 'Review and submit')}</H2>
        <Card>
          <KV k="S.N." v={sn} bold /><KV k={t('item')} v={`${f.item_name} ${f.capacity} ${f.volt}`} /><KV k={t('customer_name')} v={f.customer_name} />
          <KV k="WhatsApp" v={f.customer_whatsapp} /><KV k={t('pincode')} v={f.customer_pincode} /><KV k={t('dealer')} v={f.dealer_name_place} />
          <KV k={L('चेक लिस्ट', 'Checklist')} v="5/5 ✓" /><KV k={L('वीडियो', 'Video')} v={video ? `${Math.floor(video.durationSec / 60)}:${String(video.durationSec % 60).padStart(2, '0')} ✓` : '—'} />
          <KV k={L('भाषा', 'Language')} v={lang === 'hi' ? 'हिंदी' : 'English'} />
        </Card>
        <Mut style={{ marginBottom: 12 }}>{L('हेड ऑफिस वीडियो देखकर वेरिफाई करेगा। वेरिफाई होने पर ग्राहक और डीलर को WhatsApp पर वारंटी कार्ड मिलेगा।', 'Head office will verify after watching the video. Once verified, the customer and dealer get the warranty card on WhatsApp.')}</Mut>
        <Btn title={'✓ ' + t('submit')} onPress={submit} loading={busy} />
      </>}

      <Row style={{ marginTop: 18, gap: 10 }}>
        {step > 0 && <Btn kind="outline" title={'← ' + t('back')} onPress={() => setStep(step - 1)} style={{ flex: 1 }} />}
        {step < 5 && <Btn title={t('next') + ' →'} onPress={() => setStep(step + 1)} disabled={!canNext} style={{ flex: 2 }} />}
      </Row>
    </Screen>
  );
}
