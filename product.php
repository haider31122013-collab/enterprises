<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/product_card.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$isAdminPreview = isset($_GET['preview']) && $_GET['preview'] === '1' && is_admin($pdo);
$product = null;

if ($slug !== '') {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE slug = :slug LIMIT 1');
    $stmt->execute([':slug' => $slug]);
    $product = $stmt->fetch() ?: null;
} elseif (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $_GET['id']]);
    $product = $stmt->fetch() ?: null;
}

// Verify active status & active primary/linked category (Rule 7.3)
$primaryCat = null;
$hasActiveCategory = false;
if ($product) {
    $pcStmt = $pdo->prepare(
        "SELECT c.*, pc.is_primary
         FROM product_categories pc
         INNER JOIN categories c ON c.id = pc.category_id
         WHERE pc.product_id = ?
         ORDER BY pc.is_primary DESC, c.id ASC"
    );
    $pcStmt->execute([(int) $product['id']]);
    $linkedCats = $pcStmt->fetchAll();

    foreach ($linkedCats as $lc) {
        if (!$primaryCat) {
            $primaryCat = $lc;
        }
        if ($lc['status'] === 'active' && empty($lc['is_draft'])) {
            $hasActiveCategory = true;
        }
    }

    if (!$primaryCat && !empty($product['category'])) {
        $primaryCat = find_category($pdo, (string) ($product['subcategory'] ?: $product['category']));
        if ($primaryCat && $primaryCat['status'] === 'active' && empty($primaryCat['is_draft'])) {
            $hasActiveCategory = true;
        }
    }
}

$isHiddenProduct = !$product || empty($product['active']) || !empty($product['is_draft']) || !$hasActiveCategory;
if ($isHiddenProduct && !$isAdminPreview) {
    require_once __DIR__ . '/404.php';
    exit;
}

$forceNoindex = $isHiddenProduct;
$siteName = site_setting('site_name', APP_NAME);
$bladePart = !empty($product['blade_length']) ? ($product['blade_length'] . ' | ') : '';
$pageTitle = !empty($product['meta_title'])
    ? (string) $product['meta_title']
    : ($product['name'] . ' | ' . $bladePart . $siteName);
$pageDescription = !empty($product['meta_description'])
    ? (string) $product['meta_description']
    : ($product['short_description'] ?: mb_strimwidth(strip_tags((string) $product['description']), 0, 155, ''));
$pageCanonical = url('product.php?slug=' . urlencode((string) $product['slug']));

// Build gallery images (1 main + max 6 additional = 7 max, blocking stock Unsplash URLs per DEV-I1)
$gallery = [];
$mainSafe = public_product_image($product['image_url'] ?? '');
if ($mainSafe !== null) {
    $gallery[] = [
        'main' => $mainSafe,
        'thumb' => public_product_image($product['thumbnail_url'] ?? '') ?: $mainSafe,
        'alt' => !empty($product['image_alt']) ? (string) $product['image_alt'] : (string) $product['name'],
    ];
    $pageImage = url($mainSafe);
}

$imagesStmt = $pdo->prepare('SELECT image_url, thumbnail_url, alt_text FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC LIMIT 6');
$imagesStmt->execute([(int) $product['id']]);
foreach ($imagesStmt->fetchAll() as $idx => $imgRow) {
    $safeExtra = public_product_image($imgRow['image_url'] ?? '');
    if ($safeExtra !== null) {
        $gallery[] = [
            'main' => $safeExtra,
            'thumb' => public_product_image($imgRow['thumbnail_url'] ?? '') ?: $safeExtra,
            'alt' => !empty($imgRow['alt_text']) ? (string) $imgRow['alt_text'] : ($product['name'] . ' - View ' . ($idx + 2)),
        ];
    }
}

// Related products (active + in active category)
$relatedProducts = [];
if ($primaryCat) {
    $relStmt = $pdo->prepare(
        "SELECT DISTINCT p.*
         FROM products p
         INNER JOIN product_categories pc ON pc.product_id = p.id
         INNER JOIN categories c ON c.id = pc.category_id AND c.status = 'active' AND c.is_draft = 0
         WHERE p.active = 1 AND p.is_draft = 0 AND p.id != ? AND c.id = ?
         ORDER BY p.id DESC LIMIT 4"
    );
    $relStmt->execute([(int) $product['id'], (int) $primaryCat['id']]);
    $relatedProducts = $relStmt->fetchAll();
}

