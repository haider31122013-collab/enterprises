<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/product_card.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_website_review') {
    enforce_csrf();
    if (!site_setting_bool('show_testimonials', false)) {
        set_flash('error', 'Testimonials are currently disabled.');
        redirect('index.php');
    }
    if (!is_logged_in()) {
        set_flash('error', 'Please login to submit a website review.');
    } else {
        $rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $comment = trim((string) ($_POST['comment'] ?? ''));
        $userId = (int) current_user_id();

        if ($comment === '') {
            set_flash('error', 'Review comment is required.');
        } else {
            try {
                // New testimonials start unapproved (is_approved = 0) until owner approves in Admin Panel
                $stmt = $pdo->prepare('INSERT INTO website_reviews (user_id, rating, comment, is_approved, created_at) VALUES (:user_id, :rating, :comment, 0, NOW())');
                $stmt->execute([
                    ':user_id' => $userId,
                    ':rating' => $rating,
                    ':comment' => $comment,
                ]);
                set_flash('success', 'Thank you! Your review has been submitted for approval.');
                redirect('index.php');
            } catch (PDOException $e) {
                set_flash('error', 'Could not save review right now.');
            }
        }
    }
}

$pageTitle = site_setting('home_seo_title', 'Kitchen Knives from Wazirabad, Pakistan | Resources Enterprises');
$pageDescription = site_setting('home_seo_desc', 'Chef, santoku and steak knives from Wazirabad, Pakistan. Clear specifications on every product and direct quotes for bulk orders.');
$pageCanonical = url('');

// Fetch active, non-draft featured products whose category is active (Rule 7.3)
$featuredSql = "SELECT DISTINCT p.*
                FROM products p
                INNER JOIN product_categories pc ON pc.product_id = p.id
                INNER JOIN categories c ON c.id = pc.category_id AND c.status = 'active' AND c.is_draft = 0
                WHERE p.active = 1 AND p.is_draft = 0
                ORDER BY p.featured DESC, p.id DESC
                LIMIT 4";
$featuredProducts = $pdo->query($featuredSql)->fetchAll();

// Active categories with images/subcategories for optional showcase
$activeCatTree = get_category_tree($pdo, true);
$activeSubcards = [];
foreach ($activeCatTree as $parentCat) {
    foreach ($parentCat['children'] as $childCat) {
        if ((int) ($childCat['product_count'] ?? 0) > 0) {
            $childCat['parent_slug'] = $parentCat['slug'];
            $activeSubcards[] = $childCat;
        }
    }
}

$faqs = json_decode(site_setting('home_faqs_json', '[]'), true);
if (!is_array($faqs)) {
    $faqs = [];
}

$waRaw = confirmed_text_or_empty(site_setting('footer_whatsapp', site_setting('footer_phone', '')));
$waDigits = preg_replace('/[^0-9]/', '', $waRaw);
if ($waDigits !== '' && str_starts_with($waDigits, '0')) {
    $waDigits = '92' . substr($waDigits, 1);
}
$waLink = $waDigits !== '' ? ('https://wa.me/' . $waDigits) : url('contact.php');

include __DIR__ . '/includes/header.php';
?>
<section id="hero" class="section hero">
  <div class="section-inner fade">
    <p class="eyebrow" style="margin-bottom:14px;">Wazirabad, Punjab, Pakistan</p>
    <h1><?= h(site_setting('home_hero_h1', 'Kitchen knives from Wazirabad, Pakistan')) ?></h1>
    <p class="hero-intro"><?= h(site_setting('home_hero_intro')) ?></p>
    <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap;">
      <a href="<?= h(url(site_setting('home_hero_cta1_url', 'kitchen-knives'))) ?>" class="cta-btn" style="min-height:44px;display:inline-flex;align-items:center;">
        <?= h(site_setting('home_hero_cta1_text', 'Shop kitchen knives')) ?>
      </a>
      <a href="<?= h(url(site_setting('home_hero_cta2_url', 'corporate-orders.php'))) ?>" class="btn btn-outline" style="min-height:44px;display:inline-flex;align-items:center;">
        <?= h(site_setting('home_hero_cta2_text', 'Request a bulk quote')) ?>
      </a>
    </div>
  </div>
</section>

<?php if (site_setting_bool('home_show_why_section', true)):
  $whyText = confirmed_text_or_empty(site_setting('home_why_text', ''));
  $whyImg = trim(site_setting('home_why_image', ''));
  $whyAlt = site_setting('home_why_image_alt', 'Knife workshop in Wazirabad, Pakistan');
  if ($whyText !== ''):
?>
<section id="about" class="section">
  <div class="section-inner <?= $whyImg !== '' ? 'split' : '' ?> reveal-seq">
    <div class="copy" <?= $whyImg === '' ? 'style="max-width:760px;margin:0 auto;text-align:center;"' : '' ?>>
      <p class="eyebrow"><?= h(site_setting('home_why_eyebrow', 'Origin & Craft')) ?></p>
      <h2><?= h(site_setting('home_why_heading', 'Why buy from Wazirabad')) ?></h2>
      <p><?= h($whyText) ?></p>
    </div>
    <?php if ($whyImg !== ''): ?>
      <figure class="media">
        <?= render_responsive_image($whyImg, $whyAlt, true) ?>
      </figure>
    <?php endif; ?>
  </div>
