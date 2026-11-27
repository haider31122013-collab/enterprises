<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/product_card.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!is_logged_in()) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Please login to manage favorites.']);
            exit;
        }
        set_flash('error', 'Please login to manage favorites.');
        redirect('login.php');
    }

    $userId = current_user_id();
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($_POST['action'] === 'toggle') {
        try {
            // Check if already in favorites
            $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = :user_id AND product_id = :product_id");
            $stmt->execute([':user_id' => $userId, ':product_id' => $productId]);
            $fav = $stmt->fetch();

            if ($fav) {
                // Remove
                $del = $pdo->prepare("DELETE FROM favorites WHERE id = :id");
                $del->execute([':id' => $fav['id']]);
                $status = 'removed';
            } else {
                // Add
                $ins = $pdo->prepare("INSERT INTO favorites (user_id, product_id) VALUES (:user_id, :product_id)");
                $ins->execute([':user_id' => $userId, ':product_id' => $productId]);
                $status = 'added';
            }

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'status' => $status]);
                exit;
            }
        } catch (PDOException $e) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Database error.']);
                exit;
            }
        }
    }
}

// Display Page
$forceNoindex = true;
$pageTitle = 'My Favorites | ' . site_setting('site_name', APP_NAME);
$pageDescription = 'View and manage your saved products.';

$userId = current_user_id();
$favorites = [];

if (is_logged_in()) {
    $stmt = $pdo->prepare("
        SELECT p.* FROM products p 
        JOIN favorites f ON p.id = f.product_id 
        WHERE f.user_id = :user_id AND p.active = 1 AND p.is_draft = 0
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([':user_id' => $userId]);
    $favorites = $stmt->fetchAll();
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero fade">
  <div class="section-inner">
    <p class="eyebrow">Wishlist</p>
    <h2>My Favorites</h2>
    <p>Your curated collection of premium products you love.</p>
  </div>
</section>

<section class="section">
  <div class="section-inner">
    <?php if (!is_logged_in()): ?>
      <article class="empty-state fade">
        <div style="font-size: 4rem; margin-bottom: 20px; opacity: 0.2;">🔒</div>
        <h3 style="font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--brand); margin-bottom: 10px;">Login Required</h3>
        <p class="muted" style="margin-bottom: 30px;">Please login to see your favorites.</p>
        <a class="btn" href="login.php">Login Now</a>
      </article>
    <?php elseif ($favorites === []): ?>
      <article class="empty-state fade">
        <div style="font-size: 4rem; margin-bottom: 20px; opacity: 0.2;">❤️</div>
        <h3 style="font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--brand); margin-bottom: 10px;">No Favorites Yet</h3>
        <p class="muted" style="margin-bottom: 30px;">Explore our collection and click the heart icon to save products here.</p>
        <a class="btn" href="products.php">Explore Products</a>
      </article>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($favorites as $product): ?>
          <?php render_product_card($product, true); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