// Review Submission (CSRF Protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    enforce_csrf();
    if (!site_setting_bool('show_product_reviews', true)) {
        set_flash('error', 'Product reviews are disabled.');
        redirect(url('product.php?slug=' . urlencode((string) $product['slug'])));
    }
    if (!is_logged_in()) {
        set_flash('error', 'Please login to submit a review.');
    } else {
        $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $comment = trim((string) ($_POST['comment'] ?? ''));
        $userId = (int) current_user_id();

        if ($comment === '') {
            set_flash('error', 'Review comment is required.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())');
            $stmt->execute([(int) $product['id'], $userId, $rating, $comment]);
            set_flash('success', 'Thank you for your review!');
            redirect(url('product.php?slug=' . urlencode((string) $product['slug'])));
        }
    }
}

$reviews = [];
if (site_setting_bool('show_product_reviews', true)) {
    try {
        $reviewsStmt = $pdo->prepare('SELECT r.*, u.full_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC');
        $reviewsStmt->execute([(int) $product['id']]);
        $reviews = $reviewsStmt->fetchAll();
    } catch (Throwable) {
    }
}

$breadcrumbs = build_breadcrumbs($pdo, $primaryCat, $product);

// WhatsApp prefilled enquiry link (DEV-T10)
$waNumRaw = confirmed_text_or_empty(site_setting('footer_whatsapp', site_setting('footer_phone', '')));
$waDigits = preg_replace('/[^0-9]/', '', $waNumRaw);
if ($waDigits !== '' && str_starts_with($waDigits, '0')) {
    $waDigits = '92' . substr($waDigits, 1);
}
$waPrefill = urlencode('Hello, I would like to ask about ' . $product['name']);
$waProductUrl = $waDigits !== '' ? ("https://wa.me/{$waDigits}?text={$waPrefill}") : '';

// Confirmed Specifications Table rows (Section 4.5 & DEV-T5: only confirmed non-empty fields!)
$specRows = array_filter([
    'Blade length' => trim((string) ($product['blade_length'] ?? '')),
    'Overall length' => trim((string) ($product['overall_length'] ?? '')),
    'Steel (stated by maker)' => trim((string) ($product['steel_type'] ?? '')),
    'Hardness' => trim((string) ($product['hardness'] ?? '')),
    'Handle material' => trim((string) ($product['handle_material'] ?? '')),
    'Weight' => trim((string) ($product['weight'] ?? '')),
    'Dimensions' => trim((string) ($product['dimensions'] ?? '')),
    'Origin' => confirmed_text_or_empty((string) ($product['origin_wording'] ?? '')),
    'SKU' => trim((string) ($product['sku'] ?? '')),
], fn ($val) => $val !== '');

$cartBtnLabel = site_setting('cart_button_label', 'Add to cart');
$isInquiryOnly = !empty($product['inquiry_only']);

include __DIR__ . '/includes/header.php';
?>
<?php if ($isHiddenProduct && $isAdminPreview): ?>
  <div style="background:#fef3c7;color:#92400e;text-align:center;padding:10px 20px;font-weight:700;font-size:0.88rem;border-bottom:1px solid #fde68a;">
    Admin Preview Mode — This product or its category is currently hidden/draft from public visitors.
  </div>
<?php endif; ?>

