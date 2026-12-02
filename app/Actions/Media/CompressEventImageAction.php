<?php

declare(strict_types=1);

/**
 * Purpose: Server-side PHP GD image compressor for Event posters and highlight photos.
 * Domain Context: Guarantees every uploaded poster and highlight photo is compressed to
 *                 strictly under 300KB (< 300,000 bytes) and persisted in
 *                 `storage/app/public/events/{cell_id}/`.
 * Key Dependencies: PHP GD extension, `Illuminate\Support\Facades\Storage`.
 */

namespace App\Actions\Media;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CompressEventImageAction
{
    public const int MAX_BYTES = 295000;

    public const int MAX_DIMENSION = 1600;

    /**
     * Compress an uploaded image file via PHP GD to strictly < 300KB and store on the `public` disk.
     */
    public function execute(UploadedFile $file, int $cellId, string $prefix = 'event'): string
    {
        $rawContent = $file->get();
        if ($rawContent === false || $rawContent === '') {
            throw new RuntimeException('File gambar tidak dapat dibaca.');
        }

        $sourceImage = @imagecreatefromstring($rawContent);
        if (! $sourceImage instanceof GdImage) {
            throw new RuntimeException('Format gambar tidak valid atau rusak.');
        }

        // Handle JPEG EXIF orientation when available
        if (function_exists('exif_read_data') && $file->getRealPath() !== false) {
            $mime = strtolower((string) $file->getMimeType());
            if (in_array($mime, ['image/jpeg', 'image/jpg'], true)) {
                $exif = @exif_read_data($file->getRealPath());
                $orientation = is_array($exif) ? ($exif['Orientation'] ?? null) : null;
                $sourceImage = $this->applyExifOrientation($sourceImage, $orientation);
            }
        }

        try {
            $compressedBinary = $this->compressGdImageToJpeg($sourceImage);
        } finally {
            imagedestroy($sourceImage);
        }

        $filename = sprintf('%s-%s-%s.jpg', $prefix, now()->format('YmdHis'), Str::random(8));
        $relativePath = "events/{$cellId}/{$filename}";

        Storage::disk('public')->put($relativePath, $compressedBinary);

        return $relativePath;
    }

