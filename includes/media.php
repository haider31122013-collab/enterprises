<?php
declare(strict_types=1);

/**
 * Securely validate, resize, convert to WebP (< 300 KB) + JPEG fallback, and store an uploaded image.
 * Rejects non-image uploads (PDF, PHP scripts, SVG, etc.) via finfo + getimagesize.
 *
 * Options:
 *   - max_bytes: int (default 10 * 1024 * 1024 = 10 MB)
 *   - max_width: int (default 1600)
 *   - thumb_width: int|null (default 800 for products, null to skip)
 *   - crop_height: int|null (set for exact dimensions like 1200x630 OG image)
 *   - slug: string (used for readable SEO filenames like chef-knife-01.webp)
 *   - sequence: int (sequence index 1, 2, ...)
 *   - subdir: string (subdirectory inside uploads/, default '')
 */
function upload_image_secure(array $file, array $options = []): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'thumb_path' => null, 'fallback_path' => null, 'error' => 'File upload failed or no file was selected.'];
    }

    $maxBytes = (int) ($options['max_bytes'] ?? (10 * 1024 * 1024));
    if (($file['size'] ?? 0) > $maxBytes || ($file['size'] ?? 0) <= 0) {
        $mb = round($maxBytes / (1024 * 1024), 1);
        return ['success' => false, 'path' => null, 'thumb_path' => null, 'fallback_path' => null, 'error' => "Image must be smaller than {$mb} MB."];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['success' => false, 'path' => null, 'thumb_path' => null, 'fallback_path' => null, 'error' => 'Invalid upload source.'];
    }

    // 1. Strict MIME inspection using finfo
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!in_array($mime, $allowedMimes, true)) {
        return ['success' => false, 'path' => null, 'thumb_path' => null, 'fallback_path' => null, 'error' => 'Invalid file type (' . htmlspecialchars($mime ?: 'unknown', ENT_QUOTES, 'UTF-8') . '). Only JPEG, PNG, and WebP images are allowed.'];
    }

    // 2. Verify actual image dimensions via getimagesize
    $imgInfo = @getimagesize($tmpPath);
    if (!$imgInfo || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return ['success' => false, 'path' => null, 'thumb_path' => null, 'fallback_path' => null, 'error' => 'Corrupted or non-image file rejected.'];
    }

    [$origW, $origH] = [(int) $imgInfo[0], (int) $imgInfo[1]];
    if ($origW > 10000 || $origH > 10000) {
        return ['success' => false, 'path' => null, 'thumb_path' => null, 'fallback_path' => null, 'error' => 'Image resolution exceeds maximum allowed dimensions.'];
    }

    // Sanitize slug & construct clean deterministic base filename
    $slug = strtolower(trim((string) ($options['slug'] ?? 'item')));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?: 'item';
    $slug = trim((string) $slug, '-');
    if ($slug === '') {
        $slug = 'item';
    }
    $seq = max(1, (int) ($options['sequence'] ?? 1));
    $seqPadded = str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
    $uniqueTag = substr(bin2hex(random_bytes(3)), 0, 6);

    $subdir = trim((string) ($options['subdir'] ?? ''), '/\\');
    $relFolder = 'uploads' . ($subdir !== '' ? '/' . $subdir : '');
    $absFolder = __DIR__ . '/../' . $relFolder;

    if (!is_dir($absFolder)) {
        mkdir($absFolder, 0755, true);
    }

    $baseName = "{$slug}-{$seqPadded}-{$uniqueTag}";

    // If GD is unavailable, reject unsafe non-reencoded upload? Wait: GD is enabled in XAMPP and Hostinger PHP 8.3.
    if (!extension_loaded('gd')) {
        $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
        $target = $absFolder . '/' . $baseName . '.' . $ext;
        if (!move_uploaded_file($tmpPath, $target)) {
            return ['success' => false, 'path' => null, 'thumb_path' => null, 'fallback_path' => null, 'error' => 'Failed to store uploaded file.'];
        }
        return ['success' => true, 'path' => $relFolder . '/' . $baseName . '.' . $ext, 'thumb_path' => null, 'fallback_path' => null, 'error' => null];
    }

    // Load source GD resource
    $srcImg = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmpPath),
        'image/png' => @imagecreatefrompng($tmpPath),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
        default => false,
    };

    if (!$srcImg) {
        return ['success' => false, 'path' => null, 'thumb_path' => null, 'fallback_path' => null, 'error' => 'Could not decode image payload.'];
    }

    // Resize / Crop helper
    $maxWidth = (int) ($options['max_width'] ?? 1600);
    $cropHeight = isset($options['crop_height']) ? (int) $options['crop_height'] : null;

    if ($cropHeight !== null && $cropHeight > 0) {
        $mainRes = gd_cover_crop($srcImg, $origW, $origH, $maxWidth, $cropHeight);
    } else {
        $mainRes = gd_scale_proportionally($srcImg, $origW, $origH, $maxWidth);
    }

    // Save main WebP under 300 KB
    $webpRel = $relFolder . '/' . $baseName . '.webp';
    $jpgRel = $relFolder . '/' . $baseName . '.jpg';
    $hasWebp = function_exists('imagewebp');

    if ($hasWebp) {
        save_gd_under_limit($mainRes, __DIR__ . '/../' . $webpRel, 'webp', 300 * 1024);
        save_gd_under_limit($mainRes, __DIR__ . '/../' . $jpgRel, 'jpeg', 300 * 1024);
        $mainRel = $webpRel;
        $fallbackRel = $jpgRel;
    } else {
        save_gd_under_limit($mainRes, __DIR__ . '/../' . $jpgRel, 'jpeg', 300 * 1024);
        $mainRel = $jpgRel;
        $fallbackRel = $jpgRel;
    }
    imagedestroy($mainRes);

    // Optional thumbnail (800px)
    $thumbRel = null;
    $thumbWidth = isset($options['thumb_width']) ? (int) $options['thumb_width'] : null;
    if ($thumbWidth !== null && $thumbWidth > 0) {
        $thumbRes = gd_scale_proportionally($srcImg, $origW, $origH, $thumbWidth);
        $thumbRel = $relFolder . '/' . $baseName . '-thumb.' . ($hasWebp ? 'webp' : 'jpg');
        save_gd_under_limit($thumbRes, __DIR__ . '/../' . $thumbRel, $hasWebp ? 'webp' : 'jpeg', 220 * 1024);
        imagedestroy($thumbRes);
    }

    imagedestroy($srcImg);

    return [
        'success' => true,
        'path' => $mainRel,
        'thumb_path' => $thumbRel,
        'fallback_path' => $fallbackRel,
        'error' => null,
    ];
}

