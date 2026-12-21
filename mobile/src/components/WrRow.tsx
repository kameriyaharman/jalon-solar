import { Text, View } from 'react-native';
import { router } from 'expo-router';
import { useSession } from '../lib/session';
import { C, fmtDate } from '../lib/theme';
import { Card, Mut, Pill, Row } from './ui';

/** Where the warranty process has reached: sent → company checks video → e-warranty card. */
function Progress({ status, hi }: { status: string; hi: boolean }) {
  const steps = hi ? ['भेजा गया', 'कंपनी वीडियो जाँच', 'ई-वारंटी कार्ड'] : ['Sent', 'Company video check', 'E-warranty card'];
  const reached = status === 'verified' ? 3 : 1; // pending / invalid: step 1 done, waiting at step 2
  const note = status === 'verified' ? (hi ? '✓ वारंटी चालू — कार्ड जारी हो गया' : '✓ Warranty active — card issued')
    : status === 'invalid' ? (hi ? '✕ जाँच में रिजेक्ट — सुधार करके दोबारा भेजें' : '✕ Rejected in check — fix and resend')
    : (hi ? '⏳ कंपनी आपका वीडियो जाँच रही है' : '⏳ Company is checking your video');
  return (
    <View style={{ marginTop: 10 }}>
      <Row style={{ gap: 4 }}>
        {steps.map((s, i) => {
          const done = i < reached; const bad = status === 'invalid' && i === 1;
          return <View key={s} style={{ flex: 1 }}>
            <View style={{ height: 6, borderRadius: 3, backgroundColor: bad ? C.red : done ? C.g600 : i === reached ? C.amber : C.line }} />
            <Text style={{ fontSize: 11, marginTop: 3, color: bad ? C.red : done ? C.g700 : C.mut, fontWeight: done || i === reached ? '700' : '400' }}>{s}</Text>
          </View>;
        })}
      </Row>
      <Text style={{ marginTop: 4, fontWeight: '700', color: status === 'verified' ? C.g700 : status === 'invalid' ? C.red : C.amber }}>{note}</Text>
    </View>
  );
}

/** Client (21 Dec): shown once the warranty is registered — inverter (after company check) and solar drive (straight away). */
export function Congrats({ wrNo, hi }: { wrNo: string; hi: boolean }) {
  return (
    <View style={{ marginTop: 10, padding: 12, borderRadius: 12, backgroundColor: C.g100, borderWidth: 1, borderColor: C.g600 }}>
      <Text style={{ fontWeight: '900', fontSize: 16, color: C.g800 }}>🎉 {hi ? 'बधाई हो!' : 'Congratulations!'}</Text>
      <Text style={{ marginTop: 4, color: C.ink, lineHeight: 21 }}>{hi ? 'आपका वारंटी कार्ड कंपनी में अपलोड हो गया है।' : 'Your registration is done and your warranty card has started.'}</Text>
      <Text style={{ marginTop: 6, color: C.ink }}>{hi ? 'आपका वारंटी कार्ड नंबर है: ' : 'Your warranty card number is: '}<Text style={{ fontWeight: '900' }}>{wrNo}</Text></Text>
      <Text style={{ marginTop: 6, fontWeight: '800', color: C.g700 }}>{hi ? 'धन्यवाद' : 'Thank you'}</Text>
    </View>
  );
}

export function WrRow({ r }: { r: any }) {
  const { t, lang } = useSession();
  return (
    <Card onPress={() => router.push(`/warranty/${r.id}`)}>
      <Row style={{ justifyContent: 'space-between' }}>
        <Text style={{ fontWeight: '800' }}>{r.wr_no}</Text>
        <Pill status={r.status} label={t(r.status) + (r.is_resubmission && r.status === 'pending' ? ' · R' : '')} />
      </Row>
      <Text style={{ marginTop: 4, fontWeight: '600' }}>{r.customer_name} · {r.capacity} {r.volt}</Text>
      <Mut>S.N. {r.serial_no} · {fmtDate(r.submitted_at)}</Mut>
      {r.status === 'verified' ? <Congrats wrNo={r.wr_no} hi={lang === 'hi'} /> : <Progress status={r.status} hi={lang === 'hi'} />}
      {r.status === 'invalid' && <Text style={{ color: C.red, marginTop: 4 }}>{t('reason')}: {lang === 'hi' ? r.invalid_reason_hi || r.invalid_reason_en : r.invalid_reason_en}</Text>}
      {r.status === 'verified' && r.warranty_end && <Text style={{ color: C.g700, marginTop: 4 }}>{t('valid_till')} {fmtDate(r.warranty_end)}</Text>}
    </Card>
  );
}
