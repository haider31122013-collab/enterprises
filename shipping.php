<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$siteName = site_setting('site_name', APP_NAME);
$pageTitle = site_setting('shipping_seo_title', 'Shipping Information | ' . $siteName);
$pageDescription = site_setting('shipping_seo_desc', 'Destinations, delivery times, and how import duties work for international orders.');
$pageCanonical = url('shipping.php');

$updatedDate = confirmed_text_or_empty(site_setting('shipping_updated_date', date('F j, Y')));
$rawHtml = confirmed_text_or_empty(site_setting('shipping_content', ''));
$cleanHtml = preg_replace('/<p>\s*<\/p>/i', '', sanitize_rich_html($rawHtml)) ?: '';

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="section-inner">
    <p class="eyebrow">Dispatch &amp; Delivery</p>
    <h1>Shipping Information</h1>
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
        <p>Shipping schedules and destination options are confirmed directly when reviewing your order or quote request.</p>
      <?php endif; ?>

      <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--line);display:flex;gap:12px;flex-wrap:wrap;">
        <a href="<?= h(url('refund.php')) ?>" class="btn btn-outline">Returns &amp; Refunds</a>
        <a href="<?= h(url('contact.php')) ?>" class="btn">Ask a Shipping Question</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