<section class="product-detail">
  <div class="section-inner" style="padding-bottom: 15px;">
    <nav aria-label="Breadcrumb" style="font-size:0.84rem;color:var(--muted);">
      <?php foreach ($breadcrumbs as $idx => $crumb): ?>
        <?php if ($idx > 0): ?> <span style="margin:0 6px;">&rsaquo;</span> <?php endif; ?>
        <?php if ($crumb['url'] !== ''): ?>
          <a href="<?= h($crumb['url']) ?>" style="color:var(--brand);font-weight:600;text-decoration:underline;"><?= h($crumb['label']) ?></a>
        <?php else: ?>
          <span><?= h($crumb['label']) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
  </div>

  <div class="section-inner product-detail-grid fade">
    <!-- Media Column (DEV-I2 Placeholder, DEV-I3 Lazy/WebP, DEV-I5 Gallery + Zoom) -->
    <div class="product-detail-media">
      <?php if (empty($gallery)): ?>
        <div class="slider-container" style="display:flex;align-items:center;justify-content:center;background:#e5e7eb;color:#4b5563;">
          <div style="text-align:center;padding:30px;">
            <p style="font-size:1.2rem;font-weight:700;margin:0;">Photo coming soon</p>
          </div>
        </div>
      <?php else: ?>
        <div class="slider-container">
          <div class="slider-track" id="productSlider">
            <?php foreach ($gallery as $index => $gImg): ?>
              <div class="slide <?= $index === 0 ? 'active' : '' ?>" onclick="openZoomModal(<?= $index ?>)" style="cursor:zoom-in;" title="Click to zoom">
                <?= render_responsive_image($gImg['main'], $gImg['alt'], $index > 0) ?>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if (count($gallery) > 1): ?>
            <div class="slider-counter" id="sliderCounter">1 / <?= count($gallery) ?></div>
            <button type="button" class="slider-btn prev" onclick="moveSlide(-1)" aria-label="Previous image">&lsaquo;</button>
            <button type="button" class="slider-btn next" onclick="moveSlide(1)" aria-label="Next image">&rsaquo;</button>
          <?php endif; ?>
        </div>

        <?php if (count($gallery) > 1): ?>
          <div class="product-thumbnails">
            <?php foreach ($gallery as $index => $gImg): ?>
              <div class="thumb <?= $index === 0 ? 'active' : '' ?>" onclick="setSlide(<?= $index ?>)">
                <?= render_responsive_image($gImg['thumb'], $gImg['alt'], true) ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <!-- Product Info Column -->
    <article class="product-detail-content">
      <p class="product-category" style="margin:0 0 8px;">
        <?= h($primaryCat ? $primaryCat['name'] : $product['category']) ?>
      </p>
      <h1 style="margin-bottom:12px;"><?= h($product['name']) ?></h1>

      <?php if (!empty($product['short_description'])): ?>
        <p style="font-size:1.02rem;color:#333;font-weight:500;line-height:1.6;margin-bottom:18px;background:var(--bg-soft);padding:14px 18px;border-left:4px solid var(--brand);border-radius:8px;">
          <?= h($product['short_description']) ?>
        </p>
      <?php endif; ?>

      <div style="margin:18px 0 22px;">
        <p class="price" style="margin:0 0 6px;"><?= h(money((float) $product['price'])) ?></p>
        <?php if (site_setting_bool('show_quote_currency_note', true)): ?>
          <p style="font-size:0.86rem;color:var(--muted);margin:0;">
            <?= h(site_setting('quote_currency_note_text', 'For USD or GBP pricing and shipping, request a quote.')) ?>
          </p>
        <?php endif; ?>
      </div>

      <!-- Actions: Add to cart OR Request a quote + WhatsApp (DEV-T4, DEV-T10) -->
      <div style="margin-bottom:26px;">
        <?php if ($isInquiryOnly): ?>
          <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="<?= h(url('corporate-orders.php?product=' . urlencode((string) $product['name']))) ?>" class="btn" style="min-height:44px;display:inline-flex;align-items:center;">
              Request a quote
            </a>
            <?php if ($waProductUrl !== ''): ?>
              <a href="<?= h($waProductUrl) ?>" target="_blank" rel="noopener noreferrer" onclick="trackSiteEvent('whatsapp_click', {product: <?= json_encode((string) $product['name']) ?>})" class="btn btn-outline" style="min-height:44px;display:inline-flex;align-items:center;">
                Ask on WhatsApp
              </a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <form method="post" action="<?= h(url('cart.php')) ?>" class="form-actions" onsubmit="trackSiteEvent('add_to_cart', {item_name: <?= json_encode((string) $product['name']) ?>})">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="number" class="qty-input" name="quantity" min="1" max="<?= max(1, (int) $product['stock']) ?>" value="1" aria-label="Quantity" style="min-height:44px;">
            <button type="submit" class="btn" style="min-height:44px;" <?= (int) $product['stock'] <= 0 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
              <?= (int) $product['stock'] <= 0 ? 'Out of stock' : h($cartBtnLabel) ?>
            </button>
            <?php if ($waProductUrl !== ''): ?>
              <a href="<?= h($waProductUrl) ?>" target="_blank" rel="noopener noreferrer" onclick="trackSiteEvent('whatsapp_click', {product: <?= json_encode((string) $product['name']) ?>})" class="btn btn-outline" style="min-height:44px;display:inline-flex;align-items:center;">
                Ask on WhatsApp
              </a>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </div>

      <!-- Specification Table (Section 4.5) -->
      <div style="margin-bottom:24px;">
        <h3 style="font-size:1.05rem;color:var(--brand);margin-bottom:10px;">Specifications</h3>
        <table style="width:100%;border-collapse:collapse;font-size:0.9rem;background:#fff;border:1px solid var(--line);border-radius:8px;overflow:hidden;">
          <tbody>
            <tr>
              <th style="text-align:left;padding:10px 14px;background:var(--bg-soft);color:var(--brand);width:42%;border-bottom:1px solid var(--line);">Availability</th>
              <td style="padding:10px 14px;border-bottom:1px solid var(--line);font-weight:700;color:<?= (int) $product['stock'] > 0 ? '#15803d' : '#b91c1c' ?>;">
                <?= (int) $product['stock'] > 0 ? 'In Stock (' . (int) $product['stock'] . ')' : 'Out of Stock' ?>
              </td>
            </tr>
            <?php foreach ($specRows as $label => $val): ?>
              <tr>
                <th style="text-align:left;padding:10px 14px;background:var(--bg-soft);color:var(--brand);border-bottom:1px solid var(--line);"><?= h($label) ?></th>
                <td style="padding:10px 14px;border-bottom:1px solid var(--line);"><?= h($val) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <p style="font-size:0.98rem;line-height:1.7;color:#444;margin-bottom:18px;"><?= nl2br(h($product['description'])) ?></p>

      <?php if (!empty($product['included_items'])): ?>
        <div style="margin-bottom:18px;padding:14px 16px;background:var(--bg-soft);border-radius:8px;">
          <h4 style="margin:0 0 6px;font-size:0.95rem;color:var(--brand);">What is included</h4>
          <p style="margin:0;font-size:0.92rem;line-height:1.6;"><?= nl2br(h($product['included_items'])) ?></p>
        </div>
      <?php endif; ?>

      <?php if (!empty($product['care_instructions'])): ?>
        <div style="margin-bottom:18px;padding:14px 16px;background:#fff;border:1px solid var(--line);border-radius:8px;">
          <h4 style="margin:0 0 6px;font-size:0.95rem;color:var(--brand);">Care Instructions</h4>
          <p style="margin:0;font-size:0.92rem;line-height:1.6;"><?= h($product['care_instructions']) ?></p>
        </div>
      <?php endif; ?>

      <div style="display:flex;gap:18px;flex-wrap:wrap;font-size:0.88rem;padding-top:10px;border-top:1px solid var(--line);">
        <a href="<?= url('shipping.php') ?>" style="color:var(--brand);font-weight:700;text-decoration:underline;">Shipping Information &rarr;</a>
        <a href="<?= url('refund.php') ?>" style="color:var(--brand);font-weight:700;text-decoration:underline;">Returns &amp; Refund Policy &rarr;</a>
      </div>
    </article>
  </div>
