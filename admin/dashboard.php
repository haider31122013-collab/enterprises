<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin($pdo);

// Enforce single admin policy: automatically remove any extra admin accounts when Owner visits dashboard
if (is_owner($pdo)) {
    $currentAdminId = current_user_id();
    if ($currentAdminId !== null) {
        $pdo->prepare("DELETE FROM users WHERE role = 'admin' AND id != ?")->execute([$currentAdminId]);
    }
}

$isOwner = is_owner($pdo);
$pageTitle = $isOwner ? 'Admin Dashboard' : 'Staff Product Portal';

// Fetch stats
$productCount = (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$categoryCount = (int) $pdo->query("SELECT COUNT(*) FROM categories WHERE status = 'active' AND is_draft = 0")->fetchColumn();
$userCount = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$orderCount = (int) $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$quoteCount = (int) $pdo->query("SELECT COUNT(*) FROM corporate_quotes")->fetchColumn();
$reviewCount = (int) $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$paymentMethodCount = (int) $pdo->query("SELECT COUNT(*) FROM payment_methods WHERE active = 1")->fetchColumn();

// Fetch recent orders with item count
$recentOrders = $isOwner ? $pdo->query("SELECT o.id, o.shipping_name, o.total_amount, o.status, o.payment_method, o.payment_status, o.created_at, COUNT(oi.id) as item_count 
    FROM orders o 
    LEFT JOIN order_items oi ON oi.order_id = o.id 
    GROUP BY o.id 
    ORDER BY o.id DESC LIMIT 5")->fetchAll() : [];

include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
  <?php include __DIR__ . '/_sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
      <h1><?= $isOwner ? 'Admin Dashboard' : 'Staff Dashboard' ?></h1>
      <?php if ($isOwner): ?>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <a href="site-content.php" class="btn small-btn" style="background:rgba(0,0,0,0.06);color:var(--brand);">Site Content CMS</a>
          <a href="settings.php" class="btn small-btn" style="display: inline-flex; align-items: center; gap: 6px;">
            Settings &amp; Backups
          </a>
        </div>
      <?php endif; ?>
    </header>

    <div class="admin-stats-grid">
      <div class="stat-card">
        <h3>Products</h3>
        <p class="stat-number"><?= $productCount ?></p>
        <a href="products.php" class="btn small-btn">Manage</a>
      </div>
      <?php if ($isOwner): ?>
        <div class="stat-card">
          <h3>Active Categories</h3>
          <p class="stat-number"><?= $categoryCount ?></p>
          <a href="categories.php" class="btn small-btn">Manage</a>
        </div>
        <div class="stat-card">
          <h3>Orders</h3>
          <p class="stat-number"><?= $orderCount ?></p>
          <a href="orders.php" class="btn small-btn">View All</a>
        </div>
        <div class="stat-card">
          <h3>Corporate Quotes</h3>
          <p class="stat-number"><?= $quoteCount ?></p>
          <a href="messages.php?tab=quotes" class="btn small-btn">View Quotes</a>
        </div>
        <div class="stat-card">
          <h3>Users &amp; Staff</h3>
          <p class="stat-number"><?= $userCount ?></p>
          <a href="users.php" class="btn small-btn">Manage</a>
        </div>
        <div class="stat-card">
          <h3>Payment Methods</h3>
          <p class="stat-number"><?= $paymentMethodCount ?></p>
          <a href="payment-methods.php" class="btn small-btn">Configure</a>
        </div>
        <div class="stat-card">
          <h3>Active Currency</h3>
          <p class="stat-number" style="font-size: 2rem;"><?= h(active_currency_symbol()) ?> (<?= h(active_currency_code()) ?>)</p>
          <a href="currencies.php" class="btn small-btn">Change</a>
        </div>
        <div class="stat-card">
          <h3>Reviews</h3>
          <p class="stat-number"><?= $reviewCount ?></p>
          <a href="reviews.php" class="btn small-btn">Manage</a>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($isOwner): ?>

    <div style="margin-top: 40px; background: var(--card); padding: 25px; border-radius: 12px; box-shadow: var(--shadow);">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="font-family: 'Playfair Display', serif; font-size: 1.4rem; color: var(--brand); margin: 0;">Recent Orders</h2>
        <a href="orders.php" class="btn small-btn">View All Orders</a>
      </div>
      <?php if (empty($recentOrders)): ?>
        <p style="color: var(--muted); text-align: center; padding: 20px 0;">No orders yet.</p>
      <?php else: ?>
        <table class="admin-table">
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer</th>
              <th>Items</th>
              <th>Total</th>
              <th>Payment</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $ro): ?>
              <tr>
                <td style="font-weight: 800; color: var(--brand);">#<?= (int)$ro['id'] ?></td>
                <td><?= h($ro['shipping_name']) ?></td>
                <td><span class="badge" style="background: var(--bg-soft); color: var(--brand);"><?= (int)$ro['item_count'] ?> items</span></td>
                <td style="font-weight: 700; color: #5D100B;"><?= h(money((float)$ro['total_amount'])) ?></td>
                <td><span class="badge paid"><?= ucfirst(h($ro['payment_method'])) ?></span></td>
                <td><span class="badge placed"><?= h($ro['status']) ?></span></td>
                <td><a href="order-details.php?id=<?= (int)$ro['id'] ?>" class="btn small-btn" style="padding: 4px 10px; font-size: 0.75rem;">Details</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <?php endif; ?>

  </main>
</div>

<style>
.admin-layout {
  display: grid;
  grid-template-columns: 250px 1fr;
  min-height: calc(100vh - 90px);
  background: var(--bg);
}

.admin-sidebar {
  background: var(--brand-strong);
  color: #fff;
  padding: 40px 0;
}

.admin-nav {
  display: flex;
  flex-direction: column;
}

.admin-nav-item {
  padding: 15px 30px;
  color: rgba(255, 255, 255, 0.7);
  text-decoration: none;
  font-weight: 600;
  transition: all 0.3s;
  border-left: 4px solid transparent;
}

.admin-nav-item:hover, .admin-nav-item.active {
  color: var(--premium);
  background: rgba(255, 255, 255, 0.05);
  border-left-color: var(--premium);
}

.admin-main {
  padding: 40px;
}

.admin-header {
  margin-bottom: 40px;
  border-bottom: 1px solid var(--line);
  padding-bottom: 20px;
}

.admin-stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 30px;
}

.stat-card {
  background: var(--card);
  padding: 30px;
  border-radius: 12px;
  box-shadow: var(--shadow);
  text-align: center;
}

.stat-card h3 {
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: var(--muted);
  margin-bottom: 15px;
}

.stat-number {
  font-size: 3rem;
  font-weight: 800;
  color: var(--brand);
  margin-bottom: 20px;
}

@media (max-width: 920px) {
  .admin-layout {
    grid-template-columns: 1fr;
  }
  .admin-sidebar {
    padding: 20px;
  }
  .admin-nav {
    flex-direction: row;
    overflow-x: auto;
    padding-bottom: 10px;
  }
  .admin-nav-item {
    padding: 10px 20px;
    white-space: nowrap;
    border-left: none;
    border-bottom: 3px solid transparent;
  }
  .admin-nav-item:hover, .admin-nav-item.active {
    border-bottom-color: var(--premium);
  }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>