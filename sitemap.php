<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');

$urls = [];
$today = date('Y-m-d');

$addUrl = static function (string $path, string $changefreq = 'weekly', string $priority = '0.7', ?string $lastmod = null) use (&$urls, $today): void {
    $loc = absolute_url($path);
    $urls[$loc] = [
        'loc' => $loc,
        'lastmod' => $lastmod ?: $today,
        'changefreq' => $changefreq,
        'priority' => $priority,
    ];
};

// Public storefront & policy pages
$addUrl('', 'weekly', '1.0');
$addUrl('about.php', 'monthly', '0.7');
$addUrl('corporate-orders.php', 'monthly', '0.8');
$addUrl('contact.php', 'monthly', '0.7');
$addUrl('shipping.php', 'monthly', '0.6');
$addUrl('refund.php', 'monthly', '0.6');
$addUrl('privacy.php', 'monthly', '0.5');
if (site_setting_bool('terms_published', false)) {
    $addUrl('terms.php', 'monthly', '0.5');
}

// Active Categories & Subcategories (1-level and 2-level clean slugs)
$cats = $pdo->query("SELECT id, name, slug, parent_id, status, is_draft, updated_at FROM categories WHERE status = 'active' AND is_draft = 0 ORDER BY sort_order ASC, id ASC")->fetchAll();
$catsById = [];
$activeCatNames = [];
$activeCatIds = [];
foreach ($cats as $c) {
    $catsById[(int) $c['id']] = $c;
}

foreach ($cats as $c) {
    $lastmod = !empty($c['updated_at']) ? date('Y-m-d', strtotime((string) $c['updated_at'])) : $today;
    if (empty($c['parent_id'])) {
        $addUrl((string) $c['slug'], 'weekly', '0.9', $lastmod);
        $activeCatNames[] = (string) $c['name'];
        $activeCatIds[] = (int) $c['id'];
    } else {
        $pid = (int) $c['parent_id'];
        // Include subcategory only when its parent category is also active & non-draft
        if (isset($catsById[$pid])) {
            $addUrl($catsById[$pid]['slug'] . '/' . $c['slug'], 'weekly', '0.85', $lastmod);
            $activeCatNames[] = (string) $c['name'];
            $activeCatIds[] = (int) $c['id'];
        }
    }
}

// Active products belonging to active categories only (DEV-C1 & DEV-S2)
if ($activeCatIds !== []) {
    $inIds = implode(',', array_map('intval', $activeCatIds));
    $hasKitchenKnives = false;
    foreach ($cats as $c) {
        if ($c['slug'] === 'kitchen-knives') {
            $hasKitchenKnives = true;
            break;
        }
    }

    $namePlaceholders = implode(',', array_fill(0, count($activeCatNames), '?'));
    $sql = "SELECT DISTINCT p.slug, p.created_at
            FROM products p
            LEFT JOIN product_categories pc ON pc.product_id = p.id
            WHERE p.active = 1 AND p.is_draft = 0
              AND (
                  pc.category_id IN ({$inIds})
                  OR p.category IN ({$namePlaceholders})
                  OR p.subcategory IN ({$namePlaceholders})"
                  . ($hasKitchenKnives ? " OR p.category = 'Cutlery'" : '') . "
              )
            ORDER BY p.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($activeCatNames, $activeCatNames));
    foreach ($stmt->fetchAll() as $p) {
        $lastmod = !empty($p['created_at']) ? date('Y-m-d', strtotime((string) $p['created_at'])) : $today;
        $addUrl('product.php?slug=' . urlencode((string) $p['slug']), 'weekly', '0.8', $lastmod);
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    echo '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
    echo '    <changefreq>' . htmlspecialchars($u['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</changefreq>\n";
    echo '    <priority>' . htmlspecialchars($u['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