</section>

<!-- Image Zoom Modal (DEV-I5) -->
<div id="zoomModal" onclick="this.style.display='none'" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.88);z-index:9999;align-items:center;justify-content:center;padding:20px;cursor:zoom-out;">
  <img id="zoomImg" src="" alt="" style="max-width:95%;max-height:92vh;object-fit:contain;border-radius:8px;">
</div>

<?php if (site_setting_bool('show_product_reviews', true)): ?>
<section class="section reviews-section">
  <div class="section-inner fade">
    <div class="reviews-header">
      <h2>Customer Reviews</h2>
      <span class="avg-text"><?= count($reviews) ?> Reviews</span>
    </div>

    <?php if (is_logged_in()): ?>
      <div class="review-form-container">
        <h3>Write a Review</h3>
        <form method="post" action="<?= h(url('product.php?slug=' . urlencode((string) $product['slug']))) ?>" class="review-form">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="submit_review">
          <div class="rating-input">
            <label>Rating:</label>
            <div class="star-rating">
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>>
                <label for="star<?= $i ?>" title="<?= $i ?> stars">★</label>
              <?php endfor; ?>
            </div>
          </div>
          <div class="form-group">
            <textarea name="comment" class="input" placeholder="Share your thoughts about this product..." rows="4" required></textarea>
          </div>
          <button type="submit" class="btn">Submit Review</button>
        </form>
      </div>
    <?php endif; ?>

    <div class="reviews-list">
      <?php if (count($reviews) > 0): ?>
        <?php foreach ($reviews as $review): ?>
          <article class="review-item">
            <div class="review-meta">
              <div class="reviewer-info">
                <span class="reviewer-name"><?= h($review['full_name']) ?></span>
                <span class="review-date"><?= date('M d, Y', strtotime((string) $review['created_at'])) ?></span>
              </div>
              <div class="review-rating"><?= (int) $review['rating'] ?>/5</div>
            </div>
            <div class="review-content"><p><?= nl2br(h($review['comment'])) ?></p></div>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="muted no-reviews">No reviews yet.</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($relatedProducts !== []): ?>
  <section class="section highlight" style="padding-top: 20px;">
    <div class="section-inner fade">
      <p class="eyebrow" style="text-align:center;">More</p>
      <h2 style="text-align:center;">Related Products</h2>
      <div class="product-grid" style="margin-top: 22px;">
        <?php foreach ($relatedProducts as $item): ?>
          <?php render_product_card($item, true); ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
