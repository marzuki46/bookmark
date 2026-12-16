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

        return $this->storePathAsWebp($file->getRealPath(), $directory, $quality);
    }

    public function storePathAsWebp(string $path, string $directory, int $quality = 90): string
    {
        if (! function_exists('imagewebp')) {
            throw new RuntimeException('Server belum mendukung konversi WebP.');
        }

        $dimensions = @getimagesize($path);
        if (! $dimensions) {
            throw new RuntimeException('Format gambar tidak dapat dibaca. Gunakan JPG, PNG, atau WebP.');
        }

        // GD expands compressed files into raw pixels. File 495 KB can therefore
        // require much more than 495 KB of PHP memory while being decoded.
        $pixelCount = (int) $dimensions[0] * (int) $dimensions[1];
        $estimatedBytes = $pixelCount * 16;
        $availableBytes = $this->memoryLimitBytes() - memory_get_usage(true);
        if ($estimatedBytes > max(16 * 1024 * 1024, (int) ($availableBytes * 0.65))) {
            throw new RuntimeException('Resolusi gambar terlalu tinggi untuk diproses server. Turunkan ukuran gambar, misalnya menjadi 1920×1080, lalu coba lagi. Ukuran file kecil belum tentu membutuhkan memori kecil.');
        }

        $source = $this->createSource($path);
        if (! $source) {
            throw new RuntimeException('Gambar tidak dapat diproses.');
        }

        $source = $this->applyOrientation($source, $path);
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

        $disk = Storage::disk('local');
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

    private function memoryLimitBytes(): int
    {
        $value = trim((string) ini_get('memory_limit'));
        if ($value === '' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;
        $multiplier = match ($unit) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };

        return (int) ($number * $multiplier);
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
