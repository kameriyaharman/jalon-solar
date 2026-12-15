import { useCallback, useState } from 'react';
import { Text, View } from 'react-native';
import { router, useFocusEffect } from 'expo-router';
import { api } from '../../lib/api';
import { useSession } from '../../lib/session';
import { C, money } from '../../lib/theme';
import { Btn, Card, H1, H2, Kicker, Mut, Row, Screen } from '../../components/ui';
import { WrRow } from '../../components/WrRow';
import { WARRANTY_ONLY } from '../../lib/variant';
import { AppQrCard } from '../../components/AppQrCard';

export default function PartnerHome() {
  const { user, t, lang } = useSession();
  const [data, setData] = useState<any>(null);
  const [dash, setDash] = useState<any>(null);
  const [loading, setLoading] = useState(false);
  const load = useCallback(async () => {
    setLoading(true);
    try {
      setData(await api('/api/warranty'));
      if (user?.role === 'dealer' && !WARRANTY_ONLY) setDash(await api('/api/dealer/dashboard'));
    } catch {} finally { setLoading(false); }
  }, [user]);
  useFocusEffect(useCallback(() => { load(); }, [load]));
  const s = data?.stats || {};
  const invalid = (data?.registrations || []).filter((r: any) => r.status === 'invalid' && r.resubmit_allowed);
  return (
    <Screen refreshing={loading} onRefresh={load}>
      <Kicker>{user?.role === 'dealer' ? t('dealer').toUpperCase() : t('installer').toUpperCase()}</Kicker>
      <H1>{lang === 'hi' ? 'नमस्ते' : 'Hello'}, {user?.name || ''} 👋</H1>
      <Mut style={{ marginBottom: 14 }}>{user?.dealer?.business_name}{user?.dealer?.city ? ' · ' + user.dealer.city : ''}</Mut>
      <Card style={{ backgroundColor: C.g800, borderColor: C.g800 }} onPress={() => router.push({ pathname: '/warranty/new', params: { scan: '1' } })}>
        <Text style={{ color: '#fde68a', fontSize: 22, fontWeight: '900', letterSpacing: 1.5 }}>JALON SOLAR ENERGY</Text>
        <Text style={{ color: '#fff', fontSize: 26, fontWeight: '900', letterSpacing: 1 }}>E-WARRANTY CARD</Text>
        <Text style={{ color: '#bbf7d0', fontWeight: '800', fontSize: 15 }}>ई-वारंटी कार्ड</Text>
        <View style={{ backgroundColor: '#fff', borderRadius: 14, paddingVertical: 14, alignItems: 'center', marginTop: 12 }}><Text style={{ color: C.g800, fontSize: 18, fontWeight: '900' }}>✍  {lang === 'hi' ? 'S.N. नंबर डालें — शुरू करें' : 'Enter S.N. to start'}</Text></View>
        <Text style={{ color: '#d1fae5', marginTop: 10 }}>{lang === 'hi' ? 'S.N. → ग्राहक → जाँच → 5 चेक → 1 मिनट वीडियो → भेजें' : 'S.N. → customer → check → 5 checks → 1-min video → send'}</Text>
      </Card>
      <Btn kind="outline" title={'＋ ' + t('new_reg') + (lang === 'hi' ? ' (भाषा चुनकर)' : ' (choose language)')} onPress={() => router.push('/warranty/new')} style={{ marginBottom: 12 }} />
      <Row style={{ gap: 8 }}>
        {[['pending', s.pending, C.amber], ['verified', s.verified, C.g700], ['invalid', s.invalid, C.red]].map(([k, v, col]) => (
          <Card key={k as string} style={{ flex: 1, alignItems: 'center', paddingVertical: 12 }} onPress={() => router.push({ pathname: '/(partner)/registrations', params: { status: k as string } })}>
            <Text style={{ fontSize: 26, fontWeight: '800', color: col as string }}>{(v as number) ?? 0}</Text><Mut>{t(k as string)}</Mut>
          </Card>
        ))}
      </Row>
      <AppQrCard />
      {invalid.length > 0 && <>
        <H2 style={{ marginTop: 8, color: C.red }}>⚠ {lang === 'hi' ? 'सुधार करके दोबारा भेजें' : 'Fix and resubmit'}</H2>
        {invalid.slice(0, 3).map((r: any) => <WrRow key={r.id} r={r} />)}
      </>}
      {dash && <>
        <H2 style={{ marginTop: 8 }}>{t('dashboard')}</H2>
        <Row style={{ gap: 8 }}>
          <Card style={{ flex: 1 }}><Mut>{t('month_purchase')}</Mut><Text style={{ fontWeight: '800', fontSize: 18 }}>{money(dash.month_purchases)}</Text></Card>
          <Card style={{ flex: 1 }}><Mut>{t('outstanding')}</Mut><Text style={{ fontWeight: '800', fontSize: 18, color: dash.outstanding > 0 ? C.red : C.g700 }}>{money(dash.outstanding)}</Text></Card>
        </Row>
        {dash.scheme && <Card style={{ backgroundColor: C.g50 }}><Text style={{ fontWeight: '700' }}>🎯 {dash.scheme.title}</Text><Mut>{dash.scheme.description}</Mut>
          <View style={{ height: 8, backgroundColor: '#fff', borderRadius: 6, marginTop: 8 }}><View style={{ height: 8, width: `${dash.scheme.progress_pct}%`, backgroundColor: C.g600, borderRadius: 6 }} /></View><Mut style={{ marginTop: 4 }}>{dash.scheme.progress_pct}%</Mut></Card>}
        {dash.installers?.length > 0 && <Card><Text style={{ fontWeight: '700', marginBottom: 6 }}>🔧 {lang === 'hi' ? 'आपके इंस्टॉलर' : 'Your installers'}</Text>
          {dash.installers.map((i: any) => <Row key={i.id} style={{ justifyContent: 'space-between', paddingVertical: 6 }}><Text>{i.name} · {i.mobile}</Text><Mut>{i.regs} reg · {i.invalid} invalid</Mut></Row>)}</Card>}
        <Row style={{ gap: 8 }}><Btn title={'📦 ' + t('bulk_order')} style={{ flex: 1 }} onPress={() => router.push('/bulk-order')} /><Btn kind="outline" title={'📒 ' + t('ledger')} style={{ flex: 1 }} onPress={() => router.push('/ledger')} /></Row>
      </>}
      <H2 style={{ marginTop: 16 }}>{lang === 'hi' ? 'हाल के रजिस्ट्रेशन' : 'Recent registrations'}</H2>
      {(data?.registrations || []).slice(0, 5).map((r: any) => <WrRow key={r.id} r={r} />)}
    </Screen>
  );
}
