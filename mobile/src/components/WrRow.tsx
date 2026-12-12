import { Text } from 'react-native';
import { router } from 'expo-router';
import { useSession } from '../lib/session';
import { C, fmtDate } from '../lib/theme';
import { Card, Mut, Pill, Row } from './ui';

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
      {r.status === 'invalid' && <Text style={{ color: C.red, marginTop: 4 }}>{t('reason')}: {lang === 'hi' ? r.invalid_reason_hi || r.invalid_reason_en : r.invalid_reason_en}</Text>}
      {r.status === 'verified' && r.warranty_end && <Text style={{ color: C.g700, marginTop: 4 }}>{t('valid_till')} {fmtDate(r.warranty_end)}</Text>}
    </Card>
  );
}
