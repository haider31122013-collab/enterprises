<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$siteName = site_setting('site_name', APP_NAME);
$pageTitle = site_setting('returns_seo_title', 'Returns and Refund Policy | ' . $siteName);
$pageDescription = site_setting('returns_seo_desc', 'How to start a return, what is covered, and how refunds are processed.');
$pageCanonical = url('refund.php');

$updatedDate = confirmed_text_or_empty(site_setting('returns_updated_date', date('F j, Y')));
$rawHtml = confirmed_text_or_empty(site_setting('returns_content', ''));
$cleanHtml = preg_replace('/<p>\s*<\/p>/i', '', sanitize_rich_html($rawHtml)) ?: '';

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="section-inner">
    <p class="eyebrow">Order Protection</p>
    <h1>Returns &amp; Refund Policy</h1>
    <?php if ($updatedDate !== ''): ?>
      <p>Last updated: <?= h($updatedDate) ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="section-inner">
    <div class="policy-section" style="max-width:860px;margin:0 auto;background:var(--card);padding:40px 36px;border-radius:var(--radius);border:1px solid var(--line);box-shadow:var(--shadow);">
      <?php if ($cleanHtml !== ''): ?>
        <div class="rich-content">
          <?= $cleanHtml ?>
        </div>
      <?php else: ?>
        <p>Please contact our support team with your order number and photos if an item arrives faulty or damaged.</p>
      <?php endif; ?>

      <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--line);display:flex;gap:12px;flex-wrap:wrap;">
        <a href="<?= h(url('shipping.php')) ?>" class="btn btn-outline">Shipping Information</a>
        <a href="<?= h(url('contact.php')) ?>" class="btn">Start a Return Enquiry</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
