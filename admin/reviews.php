<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_owner($pdo);

$pageTitle = 'Reviews & Testimonials | ' . APP_NAME;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    enforce_csrf();
    $action = (string) $_POST['action'];
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete_product_review' && $id > 0) {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        log_audit($pdo, 'delete_review', 'review', $id, "Deleted product review #{$id}");
        set_flash('success', 'Product review deleted.');
        redirect('reviews.php?tab=products');
    }

    if ($action === 'delete_website_review' && $id > 0) {
        $pdo->prepare('DELETE FROM website_reviews WHERE id = ?')->execute([$id]);
        log_audit($pdo, 'delete_website_review', 'website_review', $id, "Deleted website testimonial #{$id}");
        set_flash('success', 'Website testimonial deleted.');
        redirect('reviews.php?tab=website');
    }

    if ($action === 'toggle_website_review' && $id > 0) {
        $pdo->prepare('UPDATE website_reviews SET is_approved = IF(is_approved = 1, 0, 1) WHERE id = ?')->execute([$id]);
        log_audit($pdo, 'toggle_website_review', 'website_review', $id, "Toggled approval on website testimonial #{$id}");
        set_flash('success', 'Testimonial visibility updated.');
        redirect('reviews.php?tab=website');
    }
}

$tab = ($_GET['tab'] ?? 'products') === 'website' ? 'website' : 'products';

$productReviews = $pdo->query(
    'SELECT r.*, u.full_name, p.name AS product_name
     FROM reviews r
     LEFT JOIN users u ON r.user_id = u.id
     LEFT JOIN products p ON r.product_id = p.id
     ORDER BY r.created_at DESC'
)->fetchAll();