</section>
<?php endif; endif; ?>

<section id="ranges" class="section highlight">
  <div class="section-inner fade">
    <p class="eyebrow" style="text-align:center;">Catalog</p>
    <h2 style="text-align:center;">Kitchen Knives &amp; Tools</h2>

    <?php if (empty($featuredProducts)): ?>
      <div style="max-width:620px;margin:30px auto 0;padding:36px 28px;background:var(--card);border-radius:14px;box-shadow:var(--shadow);text-align:center;">
        <p style="font-size:1.05rem;color:var(--text);margin-bottom:20px;font-weight:500;">
          <?= h(site_setting('home_empty_featured_text', 'Our first products are coming soon. Ask us about any item on WhatsApp.')) ?>
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
          <a href="<?= h($waLink) ?>" target="_blank" rel="noopener noreferrer" onclick="trackSiteEvent('whatsapp_click', {location:'homepage_empty'})" class="btn" style="min-height:44px;display:inline-flex;align-items:center;">Ask on WhatsApp</a>
          <a href="<?= url('corporate-orders.php') ?>" class="btn btn-outline" style="min-height:44px;display:inline-flex;align-items:center;">Request a bulk quote</a>
        </div>
      </div>
    <?php else: ?>
      <div class="product-grid" style="margin-top:32px;">
        <?php foreach ($featuredProducts as $idx => $product): ?>
          <?php render_product_card($product, $idx > 0); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if (!empty($activeSubcards)): ?>
<section id="subcategories" class="section">
  <div class="section-inner fade">
    <p class="eyebrow" style="text-align:center;">Browse by Range</p>
    <h2 style="text-align:center;">Active Subcategories</h2>
    <div class="collection-grid" style="margin-top: 32px;">
      <?php foreach ($activeSubcards as $sub): ?>
        <article class="collection-card">
          <?php if (!empty($sub['image_path'])): ?>
            <?= render_responsive_image($sub['image_path'], $sub['name'], true) ?>
          <?php else: ?>
            <div style="width:100%;height:260px;background:#e5e7eb;display:flex;align-items:center;justify-content:center;color:#4b5563;font-weight:700;">Photo coming soon</div>
          <?php endif; ?>
          <div class="collection-overlay">
            <h3><?= h($sub['name']) ?></h3>
            <a href="<?= h(url($sub['parent_slug'] . '/' . $sub['slug'])) ?>" class="btn">View Range</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section id="corporate-cta" class="section inquiry highlight fade">
  <div class="section-inner" style="text-align:center;max-width:740px;margin:0 auto;">
    <p class="eyebrow"><?= h(site_setting('home_bulk_eyebrow', 'B2B & Gifting')) ?></p>
    <h2><?= h(site_setting('home_bulk_heading', 'Corporate and bulk orders')) ?></h2>
    <p class="lead"><?= h(site_setting('home_bulk_text', 'We supply kitchen knives for companies, hotels, restaurants, schools and gifting.')) ?></p>
    <a href="<?= url('corporate-orders.php') ?>" class="cta-btn" style="min-height:44px;display:inline-flex;align-items:center;">
      <?= h(site_setting('home_bulk_cta_text', 'Request a bulk quote')) ?>
    </a>
  </div>
</section>

<?php if (!empty($faqs)): ?>
<section id="faqs" class="section">
  <div class="section-inner fade">
    <p class="eyebrow" style="text-align:center;">Assistance</p>
    <h2 style="text-align:center;">Frequently Asked Questions</h2>
    <div class="faq-section" style="margin-top: 40px;">
      <?php foreach ($faqs as $fItem):
        $qText = trim((string) ($fItem['q'] ?? ''));
        $aText = confirmed_text_or_empty((string) ($fItem['a'] ?? ''));
        if ($qText === '' || $aText === '') continue;
      ?>
        <div class="faq-item">
          <button class="faq-question"><?= h($qText) ?> <span>+</span></button>
          <div class="faq-answer">
            <p><?= h($aText) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (site_setting_bool('show_testimonials', false)): ?>
<section id="website-reviews" class="section highlight">
  <div class="section-inner fade">
    <p class="eyebrow" style="text-align:center;">Feedback</p>
    <h2 style="text-align:center;">Share Your Experience</h2>
    <?php if (is_logged_in()): ?>
      <div class="review-form-container" style="max-width: 600px; margin: 40px auto 0;">
        <form method="post" action="index.php" class="review-form">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="submit_website_review">
          <div class="rating-input" style="margin-bottom: 20px;">
            <label style="font-weight: 700; color: var(--brand);">Rating:</label>
            <div class="star-rating">
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" id="website_star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>>
                <label for="website_star<?= $i ?>" title="<?= $i ?> stars">★</label>
              <?php endfor; ?>
            </div>
          </div>
          <div class="form-group">
            <textarea name="comment" class="input" placeholder="Share your experience..." rows="4" required></textarea>
          </div>
          <button type="submit" class="btn" style="width: 100%; margin-top: 20px;">Submit Review</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
