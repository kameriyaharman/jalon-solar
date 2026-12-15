import { Image, Linking, Pressable, Text, View } from 'react-native';
import { useSession } from '../lib/session';
import { C } from '../lib/theme';
import { Card, Row } from './ui';

/** Barcodes are only for "download the app" / "open the company website" (client rule) — not for product S.N. */
export function AppQrCard() {
  const { config, lang } = useSession();
  if (!config?.qr) return null;
  const L = (hi: string, en: string) => (lang === 'hi' ? hi : en);
  const items = [
    { k: 'app', label: L('ऐप डाउनलोड', 'Download app'), url: config.app_download_url, img: config.qr.app },
    { k: 'web', label: L('कंपनी वेबसाइट', 'Company website'), url: config.website_url, img: config.qr.web },
  ];
  return (
    <Card>
      <Text style={{ fontWeight: '800', fontSize: 15, marginBottom: 8 }}>📲 {L('स्कैन करें — ऐप डाउनलोड / वेबसाइट', 'Scan — download app / website')}</Text>
      <Row style={{ gap: 10 }}>
        {items.map(i => (
          <Pressable key={i.k} style={{ flex: 1, alignItems: 'center' }} onPress={() => i.url && Linking.openURL(i.url)}>
            <View style={{ backgroundColor: '#fff', borderWidth: 1, borderColor: C.line, borderRadius: 12, padding: 6 }}>
              <Image source={{ uri: i.img }} style={{ width: 120, height: 120 }} />
            </View>
            <Text style={{ fontWeight: '700', color: C.g700, marginTop: 6 }}>{i.label}</Text>
          </Pressable>
        ))}
      </Row>
    </Card>
  );
}
