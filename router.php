<?php
declare(strict_types=1);

/**
 * Local PHP built-in development server router (mirrors .htaccess clean URL & security rules).
 * Run: php -S localhost:8000 router.php
 */
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decodedPath = rawurldecode($uriPath);

// Block sensitive files & directories
if (
    preg_match('#^/(includes|sessions)(/|$)#i', $decodedPath)
    || preg_match('#\.(sql|log|md|docx|htaccess)$#i', $decodedPath)
) {
    http_response_code(403);
    echo '403 Forbidden';
    exit;
}

if ($decodedPath === '/sitemap.xml') {
    $_SERVER['SCRIPT_NAME'] = '/sitemap.php';
    require __DIR__ . '/sitemap.php';
    exit;
}

$pageAliases = [
    '/about' => 'about.php',
    '/contact' => 'contact.php',
    '/corporate-orders' => 'corporate-orders.php',
    '/shipping' => 'shipping.php',
    '/returns' => 'refund.php',
    '/terms' => 'terms.php',
    '/privacy' => 'privacy.php',
    '/products' => 'products.php',
];

$trimmedLower = rtrim(strtolower($decodedPath), '/');
if (isset($pageAliases[$trimmedLower])) {
    $_SERVER['SCRIPT_NAME'] = '/' . $pageAliases[$trimmedLower];
    require __DIR__ . '/' . $pageAliases[$trimmedLower];
    exit;
}

// Serve existing files (CSS, JS, WebP/PNG/JPG, real .php scripts)
$fullPath = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $decodedPath);
if ($decodedPath !== '/' && is_file($fullPath)) {
    if (str_ends_with(strtolower($fullPath), '.php')) {
        $_SERVER['SCRIPT_NAME'] = $decodedPath;
        require $fullPath;
        exit;
    }
    return false;
}

if ($decodedPath === '/' || $decodedPath === '') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require __DIR__ . '/index.php';
    exit;
}

// Clean 2-level category slug: /parent/child
$trimmed = trim($decodedPath, '/');
if (preg_match('#^([a-zA-Z0-9_-]+)/([a-zA-Z0-9_-]+)$#', $trimmed, $m)) {
    $_GET['parent'] = $m[1];
    $_GET['slug'] = $m[2];
    $_SERVER['SCRIPT_NAME'] = '/category.php';
    require __DIR__ . '/category.php';
    exit;
}

// Clean 1-level category slug or redirect rule (e.g. /kitchen-knives, /Cutlery)
if (preg_match('#^([a-zA-Z0-9_-]+)$#', $trimmed, $m)) {
    $_GET['slug'] = $m[1];
    $_SERVER['SCRIPT_NAME'] = '/category.php';
    require __DIR__ . '/category.php';
    exit;
}

// Any other unknown route -> Branded 404 (DEV-R2)
$_SERVER['SCRIPT_NAME'] = '/404.php';
require __DIR__ . '/404.php';
exit;
