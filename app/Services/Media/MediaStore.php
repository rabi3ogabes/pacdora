<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Normalises every image to WebP (re-encoding also strips EXIF and any payload hidden in the
 * original file) and writes a small thumbnail next to it for listing grids.
 */
class MediaStore
{
    public const MAX_EDGE = 2000;

    public const THUMB_EDGE = 720;

    public const MAX_PIXELS = 40_000_000;

    /** @return array{path:string,width:int,height:int,bytes:int} */
    public function storeUpload(UploadedFile $file, string $directory, ?string $nameHint = null): array
    {
        return $this->storeBinary((string) file_get_contents($file->getRealPath()), $directory, $nameHint ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
    }

    /** @return array{path:string,width:int,height:int,bytes:int} */
    public function storeBinary(string $binary, string $directory, ?string $nameHint = null): array
    {
        $info = @getimagesizefromstring($binary);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            throw new RuntimeException('The file is not a supported image (JPEG, PNG, WebP or GIF).');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('The image is too large to process (over 40 megapixels).');
        }

        $source = @imagecreatefromstring($binary);
        if (! $source) {
            throw new RuntimeException('The image could not be decoded.');
        }

        return $this->storeGd($source, $directory, $nameHint);
    }

    /** @return array{path:string,width:int,height:int,bytes:int} */
    public function storeGd(\GdImage $source, string $directory, ?string $nameHint = null): array
    {
        $full = $this->fit($source, self::MAX_EDGE);
        $thumb = $this->fit($source, self::THUMB_EDGE);

        $name = trim(Str::limit(Str::slug((string) $nameHint), 60, ''), '-') ?: 'image';
        $path = trim($directory, '/').'/'.$name.'-'.Str::lower(Str::random(8)).'.webp';

        $bytes = $this->encode($full, 84);
        Storage::disk('public')->put($path, $bytes);
        Storage::disk('public')->put(self::thumbPath($path), $this->encode($thumb, 78));

        return ['path' => $path, 'width' => imagesx($full), 'height' => imagesy($full), 'bytes' => strlen($bytes)];
    }

    public static function thumbPath(string $path): string
    {
        return preg_replace('/\.webp$/', '', $path).'-thumb.webp';
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete([$path, self::thumbPath($path)]);
        }
    }

    private function fit(\GdImage $source, int $maxEdge): \GdImage
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, $maxEdge / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $canvas = imagecreatetruecolor($nw, $nh);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $canvas;
    }

    private function encode(\GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }
}
