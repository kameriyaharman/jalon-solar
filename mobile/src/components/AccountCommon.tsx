import { Linking, Pressable, Text } from 'react-native';
import { router } from 'expo-router';
import { useSession } from '../lib/session';
import { C } from '../lib/theme';
import { Btn, Card, H1, Mut, Row } from './ui';

export function AccountCommon({ children }: { children?: React.ReactNode }) {
  const { user, t, lang, setLang, signOut, config } = useSession();
  const co = config?.company || {};
  return (
    <>
      <H1>{t('account')}</H1>
      <Card>
        <Row><Text style={{ width: 48, height: 48, borderRadius: 24, backgroundColor: C.g700, color: '#fff', textAlign: 'center', textAlignVertical: 'center', fontSize: 20, fontWeight: '800' }}>{(user?.name || 'J').slice(0, 1).toUpperCase()}</Text>
          <Text style={{ flex: 1 }}><Text style={{ fontWeight: '800', fontSize: 16 }}>{user?.name || '—'}{'\n'}</Text><Text style={{ color: C.mut }}>+91 {user?.mobile} · {t(user?.role || 'customer')}</Text></Text></Row>
        {user?.dealer && <Mut style={{ marginTop: 8 }}>🏪 {user.dealer.business_name}, {user.dealer.city}</Mut>}
      </Card>
      {children}
      <Card>
        <Text style={{ fontWeight: '700', marginBottom: 8 }}>{t('language')}</Text>
        <Row>{(['hi', 'en'] as const).map(l => <Btn key={l} small kind={lang === l ? 'primary' : 'outline'} title={l === 'hi' ? 'हिंदी' : 'English'} onPress={() => setLang(l)} />)}</Row>
      </Card>
      <Card>
        <Text style={{ fontWeight: '700', marginBottom: 6 }}>{t('support')}</Text>
        <Pressable onPress={() => Linking.openURL('tel:' + (co.toll_free || '18005704555').replace(/\s/g, ''))}><Text style={{ paddingVertical: 6 }}>☎ {lang === 'hi' ? 'टोल फ्री नंबर' : 'Toll free number'} {co.toll_free}</Text></Pressable>
        <Pressable onPress={() => Linking.openURL('tel:' + (co.tech_support || '').replace(/\s/g, ''))}><Text style={{ paddingVertical: 6 }}>🔧 {lang === 'hi' ? 'तकनीकी सहायता के लिए' : 'Technical support'} {co.tech_support}</Text></Pressable>
        <Pressable onPress={() => Linking.openURL('https://wa.me/' + (co.whatsapp || '919286800954'))}><Text style={{ paddingVertical: 6 }}>💬 {lang === 'hi' ? 'व्हाट्सएप' : 'WhatsApp'} {String(co.whatsapp || '919286800954').replace(/^91(\d{5})(\d{5})$/, '$1 $2')}</Text></Pressable>
      </Card>
      <Btn kind="outline" title={'↩ ' + t('logout')} onPress={async () => { await signOut(); router.replace('/login'); }} />
    </>
  );
}
