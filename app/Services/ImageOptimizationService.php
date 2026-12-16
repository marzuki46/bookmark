<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class ImageOptimizationService
{
    public function storeAsWebp(UploadedFile $file, string $directory, int $quality = 90): string
    {
        if (! function_exists('imagewebp')) {
            throw new RuntimeException('Server belum mendukung konversi WebP.');
        }

        $dimensions = @getimagesize($file->getRealPath());
        if (! $dimensions || ($dimensions[0] * $dimensions[1]) > 3_000_000) {
            throw new RuntimeException('Gambar terlalu besar untuk diproses server. Kecilkan resolusi gambar menjadi maksimal sekitar 3 megapiksel lalu coba lagi.');
        }

        $source = $this->createSource($file->getRealPath());
        if (! $source) {
            throw new RuntimeException('Gambar tidak dapat diproses.');
        }

        $source = $this->applyOrientation($source, $file->getRealPath());
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $maxWidth = 2400;
        $scale = min(1, $maxWidth / max(1, $sourceWidth));
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $canvas = imagecreatetruecolor($width, $height);

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        $disk = Storage::disk('public');
        $disk->makeDirectory($directory);
        $relativePath = trim($directory, '/').'/'.Str::uuid()->toString().'.webp';
        $absolutePath = $disk->path($relativePath);
        if (! imagewebp($canvas, $absolutePath, $quality)) {
            imagedestroy($source);
            imagedestroy($canvas);
            throw new RuntimeException('Gambar WebP tidak dapat disimpan.');
        }

        imagedestroy($source);
        imagedestroy($canvas);

        return $relativePath;
    }

    private function createSource(?string $path): mixed
    {
        if (! $path || ! is_file($path)) {
            return null;
        }

        return match (strtolower((string) @mime_content_type($path))) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => null,
        };
    }

    private function applyOrientation(mixed $image, ?string $path): mixed
    {
        if (! $path || ! function_exists('exif_read_data') || @mime_content_type($path) !== 'image/jpeg') {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
