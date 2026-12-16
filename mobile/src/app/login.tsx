import { useState } from 'react';
import { Alert, Image, KeyboardAvoidingView, Pressable, Text, TextInput, View } from 'react-native';
import { router } from 'expo-router';
import { api } from '../lib/api';
import { useSession } from '../lib/session';
import { C } from '../lib/theme';
import { Btn, H1, Mut, Row, Screen } from '../components/ui';
import { EwcHeader } from '../components/EwcHeader';
import { WARRANTY_ONLY } from '../lib/variant';

const ROLES = WARRANTY_ONLY ? [{ k: 'installer', ic: '🔧' }, { k: 'dealer', ic: '🏪' }] as const : [{ k: 'customer', ic: '🏠' }, { k: 'dealer', ic: '🏪' }, { k: 'installer', ic: '🔧' }] as const;

export default function Login() {
  const { t, lang, setLang, signIn } = useSession();
  const [mode, setMode] = useState<'login' | 'register'>('login');
  const [role, setRole] = useState<string>(WARRANTY_ONLY ? 'installer' : 'customer');
  const [mobile, setMobile] = useState('');
  const [password, setPassword] = useState('');
  const [password2, setPassword2] = useState('');
  const [name, setName] = useState('');
  const [firm, setFirm] = useState('');
  const [city, setCity] = useState('');
  const [show, setShow] = useState(false);
  const [busy, setBusy] = useState(false);
  const L = (hi: string, en: string) => (lang === 'hi' ? hi : en);
  const reg = mode === 'register';

  const go = async () => {
    const m = mobile.replace(/\D/g, '').slice(-10);
    if (m.length !== 10) return Alert.alert('', L('10 अंकों का मोबाइल नंबर डालें', 'Enter a 10-digit mobile number'));
    if (reg && name.trim().length < 2) return Alert.alert('', L('अपना नाम डालें', 'Enter your name'));
    if (password.length < (reg ? 6 : 1)) return Alert.alert('', L('पासवर्ड कम से कम 6 अक्षर का हो', 'Password must be at least 6 characters'));
    if (reg && password !== password2) return Alert.alert('', L('दोनों पासवर्ड एक जैसे नहीं हैं', 'Passwords do not match'));
    setBusy(true);
    try {
      const r = reg
        ? await api('/api/auth/register', { body: { name: name.trim(), business_name: firm.trim(), city: city.trim(), mobile: m, password, role, lang, device: 'android' } })
        : await api('/api/auth/login', { body: { mobile: m, password, device: 'android' } });
      await signIn(r.token, r.user);
      router.replace('/');
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };

  const input = { borderWidth: 1.5, borderColor: C.line, borderRadius: 12, paddingHorizontal: 14, paddingVertical: 11, fontSize: 17, backgroundColor: '#fff' } as const;
  const Label = ({ children }: { children: string }) => <Text style={{ fontWeight: '700', marginTop: 12, marginBottom: 6 }}>{children}</Text>;

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior="height">
      <Screen>
        <Row style={{ justifyContent: 'space-between', marginBottom: 20 }}>
          <Image source={require('../../assets/icon.png')} style={{ width: 64, height: 64, borderRadius: 32 }} />
          <Row>
            {(['hi', 'en'] as const).map(l => (
              <Pressable key={l} onPress={() => setLang(l)} style={{ paddingHorizontal: 14, paddingVertical: 7, borderRadius: 20, backgroundColor: lang === l ? C.g800 : C.white, borderWidth: 1, borderColor: C.line }}>
                <Text style={{ color: lang === l ? '#fff' : C.ink, fontWeight: '700' }}>{l === 'hi' ? 'हिंदी' : 'English'}</Text>
              </Pressable>
            ))}
          </Row>
        </Row>
        {WARRANTY_ONLY ? <EwcHeader sub={L('इंस्टॉलर / डीलर', 'Installer / dealer')} /> : <H1 style={{ fontSize: 28 }}>{t('welcome')}</H1>}

        <Row style={{ backgroundColor: '#fff', borderRadius: 14, borderWidth: 1, borderColor: C.line, padding: 4, marginBottom: 6 }}>
          {(['login', 'register'] as const).map(k => (
            <Pressable key={k} onPress={() => setMode(k)} style={{ flex: 1, paddingVertical: 11, borderRadius: 10, alignItems: 'center', backgroundColor: mode === k ? C.g800 : 'transparent' }}>
              <Text style={{ fontWeight: '800', fontSize: 15, color: mode === k ? '#fff' : C.ink }}>{k === 'login' ? L('लॉगिन', 'Login') : L('रजिस्टर करें', 'Register')}</Text>
            </Pressable>
          ))}
        </Row>

        {reg && <>
          <Label>{t('choose_role')}</Label>
          <Row style={{ gap: 8 }}>
            {ROLES.map(r => (
              <Pressable key={r.k} onPress={() => setRole(r.k)} style={{ flex: 1, alignItems: 'center', paddingVertical: 10, borderRadius: 12, borderWidth: 2, borderColor: role === r.k ? C.g700 : C.line, backgroundColor: role === r.k ? C.g50 : '#fff' }}>
                <Text style={{ fontSize: 22 }}>{r.ic}</Text><Text style={{ fontWeight: '700', fontSize: 13, textAlign: 'center' }}>{t(r.k)}</Text>
              </Pressable>
            ))}
          </Row>
          <Label>{L('आपका नाम', 'Your name')}</Label>
          <TextInput value={name} onChangeText={setName} style={input} placeholder={L('नाम', 'Name')} />
          {role === 'dealer' && <><Label>{L('फर्म / दुकान का नाम', 'Firm / shop name')}</Label><TextInput value={firm} onChangeText={setFirm} style={input} /></>}
          {role !== 'customer' && <><Label>{L('शहर', 'City')}</Label><TextInput value={city} onChangeText={setCity} style={input} /></>}
        </>}

        <Label>{t('mobile')}</Label>
        <Row>
          <View style={{ borderWidth: 1.5, borderColor: C.line, borderRadius: 12, paddingHorizontal: 12, paddingVertical: 12, backgroundColor: '#fff' }}><Text style={{ fontWeight: '700' }}>+91</Text></View>
          <TextInput value={mobile} onChangeText={setMobile} keyboardType="phone-pad" maxLength={10} placeholder="98XXXXXXXX" style={{ ...input, flex: 1, letterSpacing: 1 }} />
        </Row>
        <Label>{reg ? L('पासवर्ड बनाएं (कम से कम 6 अक्षर)', 'Create password (min 6 characters)') : L('पासवर्ड', 'Password')}</Label>
        <Row>
          <TextInput value={password} onChangeText={setPassword} secureTextEntry={!show} autoCapitalize="none" style={{ ...input, flex: 1 }} />
          <Pressable onPress={() => setShow(!show)} style={{ padding: 10 }}><Text style={{ fontSize: 20 }}>{show ? '🙈' : '👁'}</Text></Pressable>
        </Row>
        {reg && <><Label>{L('पासवर्ड दोबारा डालें', 'Confirm password')}</Label><TextInput value={password2} onChangeText={setPassword2} secureTextEntry={!show} autoCapitalize="none" style={input} /></>}

        <Btn title={reg ? L('रजिस्टर करें', 'Register') : L('लॉगिन करें', 'Login')} onPress={go} loading={busy} style={{ marginTop: 18 }} />
        {!reg && <Mut style={{ marginTop: 10, textAlign: 'center' }}>{L('पासवर्ड भूल गए? हेड ऑफिस को कॉल करें।', 'Forgot password? Call head office.')}</Mut>}

        <Text style={{ marginTop: 18, color: C.ink, lineHeight: 21 }}>
          {L('आगे बढ़कर आप जालोन सोलर की ', 'By continuing, you agree to Jalon Solar\'s ')}
          <Text style={{ color: '#1d4ed8', textDecorationLine: 'underline' }} onPress={() => router.push({ pathname: '/legal', params: { kind: 'terms' } })}>{L('नियम और शर्तें', 'Terms & Conditions')}</Text>
          {L(' और ', ' and ')}
          <Text style={{ color: '#1d4ed8', textDecorationLine: 'underline' }} onPress={() => router.push({ pathname: '/legal', params: { kind: 'privacy' } })}>{L('प्राइवेसी पॉलिसी', 'Privacy Policy')}</Text>
          {L(' से सहमत हैं।', '.')}
        </Text>
      </Screen>
    </KeyboardAvoidingView>
  );
}
