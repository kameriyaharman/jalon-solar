import { useEffect, useState } from 'react';
import { Text } from 'react-native';
import { Stack } from 'expo-router';
import { api } from '../lib/api';
import { useSession } from '../lib/session';
import { C, fmtDate, money } from '../lib/theme';
import { Card, Empty, Loading, Mut, Row, Screen } from '../components/ui';

export default function Ledger() {
  const { t } = useSession();
  const [d, setD] = useState<any>(null);
  useEffect(() => { api('/api/dealer/ledger').then(setD).catch(() => setD({ entries: [], outstanding: 0 })); }, []);
  if (!d) return <Screen><Loading /></Screen>;
  return (
    <Screen>
      <Stack.Screen options={{ title: t('ledger') }} />
      <Card style={{ backgroundColor: C.g50 }}><Mut>{t('outstanding')}</Mut><Text style={{ fontSize: 26, fontWeight: '800', color: d.outstanding > 0 ? C.red : C.g700 }}>{money(d.outstanding)}</Text></Card>
      {d.entries.length === 0 && <Empty text={t('no_items')} />}
      {d.entries.map((e: any) => (
        <Card key={e.id} style={{ paddingVertical: 10 }}><Row style={{ justifyContent: 'space-between' }}>
          <Text style={{ flex: 1 }}><Text style={{ fontWeight: '700' }}>{String(e.type).replace(/_/g, ' ')}</Text>{'  '}<Text style={{ color: C.mut }}>{e.ref || ''}</Text>{'\n'}<Text style={{ color: C.mut, fontSize: 12 }}>{fmtDate(e.entry_date)}{e.note ? ' · ' + e.note : ''}</Text></Text>
          <Text style={{ fontWeight: '800', color: e.amount < 0 ? C.g700 : C.ink }}>{e.amount < 0 ? '− ' + money(-e.amount) : money(e.amount)}</Text>
        </Row></Card>))}
    </Screen>
  );
}
