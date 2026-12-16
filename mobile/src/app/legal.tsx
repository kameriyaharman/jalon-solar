import { useEffect, useState } from 'react';
import { ActivityIndicator, Text } from 'react-native';
import { Stack, useLocalSearchParams } from 'expo-router';
import { api } from '../lib/api';
import { C } from '../lib/theme';
import { Screen } from '../components/ui';

/** Terms & conditions / privacy policy — text comes from CRM → Settings. */
export default function Legal() {
  const { kind } = useLocalSearchParams<{ kind?: string }>();
  const k = kind === 'privacy' ? 'privacy' : 'terms';
  const [page, setPage] = useState<{ title: string; text: string } | null>(null);
  const [err, setErr] = useState('');
  useEffect(() => { api(`/api/pages/${k}`).then(setPage).catch(e => setErr(e.message)); }, [k]);
  const title = page?.title || (k === 'privacy' ? 'Privacy Policy' : 'Terms & Conditions');
  return (
    <Screen>
      <Stack.Screen options={{ title }} />
      {!page && !err && <ActivityIndicator color={C.g700} style={{ marginTop: 40 }} />}
      {err ? <Text style={{ color: C.red }}>{err}</Text> : null}
      {page && <>
        <Text style={{ fontSize: 14, fontWeight: '800', color: C.g800, marginBottom: 8 }}>{page.title}</Text>
        {/* Client wants this as fine print (very small text). */}
        <Text style={{ fontSize: 9, lineHeight: 13, color: C.ink }}>{page.text}</Text>
      </>}
    </Screen>
  );
}
