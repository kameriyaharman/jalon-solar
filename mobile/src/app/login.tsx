import { useEffect, useRef, useState } from 'react';
import { Alert, Image, KeyboardAvoidingView, Pressable, Text, TextInput, View } from 'react-native';
import { router } from 'expo-router';
import { api } from '../lib/api';
import { useSession } from '../lib/session';
import { C } from '../lib/theme';
import { Btn, Card, H1, Mut, Row, Screen } from '../components/ui';
import { EwcHeader } from '../components/EwcHeader';
import { WARRANTY_ONLY } from '../lib/variant';

const ROLES = WARRANTY_ONLY ? [{ k: 'installer', ic: '🔧' }, { k: 'dealer', ic: '🏪' }] as const : [{ k: 'customer', ic: '🏠' }, { k: 'dealer', ic: '🏪' }, { k: 'installer', ic: '🔧' }] as const;

export default function Login() {
  const { t, lang, setLang, signIn } = useSession();
  const [role, setRole] = useState<string>(WARRANTY_ONLY ? 'installer' : 'customer');
  const [mobile, setMobile] = useState('');
  const [step, setStep] = useState<1 | 2>(1);
  const [otp, setOtp] = useState('');
  const [msg, setMsg] = useState('');
  const [busy, setBusy] = useState(false);
  const [left, setLeft] = useState(0);
  const otpRef = useRef<any>(null);

  useEffect(() => { if (left <= 0) return; const h = setTimeout(() => setLeft(left - 1), 1000); return () => clearTimeout(h); }, [left]);

  const send = async () => {
    const m = mobile.replace(/\D/g, '').slice(-10);
    if (m.length !== 10) return Alert.alert('', lang === 'hi' ? '10 अंकों का मोबाइल नंबर डालें' : 'Enter a 10-digit mobile number');
    setBusy(true);
    try {
      const r = await api('/api/auth/otp', { body: { mobile: m } });
      setStep(2); setLeft(r.resend_in || 30); setMsg(r.message + (r.dev_otp ? `  ·  DEV OTP: ${r.dev_otp}` : ''));
      setTimeout(() => otpRef.current?.focus(), 300);
    } catch (e: any) { Alert.alert('', e.message); } finally { setBusy(false); }
  };
  const verify = async (code = otp) => {
    if (code.length < 4) return;
    setBusy(true);
    try {
      const r = await api('/api/auth/verify', { body: { mobile: mobile.replace(/\D/g, '').slice(-10), otp: code, role, device: 'android' } });
      if (r.notice) Alert.alert('', r.notice);
      await signIn(r.token, r.user);
      router.replace('/');
    } catch (e: any) { Alert.alert('', e.message); setOtp(''); } finally { setBusy(false); }
  };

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
        {WARRANTY_ONLY ? <EwcHeader sub={lang === 'hi' ? 'इंस्टॉलर / डीलर लॉगिन' : 'Installer / dealer login'} /> : <H1 style={{ fontSize: 28 }}>{t('welcome')}</H1>}
        <Mut style={{ marginBottom: 20 }}>{WARRANTY_ONLY ? (lang === 'hi' ? 'बारकोड स्कैन → जानकारी → 5 जाँच → 1 मिनट वीडियो → ई-वारंटी कार्ड' : 'Scan barcode → details → 5 checks → 1-min video → e-warranty card') : (lang === 'hi' ? 'एक अकाउंट — शॉपिंग, वारंटी, शिकायत और डीलर काम' : 'One account — shop, warranty, complaints and dealer work')}</Mut>
        <Text style={{ fontWeight: '700', marginBottom: 8 }}>{t('choose_role')}</Text>
        {ROLES.map(r => (
          <Card key={r.k} onPress={() => setRole(r.k)} style={{ borderWidth: 2, borderColor: role === r.k ? C.g700 : C.line, backgroundColor: role === r.k ? C.g50 : C.white, paddingVertical: 12 }}>
            <Row><Text style={{ fontSize: 24 }}>{r.ic}</Text><Text style={{ fontWeight: '700', fontSize: 15, flex: 1 }}>{t(r.k)}</Text><Text style={{ color: C.g700, fontSize: 18 }}>{role === r.k ? '●' : '○'}</Text></Row>
          </Card>
        ))}
        {role !== 'customer' && <Mut style={{ marginBottom: 10 }}>{lang === 'hi' ? 'डीलर / इंस्टॉलर लॉगिन जालोन हेड ऑफिस बनाता है। अपना रजिस्टर्ड नंबर डालें।' : 'Dealer / installer logins are created by Jalon head office. Use your registered number.'}</Mut>}
        <Text style={{ fontWeight: '700', marginVertical: 8 }}>{t('mobile')}</Text>
        <Row>
          <View style={{ borderWidth: 1.5, borderColor: C.line, borderRadius: 12, paddingHorizontal: 12, paddingVertical: 12, backgroundColor: '#fff' }}><Text style={{ fontWeight: '700' }}>+91</Text></View>
          <TextInput value={mobile} onChangeText={setMobile} keyboardType="phone-pad" maxLength={10} editable={step === 1} placeholder="98XXXXXXXX"
            style={{ flex: 1, borderWidth: 1.5, borderColor: C.line, borderRadius: 12, paddingHorizontal: 14, paddingVertical: 11, fontSize: 17, backgroundColor: '#fff', letterSpacing: 1 }} />
        </Row>
        {step === 1 ? <Btn title={t('get_otp')} onPress={send} loading={busy} style={{ marginTop: 16 }} /> : (
          <View style={{ marginTop: 16 }}>
            <Text style={{ fontWeight: '700', marginBottom: 6 }}>{t('enter_otp')}</Text>
            <Mut style={{ marginBottom: 8 }}>{msg}</Mut>
            <TextInput ref={otpRef} value={otp} onChangeText={v => { const c = v.replace(/\D/g, '').slice(0, 4); setOtp(c); if (c.length === 4) verify(c); }} keyboardType="number-pad" maxLength={4}
              style={{ borderWidth: 1.5, borderColor: C.g700, borderRadius: 14, padding: 14, fontSize: 28, letterSpacing: 18, textAlign: 'center', backgroundColor: '#fff', fontWeight: '800' }} />
            <Btn title={t('verify')} onPress={() => verify()} loading={busy} style={{ marginTop: 14 }} />
            <Row style={{ justifyContent: 'space-between', marginTop: 12 }}>
              <Btn kind="ghost" small title={t('change_number')} onPress={() => { setStep(1); setOtp(''); }} />
              <Btn kind="ghost" small title={left > 0 ? `${t('resend')} 0:${String(left).padStart(2, '0')}` : t('resend')} disabled={left > 0} onPress={send} />
            </Row>
          </View>
        )}
      </Screen>
    </KeyboardAvoidingView>
  );
}