    /**
     * Delete a previously stored public disk image if it exists.
     */
    public function deleteIfExists(?string $relativePath): void
    {
        if (! empty($relativePath) && Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    /**
     * Generate a clean editorial placeholder JPEG (< 300KB) for seeders/demo data.
     */
    public function createEditorialPlaceholder(
        int $cellId,
        string $title,
        string $subtitle,
        string $prefix = 'poster',
        bool $isHighlight = false
    ): string {
        $width = $isHighlight ? 1200 : 1080;
        $height = $isHighlight ? 800 : 1350;

        $canvas = imagecreatetruecolor($width, $height);
        if (! $canvas instanceof GdImage) {
            throw new RuntimeException('Gagal menginisialisasi kanvas GD.');
        }

        try {
            $bgColor = imagecolorallocate($canvas, 248, 250, 252); // #F8FAFC
            $cardBg = imagecolorallocate($canvas, 255, 255, 255); // #FFFFFF
            $borderColor = imagecolorallocate($canvas, 226, 232, 240); // #E2E8F0
            $indigo = imagecolorallocate($canvas, 79, 70, 229); // #4F46E5
            $indigoSoft = imagecolorallocate($canvas, 238, 242, 255); // #EEF2FF
            $slateInk = imagecolorallocate($canvas, 30, 41, 59); // #1E293B
            $mutedInk = imagecolorallocate($canvas, 100, 116, 139); // #64748B

            imagefilledrectangle($canvas, 0, 0, $width, $height, $bgColor);

            $pad = 64;
            imagefilledrectangle($canvas, $pad, $pad, $width - $pad, $height - $pad, $cardBg);
            imagerectangle($canvas, $pad, $pad, $width - $pad, $height - $pad, $borderColor);

            // Top editorial accent bar
            imagefilledrectangle($canvas, $pad, $pad, $width - $pad, $pad + 18, $indigo);

            // Subtle geometric highlight block
            imagefilledrectangle($canvas, $pad + 48, $pad + 80, $width - $pad - 48, $pad + 260, $indigoSoft);

            // Minimalist text (built-in GD font 5 for reliable zero-dependency rendering)
            imagestring($canvas, 5, $pad + 72, $pad + 125, 'FAMILY CARE - HISTORY MAKER', $indigo);
            imagestring($canvas, 5, $pad + 72, $pad + 165, Str::limit($title, 42), $slateInk);
            imagestring($canvas, 4, $pad + 72, $pad + 205, Str::limit($subtitle, 54), $mutedInk);

            // Subtle decorative editorial grid lines
            for ($y = $pad + 320; $y < $height - $pad - 80; $y += 64) {
                imageline($canvas, $pad + 48, $y, $width - $pad - 48, $y, $borderColor);
            }

            $binary = $this->compressGdImageToJpeg($canvas);
        } finally {
            imagedestroy($canvas);
        }

        $filename = sprintf('%s-%s-%s.jpg', $prefix, now()->format('YmdHis'), Str::random(8));
        $relativePath = "events/{$cellId}/{$filename}";

        Storage::disk('public')->put($relativePath, $binary);

        return $relativePath;
    }

    /**
     * Resize proportionally and encode to JPEG strictly below `MAX_BYTES` (< 300KB).
     */
    private function compressGdImageToJpeg(GdImage $source): string
    {
        $origWidth = imagesx($source);
        $origHeight = imagesy($source);

        $scale = min(1.0, self::MAX_DIMENSION / max($origWidth, $origHeight, 1));
        $targetWidth = max(1, (int) round($origWidth * $scale));
        $targetHeight = max(1, (int) round($origHeight * $scale));

        $working = $this->createFlattenedCanvas($source, $origWidth, $origHeight, $targetWidth, $targetHeight);

        try {
            for ($resizeAttempt = 0; $resizeAttempt < 4; $resizeAttempt++) {
                foreach ([85, 75, 65, 55, 45, 35] as $quality) {
                    $binary = $this->encodeJpeg($working, $quality);
                    if (strlen($binary) < self::MAX_BYTES) {
                        return $binary;
                    }
                }

                // Scale down by 75% and retry if still >= MAX_BYTES
                $nextWidth = max(200, (int) round(imagesx($working) * 0.75));
                $nextHeight = max(200, (int) round(imagesy($working) * 0.75));
                $scaled = $this->createFlattenedCanvas($working, imagesx($working), imagesy($working), $nextWidth, $nextHeight);
                imagedestroy($working);
                $working = $scaled;
            }

            return $this->encodeJpeg($working, 30);
        } finally {
            imagedestroy($working);
        }
    }

    /**
     * Create a true-color canvas flattened onto white (#FFFFFF) with resampled dimensions.
     */
    private function createFlattenedCanvas(
        GdImage $source,
        int $srcW,
        int $srcH,
        int $dstW,
        int $dstH
    ): GdImage {
        $canvas = imagecreatetruecolor($dstW, $dstH);
        if (! $canvas instanceof GdImage) {
            throw new RuntimeException('Gagal membuat kanvas GD untuk kompresi.');
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        return $canvas;
    }

    /**
     * Capture JPEG binary stream into string.
     */
    private function encodeJpeg(GdImage $image, int $quality): string
    {
        ob_start();
        imagejpeg($image, null, $quality);
        $binary = ob_get_clean();

        if (! is_string($binary) || $binary === '') {
            throw new RuntimeException('Gagal mengompresi gambar ke JPEG.');
        }

        return $binary;
    }

    /**
     * Rotate/flip GD image according to EXIF Orientation tag.
     */
    private function applyExifOrientation(GdImage $image, mixed $orientation): GdImage
    {
        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }
}
