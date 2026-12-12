import { useCallback, useEffect, useState } from 'react';
import { useLocalSearchParams } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { Chips, Empty, Field, H1, Loading, Row, Screen } from '../../components/ui';
import { ProductCard } from '../../components/ProductCard';

export default function Shop() {
  const { t, lang } = useSession();
  const params = useLocalSearchParams<{ category?: string }>();
  const [cat, setCat] = useState(params.category || 'inverters');
  const [q, setQ] = useState('');
  const [items, setItems] = useState<any[] | null>(null);
  useEffect(() => { if (params.category) setCat(params.category); }, [params.category]);
  const load = useCallback(() => { setItems(null); api('/api/products', { query: q ? { q } : { category: cat } }).then(r => setItems(r.products)).catch(() => setItems([])); }, [cat, q]);
  useEffect(() => { load(); }, [cat]);
  return (
    <Screen>
      <H1>{t('shop')}</H1>
      <Field placeholder={t('search') + '…'} value={q} onChangeText={setQ} onSubmitEditing={load} returnKeyType="search" />
      <Chips value={q ? '' : cat} onChange={k => { setQ(''); setCat(k); }} items={[{ key: 'inverters', label: lang === 'hi' ? 'इन्वर्टर' : 'Inverters' }, { key: 'accessories', label: lang === 'hi' ? 'एक्सेसरीज़' : 'Accessories' }, { key: 'protection', label: lang === 'hi' ? 'प्रोटेक्शन' : 'Protection' }, { key: 'vfd', label: 'VFD' }]} />
      {items === null ? <Loading /> : items.length === 0 ? <Empty text={t('no_items')} /> : <Row style={{ flexWrap: 'wrap', justifyContent: 'space-between', gap: 0 }}>{items.map(p => <ProductCard key={p.id} p={p} />)}</Row>}
    </Screen>
  );
}
