import { useEffect, useState } from 'react';
import { Alert, Pressable, Text, View } from 'react-native';
import { Stack, router, useLocalSearchParams } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C, dur } from '../../lib/theme';
import { Btn, Card, Chips, Field, H2, KV, Mut, Row, Screen } from '../../components/ui';
import { Scanner } from '../../components/Scanner';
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
const ITEMS = ['Jalon Hybrid Solar Inverter', 'Jalon Solar Inverter', 'Jalon Solar Inverter (Parallel)', 'Jalon Hybrid Solar Inverter IP65', 'Jalon Solar Inverter IP65'];
const CAPS = ['2.5 KW', '3.3 KW', '4.2 KW', '5.5 KW', '6 KW', '6.5 KW', '12 KW'];
const VOLTS = ['12V', '24V', '48V'];

export default function NewWarranty() {
  const params = useLocalSearchParams<{ scan?: string }>();
  const direct = params.scan === '1';
  const { t, lang: appLang, user, config } = useSession();
  const [step, setStep] = useState(direct ? 1 : 0);
  const [lang, setLang] = useState<'hi' | 'en'>(appLang);
  const [sn, setSn] = useState('');
  const [lookup, setLookup] = useState<any>(null);
  const [scan, setScan] = useState(direct);
  const [busy, setBusy] = useState(false);
  const d0 = user?.dealer;
  const [f, setF] = useState<Record<string, string>>({ customer_name: '', customer_address: '', customer_pincode: '', customer_whatsapp: '', item_name: ITEMS[0], capacity: '', volt: '', dealer_name_place: d0 ? `${d0.business_name}, ${d0.place || d0.city || ''}` : '', dealer_pincode: d0?.pincode || '', dealer_whatsapp: d0?.whatsapp || '' });
  const [checks, setChecks] = useState<Record<string, boolean | null>>({});
  const [uploadId, setUploadId] = useState<string | null>(null);
  const [video, setVideo] = useState<PickedVideo | null>(null);
  const L = (hi: string, en: string) => (lang === 'hi' ? hi : en);
  const set = (k: string) => (v: string) => setF(p => ({ ...p, [k]: v }));
  const months = lookup?.product?.warranty_months;
  const checklist: { key: string; hi: string; en: string }[] = config?.checklist || [
    { key: 'chk_acdb', hi: 'ACDB बॉक्स लगा हुआ है?', en: 'ACDB box installed?' }, { key: 'chk_dcdb', hi: 'DCDB बॉक्स लगा हुआ है?', en: 'DCDB box installed?' },
    { key: 'chk_protector', hi: 'वोल्टेज प्रोटेक्टर लगा हुआ है?', en: 'Voltage protector installed?' }, { key: 'chk_dc_mcb', hi: 'DC MCB लगा हुआ है?', en: 'DC MCB installed?' }, { key: 'chk_earthing', hi: 'अर्थिंग किट लगा हुआ है?', en: 'Earthing kit installed?' }];

  // Open the barcode scanner straight away whenever the product page is reached without an S.N.
  useEffect(() => { if (step === 1 && !sn) setScan(true); }, [step]);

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
  const noItem = checklist.find(c => checks[c.key] === false);
  const custOk = f.customer_name.trim().length > 1 && f.customer_whatsapp.replace(/\D/g, '').length >= 10 && f.customer_pincode.replace(/\D/g, '').length === 6;
  const canNext = [true, !!lookup && !lookup.blocked && f.item_name.trim() !== '', custOk, true, allYes, !!uploadId][step];

  const submit = async () => {
    setBusy(true);
    try {
      const body: any = { ...f, serial_no: sn, lang, upload_id: uploadId };
      checklist.forEach(c => { body[c.key] = 1; });
      const r = await api('/api/warranty', { body });
      Alert.alert('✓ ' + L('भेज दिया गया!', 'Sent!'), `${r.warranty.wr_no} · ${L('वेरिफिकेशन बाकी', 'verification pending')}`, [{ text: 'OK', onPress: () => router.replace(`/warranty/${r.warranty.id}`) }]);
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };

  const Choice = ({ value, opts, onPick }: { value: string; opts: string[]; onPick: (v: string) => void }) => (
    <Chips value={value} onChange={onPick} items={(opts.includes(value) || !value ? opts : [value, ...opts]).map(o => ({ key: o, label: o }))} />
  );

  return (
    <Screen>
      <Stack.Screen options={{ title: 'E-Warranty Card' }} />
      <EwcHeader page={STEPS[step].page} sub={`${step + 1}/${STEPS.length} · ${L(STEPS[step].hi, STEPS[step].en)}`} />
      <Row style={{ gap: 4, marginBottom: 14 }}>{STEPS.map((s, i) => <View key={i} style={{ flex: 1, height: 5, borderRadius: 3, backgroundColor: i <= step ? C.g600 : C.line }} />)}</Row>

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
        <Btn title={'📷  ' + L('बारकोड स्कैन करें', 'Scan barcode')} onPress={() => setScan(true)} style={{ marginBottom: 12 }} />
        <Field label={L('आइटम का S.N. (सीरियल नंबर)', 'Serial no. (S.N.)')} value={sn} onChangeText={v => { setSn(v.toUpperCase()); setLookup(null); }} autoCapitalize="characters" placeholder="JSEHBD… / JSEINV… / JSESD…" onSubmitEditing={() => doLookup()} />
        {!lookup && <Btn kind="outline" title={t('check_sn')} onPress={() => doLookup()} loading={busy} disabled={!sn.trim()} />}
        {lookup && (
          <Card style={{ borderWidth: 2, borderColor: lookup.blocked ? C.red : lookup.check === 'valid' || lookup.series ? C.g600 : C.amber, backgroundColor: lookup.blocked ? C.redBg : C.g50 }}>
            <Text style={{ fontWeight: '800', fontSize: 15, color: lookup.blocked ? C.red : C.g700 }}>{lookup.blocked ? '✕ ' : '✓ '}{lookup.message}</Text>
            {lookup.existing && <Mut>{L('पहले से रजिस्टर्ड', 'Already registered')}: {lookup.existing.wr_no}</Mut>}
          </Card>
        )}
        {lookup && !lookup.blocked && <>
          <Text style={{ fontWeight: '700', marginBottom: 6 }}>{L('आइटम का नाम', 'Item name')}</Text>
          <Choice value={f.item_name} opts={ITEMS} onPick={set('item_name')} />
          <Text style={{ fontWeight: '700', marginBottom: 6 }}>{L('कैपेसिटी', 'Capacity')}</Text>
          <Choice value={f.capacity} opts={CAPS} onPick={set('capacity')} />
          <Text style={{ fontWeight: '700', marginBottom: 6 }}>{L('वोल्ट (VOLT)', 'Volt')}</Text>
          <Choice value={f.volt} opts={VOLTS} onPick={set('volt')} />
          <Card style={{ backgroundColor: C.g50 }}><Row style={{ justifyContent: 'space-between' }}><Text style={{ fontWeight: '700' }}>{L('वारंटी (महीने)', 'Warranty')}</Text><Text style={{ fontWeight: '900', fontSize: 18, color: C.g700 }}>{months ? `${months} ${L('महीने', 'months')} — ${L('अपने आप', 'auto')}` : '—'}</Text></Row></Card>
        </>}
        <Mut>{L('S.N. स्कैन करते ही आइटम, कैपेसिटी, वोल्ट और वारंटी अपने आप भर जाएंगे।', 'Scanning the S.N. fills item, capacity, volt and warranty automatically.')}</Mut>
        <Scanner visible={scan} onClose={() => setScan(false)} onCode={c => { const v = c.trim().toUpperCase(); setSn(v); doLookup(v); }} />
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
        <Mut style={{ marginBottom: 6 }}>{L('सब सही है? OK दबाने पर अगला पेज खुलेगा।', 'All correct? Press OK to open the next page.')}</Mut>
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
        {step > 0 && <Btn kind="outline" title={step === 3 ? '✎ ' + L('बदलें', 'Edit') : '← ' + t('back')} onPress={() => setStep(step - 1)} style={{ flex: 1 }} />}
        {step < 5 && <Btn title={step === 3 ? '✓ OK — ' + L('अगला पेज', 'next page') : step === 4 ? L('आगे — पेज 2 →', 'Next — page 2 →') : t('next') + ' →'} onPress={() => setStep(step + 1)} disabled={!canNext} style={{ flex: 2 }} />}
      </Row>
    </Screen>
  );
}
