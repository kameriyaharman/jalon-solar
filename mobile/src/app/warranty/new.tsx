import { useState } from 'react';
import { Alert, Pressable, Text, View } from 'react-native';
import { Stack, router, useLocalSearchParams } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C, dur } from '../../lib/theme';
import { Btn, Card, Chips, Field, H2, KV, Mut, Row, Screen } from '../../components/ui';
import { VideoUploader } from '../../components/VideoPicker';
import { EwcHeader } from '../../components/EwcHeader';
import { PickedVideo } from '../../lib/upload';

// Design v4: 1 language → 2 product (S.N. scan) → 3 dealer + customer → 4 जाँच करें (OK) → 6 mandatory checks → 8/9 video + send
const STEPS = [
  { hi: 'भाषा चुनें', en: 'Language', page: 'पेज 1' },
  { hi: 'प्रोडक्ट की जानकारी', en: 'Product details', page: 'पेज 1' },
  { hi: 'डीलर + ग्राहक', en: 'Dealer + customer', page: 'पेज 1' },
  { hi: 'जाँच करें', en: 'Check', page: 'पेज 1' },
  { hi: 'अनिवार्य जाँच', en: 'Mandatory checklist', page: 'पेज 2' },
  { hi: 'इंस्टॉलेशन वीडियो', en: 'Installation video', page: 'पेज 2' },
];

