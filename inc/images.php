<?php
declare(strict_types=1);

/**
 * Bilder nach dem Hochladen aufbereiten (GD):
 * - Handyfotos nach EXIF richtig drehen
 * - auf höchstens IMAGE_MAX_EDGE Pixel verkleinern und als WebP speichern, wenn das kleiner ist
 * - Vorschaubild (<stored>.thumb.webp) für Dateiliste und Karten
 * Animierte GIFs und andere Formate bleiben unverändert.
 */

const IMAGE_MAX_EDGE = 2560;
const IMAGE_THUMB_EDGE = 480;
const IMAGE_WEBP_QUALITY = 82;

function image_tools_available(): bool
{
    return function_exists('imagecreatefromstring') && function_exists('imagewebp');
}

/** Pfad des Vorschaubilds zu einer gespeicherten Datei. */
function image_thumb_path(string $path): string
{
    return $path . '.thumb.webp';
}

/**
 * Bereitet ein gespeichertes Bild auf. Gibt ['mime' => …, 'size' => …, 'converted' => bool, 'thumb' => bool] zurück.
 * Fehler werden geschluckt: dann bleibt die Originaldatei unverändert.
 */
function image_optimize(string $path, string $mime): array
{
    $result = ['mime' => $mime, 'size' => (int)@filesize($path), 'converted' => false, 'thumb' => false];
    if (!image_tools_available() || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return $result;
    }
    try {
        $info = @getimagesize($path);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 50000000) {
            return $result; // unlesbar oder absurd groß (Speicher schonen)
        }
        // 4 Byte je Bildpunkt, beim Drehen liegt das Bild zweimal da: Reicht der Speicher nicht, bräche PHP sonst mittendrin ab
        $need = memory_get_usage() + $info[0] * $info[1] * 8 + (64 << 20);
        $limit = ini_bytes('memory_limit');
        if ($limit > 0 && $limit < $need && (@ini_set('memory_limit', (string)$need) === false || ini_bytes('memory_limit') < $need)) {
            return $result;
        }
        $img = @imagecreatefromstring((string)file_get_contents($path));
        if (!$img) {
            return $result;
        }
        $rotated = false;
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $orientation = (int)($exif['Orientation'] ?? 1);
            $turn = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($turn !== 0) {
                $turnedImg = imagerotate($img, $turn, 0);
                if ($turnedImg) {
                    $img = $turnedImg;
                    $rotated = true;
                }
            }
        }
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($img, false);
            imagesavealpha($img, true);
        }
        $w = imagesx($img);
        $h = imagesy($img);

        // Hauptbild: verkleinern und als WebP, wenn es dadurch kleiner wird (oder gedreht werden musste)
        $scale = min(1.0, IMAGE_MAX_EDGE / max($w, $h));
        $main = $scale < 1.0 ? image_resized($img, (int)round($w * $scale), (int)round($h * $scale)) : $img;
        $tmp = $path . '.tmp.webp';
        if (imagewebp($main, $tmp, IMAGE_WEBP_QUALITY) && is_file($tmp)) {
            $newSize = (int)filesize($tmp);
            if ($newSize > 0 && ($newSize < $result['size'] || $rotated)) {
                rename($tmp, $path);
                $result = ['mime' => 'image/webp', 'size' => $newSize, 'converted' => true, 'thumb' => false];
            } else {
                @unlink($tmp);
            }
        }

        // Vorschaubild
        $tScale = min(1.0, IMAGE_THUMB_EDGE / max($w, $h));
        $thumb = image_resized($img, max(1, (int)round($w * $tScale)), max(1, (int)round($h * $tScale)));
        if (imagewebp($thumb, image_thumb_path($path), 75)) {
            $result['thumb'] = true;
        }
        // Bildobjekte gibt PHP selbst frei (imagedestroy ist seit 8.5 veraltet)
    } catch (Throwable $e) {
        @unlink($path . '.tmp.webp');
    }
    return $result;
}

function image_resized($img, int $w, int $h)
{
    if ($w === imagesx($img) && $h === imagesy($img)) {
        return $img;
    }
    $out = imagecreatetruecolor($w, $h);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagecopyresampled($out, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));
    return $out;
}
