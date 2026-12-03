<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Konversi gambar (JPEG/PNG/GIF statis/BMP/WebP) ke WebP memakai GD. */
class Webp
{
    public const CONVERTIBLE = ['image/jpeg', 'image/png', 'image/bmp', 'image/x-ms-bmp', 'image/webp'];

    public static function isConvertible(UploadedFile $file): bool
    {
        return in_array($file->getMimeType(), self::CONVERTIBLE, true);
    }

    /**
     * Simpan upload. Gambar → WebP; file lain disimpan apa adanya.
     *
     * @return array{path: string, name: string}
     */
    public static function storeUpload(UploadedFile $file, string $dir, int $maxDim = 2000, int $quality = 82): array
    {
        $original = $file->getClientOriginalName();
        if (self::isConvertible($file)) {
            $binary = self::convert(file_get_contents($file->getRealPath()), $maxDim, $quality);
            if ($binary !== null) {
                $path = trim($dir, '/').'/'.Str::random(32).'.webp';
                Storage::disk('local')->put($path, $binary);

                return ['path' => $path, 'name' => pathinfo($original, PATHINFO_FILENAME).'.webp'];
            }
        }

        return ['path' => $file->store($dir, 'local'), 'name' => $original];
    }

    /** Simpan data biner gambar sebagai WebP. Null bila bukan gambar valid. */
    public static function storeBinary(string $binary, string $path, int $maxDim = 1280, int $quality = 75): ?string
    {
        $webp = self::convert($binary, $maxDim, $quality);
        if ($webp === null) {
            return null;
        }
        Storage::disk('local')->put($path, $webp);

        return $path;
    }

    public static function convert(string $binary, int $maxDim, int $quality): ?string
    {
        if (@getimagesizefromstring($binary) === false) {
            return null;
        }
        $img = @imagecreatefromstring($binary);
        if (! $img) {
            return null;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $maxDim / max($w, $h));
        if ($scale < 1) {
            $nw = (int) round($w * $scale);
            $nh = (int) round($h * $scale);
            $resized = imagecreatetruecolor($nw, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        } elseif (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        imagesavealpha($img, true);

        ob_start();
        imagewebp($img, null, $quality);
        $out = ob_get_clean();
        imagedestroy($img);

        return $out ?: null;
    }

    /** Potong persegi di tengah (avatar). */
    public static function storeSquare(UploadedFile $file, string $path, int $size = 400): ?string
    {
        $img = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $side = min($w, $h);
        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $img, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);
        ob_start();
        imagewebp($dst, null, 85);
        Storage::disk('local')->put($path, ob_get_clean());
        imagedestroy($img);
        imagedestroy($dst);

        return $path;
    }
}
