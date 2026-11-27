<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$termsPublished = site_setting_bool('terms_published', false);
$forceNoindex = !$termsPublished;

$siteName = site_setting('site_name', APP_NAME);
$pageTitle = site_setting('terms_seo_title', 'Terms of Use | ' . $siteName);
$pageDescription = site_setting('terms_seo_desc', 'Terms of use for ' . $siteName . ' website.');
$pageCanonical = url('terms.php');

$updatedDate = confirmed_text_or_empty(site_setting('terms_updated_date', date('F j, Y')));
$rawHtml = confirmed_text_or_empty(site_setting('terms_content', ''));
$cleanHtml = preg_replace('/<p>\s*<\/p>/i', '', sanitize_rich_html($rawHtml)) ?: '';

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="section-inner">
    <p class="eyebrow"><?= $termsPublished ? 'Legal Information' : 'Pending Review' ?></p>
    <h1>Terms of Use</h1>
    <?php if ($termsPublished && $updatedDate !== ''): ?>
      <p>Last updated: <?= h($updatedDate) ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="section-inner">
    <div class="policy-section" style="max-width:860px;margin:0 auto;background:var(--card);padding:40px 36px;border-radius:var(--radius);border:1px solid var(--line);box-shadow:var(--shadow);">
      <?php if (!$termsPublished): ?>
        <div style="background:#fff7ed;border-left:4px solid #d97706;padding:14px 18px;border-radius:8px;margin-bottom:20px;color:#92400e;">
          <strong>Note:</strong> Full Terms of Use are currently under review before publication. Please contact us directly if you need formal trade terms for an order or bulk quotation.
        </div>
      <?php endif; ?>

      <?php if ($cleanHtml !== ''): ?>
        <div class="rich-content">
          <?= $cleanHtml ?>
        </div>
      <?php endif; ?>

      <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--line);display:flex;gap:12px;flex-wrap:wrap;">
        <a href="<?= h(url('privacy.php')) ?>" class="btn btn-outline">Privacy Policy</a>
        <a href="<?= h(url('contact.php')) ?>" class="btn">Contact Us</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