$websiteReviews = $pdo->query(
    'SELECT wr.*, u.full_name, u.email
     FROM website_reviews wr
     LEFT JOIN users u ON wr.user_id = u.id
     ORDER BY wr.created_at DESC'
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
  <?php include __DIR__ . '/_sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <div>
        <h1>Manage Reviews &amp; Testimonials</h1>
        <p style="color:var(--muted);margin-top:4px;font-size:0.9rem;">
          Moderate product reviews and website testimonials. Note: Website testimonials slider is currently
          <strong><?= site_setting_bool('show_testimonials') ? 'Enabled' : 'Hidden' ?></strong>
          (<a href="site-content.php?tab=general" style="color:var(--brand);text-decoration:underline;">change in CMS</a>).
        </p>
      </div>
    </header>

    <div style="display:flex;gap:10px;margin-bottom:20px;">
      <a href="reviews.php?tab=products" class="tab-pill <?= $tab === 'products' ? 'active' : '' ?>">Product Reviews (<?= count($productReviews) ?>)</a>
      <a href="reviews.php?tab=website" class="tab-pill <?= $tab === 'website' ? 'active' : '' ?>">Website Testimonials (<?= count($websiteReviews) ?>)</a>
    </div>

    <?php if ($tab === 'products'): ?>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Product</th>
              <th>User</th>
              <th>Rating</th>
              <th>Comment</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($productReviews)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px;">No product reviews yet.</td></tr>
            <?php else: ?>
              <?php foreach ($productReviews as $r): ?>
                <tr>
                  <td>#<?= (int) $r['id'] ?></td>
                  <td><?= h($r['product_name'] ?: 'Deleted product') ?></td>
                  <td><?= h($r['full_name'] ?: 'Deleted user') ?></td>
                  <td><?= (int) $r['rating'] ?>/5</td>
                  <td><small><?= h($r['comment']) ?></small></td>
                  <td><?= date('M d, Y', strtotime((string) $r['created_at'])) ?></td>
                  <td>
                    <form method="post" action="reviews.php" onsubmit="return confirm('Delete this review?');" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_product_review">
                      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                      <button type="submit" class="icon-btn delete-btn" style="border:none;cursor:pointer;" title="Delete">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>User</th>
              <th>Rating</th>
              <th>Testimonial</th>
              <th>Status</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($websiteReviews)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:30px;">No website testimonials yet.</td></tr>
            <?php else: ?>
              <?php foreach ($websiteReviews as $wr): ?>
                <tr>
                  <td>#<?= (int) $wr['id'] ?></td>
                  <td>
                    <strong><?= h($wr['full_name'] ?: ($wr['customer_name'] ?: 'Guest')) ?></strong>
                    <?php if (!empty($wr['email'])): ?><br><small style="color:var(--muted);"><?= h($wr['email']) ?></small><?php endif; ?>
                  </td>
                  <td><?= (int) $wr['rating'] ?>/5</td>
                  <td style="max-width:340px;"><small><?= h($wr['comment']) ?></small></td>
                  <td>
                    <?php if (!empty($wr['is_approved'])): ?>
                      <span style="background:#dcfce7;color:#166534;padding:4px 9px;border-radius:4px;font-size:0.75rem;font-weight:700;">Approved</span>
                    <?php else: ?>
                      <span style="background:#fef3c7;color:#92400e;padding:4px 9px;border-radius:4px;font-size:0.75rem;font-weight:700;">Pending / Hidden</span>
                    <?php endif; ?>
                  </td>
                  <td><?= date('M d, Y', strtotime((string) $wr['created_at'])) ?></td>
                  <td style="white-space:nowrap;">
                    <form method="post" action="reviews.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="toggle_website_review">
                      <input type="hidden" name="id" value="<?= (int) $wr['id'] ?>">
                      <button type="submit" class="icon-btn" style="background:#dbeafe;color:#1e40af;border:none;cursor:pointer;padding:6px 10px;">
                        <?= !empty($wr['is_approved']) ? 'Hide' : 'Approve' ?>
                      </button>
                    </form>
                    <form method="post" action="reviews.php" onsubmit="return confirm('Delete this testimonial permanently?');" style="display:inline;margin-left:4px;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_website_review">
                      <input type="hidden" name="id" value="<?= (int) $wr['id'] ?>">
                      <button type="submit" class="icon-btn delete-btn" style="border:none;cursor:pointer;padding:6px 10px;">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</div>

<style>
.admin-layout { display: grid; grid-template-columns: 250px 1fr; min-height: calc(100vh - 90px); background: var(--bg); }
.admin-sidebar { background: var(--brand-strong); color: #fff; padding: 40px 0; }
.admin-nav { display: flex; flex-direction: column; }
.admin-nav-item { padding: 13px 26px; color: rgba(255, 255, 255, 0.72); text-decoration: none; font-weight: 600; font-size: 0.92rem; transition: all 0.25s; border-left: 4px solid transparent; }
.admin-nav-item:hover, .admin-nav-item.active { color: var(--premium); background: rgba(255, 255, 255, 0.05); border-left-color: var(--premium); }
.admin-main { padding: 35px; min-width: 0; }
.admin-header { margin-bottom: 24px; border-bottom: 1px solid var(--line); padding-bottom: 16px; }
.tab-pill { padding: 9px 16px; border-radius: 8px; background: var(--card); border: 1px solid var(--line); color: var(--muted); text-decoration: none; font-weight: 700; font-size: 0.85rem; }
.tab-pill.active { background: var(--brand); color: #fff; border-color: var(--brand); }
.admin-table-wrap { background: var(--card); border-radius: 12px; box-shadow: var(--shadow); overflow-x: auto; }
.admin-table { width: 100%; border-collapse: collapse; text-align: left; }
.admin-table th { background: rgba(0,0,0,0.02); padding: 14px 18px; font-size: 0.8rem; text-transform: uppercase; color: var(--muted); }
.admin-table td { padding: 14px 18px; border-bottom: 1px solid var(--line); }
.icon-btn { display: inline-flex; align-items: center; justify-content: center; padding: 6px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700; }
.delete-btn { background: #fee2e2; color: #b91c1c; }
@media (max-width: 900px) { .admin-layout { grid-template-columns: 1fr; } }
</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