let currentSlide = 0;
const slides = document.querySelectorAll('.slide');
const thumbs = document.querySelectorAll('.thumb');
const galleryUrls = <?= json_encode(array_map(fn ($g) => url($g['main']), $gallery)) ?>;

function setSlide(index) {
  if (!slides.length) return;
  if (index < 0) index = slides.length - 1;
  if (index >= slides.length) index = 0;
  slides.forEach(s => s.classList.remove('active'));
  thumbs.forEach(t => t.classList.remove('active'));
  slides[index].classList.add('active');
  if (thumbs[index]) thumbs[index].classList.add('active');
  const counter = document.getElementById('sliderCounter');
  if (counter) counter.textContent = `${index + 1} / ${slides.length}`;
  currentSlide = index;
}
function moveSlide(step) { setSlide(currentSlide + step); }
function openZoomModal(idx) {
  if (!galleryUrls[idx]) return;
  document.getElementById('zoomImg').src = galleryUrls[idx];
  document.getElementById('zoomModal').style.display = 'flex';
}
</script>
<style>
.product-detail-media { height: auto; aspect-ratio: auto; overflow: visible; box-shadow: none; border: none; background: transparent; }
.slider-container { position: relative; width: 100%; height: 480px; overflow: hidden; border-radius: 12px; background: #f9f9f9; box-shadow: var(--shadow); border: 1px solid var(--line); }
.slider-counter { position: absolute; top: 16px; right: 16px; background: rgba(0, 0, 0, 0.65); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 0.82rem; font-weight: 700; z-index: 20; }
.slider-track { width: 100%; height: 100%; display: flex; }
.slide { min-width: 100%; height: 100%; display: none; background: #fdfdfd; }
.slide.active { display: block; }
.slide img { width: 100%; height: 100%; object-fit: contain; }
.slider-btn { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(255, 255, 255, 0.92); border: none; width: 44px; height: 44px; border-radius: 50%; font-size: 1.8rem; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 10; color: var(--brand-strong); }
.prev { left: 12px; }
.next { right: 12px; }
.product-thumbnails { display: flex; gap: 10px; margin-top: 16px; overflow-x: auto; padding: 4px; }
.thumb { width: 76px; height: 76px; border-radius: 8px; overflow: hidden; cursor: pointer; border: 2px solid transparent; opacity: 0.7; flex-shrink: 0; }
.thumb.active { border-color: var(--brand); opacity: 1; }
.thumb img { width: 100%; height: 100%; object-fit: cover; }
@media (max-width: 768px) { .slider-container { height: 340px; } }
</style>