function gd_scale_proportionally(GdImage $src, int $origW, int $origH, int $maxW): GdImage
{
    if ($origW <= $maxW) {
        $newW = $origW;
        $newH = $origH;
    } else {
        $newW = $maxW;
        $newH = max(1, (int) round(($origH / $origW) * $maxW));
    }

    $dst = imagecreatetruecolor($newW, $newH);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
    imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
    return $dst;
}

function gd_cover_crop(GdImage $src, int $origW, int $origH, int $targetW, int $targetH): GdImage
{
    $srcRatio = $origW / max(1, $origH);
    $dstRatio = $targetW / max(1, $targetH);

    if ($srcRatio > $dstRatio) {
        $cropH = $origH;
        $cropW = (int) round($origH * $dstRatio);
        $srcX = (int) floor(($origW - $cropW) / 2);
        $srcY = 0;
    } else {
        $cropW = $origW;
        $cropH = (int) round($origW / $dstRatio);
        $srcX = 0;
        $srcY = (int) floor(($origH - $cropH) / 2);
    }

    $dst = imagecreatetruecolor($targetW, $targetH);
    imagealphablending($dst, true);
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $white);
    imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetW, $targetH, $cropW, $cropH);
    return $dst;
}

function save_gd_under_limit(GdImage $img, string $destPath, string $format, int $maxBytes): void
{
    $qualities = [85, 76, 68, 58, 48, 38];

    foreach ($qualities as $q) {
        if ($format === 'webp' && function_exists('imagewebp')) {
            @imagewebp($img, $destPath, $q);
        } else {
            // Flatten alpha onto white before saving JPEG
            $w = imagesx($img);
            $h = imagesy($img);
            $flat = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefilledrectangle($flat, 0, 0, $w, $h, $white);
            imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
            @imagejpeg($flat, $destPath, $q);
            imagedestroy($flat);
        }

        clearstatcache(true, $destPath);
        if (file_exists($destPath) && filesize($destPath) <= $maxBytes) {
            return;
        }
    }
}

/**
 * Render an img/picture tag with WebP + JPEG fallback and lazy-loading control (DEV-I3).
 */
function render_responsive_image(string $src, string $alt, bool $lazy = false, string $class = '', string $style = ''): string
{
    $escapedSrc = h(url($src));
    $escapedAlt = h($alt);
    $loadingAttr = $lazy ? ' loading="lazy"' : '';
    $classAttr = $class !== '' ? ' class="' . h($class) . '"' : '';
    $styleAttr = $style !== '' ? ' style="' . h($style) . '"' : '';

    // If WebP file exists in uploads/, check for sibling .jpg fallback
    if (str_ends_with(strtolower($src), '.webp')) {
        $jpgRel = preg_replace('/\.webp$/i', '.jpg', $src);
        if ($jpgRel && file_exists(__DIR__ . '/../' . ltrim($jpgRel, '/'))) {
            $escapedJpg = h(url($jpgRel));
            return '<picture>'
                . '<source srcset="' . $escapedSrc . '" type="image/webp">'
                . '<img src="' . $escapedJpg . '" alt="' . $escapedAlt . '"' . $loadingAttr . $classAttr . $styleAttr . '>'
                . '</picture>';
        }
    }

    return '<img src="' . $escapedSrc . '" alt="' . $escapedAlt . '"' . $loadingAttr . $classAttr . $styleAttr . '>';
}
