import { useCallback, useState } from 'react';
import { Text } from 'react-native';
import { Stack, router, useFocusEffect } from 'expo-router';
import { api } from '../lib/api';
import { useSession } from '../lib/session';
import { fmtDate, money } from '../lib/theme';
import { Card, Empty, Mut, Pill, Row, Screen } from '../components/ui';

export default function Orders() {
  const { t } = useSession();
  const [orders, setOrders] = useState<any[] | null>(null);
  useFocusEffect(useCallback(() => { api('/api/orders').then(r => setOrders(r.orders)).catch(() => setOrders([])); }, []));
  return (
    <Screen>
      <Stack.Screen options={{ title: t('orders') }} />
      {orders?.length === 0 && <Empty text={t('no_items')} />}
      {orders?.map(o => (
        <Card key={o.id} onPress={() => router.push(`/order/${o.id}`)}>
          <Row style={{ justifyContent: 'space-between' }}><Text style={{ fontWeight: '800' }}>{o.order_no}</Text><Pill status={o.status} label={o.status_label} /></Row>
          <Mut>{o.items.map((i: any) => `${i.name} × ${i.qty}`).join(', ')}</Mut>
          <Row style={{ justifyContent: 'space-between', marginTop: 4 }}><Mut>{fmtDate(o.created_at)}</Mut><Text style={{ fontWeight: '800' }}>{money(o.total)}</Text></Row>
        </Card>))}
    </Screen>
  );
}
