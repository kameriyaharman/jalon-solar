<?php

/**
 * Resumable chunked uploads for installation videos.
 * Works on weak mobile networks: the app asks how many bytes the server already has and continues from there.
 *
 *  POST /api/uploads            {name,size,mime,duration_sec}  → {upload_id, received, chunk_size}
 *  GET  /api/uploads/{id}                                     → {received, status}
 *  POST /api/uploads/{id}/chunk?offset=N   (raw bytes body)    → {received, status}
 */
final class Uploads
{
    public const CHUNK_SIZE = 1048576; // 1 MB — safe for shared hosting limits
    private const VIDEO_EXT = ['mp4', 'mov', '3gp', 'mkv', 'webm', 'm4v'];

    public static function init(array $user, array $d): array
    {
        $name = basename((string)($d['name'] ?? 'video.mp4'));
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION)) ?: 'mp4';
        if (!in_array($ext, self::VIDEO_EXT, true)) {
            throw new InvalidArgumentException('Only video files are allowed');
        }
        $size = (int)($d['size'] ?? 0);
        $maxMb = (int)setting('max_video_mb', 500);
        if ($size <= 0 || $size > $maxMb * 1048576) {
            throw new InvalidArgumentException("Video size must be under $maxMb MB");
        }
        $duration = (int)round((float)($d['duration_sec'] ?? 0));
        $min = (int)setting('min_video_seconds', 60);
        if ($duration < $min) {
            throw new InvalidArgumentException("Video kam se kam 1 minute ka hona chahiye — 1 मिनट से छोटा वीडियो अपलोड नहीं होगा / Video must be at least $min seconds");
        }
        $id = random_token(16);
        DB::insert('uploads', [
            'id' => $id, 'user_id' => $user['id'], 'original_name' => mb_substr($name, 0, 200),
            'mime' => mb_substr((string)($d['mime'] ?? 'video/mp4'), 0, 80), 'total_size' => $size, 'duration_sec' => $duration,
        ]);
        return ['upload_id' => $id, 'received' => 0, 'chunk_size' => self::CHUNK_SIZE, 'status' => 'uploading'];
    }

    public static function status(array $user, string $id): array
    {
        $u = self::get($user, $id);
        return ['upload_id' => $id, 'received' => (int)$u['received'], 'total' => (int)$u['total_size'], 'status' => $u['status']];
    }

    public static function chunk(array $user, string $id, int $offset): array
    {
        $u = self::get($user, $id);
        if ($u['status'] !== 'uploading') {
            return self::status($user, $id);
        }
        if ($offset !== (int)$u['received']) {
            // client is out of sync — tell it where to resume
            return ['upload_id' => $id, 'received' => (int)$u['received'], 'total' => (int)$u['total_size'], 'status' => 'uploading', 'resync' => true];
        }
        $part = STORAGE . '/uploads/chunks/' . $id . '.part';
        $in = fopen('php://input', 'rb');
        $out = fopen($part, 'ab');
        $written = stream_copy_to_stream($in, $out, self::CHUNK_SIZE * 8);
        fclose($in);
        fclose($out);
        clearstatcache(true, $part);
        $received = filesize($part);
        if ($received > (int)$u['total_size']) {
            // corrupted — truncate back
            $h = fopen($part, 'r+');
            ftruncate($h, (int)$u['received']);
            fclose($h);
            throw new InvalidArgumentException('Chunk exceeds declared file size');
        }
        DB::run('UPDATE uploads SET received = ? WHERE id = ?', [$received, $id]);

        if ($received === (int)$u['total_size']) {
            self::finalize($u, $part);
        }
        return self::status($user, $id);
    }

    /** Simple single-request upload (website / small files). */
    public static function single(array $user, array $file, int $durationSec): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Video upload failed');
        }
        $init = self::init($user, ['name' => $file['name'], 'size' => $file['size'], 'mime' => $file['type'] ?? 'video/mp4', 'duration_sec' => $durationSec]);
        $part = STORAGE . '/uploads/chunks/' . $init['upload_id'] . '.part';
        move_uploaded_file($file['tmp_name'], $part);
        DB::run('UPDATE uploads SET received = total_size WHERE id = ?', [$init['upload_id']]);
        $u = DB::one('SELECT * FROM uploads WHERE id = ?', [$init['upload_id']]);
        self::finalize($u, $part);
        return self::status($user, $init['upload_id']);
    }

    private static function finalize(array $u, string $part): void
    {
        $ext = strtolower(pathinfo($u['original_name'], PATHINFO_EXTENSION)) ?: 'mp4';
        $rel = 'videos/' . date('Ym') . '/' . $u['id'] . '.' . $ext;
        $dest = STORAGE . '/uploads/' . $rel;
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0775, true);
        }
        rename($part, $dest);

        // Trust the server, not the phone, when ffprobe is available.
        $duration = (int)$u['duration_sec'];
        $probe = self::probeDuration($dest);
        if ($probe !== null) {
            $duration = (int)floor($probe);
        }
        DB::run("UPDATE uploads SET status = 'complete', final_path = ?, duration_sec = ? WHERE id = ?", [$rel, $duration, $u['id']]);
    }

    public static function probeDuration(string $file): ?float
    {
        if (!function_exists('shell_exec') || in_array('shell_exec', array_map('trim', explode(',', (string)ini_get('disable_functions'))), true)) {
            return null;
        }
        $bin = trim((string)@shell_exec('command -v ffprobe 2>/dev/null'));
        if ($bin === '') {
            return null;
        }
        $out = @shell_exec(escapeshellarg($bin) . ' -v error -show_entries format=duration -of csv=p=0 ' . escapeshellarg($file) . ' 2>/dev/null');
        $v = (float)trim((string)$out);
        return $v > 0 ? $v : null;
    }

    private static function get(array $user, string $id): array
    {
        $u = DB::one('SELECT * FROM uploads WHERE id = ? AND user_id = ?', [$id, $user['id']]);
        if (!$u) {
            throw new InvalidArgumentException('Upload not found');
        }
        return $u;
    }
}
