import { File } from 'expo-file-system';
import { api } from './api';

export type PickedVideo = { uri: string; durationSec: number; size: number; name: string; mime: string };
export type UploadProgress = { sent: number; total: number };

/**
 * Resumable chunked upload: asks the server how much it already has and continues from there.
 * Survives network drops — call again with the same uploadId to resume.
 */
export async function initUpload(v: PickedVideo): Promise<string> {
  const r = await api('/api/uploads', { body: { name: v.name, size: v.size, duration_sec: v.durationSec, mime: v.mime } });
  return r.upload_id;
}

export async function uploadChunks(uploadId: string, v: PickedVideo, onProgress: (p: UploadProgress) => void, shouldStop: () => boolean = () => false): Promise<void> {
  const file = new File(v.uri);
  const handle = file.open();
  try {
    let st = await api(`/api/uploads/${uploadId}`);
    let offset: number = st.received;
    const total: number = st.total;
    const CHUNK = 1024 * 1024;
    onProgress({ sent: offset, total });
    while (offset < total && st.status === 'uploading') {
      if (shouldStop()) throw new Error('stopped');
      handle.offset = offset;
      const bytes = await handle.readBytes(Math.min(CHUNK, total - offset));
      let attempt = 0;
      for (;;) {
        try {
          st = await api(`/api/uploads/${uploadId}/chunk`, { query: { offset }, raw: bytes as any });
          break;
        } catch (e: any) {
          if (e.status && e.status < 500) throw e;
          if (++attempt >= 4) throw e;
          await new Promise(r => setTimeout(r, 1500 * attempt));
        }
      }
      offset = st.received;
      onProgress({ sent: offset, total });
    }
    if (st.status !== 'complete') {
      // server finalizes when the last byte arrives (duration checked with ffprobe)
      st = await api(`/api/uploads/${uploadId}`);
      if (st.status === 'failed') throw new Error('Video check failed — please record again (minimum 1 minute)');
      if (st.status !== 'complete') throw new Error('Upload not complete');
    }
  } finally {
    handle.close();
  }
}
