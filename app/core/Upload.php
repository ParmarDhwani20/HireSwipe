<?php
/** Checks and stores uploaded files. Files live in storage/, outside the web folder. */
class Upload
{
    const IMAGE_MAX = 1048576;      // 1 MB
    const PDF_MAX   = 5 * 1048576;  // 5 MB

    /** Pick one file from $_FILES, also for array inputs like ticket_file[2]. */
    public static function get(string $field, ?int $index = null): ?array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f) {
            return null;
        }
        if ($index !== null) {
            $f = array_map(fn($part) => is_array($part) ? ($part[$index] ?? null) : null, $f);
        }
        if (!is_int($f['error'] ?? null) || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $f;
    }

    /** Returns the stored path, or null when the file is not a small JPG/PNG. */
    public static function image(array $f): ?string
    {
        if (!self::sizeOk($f, self::IMAGE_MAX)) {
            return null;
        }
        $info = @getimagesize($f['tmp_name']);
        $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][$info[2] ?? 0] ?? null;
        if (!$ext || $info[0] > 6000 || $info[1] > 6000) {
            return null;
        }
        // The browser already crops the picture square. If the GD extension is on,
        // redraw it here too: this enforces the square and removes hidden data.
        if (function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
            $src = $ext === 'jpg' ? @imagecreatefromjpeg($f['tmp_name']) : @imagecreatefrompng($f['tmp_name']);
            if (!$src) {
                return null;
            }
            $side = min($info[0], $info[1]);
            $size = min($side, 600);
            $out  = imagecreatetruecolor($size, $size);
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            imagecopyresampled($out, $src, 0, 0, intdiv($info[0] - $side, 2), intdiv($info[1] - $side, 2), $size, $size, $side, $side);
            $path = self::newPath('jpg');
            return imagejpeg($out, ROOT . '/storage/uploads/' . $path, 85) ? $path : null;
        }
        return self::move($f, $ext);
    }

    /** Returns ['path', 'name', 'size'], or null when the file is not a PDF up to 5 MB. */
    public static function pdf(array $f): ?array
    {
        if (!self::sizeOk($f, self::PDF_MAX)) {
            return null;
        }
        $isPdf = file_get_contents($f['tmp_name'], false, null, 0, 5) === '%PDF-'
            && strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) === 'pdf';
        if (!$isPdf) {
            return null;
        }
        $path = self::move($f, 'pdf');
        $name = mb_substr(preg_replace('/[^\p{L}\p{M}\p{N} ._()-]/u', '_', basename($f['name'])) ?? 'file.pdf', -200);
        return $path ? ['path' => $path, 'name' => $name, 'size' => (int) $f['size']] : null;
    }

    private static function sizeOk(array $f, int $max): bool
    {
        return $f['error'] === UPLOAD_ERR_OK && $f['size'] > 0 && $f['size'] <= $max && is_uploaded_file($f['tmp_name']);
    }

    /** Random name: users can never choose where or under what name a file is saved. */
    private static function newPath(string $ext): string
    {
        return bin2hex(random_bytes(16)) . '.' . $ext;
    }

    private static function move(array $f, string $ext): ?string
    {
        $path = self::newPath($ext);
        return move_uploaded_file($f['tmp_name'], ROOT . '/storage/uploads/' . $path) ? $path : null;
    }
}
