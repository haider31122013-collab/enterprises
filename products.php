<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/product_card.php';

$search = trim((string) ($_GET['q'] ?? ''));
$categoryParam = trim((string) ($_GET['category'] ?? ''));
$subcategoryParam = trim((string) ($_GET['subcategory'] ?? ''));

// Check if requested category is hidden/archived -> return 404 + noindex (DEV-C1)
if ($categoryParam !== '') {
    $matchedCat = find_category($pdo, $categoryParam);
    if ($matchedCat && ($matchedCat['status'] !== 'active' || !empty($matchedCat['is_draft']))) {
        require_once __DIR__ . '/404.php';
        exit;
    }
    if ($matchedCat && $search === '' && $subcategoryParam === '') {
        header('Location: ' . url($matchedCat['slug']), true, 301);
        exit;
    }
}

$activeTree = get_category_tree($pdo, true);
$siteName = site_setting('site_name', APP_NAME);
$pageTitle = 'Products | ' . $siteName;
$pageDescription = 'Browse active kitchen knives and cutting tools from ' . $siteName . '.';
$pageCanonical = $categoryParam !== '' && isset($matchedCat) ? url($matchedCat['slug']) : url('products.php');

// Fetch products belonging to at least one ACTIVE non-draft category
$sql = "SELECT DISTINCT p.*
        FROM products p
        INNER JOIN product_categories pc ON pc.product_id = p.id
        INNER JOIN categories c ON c.id = pc.category_id AND c.status = 'active' AND c.is_draft = 0
        WHERE p.active = 1 AND p.is_draft = 0";
$params = [];

if ($search !== '') {
    $sql .= ' AND (p.name LIKE :search OR p.description LIKE :search OR p.category LIKE :search OR p.subcategory LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

if ($categoryParam !== '') {
    $sql .= ' AND (c.name = :cat OR c.slug = :cat_slug OR p.category = :cat2)';
    $params[':cat'] = $categoryParam;
    $params[':cat_slug'] = strtolower($categoryParam);
    $params[':cat2'] = $categoryParam;
}

if ($subcategoryParam !== '') {
    $sql .= ' AND (c.name = :sub OR p.subcategory = :sub2)';
    $params[':sub'] = $subcategoryParam;
    $params[':sub2'] = $subcategoryParam;
}

$sql .= ' ORDER BY p.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="page-hero fade">
  <div class="section-inner">
    <p class="eyebrow">Catalog</p>
    <h1>Products</h1>
    <p>Kitchen knives and cutting tools with clear specifications.</p>
  </div>
</section>

<div class="filters fade">
  <form class="filter-form" method="get" action="<?= url('products.php') ?>" id="filterForm">
    <div class="filter-main">
      <input class="input" type="text" name="q" value="<?= h($search) ?>" placeholder="Search products...">

      <select class="select" name="category" onchange="document.getElementById('filterForm').submit()">
        <option value="">All Active Categories</option>
        <?php foreach ($activeTree as $cat): ?>
          <option value="<?= h($cat['name']) ?>" <?= strcasecmp($categoryParam, $cat['name']) === 0 || strcasecmp($categoryParam, $cat['slug']) === 0 ? 'selected' : '' ?>>
            <?= h($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button class="btn" type="submit" style="min-height:44px;">Search</button>
    </div>
  </form>
</div>

<section class="section" style="padding-top: 28px;">
  <div class="section-inner">
    <?php if ($products === []): ?>
      <article class="empty-state fade">
        <h3 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; color: var(--brand); margin-bottom: 10px;">
          <?= h(site_setting('home_empty_featured_text', 'Our first products are coming soon. Ask us about any item on WhatsApp.')) ?>
        </h3>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:20px;">
          <a href="<?= url('corporate-orders.php') ?>" class="btn">Request a bulk quote</a>
          <?php if ($search !== '' || $categoryParam !== ''): ?>
            <a href="<?= url('products.php') ?>" class="btn btn-outline">Clear Filters</a>
          <?php endif; ?>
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
