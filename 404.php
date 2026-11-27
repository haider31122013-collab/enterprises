<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

http_response_code(404);
$forceNoindex = true;
$pageTitle = 'Page Not Found (404) | ' . site_setting('site_name', APP_NAME);
$pageDescription = 'The requested page could not be found.';

include __DIR__ . '/includes/header.php';
?>
<section class="section" style="padding: 90px 20px;">
  <div class="section-inner" style="max-width: 680px; margin: 0 auto; text-align: center;">
    <p class="eyebrow">404 &bull; Page Not Found</p>
    <h1 style="font-family: 'Playfair Display', serif; font-size: 2.6rem; color: var(--brand); margin: 10px 0 16px;">
      This page is unavailable
    </h1>
    <p class="helper-text" style="font-size: 1rem; line-height: 1.7; margin-bottom: 32px;">
      The link you followed may have moved, been hidden, or does not exist. Explore our verified sections below:
    </p>
    <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
      <a href="<?= url('kitchen-knives') ?>" class="btn">Shop Kitchen Knives</a>
      <a href="<?= url('corporate-orders.php') ?>" class="btn btn-outline">Corporate Orders</a>
      <a href="<?= url('contact.php') ?>" class="btn btn-outline">Contact Us</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
