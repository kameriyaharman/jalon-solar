import { useRef, useState } from 'react';
import { Alert, Text, View } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import { useSession } from '../lib/session';
import { PickedVideo, initUpload, uploadChunks } from '../lib/upload';
import { C, dur } from '../lib/theme';
import { Btn, Card, Mut, Row } from './ui';

/** Record / pick the installation video, enforce the 1-minute minimum, upload with resume. */
export function VideoUploader({ onUploaded }: { onUploaded: (uploadId: string | null, video: PickedVideo | null) => void }) {
  const { t, lang, config } = useSession();
  const min = config?.min_video_seconds ?? 60;
  const [video, setVideo] = useState<PickedVideo | null>(null);
  const [uploadId, setUploadId] = useState<string | null>(null);
  const [prog, setProg] = useState({ sent: 0, total: 0 });
  const [state, setState] = useState<'idle' | 'uploading' | 'paused' | 'done'>('idle');
  const stop = useRef(false);

  const take = async (camera: boolean) => {
    const perm = camera ? await ImagePicker.requestCameraPermissionsAsync() : await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!perm.granted) return Alert.alert('', lang === 'hi' ? 'परमिशन दें' : 'Please allow permission');
    const opts: ImagePicker.ImagePickerOptions = { mediaTypes: ['videos'], videoMaxDuration: 600, quality: 0.7 as any, videoQuality: 1 as any };
    const r = camera ? await ImagePicker.launchCameraAsync(opts) : await ImagePicker.launchImageLibraryAsync(opts);
    if (r.canceled || !r.assets?.[0]) return;
    const a = r.assets[0];
    const sec = Math.round((a.duration || 0) / 1000);
    if (sec < min) {
      Alert.alert(lang === 'hi' ? 'वीडियो छोटा है' : 'Video too short', `${t('video_min')} (${dur(sec)})`);
      return;
    }
    const v: PickedVideo = { uri: a.uri, durationSec: sec, size: a.fileSize || 0, name: a.fileName || `install_${Date.now()}.mp4`, mime: a.mimeType || 'video/mp4' };
    if (!v.size) {
      try { const { File } = await import('expo-file-system'); v.size = new File(a.uri).size || 0; } catch {}
    }
    setVideo(v); setUploadId(null); setState('idle'); onUploaded(null, null);
    start(v, null);
  };

  const start = async (v: PickedVideo, existing: string | null) => {
    stop.current = false;
    setState('uploading');
    try {
      const id = existing || await initUpload(v);
      setUploadId(id);
      await uploadChunks(id, v, setProg, () => stop.current);
      setState('done');
      onUploaded(id, v);
    } catch (e: any) {
      setState('paused');
      if (e.message !== 'stopped') Alert.alert('', e.message);
    }
  };

  const pct = prog.total ? Math.floor((prog.sent / prog.total) * 100) : 0;
  return (
    <View>
      {!video || state === 'idle' ? (
        <>
          <Card style={{ backgroundColor: C.g50, borderColor: C.g100 }}>
            <Text style={{ fontWeight: '700', marginBottom: 6 }}>🎥 {lang === 'hi' ? 'वीडियो में यह दिखाएं:' : 'Show in the video:'}</Text>
            <Mut>{lang === 'hi' ? '• इन्वर्टर का S.N. स्टिकर\n• ACDB, DCDB, वोल्टेज प्रोटेक्टर, बैटरी पर DC MCB, अर्थिंग\n• पूरी वायरिंग और चालू डिस्प्ले\n• कम से कम 1 मिनट' : '• Inverter S.N. sticker\n• ACDB, DCDB, voltage protector, battery DC MCB, earthing\n• Full wiring and running display\n• At least 1 minute'}</Mut>
          </Card>
          <Btn title={'⏺  ' + t('record_video')} onPress={() => take(true)} />
          <Btn title={'🖼  ' + t('pick_video')} kind="outline" onPress={() => take(false)} style={{ marginTop: 10 }} />
        </>
      ) : (
        <Card>
          <Row style={{ justifyContent: 'space-between' }}><Text style={{ fontWeight: '700' }}>🎥 {video.name.slice(-28)}</Text><Text style={{ color: C.g700, fontWeight: '700' }}>{dur(video.durationSec)}</Text></Row>
          <Mut>{(video.size / 1048576).toFixed(1)} MB</Mut>
          <View style={{ height: 10, backgroundColor: C.g50, borderRadius: 6, marginTop: 12, overflow: 'hidden' }}><View style={{ height: 10, width: `${pct}%`, backgroundColor: state === 'paused' ? C.amber : C.g600 }} /></View>
          <Row style={{ justifyContent: 'space-between', marginTop: 8 }}>
            <Text style={{ fontWeight: '700', color: state === 'done' ? C.g700 : C.ink }}>{state === 'done' ? '✓ ' + (lang === 'hi' ? 'अपलोड पूरा' : 'Uploaded') : state === 'paused' ? t('upload_paused') : `${t('uploading')} ${pct}%`}</Text>
          </Row>
          <Row style={{ marginTop: 10 }}>
            {state === 'paused' && <Btn small title={t('retry')} onPress={() => start(video, uploadId)} />}
            {state === 'uploading' && <Btn small kind="outline" title="⏸" onPress={() => { stop.current = true; }} />}
            {state !== 'uploading' && <Btn small kind="ghost" title={lang === 'hi' ? 'दूसरा वीडियो' : 'Change video'} onPress={() => { setVideo(null); setState('idle'); onUploaded(null, null); }} />}
          </Row>
        </Card>
      )}
    </View>
  );
}
