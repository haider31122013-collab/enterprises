<?php
declare(strict_types=1);

$currentScript = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
$isOwner = is_owner($pdo);

$unreadTotal = 0;
try {
    $unreadMsg = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
    $unreadQuotes = (int) $pdo->query("SELECT COUNT(*) FROM corporate_quotes WHERE status = 'new'")->fetchColumn();
    $unreadTotal = $unreadMsg + $unreadQuotes;
} catch (Throwable) {
}
?>
<aside class="admin-sidebar">
  <div style="padding: 0 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.08); margin-bottom: 15px;">
    <div style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.12em; color: var(--premium); font-weight: 800;">
      <?= $isOwner ? 'Owner Admin Suite' : 'Staff Product Portal' ?>
    </div>
    <div style="font-size: 0.85rem; color: rgba(255,255,255,0.75); margin-top: 4px;">
      <?= h(site_setting('site_name', APP_NAME)) ?>
    </div>
  </div>
  <nav class="admin-nav">
    <a href="dashboard.php" class="admin-nav-item <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
    <a href="products.php" class="admin-nav-item <?= $currentScript === 'products.php' ? 'active' : '' ?>">Manage Products</a>
    <?php if ($isOwner): ?>
      <a href="categories.php" class="admin-nav-item <?= $currentScript === 'categories.php' ? 'active' : '' ?>">Categories &amp; SEO</a>
      <a href="orders.php" class="admin-nav-item <?= in_array($currentScript, ['orders.php', 'order-details.php'], true) ? 'active' : '' ?>">Manage Orders</a>
      <a href="site-content.php" class="admin-nav-item <?= $currentScript === 'site-content.php' ? 'active' : '' ?>">Site Content &amp; CMS</a>
      <a href="payment-methods.php" class="admin-nav-item <?= $currentScript === 'payment-methods.php' ? 'active' : '' ?>">Payment Methods</a>
      <a href="currencies.php" class="admin-nav-item <?= $currentScript === 'currencies.php' ? 'active' : '' ?>">Currencies</a>
      <a href="users.php" class="admin-nav-item <?= $currentScript === 'users.php' ? 'active' : '' ?>">Users &amp; Staff</a>
      <a href="reviews.php" class="admin-nav-item <?= $currentScript === 'reviews.php' ? 'active' : '' ?>">Reviews &amp; Testimonials</a>
      <a href="collections.php" class="admin-nav-item <?= $currentScript === 'collections.php' ? 'active' : '' ?>">Collections</a>
      <a href="messages.php" class="admin-nav-item <?= $currentScript === 'messages.php' ? 'active' : '' ?>">
        Messages &amp; Quotes<?= $unreadTotal > 0 ? ' (' . $unreadTotal . ')' : '' ?>
      </a>
      <a href="settings.php" class="admin-nav-item <?= $currentScript === 'settings.php' ? 'active' : '' ?>">Settings, Audit &amp; Backups</a>
    <?php endif; ?>
  </nav>
</aside>
