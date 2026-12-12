import { useCallback, useEffect, useState } from 'react';
import { router, useFocusEffect, useLocalSearchParams } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { Btn, Chips, Empty, Field, H1, Loading, Screen } from '../../components/ui';
import { WrRow } from '../../components/WrRow';
import { EwcHeader } from '../../components/EwcHeader';

export default function Registrations() {
  const { t } = useSession();
  const params = useLocalSearchParams<{ status?: string }>();
  const [status, setStatus] = useState(params.status || '');
  const [q, setQ] = useState('');
  const [rows, setRows] = useState<any[] | null>(null);
  const [loading, setLoading] = useState(false);
  useEffect(() => { if (params.status) setStatus(params.status); }, [params.status]);
  const load = useCallback(async () => {
    setLoading(true);
    try { const r = await api('/api/warranty', { query: { status, q } }); setRows(r.registrations); } catch {} finally { setLoading(false); }
  }, [status, q]);
  useFocusEffect(useCallback(() => { load(); }, [load]));
  return (
    <Screen refreshing={loading} onRefresh={load}>
      <EwcHeader sub={t('registrations')} />
      <Btn title={'📷  ' + (t('scan')) + ' — ' + t('new_reg')} onPress={() => router.push({ pathname: '/warranty/new', params: { scan: '1' } })} style={{ marginBottom: 12 }} />
      <Field placeholder={t('search') + ' — S.N. / name / WR no'} value={q} onChangeText={setQ} onSubmitEditing={load} returnKeyType="search" />
      <Chips value={status} onChange={setStatus} items={[{ key: '', label: t('all') }, { key: 'pending', label: t('pending') }, { key: 'verified', label: t('verified') }, { key: 'invalid', label: t('invalid') }]} />
      {rows === null ? <Loading /> : rows.length === 0 ? <Empty text={t('no_items')} /> : rows.map(r => <WrRow key={r.id} r={r} />)}
    </Screen>
  );
}
