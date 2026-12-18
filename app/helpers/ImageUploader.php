<?php
declare(strict_types=1);

/**
 * Secure Image Uploader
 * Validates MIME via finfo, re-encodes with GD, resizes to max 800px, and stores WebP
 * inside /public_html/uploads/{restaurant_id}/.
 */
final class ImageUploader
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp'],
    ];

    /**
     * Process and store an uploaded image for a specific tenant restaurant.
     *
     * @return string Relative public path (e.g. "uploads/1/a1b2c3.webp")
     */
    public static function upload(array $file, int $restaurantId, ?int $maxDim = null): string
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new InvalidArgumentException('Invalid upload payload.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException(self::uploadErrorMessage((int) $file['error']));
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new InvalidArgumentException('Uploaded file could not be verified.');
        }

        $maxBytes = (int) Config::get('uploads.max_bytes', 3 * 1024 * 1024);
        $size     = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $mb = round($maxBytes / (1024 * 1024), 1);
            throw new InvalidArgumentException("Image size must be under {$mb} MB.");
        }

        // Validate real MIME type via finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($tmpPath);
        if (!array_key_exists($mime, self::ALLOWED_MIMES)) {
            throw new InvalidArgumentException('Only JPG, PNG, and WebP images are allowed.');
        }

        // Validate extension whitelist
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_MIMES[$mime], true)) {
            throw new InvalidArgumentException('File extension does not match image content.');
        }

        // Verify image dimensions cleanly
        $info = @getimagesize($tmpPath);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            throw new InvalidArgumentException('The uploaded file is not a valid image.');
        }

        if (!extension_loaded('gd') || !function_exists('imagewebp')) {
            throw new RuntimeException('PHP GD extension with WebP support is required to process images.');
        }

        $src = self::createGdResource($tmpPath, $mime);
        if ($src === null) {
            throw new InvalidArgumentException('Could not decode image data.');
        }

        try {
            if ($mime === 'image/jpeg') {
                $src = self::fixJpegOrientation($src, $tmpPath);
            }

            $origW = imagesx($src);
            $origH = imagesy($src);
            $limit = $maxDim ?? (int) Config::get('uploads.max_width', 800);

            [$newW, $newH] = self::fitDimensions($origW, $origH, $limit);
            $dst = imagecreatetruecolor($newW, $newH);
            if ($dst === false) {
                throw new RuntimeException('Failed to allocate image canvas.');
            }

            try {
                // Preserve alpha transparency for PNG/WebP
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);

                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                $baseUploadsDir = rtrim((string) Config::get('uploads.path'), '/\\');
                $tenantDir      = $baseUploadsDir . '/' . $restaurantId;
                if (!is_dir($tenantDir) && !@mkdir($tenantDir, 0755, true) && !is_dir($tenantDir)) {
                    throw new RuntimeException('Failed to create tenant upload directory.');
                }

                $filename   = bin2hex(random_bytes(16)) . '.webp';
                $targetPath = $tenantDir . '/' . $filename;

                if (!imagewebp($dst, $targetPath, 82)) {
                    throw new RuntimeException('Failed to save processed WebP image.');
                }

                return 'uploads/' . $restaurantId . '/' . $filename;
            } finally {
                imagedestroy($dst);
            }
        } finally {
            imagedestroy($src);
        }
    }

    /**
     * Safely delete a previously uploaded file belonging strictly to this restaurant.
     */
    public static function delete(?string $relativePath, int $restaurantId): void
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return;
        }

        $clean = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        $prefix = 'uploads/' . $restaurantId . '/';
        if (!str_starts_with($clean, $prefix) || str_contains($clean, '..')) {
            return;
        }

        $fullPath = rtrim((string) Config::get('paths.public'), '/\\') . '/' . $clean;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private static function createGdResource(string $path, string $mime): ?GdImage
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default      => false,
        };
        return $img instanceof GdImage ? $img : null;
    }

    private static function fixJpegOrientation(GdImage $img, string $path): GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => null,
        };

        if ($rotated instanceof GdImage) {
            imagedestroy($img);
            return $rotated;
        }
        return $img;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function fitDimensions(int $w, int $h, int $maxDim): array
    {
        if ($w <= $maxDim && $h <= $maxDim) {
            return [$w, $h];
        }

        if ($w >= $h) {
            $newW = $maxDim;
            $newH = max(1, (int) round($h * ($maxDim / $w)));
        } else {
            $newH = $maxDim;
            $newW = max(1, (int) round($w * ($maxDim / $h)));
        }

        return [$newW, $newH];
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The uploaded image exceeds the maximum allowed size (3 MB).',
            UPLOAD_ERR_PARTIAL                        => 'The image was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE                        => 'No file was uploaded.',
            default                                   => 'Image upload failed (error code ' . $code . ').',
        };
    }
}
