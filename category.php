<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/product_card.php';

$slug = trim((string) ($_GET['slug'] ?? ''), '/');
$parentSlug = trim((string) ($_GET['parent'] ?? ''), '/');
$isPreview = isset($_GET['preview']) && $_GET['preview'] === '1' && is_admin($pdo);

if ($slug === '') {
    require_once __DIR__ . '/404.php';
    exit;
}

$category = find_category($pdo, $slug);

if (!$category) {
    require_once __DIR__ . '/404.php';
    exit;
}

// Verify parent matches if 2-segment URL was passed (/parent/child)
$parentCat = null;
if (!empty($category['parent_id'])) {
    $ps = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $ps->execute([(int) $category['parent_id']]);
    $parentCat = $ps->fetch() ?: null;

    if ($parentSlug !== '' && (!$parentCat || strcasecmp($parentCat['slug'], $parentSlug) !== 0)) {
        // Redirect mismatched parent slug to canonical category path
        if ($parentCat) {
            header('Location: ' . url($parentCat['slug'] . '/' . $category['slug']), true, 301);
            exit;
        }
    }
} elseif ($parentSlug !== '') {
    header('Location: ' . url($category['slug']), true, 301);
    exit;
}

// Hidden / archived / draft check (DEV-C1, A5, A6, A13)
$isHiddenOrDraft = ($category['status'] !== 'active') || !empty($category['is_draft']);
if ($parentCat && ($parentCat['status'] !== 'active' || !empty($parentCat['is_draft']))) {
    $isHiddenOrDraft = true;
}

if ($isHiddenOrDraft && !$isPreview) {
    require_once __DIR__ . '/404.php';
    exit;
}

$forceNoindex = $isHiddenOrDraft; // Admin preview of hidden/draft category gets noindex

// SEO Metadata
$siteName = site_setting('site_name', APP_NAME);
$pageTitle = !empty($category['seo_title'])
    ? (string) $category['seo_title']
    : ($category['name'] . ' | ' . $siteName);
$pageDescription = !empty($category['seo_description'])
    ? (string) $category['seo_description']
    : trim(strip_tags((string) ($category['description'] ?: "Browse {$category['name']} from Wazirabad, Pakistan with clear specifications.")));
$canonicalSlug = $parentCat ? ($parentCat['slug'] . '/' . $category['slug']) : $category['slug'];
$pageCanonical = url($canonicalSlug);

// Active subcategories if this is a parent category
$subcategoriesStmt = $pdo->prepare("SELECT * FROM categories WHERE parent_id = ? AND status = 'active' AND is_draft = 0 ORDER BY sort_order ASC, name ASC");
$subcategoriesStmt->execute([(int) $category['id']]);
$subcategories = $subcategoriesStmt->fetchAll();

// Gather category IDs to query (include active children when viewing a parent category)
$catIdsToMatch = [(int) $category['id']];
foreach ($subcategories as $sub) {
    $catIdsToMatch[] = (int) $sub['id'];
}
$placeholders = implode(',', array_fill(0, count($catIdsToMatch), '?'));

$sql = "SELECT DISTINCT p.*
        FROM products p
        LEFT JOIN product_categories pc ON pc.product_id = p.id
        WHERE p.active = 1 AND p.is_draft = 0
          AND (pc.category_id IN ({$placeholders}) OR p.category = ? OR p.subcategory = ?)
        ORDER BY p.id DESC";
$params = array_merge($catIdsToMatch, [$category['name'], $category['name']]);

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$breadcrumbs = build_breadcrumbs($pdo, $category);
$headingText = !empty($category['intro_heading']) ? $category['intro_heading'] : $category['name'];
$descHtml = confirmed_text_or_empty((string) ($category['description'] ?? ''));

include __DIR__ . '/includes/header.php';
?>
<?php if ($isHiddenOrDraft && $isPreview): ?>
  <div style="background:#fef3c7;color:#92400e;text-align:center;padding:10px 20px;font-weight:700;font-size:0.88rem;border-bottom:1px solid #fde68a;">
    Admin Preview Mode — This category is currently <strong><?= strtoupper(h($category['status'])) ?></strong><?= !empty($category['is_draft']) ? ' (DRAFT)' : '' ?> and returns 404 to public visitors.
  </div>
<?php endif; ?>

<section class="page-hero fade" style="padding-bottom: 35px;">
  <div class="section-inner">
    <!-- Breadcrumbs (DEV-C3) -->
    <nav aria-label="Breadcrumb" style="font-size:0.84rem;margin-bottom:14px;color:var(--muted);">
      <?php foreach ($breadcrumbs as $idx => $crumb): ?>
        <?php if ($idx > 0): ?> <span style="margin:0 6px;">&rsaquo;</span> <?php endif; ?>
        <?php if ($crumb['url'] !== '' && $idx < count($breadcrumbs) - 1): ?>
          <a href="<?= h($crumb['url']) ?>" style="color:var(--brand);font-weight:600;text-decoration:underline;"><?= h($crumb['label']) ?></a>
        <?php else: ?>
          <span><?= h($crumb['label']) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <h1><?= h($headingText) ?></h1>
    <?php if ($descHtml !== ''): ?>
      <div class="category-intro-rich" style="max-width:740px;margin:12px auto 0;color:var(--muted);line-height:1.7;">
        <?= $descHtml ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($subcategories)): ?>
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:22px;">
        <?php foreach ($subcategories as $sub): ?>
          <a href="<?= h(url($category['slug'] . '/' . $sub['slug'])) ?>" class="btn btn-outline small-btn" style="min-height:44px;display:inline-flex;align-items:center;">
            <?= h($sub['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section" style="padding-top: 28px;">
  <div class="section-inner">
    <?php if ($products === []): ?>
      <article class="empty-state fade" style="max-width:650px;margin:0 auto;text-align:center;">
        <h3 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; color: var(--brand); margin-bottom: 12px;">
          Catalogue Updating
        </h3>
        <p class="muted" style="margin-bottom: 22px;">
          <?= h(site_setting('home_empty_featured_text', 'Our kitchen knife catalogue is currently being updated. Message us on WhatsApp or request a bulk quote for immediate pricing and availability.')) ?>
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
          <a href="<?= url('corporate-orders.php') ?>" class="btn">Request a bulk quote</a>
          <a href="<?= url('contact.php') ?>" class="btn btn-outline">Contact us</a>
        </div>
      </article>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($products as $idx => $product): ?>
          <?php render_product_card($product, $idx > 0); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
