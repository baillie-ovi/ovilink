<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\Database;
use OviLink\Core\HttpException;

/**
 * Safe image uploads:
 *  - size cap, MIME sniffed from bytes (never the client's claim)
 *  - only JPEG, PNG, WebP and GIF; SVG is refused (script risk)
 *  - decoded and re-encoded with GD, which strips EXIF/GPS metadata and
 *    any polyglot payload, and downscaled to a sane maximum
 *  - random file names, stored outside the web root, served with nosniff
 */
final class Uploads
{
    public const MAX_BYTES = 8 * 1024 * 1024;
    public const MAX_EDGE = 1600;

    public function __construct(private Database $db, private string $dir = OVILINK_ROOT . '/storage/uploads')
    {
    }

    public function dir(): string
    {
        return $this->dir;
    }

    public function usedBytes(int $userId): int
    {
        return (int) $this->db->value('SELECT COALESCE(SUM(size), 0) FROM uploads WHERE user_id = ?', [$userId]);
    }

    /** Store an uploaded file from $_FILES-like array. */
    public function storeUploaded(array $file, int $userId, ?int $quotaBytes = null): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new HttpException(422, '', ['file' => 'Choose one image to upload.']);
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new HttpException(422, '', ['file' => match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'That image is too large.',
                UPLOAD_ERR_NO_FILE => 'Choose an image to upload.',
                default => 'The upload failed. Please try again.',
            }]);
        }
        $tmp = (string) $file['tmp_name'];
        if (!defined('OVILINK_TESTING') && !is_uploaded_file($tmp)) {
            throw new HttpException(422, '', ['file' => 'The upload failed. Please try again.']);
        }
        return $this->storeBytes((string) file_get_contents($tmp), $userId, $quotaBytes);
    }

    public function storeBytes(string $bytes, int $userId, ?int $quotaBytes = null): array
    {
        if (strlen($bytes) === 0 || strlen($bytes) > self::MAX_BYTES) {
            throw new HttpException(422, '', ['file' => 'Images must be under 8 MB.']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            throw new HttpException(422, '', ['file' => 'Use a JPEG, PNG, WebP or GIF image.']);
        }
        $info = @getimagesizefromstring($bytes);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40_000_000) {
            throw new HttpException(422, '', ['file' => 'That image could not be read.']);
        }
        if (!function_exists('imagecreatefromstring')) {
            throw new HttpException(500, 'The GD image extension is required for uploads.');
        }
        $src = @imagecreatefromstring($bytes);
        if (!$src) {
            throw new HttpException(422, '', ['file' => 'That image could not be read.']);
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $src = $this->orient($src, $bytes);
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX_EDGE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($src);

        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($dst, null, 84);
            $ext = 'webp';
            $outMime = 'image/webp';
        } elseif ($mime === 'image/png' || $mime === 'image/gif') {
            imagepng($dst, null, 6);
            $ext = 'png';
            $outMime = 'image/png';
        } else {
            imagejpeg($dst, null, 85);
            $ext = 'jpg';
            $outMime = 'image/jpeg';
        }
        $out = (string) ob_get_clean();
        imagedestroy($dst);

        if ($quotaBytes !== null && $this->usedBytes($userId) + strlen($out) > $quotaBytes) {
            throw new HttpException(403, 'Your storage allowance is full. Delete unused images first.');
        }
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0750, true);
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        if (file_put_contents($this->dir . '/' . $name, $out, LOCK_EX) === false) {
            throw new HttpException(500, 'Could not save the image. Check storage/ is writable.');
        }
        $id = $this->db->insert('uploads', ['user_id' => $userId, 'filename' => $name, 'mime' => $outMime, 'size' => strlen($out), 'width' => $nw, 'height' => $nh, 'created_at' => now()]);
        return ['id' => $id, 'filename' => $name, 'url' => media_url($name), 'width' => $nw, 'height' => $nh, 'size' => strlen($out)];
    }

    public const MAX_VIDEO_BYTES = 12 * 1024 * 1024;
    public const MAX_FONT_BYTES = 1024 * 1024;

    /** Background video: MP4 (ISO base media) or WebM (EBML). Sniffed by magic bytes, never executed. */
    public function storeVideo(array $file, int $userId, ?int $quotaBytes = null): array
    {
        $bytes = $this->readUploadedFile($file, 'Choose a video to upload.');
        if (strlen($bytes) > self::MAX_VIDEO_BYTES) {
            throw new HttpException(422, '', ['file' => 'Background videos must be under 12 MB. Compress or trim the clip.']);
        }
        if (substr($bytes, 4, 4) === 'ftyp') {
            $ext = 'mp4';
            $mime = 'video/mp4';
        } elseif (substr($bytes, 0, 4) === "\x1A\x45\xDF\xA3") {
            $ext = 'webm';
            $mime = 'video/webm';
        } else {
            throw new HttpException(422, '', ['file' => 'Use an MP4 (H.264) or WebM video.']);
        }
        return $this->storeRaw($bytes, $ext, $mime, $userId, $quotaBytes);
    }

    /** Custom font: WOFF2 only (magic "wOF2"). */
    public function storeFont(array $file, int $userId, ?int $quotaBytes = null): array
    {
        $bytes = $this->readUploadedFile($file, 'Choose a font file to upload.');
        if (strlen($bytes) > self::MAX_FONT_BYTES) {
            throw new HttpException(422, '', ['file' => 'Font files must be under 1 MB.']);
        }
        if (substr($bytes, 0, 4) !== 'wOF2') {
            throw new HttpException(422, '', ['file' => 'Upload a .woff2 font file.']);
        }
        return $this->storeRaw($bytes, 'woff2', 'font/woff2', $userId, $quotaBytes);
    }

    private function readUploadedFile(array $file, string $missing): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new HttpException(422, '', ['file' => ($file['error'] ?? 0) === UPLOAD_ERR_NO_FILE ? $missing : 'The upload failed or the file is too large.']);
        }
        $tmp = (string) $file['tmp_name'];
        if (!defined('OVILINK_TESTING') && !is_uploaded_file($tmp)) {
            throw new HttpException(422, '', ['file' => 'The upload failed. Please try again.']);
        }
        return (string) file_get_contents($tmp);
    }

    private function storeRaw(string $bytes, string $ext, string $mime, int $userId, ?int $quotaBytes): array
    {
        if ($quotaBytes !== null && $this->usedBytes($userId) + strlen($bytes) > $quotaBytes) {
            throw new HttpException(403, 'Your storage allowance is full. Delete unused files first.');
        }
        if (!is_dir($this->dir)) {
            mkdir($this->dir, 0750, true);
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        if (file_put_contents($this->dir . '/' . $name, $bytes, LOCK_EX) === false) {
            throw new HttpException(500, 'Could not save the file. Check storage/ is writable.');
        }
        $id = $this->db->insert('uploads', ['user_id' => $userId, 'filename' => $name, 'mime' => $mime, 'size' => strlen($bytes), 'width' => 0, 'height' => 0, 'created_at' => now()]);
        return ['id' => $id, 'filename' => $name, 'url' => media_url($name), 'width' => 0, 'height' => 0, 'size' => strlen($bytes)];
    }

    private function orient(\GdImage $img, string $bytes): \GdImage
    {
        $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes));
        $o = (int) ($exif['Orientation'] ?? 1);
        $rot = match ($o) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($rot !== 0) {
            $r = imagerotate($img, $rot, 0);
            if ($r) {
                imagedestroy($img);
                return $r;
            }
        }
        return $img;
    }

    public function forUser(int $userId): array
    {
        return $this->db->all('SELECT id, filename, mime, size, width, height, created_at FROM uploads WHERE user_id = ? ORDER BY id DESC LIMIT 200', [$userId]);
    }

    public function path(string $filename): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.(webp|jpg|png|gif|mp4|webm|woff2)$/', $filename)) {
            return null;
        }
        $p = $this->dir . '/' . $filename;
        return is_file($p) ? $p : null;
    }

    public function delete(int $userId, int $uploadId): void
    {
        $u = $this->db->one('SELECT * FROM uploads WHERE id = ? AND user_id = ?', [$uploadId, $userId]);
        if (!$u) {
            throw new HttpException(404, 'Image not found');
        }
        $this->db->delete('uploads', 'id = ?', [$u['id']]);
        @unlink($this->dir . '/' . $u['filename']);
    }
}
