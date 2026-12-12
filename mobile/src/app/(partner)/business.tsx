import { useCallback, useState } from 'react';
import { Text } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { fmtDate, money } from '../../lib/theme';
import { Btn, Card, Empty, H1, Mut, Pill, Row, Screen } from '../../components/ui';

export default function Business() {
  const { t } = useSession();
  const [orders, setOrders] = useState<any[]>([]);
  const [loading, setLoading] = useState(false);
  const load = useCallback(async () => { setLoading(true); try { setOrders((await api('/api/orders')).orders); } catch {} finally { setLoading(false); } }, []);
  useFocusEffect(useCallback(() => { load(); }, [load]));
  return (
    <Screen refreshing={loading} onRefresh={load}>
      <H1>{t('orders')}</H1>
      <Row style={{ gap: 8, marginBottom: 12 }}><Btn title={'📦 ' + t('bulk_order')} style={{ flex: 1 }} onPress={() => router.push('/bulk-order')} /><Btn kind="outline" title={'📒 ' + t('ledger')} style={{ flex: 1 }} onPress={() => router.push('/ledger')} /></Row>
      {orders.length === 0 ? <Empty text={t('no_items')} /> : orders.map(o => (
        <Card key={o.id} onPress={() => router.push(`/order/${o.id}`)}>
          <Row style={{ justifyContent: 'space-between' }}><Text style={{ fontWeight: '800' }}>{o.order_no}</Text><Pill status={o.status} label={o.status_label} /></Row>
          <Mut>{o.items.map((i: any) => `${i.name} × ${i.qty}`).join(', ')}</Mut>
          <Row style={{ justifyContent: 'space-between', marginTop: 4 }}><Mut>{fmtDate(o.created_at)}</Mut><Text style={{ fontWeight: '800' }}>{money(o.total)}</Text></Row>
        </Card>
      ))}
    </Screen>
  );
}
