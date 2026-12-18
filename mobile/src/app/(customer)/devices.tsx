import { useCallback, useState } from 'react';
import { Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C, fmtDate } from '../../lib/theme';
import { Btn, Card, Empty, H1, Mut, Pill, Row, Screen } from '../../components/ui';
import { EwcHeader } from '../../components/EwcHeader';

export default function Devices() {
  const { t, lang } = useSession();
  const [rows, setRows] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const load = useCallback(async () => { setLoading(true); try { setRows((await api('/api/devices')).devices); } catch {} finally { setLoading(false); } }, []);
  useFocusEffect(useCallback(() => { load(); }, [load]));
  return (
    <Screen brand={false} refreshing={loading} onRefresh={load}>
      <EwcHeader sub={t('devices')} />
      {rows.length === 0 && <Empty text={lang === 'hi' ? 'अभी कोई प्रोडक्ट रजिस्टर नहीं है। इंस्टॉलर ऐप से रजिस्टर करता है, या आप खुद बिल फोटो से कर सकते हैं।' : 'No registered products yet. Your installer registers it from the app, or register yourself with the bill photo.'} />}
      {rows.map(w => (
        <Card key={w.id} onPress={() => router.push(`/warranty/${w.id}`)} style={w.status === 'verified' ? { backgroundColor: C.g800, borderColor: C.g800 } : undefined}>
          <Row style={{ justifyContent: 'space-between' }}>
            <View>{w.status === 'verified' && <Text style={{ color: '#fde68a', fontWeight: '900', fontSize: 16, letterSpacing: 1 }}>JALON SOLAR ENERGY INDIA CO.</Text>}<Text style={{ color: w.status === 'verified' ? '#fff' : C.g700, fontWeight: '900', fontSize: w.status === 'verified' ? 20 : 13, letterSpacing: 1 }}>{w.status === 'verified' ? 'E-WARRANTY CARD' : w.wr_no}</Text></View>
            <Pill status={w.validity?.key || w.status} label={w.status === 'verified' ? w.validity?.label : t(w.status)} />
          </Row>
          <Text style={{ fontSize: 18, fontWeight: '800', marginTop: 6, color: w.status === 'verified' ? '#fff' : C.ink }}>{w.item_name} {w.capacity}</Text>
          <Text style={{ color: w.status === 'verified' ? '#d1fae5' : C.mut }}>S.N. {w.serial_no}{w.warranty_end ? ` · ${t('valid_till')} ${fmtDate(w.warranty_end)}` : ''}</Text>
          {w.installer ? <Text style={{ color: w.status === 'verified' ? '#d1fae5' : C.mut, marginTop: 2 }}>🔧 {w.installer}</Text> : null}
        </Card>))}
      <Btn title={'＋ ' + t('register_product')} kind="outline" onPress={() => router.push('/register-device')} />
      <Btn title={'🔧 ' + t('new_complaint')} kind="ghost" onPress={() => router.push('/complaint')} style={{ marginTop: 6 }} />
    </Screen>
  );
}
