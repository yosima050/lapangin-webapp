<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadService
{
    /**
     * Optimize and store an uploaded image as WebP.
     * Falls back to storing the original file if GD/WebP is unavailable or decoding fails.
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory,
        int $maxWidth = 1280,
        int $quality = 82,
        string $disk = 'public'
    ): string {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return $file->store($directory, $disk);
        }

        $image = $this->createImageResource($realPath, (string) $file->getMimeType());
        if ($image === false) {
            return $file->store($directory, $disk);
        }

        // Fix rotated JPEG photos from smartphones when EXIF is available
        $image = $this->applyExifOrientation($image, $realPath, (string) $file->getMimeType());

        // Ensure truecolor + alpha transparency support for WebP encoding
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, true);
        imagesavealpha($image, true);

        $origWidth = imagesx($image);
        $origHeight = imagesy($image);

        $outputImage = $image;
        if ($maxWidth > 0 && $origWidth > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = max(1, (int) round(($origHeight / $origWidth) * $newWidth));

            $resized = imagecreatetruecolor($newWidth, $newHeight);
            if ($resized !== false) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);

                imagecopyresampled(
                    $resized,
                    $image,
                    0,
                    0,
                    0,
                    0,
                    $newWidth,
                    $newHeight,
                    $origWidth,
                    $origHeight
                );

                $outputImage = $resized;
            }
        }

        ob_start();
        $encoded = imagewebp($outputImage, null, max(1, min(100, $quality)));
        $webpBinary = ob_get_clean();

        unset($image, $outputImage);

        if (! $encoded || $webpBinary === false || $webpBinary === '') {
            return $file->store($directory, $disk);
        }

        $filename = Str::uuid()->toString() . '.webp';
        $relativePath = trim($directory, '/') . '/' . $filename;

        Storage::disk($disk)->put($relativePath, $webpBinary, 'public');

        return $relativePath;
    }

    /**
     * Delete a previously stored local image path (ignores external URLs).
     */
    public function delete(?string $path, string $disk = 'public'): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function createImageResource(string $path, string $mimeType): \GdImage|false
    {
        $detectedMime = strtolower($mimeType);
        $imageInfo = @getimagesize($path);
        if (is_array($imageInfo) && ! empty($imageInfo['mime'])) {
            $detectedMime = strtolower((string) $imageInfo['mime']);
        }

        return match ($detectedMime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => ($raw = @file_get_contents($path)) !== false ? @imagecreatefromstring($raw) : false,
        };
    }

    private function applyExifOrientation(\GdImage $image, string $path, string $mimeType): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array(strtolower($mimeType), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => false,
        };

        return $rotated !== false ? $rotated : $image;
    }
}