export default function NewWarranty() {
  const params = useLocalSearchParams<{ scan?: string }>();
  const direct = params.scan === '1';
  const { t, lang: appLang, user, config } = useSession();
  const [step, setStep] = useState(direct ? 1 : 0);
  const [lang, setLang] = useState<'hi' | 'en'>(appLang);
  const [sn, setSn] = useState('');
  const [lookup, setLookup] = useState<any>(null);
  const [busy, setBusy] = useState(false);
  const d0 = user?.dealer;
  const [f, setF] = useState<Record<string, string>>({ customer_name: '', customer_address: '', customer_pincode: '', customer_whatsapp: '', item_name: '', capacity: '', volt: '', dealer_name_place: d0 ? `${d0.business_name}, ${d0.place || d0.city || ''}` : '', dealer_pincode: d0?.pincode || '', dealer_whatsapp: d0?.whatsapp || '' });
  const [checks, setChecks] = useState<Record<string, boolean | null>>({});
  const [uploadId, setUploadId] = useState<string | null>(null);
  const [video, setVideo] = useState<PickedVideo | null>(null);
  const L = (hi: string, en: string) => (lang === 'hi' ? hi : en);
  const set = (k: string) => (v: string) => setF(p => ({ ...p, [k]: v }));
  const months = lookup?.product?.warranty_months;
  const checklist: { key: string; hi: string; en: string }[] = config?.checklist || [
    { key: 'chk_acdb', hi: 'ACDB बॉक्स लगा हुआ है?', en: 'ACDB box installed?' }, { key: 'chk_dcdb', hi: 'DCDB बॉक्स लगा हुआ है?', en: 'DCDB box installed?' },
    { key: 'chk_protector', hi: 'वोल्टेज प्रोटेक्टर या स्टेबलाइज़र लगा हुआ है?', en: 'Voltage protector or stabilizer installed?' }, { key: 'chk_dc_mcb', hi: 'बैटरी पर DC MCB लगा हुआ है?', en: 'DC MCB installed on battery?' }, { key: 'chk_earthing', hi: 'अर्थिंग किट लगा हुआ है?', en: 'Earthing kit installed?' }];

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

  // Client (21 Dec): JSESD solar drive skips the mandatory-check page; it shows only for inverters.
  const isDrive = /^JSESD/.test(String(lookup?.series || ''));
  // Client (21 Dec): solar drive has no checklist / video pages — after "Check" the warranty is registered directly.
  const shown = STEPS.map((_, i) => i).filter(i => !(isDrive && i >= 4));
  const go = (dir: 1 | -1) => setStep(s => s + dir);
  const allYes = checklist.every(c => checks[c.key] === true);
  const noItem = checklist.find(c => checks[c.key] === false);
  const custOk = f.customer_name.trim().length > 1 && f.customer_whatsapp.replace(/\D/g, '').length >= 10 && f.customer_pincode.replace(/\D/g, '').length === 6;
  const canNext = [true, !!lookup && !lookup.blocked && f.item_name.trim() !== '', custOk, true, allYes, !!uploadId][step];

  const submit = async () => {
    setBusy(true);
    try {
      const body: any = { ...f, serial_no: sn, lang, upload_id: uploadId };
      if (!isDrive) checklist.forEach(c => { body[c.key] = 1; });
      const r = await api('/api/warranty', { body });
      const done = r.warranty.status === 'verified';
      Alert.alert(done ? '🎉 ' + L('बधाई हो!', 'Congratulations!') : '✓ ' + L('भेज दिया गया!', 'Sent!'), done
        ? `${L('आपका वारंटी कार्ड कंपनी में अपलोड हो गया है।', 'Your registration is done and your warranty card has started.')}\n${L('आपका वारंटी कार्ड नंबर है:', 'Your warranty card number is:')} ${r.warranty.wr_no}\n\n${L('धन्यवाद', 'Thank you')}`
        : `${r.warranty.wr_no} · ${L('वेरिफिकेशन बाकी', 'verification pending')}`, [{ text: 'OK', onPress: () => router.replace(`/warranty/${r.warranty.id}`) }]);
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };

  const yrs = months ? (months % 12 === 0 ? `${months / 12} ${L('वर्ष', months === 12 ? 'year' : 'years')}` : `${months} ${L('महीने', 'months')}`) : '—';

  return (
    <Screen brand={false}>
      <Stack.Screen options={{ title: 'E-Warranty Card' }} />
      <EwcHeader page={STEPS[step].page} sub={`${shown.indexOf(step) + 1}/${shown.length} · ${L(STEPS[step].hi, STEPS[step].en)}`} />
      <Row style={{ gap: 4, marginBottom: 14 }}>{shown.map((i) => <View key={i} style={{ flex: 1, height: 5, borderRadius: 3, backgroundColor: i <= step ? C.g600 : C.line }} />)}</Row>

      {step === 0 && <>
        <H2>भाषा चुनें / Choose language</H2>
        {(['hi', 'en'] as const).map(l => (
          <Card key={l} onPress={() => setLang(l)} style={{ borderWidth: 2, borderColor: lang === l ? C.g700 : C.line, backgroundColor: lang === l ? C.g50 : '#fff' }}>
            <Row style={{ justifyContent: 'space-between' }}><View><Text style={{ fontSize: 18, fontWeight: '800' }}>{l === 'hi' ? 'अ  हिंदी' : 'A  English'}</Text><Mut>{l === 'hi' ? 'पूरा फॉर्म हिंदी में' : 'Full form in English'}</Mut></View><Text style={{ color: C.g700, fontSize: 20 }}>{lang === l ? '✅' : '○'}</Text></Row>
          </Card>))}
        <Mut>Customer ko WhatsApp dono bhasha me jayega · E-warranty card हिंदी + English</Mut>
      </>}

      {step === 1 && <>
        <H2>① {L('प्रोडक्ट की जानकारी', 'Product details')}</H2>
        <Field label={L('आइटम का S.N. (सीरियल नंबर)', 'Serial no. (S.N.)')} value={sn} onChangeText={v => { setSn(v.toUpperCase()); setLookup(null); }} autoCapitalize="characters" placeholder="JSEHBD1248-…  /  JSEINV…  /  JSESD…" onSubmitEditing={() => doLookup()} autoFocus />
        {!lookup && <Btn title={L('क्लिक करें', 'Click')} onPress={() => doLookup()} loading={busy} disabled={!sn.trim()} />}
        {lookup && lookup.blocked && (
          <Card style={{ borderWidth: 2, borderColor: C.red, backgroundColor: C.redBg }}>
            <Text style={{ fontWeight: '800', fontSize: 16, color: C.red }}>✕ {lookup.message}</Text>
            {lookup.existing && <Mut>{L('पहले से रजिस्टर्ड', 'Already registered')}: {lookup.existing.wr_no}</Mut>}
          </Card>
        )}
        {lookup && !lookup.blocked && (
          <Card style={{ borderWidth: 2, borderColor: C.g600, backgroundColor: C.g50 }}>
            <Text style={{ color: C.g700, fontWeight: '800' }}>✓ S.N. OK · {lookup.series || sn}</Text>
            <Text style={{ fontSize: 22, fontWeight: '900', color: C.g800, marginTop: 4 }}>{(f.item_name || '—').toUpperCase()}</Text>
            <Text style={{ fontSize: 26, fontWeight: '900', color: '#111', marginTop: 6 }}>{f.capacity || '—'}  ·  {f.volt || '—'}</Text>
            <View style={{ backgroundColor: C.g800, borderRadius: 12, paddingVertical: 10, alignItems: 'center', marginTop: 10 }}>
              <Text style={{ color: '#fff', fontSize: 20, fontWeight: '900' }}>{L('वारंटी', 'Warranty')}: {yrs}{months ? ` (${months} ${L('महीने', 'months')})` : ''}</Text>
            </View>
          </Card>
        )}
        {!lookup && <Mut>{L('S.N. डालते ही इन्वर्टर का नाम, kW, वोल्ट और वारंटी अपने आप आ जाएंगे।', 'Enter the S.N. — inverter name, kW, volt and warranty fill in automatically.')}</Mut>}
      </>}

      {step === 2 && <>
        <H2>② {L('डीलर की जानकारी', 'Dealer')}</H2>
        <Field label={L('डीलर का नाम व स्थान', 'Dealer name & place')} value={f.dealer_name_place} onChangeText={set('dealer_name_place')} />
        <Row style={{ gap: 10 }}><View style={{ flex: 1 }}><Field label={L('डीलर पिन कोड', 'Dealer pincode')} value={f.dealer_pincode} onChangeText={set('dealer_pincode')} keyboardType="number-pad" maxLength={6} /></View><View style={{ flex: 1.3 }}><Field label={L('डीलर WhatsApp नंबर', 'Dealer WhatsApp')} value={f.dealer_whatsapp} onChangeText={set('dealer_whatsapp')} keyboardType="phone-pad" /></View></Row>
        {d0 && <Mut style={{ marginTop: -6, marginBottom: 10 }}>{L('डीलर लॉगिन से है तो डीलर की जानकारी अपने आप भरेगी।', 'Filled from your dealer account.')}</Mut>}
        <H2>③ {L('ग्राहक की जानकारी', 'Customer')}</H2>
        <Field label={L('ग्राहक का नाम', 'Customer name') + ' *'} value={f.customer_name} onChangeText={set('customer_name')} />
        <Field label={L('ग्राहक का पता', 'Customer address')} value={f.customer_address} onChangeText={set('customer_address')} multiline />
        <Field label={L('पिन कोड', 'Pincode') + ' *'} value={f.customer_pincode} onChangeText={set('customer_pincode')} keyboardType="number-pad" maxLength={6} />
        <Field label={L('ग्राहक का WhatsApp नंबर', 'Customer WhatsApp no.') + ' *'} value={f.customer_whatsapp} onChangeText={set('customer_whatsapp')} keyboardType="phone-pad" maxLength={13} placeholder="98XXXXXXXX" />
      </>}

      {step === 3 && <>
        <H2>{L('जाँच करें', 'Check details')}</H2>
        <Card>
          <Text style={{ fontWeight: '800', color: C.g700, marginBottom: 4 }}>{L('प्रोडक्ट', 'Product')}</Text>
          <KV k={L('आइटम', 'Item')} v={f.item_name} /><KV k={L('कैपेसिटी / वोल्ट', 'Capacity / volt')} v={`${f.capacity || '—'} · ${f.volt || '—'}`} /><KV k="S.N." v={sn} bold /><KV k={L('वारंटी', 'Warranty')} v={months ? `${months} ${L('महीने', 'months')}` : '—'} />
          <Text style={{ fontWeight: '800', color: C.g700, marginTop: 10, marginBottom: 4 }}>{L('डीलर', 'Dealer')}</Text>
          <KV k={L('नाम', 'Name')} v={f.dealer_name_place} /><KV k={L('पिन / WA', 'Pin / WA')} v={`${f.dealer_pincode || '—'} · ${f.dealer_whatsapp || '—'}`} />
          <Text style={{ fontWeight: '800', color: C.g700, marginTop: 10, marginBottom: 4 }}>{L('ग्राहक', 'Customer')}</Text>
          <KV k={L('नाम', 'Name')} v={f.customer_name} /><KV k={L('पिन', 'Pin')} v={f.customer_pincode} /><KV k="WhatsApp" v={f.customer_whatsapp} />
          <KV k={L('भाषा', 'Language')} v={lang === 'hi' ? 'हिंदी' : 'English'} />
        </Card>
        <Mut style={{ marginBottom: 6 }}>{isDrive ? L('सब सही है? नीचे दबाते ही वारंटी रजिस्टर हो जाएगी।', 'All correct? Press below to register the warranty.') : L('सब सही है? OK दबाने पर अगला पेज खुलेगा।', 'All correct? Press OK to open the next page.')}</Mut>
      </>}

      {step === 4 && <>
        <H2>{L('अनिवार्य जाँच — पाँचों का जवाब ज़रूरी', 'Mandatory — answer all five')}</H2>
        {checklist.map((c, i) => (
          <Card key={c.key} style={{ borderColor: checks[c.key] === false ? C.red : checks[c.key] ? C.g600 : C.line, borderWidth: 1.5 }}>
            <Text style={{ fontWeight: '700', fontSize: 15, marginBottom: 10 }}>{i + 1}. {c.hi} / {c.en}</Text>
            <Row>
              {[true, false].map(v => (
                <Pressable key={String(v)} onPress={() => setChecks(p => ({ ...p, [c.key]: v }))} style={{ flex: 1, paddingVertical: 12, borderRadius: 12, alignItems: 'center', borderWidth: 1.5, borderColor: checks[c.key] === v ? (v ? C.g700 : C.red) : C.line, backgroundColor: checks[c.key] === v ? (v ? C.g700 : C.red) : '#fff' }}>
                  <Text style={{ fontWeight: '800', color: checks[c.key] === v ? '#fff' : C.ink }}>{v ? '✓ Yes / हाँ' : '✕ No / नहीं'}</Text>
                </Pressable>))}
            </Row>
          </Card>))}
        {noItem ? <Card style={{ backgroundColor: C.redBg, borderColor: C.red }}><Text style={{ color: C.red, fontWeight: '800' }}>⚠ {noItem.hi.replace('?', '')} = नहीं / No</Text><Text style={{ color: C.red }}>{t('check_block')}</Text></Card>
          : allYes ? <Text style={{ color: C.g700, fontWeight: '800', marginBottom: 6 }}>✓ 5 / 5 — {L('सब Yes', 'all Yes')}</Text> : null}
      </>}

      {step === 5 && <>
        <VideoUploader onUploaded={(id, v) => { setUploadId(id); setVideo(v); }} />
        {uploadId && video && <Card style={{ marginTop: 10 }}>
          <KV k={L('वीडियो लंबाई', 'Video length')} v={`${dur(video.durationSec)} ✓ (${L('कम से कम 1 मिनट', 'min 1 minute')})`} />
          <KV k={L('अनिवार्य जाँच', 'Mandatory checks')} v="5 / 5 Yes" />
          <KV k={L('ग्राहक WhatsApp', 'Customer WhatsApp')} v={f.customer_whatsapp} />
        </Card>}
        <Btn title={'✓ ' + L('वेरिफिकेशन के लिए भेजें', 'Send for verification')} onPress={submit} loading={busy} disabled={!uploadId} style={{ marginTop: 6 }} />
        <Mut style={{ marginTop: 8 }}>{L('वेरिफाई होते ही ग्राहक और डीलर दोनों को WhatsApp पर ई-वारंटी कार्ड जाएगा।', 'Once verified, customer and dealer get the e-warranty card on WhatsApp.')}</Mut>
      </>}

      <Row style={{ marginTop: 18, gap: 10 }}>
        {step > 0 && <Btn kind="outline" title={step === 3 ? '✎ ' + L('बदलें', 'Edit') : '← ' + t('back')} onPress={() => go(-1)} style={{ flex: 1 }} />}
        {isDrive && step === 3 && <Btn title={'✓ ' + L('वारंटी रजिस्टर करें', 'Register warranty')} onPress={submit} loading={busy} style={{ flex: 2 }} />}
        {step < 5 && !(isDrive && step === 3) && <Btn title={step === 3 ? '✓ OK — ' + L('अगला पेज', 'next page') : step === 4 ? L('आगे — पेज 2 →', 'Next — page 2 →') : t('next') + ' →'} onPress={() => go(1)} disabled={!canNext} style={{ flex: 2 }} />}
      </Row>
    </Screen>
  );
}
