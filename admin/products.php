<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_admin($pdo);

$pageTitle = 'Manage Products | ' . APP_NAME;

// Handle POST Actions (100% CSRF protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    enforce_csrf();
    $action = (string) $_POST['action'];

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pRow = $pdo->prepare('SELECT name FROM products WHERE id = ? LIMIT 1');
            $pRow->execute([$id]);
            $pName = (string) ($pRow->fetchColumn() ?: "#{$id}");

            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            log_audit($pdo, 'delete_product', 'product', $id, "Deleted product '{$pName}'");
            set_flash('success', 'Product deleted successfully.');
        }
        redirect('products.php');
    }

    if (in_array($action, ['add', 'update'], true)) {
        $productId = $action === 'update' ? (int) ($_POST['id'] ?? 0) : 0;
        $oldProduct = null;
        if ($action === 'update') {
            $st = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
            $st->execute([$productId]);
            $oldProduct = $st->fetch();
            if (!$oldProduct) {
                set_flash('error', 'Product not found.');
                redirect('products.php');
            }
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            set_flash('error', 'Product name is required.');
            redirect($productId > 0 ? 'products.php?edit=' . $productId : 'products.php');
        }

        $primaryCatId = (int) ($_POST['primary_category_id'] ?? 0);
        $secondaryCatIds = isset($_POST['secondary_category_ids']) && is_array($_POST['secondary_category_ids'])
            ? array_unique(array_filter(array_map('intval', $_POST['secondary_category_ids']), fn ($v) => $v > 0 && $v !== $primaryCatId))
            : [];

        // Resolve category & subcategory text names from DB category
        $catName = '';
        $subcatName = '';
        if ($primaryCatId > 0) {
            $cStmt = $pdo->prepare('SELECT id, name, parent_id FROM categories WHERE id = ? LIMIT 1');
            $cStmt->execute([$primaryCatId]);
            $cRow = $cStmt->fetch();
            if ($cRow) {
                if (!empty($cRow['parent_id'])) {
                    $pStmt = $pdo->prepare('SELECT name FROM categories WHERE id = ? LIMIT 1');
                    $pStmt->execute([(int) $cRow['parent_id']]);
                    $catName = (string) ($pStmt->fetchColumn() ?: $cRow['name']);
                    $subcatName = (string) $cRow['name'];
                } else {
                    $catName = (string) $cRow['name'];
                }
            }
        }
        if ($catName === '') {
            set_flash('error', 'Please select a primary category.');
            redirect($productId > 0 ? 'products.php?edit=' . $productId : 'products.php');
        }

        $price = (float) ($_POST['price'] ?? 0);
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        $description = trim((string) ($_POST['description'] ?? ''));
        $shortDescription = trim((string) ($_POST['short_description'] ?? ''));
        $pendingReview = trim((string) ($_POST['pending_review'] ?? ''));
        $sku = trim((string) ($_POST['sku'] ?? ''));
        $weight = trim((string) ($_POST['weight'] ?? ''));
        $dimensions = trim((string) ($_POST['dimensions'] ?? ''));
        $bladeLength = trim((string) ($_POST['blade_length'] ?? ''));
        $overallLength = trim((string) ($_POST['overall_length'] ?? ''));
        $steelType = trim((string) ($_POST['steel_type'] ?? ''));
        $hardness = trim((string) ($_POST['hardness'] ?? ''));
        $handleMaterial = trim((string) ($_POST['handle_material'] ?? ''));
        $originWording = trim((string) ($_POST['origin_wording'] ?? ''));
        $includedItems = trim((string) ($_POST['included_items'] ?? ''));
        $careInstructions = trim((string) ($_POST['care_instructions'] ?? ''));
        $metaTitle = trim((string) ($_POST['meta_title'] ?? ''));
        $metaDescription = trim((string) ($_POST['meta_description'] ?? ''));
        $metaKeywords = trim((string) ($_POST['meta_keywords'] ?? ''));
        $tags = trim((string) ($_POST['tags'] ?? ''));
        $imageAlt = trim((string) ($_POST['image_alt'] ?? ''));
        $active = isset($_POST['active']) ? 1 : 0;
        $featured = isset($_POST['featured']) ? 1 : 0;
        $inquiryOnly = isset($_POST['inquiry_only']) ? 1 : 0;
        $isDraft = isset($_POST['is_draft']) ? 1 : 0;

        $slugRaw = trim((string) ($_POST['slug'] ?? ''));
        $slugClean = strtolower((string) preg_replace('/[^a-z0-9\-]+/', '-', $slugRaw !== '' ? $slugRaw : $name));
        $slugClean = trim($slugClean, '-');
        if ($slugClean === '') {
            $slugClean = 'product-' . rand(100, 999);
        }
        // Check slug uniqueness
        $dupSlug = $pdo->prepare('SELECT id FROM products WHERE slug = ? AND id != ? LIMIT 1');
        $dupSlug->execute([$slugClean, $productId]);
        if ($dupSlug->fetch()) {
            $slug = $slugClean . '-' . rand(100, 999);
        } else {
            $slug = $slugClean;
        }

        // Main Image Handling (Secure upload with 1600px + 800px WebP thumbnail, or validated URL)
        $imageUrl = $oldProduct ? (string) ($oldProduct['image_url'] ?? '') : '';
        $thumbnailUrl = $oldProduct ? (string) ($oldProduct['thumbnail_url'] ?? '') : '';
        if (isset($_POST['clear_main_image']) && $_POST['clear_main_image'] === '1') {
            $imageUrl = '';
            $thumbnailUrl = '';
        }

        $imgSrc = (string) ($_POST['image_source'] ?? 'upload');
        if ($imgSrc === 'url') {
            $urlInput = trim((string) ($_POST['image_url'] ?? ''));
            if ($urlInput !== '') {
                if (stripos($urlInput, 'images.unsplash.com') !== false) {
                    set_flash('error', 'External stock URLs (images.unsplash.com) are not allowed. Please upload a real product photo.');
                    redirect($productId > 0 ? 'products.php?edit=' . $productId : 'products.php');
                }
                $imageUrl = $urlInput;
                $thumbnailUrl = $urlInput;
            }
        } elseif ($imgSrc === 'upload' && isset($_FILES['image_file']) && $_FILES['image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = upload_image_secure($_FILES['image_file'], [
                'max_bytes' => 10 * 1024 * 1024,
                'max_width' => 1600,
                'thumb_width' => 800,
                'slug' => $slug,
                'sequence' => 1,
                'subdir' => 'products',
            ]);
            if (!$up['success']) {
                set_flash('error', 'Main image error: ' . $up['error']);
                redirect($productId > 0 ? 'products.php?edit=' . $productId : 'products.php');
            }
            $imageUrl = (string) $up['path'];
            $thumbnailUrl = (string) ($up['thumb_path'] ?: $up['path']);
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare(
                'INSERT INTO products
                 (name, slug, category, subcategory, description, short_description, pending_review, price, stock, sku, weight, dimensions,
                  blade_length, overall_length, steel_type, hardness, handle_material, origin_wording, included_items, care_instructions,
                  image_url, thumbnail_url, image_alt, meta_title, meta_description, meta_keywords, tags, active, featured, inquiry_only, is_draft, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $name, $slug, $catName, $subcatName, $description, $shortDescription, $pendingReview, $price, $stock, $sku, $weight, $dimensions,
                $bladeLength, $overallLength, $steelType, $hardness, $handleMaterial, $originWording, $includedItems, $careInstructions,
                $imageUrl, $thumbnailUrl, $imageAlt, $metaTitle, $metaDescription, $metaKeywords, $tags, $active, $featured, $inquiryOnly, $isDraft,
            ]);
            $productId = (int) $pdo->lastInsertId();
            log_audit($pdo, 'create_product', 'product', $productId, "Added product '{$name}' in {$catName}");
        } else {
            $stmt = $pdo->prepare(
                'UPDATE products
                 SET name = ?, slug = ?, category = ?, subcategory = ?, description = ?, short_description = ?, pending_review = ?,
                     price = ?, stock = ?, sku = ?, weight = ?, dimensions = ?, blade_length = ?, overall_length = ?, steel_type = ?,
                     hardness = ?, handle_material = ?, origin_wording = ?, included_items = ?, care_instructions = ?,
                     image_url = ?, thumbnail_url = ?, image_alt = ?, meta_title = ?, meta_description = ?, meta_keywords = ?,
                     tags = ?, active = ?, featured = ?, inquiry_only = ?, is_draft = ?, updated_at = NOW()
                 WHERE id = ?'
            );
            $stmt->execute([
                $name, $slug, $catName, $subcatName, $description, $shortDescription, $pendingReview,
                $price, $stock, $sku, $weight, $dimensions, $bladeLength, $overallLength, $steelType,
                $hardness, $handleMaterial, $originWording, $includedItems, $careInstructions,
                $imageUrl, $thumbnailUrl, $imageAlt, $metaTitle, $metaDescription, $metaKeywords,
                $tags, $active, $featured, $inquiryOnly, $isDraft, $productId,
            ]);

            // Handle Removal of existing additional images
            if (isset($_POST['keep_images']) && is_array($_POST['keep_images'])) {
                $keepIds = array_map('intval', $_POST['keep_images']);
                if ($keepIds !== []) {
                    $placeholders = implode(',', array_fill(0, count($keepIds), '?'));
                    $pdo->prepare("DELETE FROM product_images WHERE product_id = ? AND id NOT IN ({$placeholders})")->execute(array_merge([$productId], $keepIds));
                }
            } else {
                $pdo->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$productId]);
            }

            // Update alt text on kept images
            if (isset($_POST['keep_image_alts']) && is_array($_POST['keep_image_alts'])) {
                $updAlt = $pdo->prepare('UPDATE product_images SET alt_text = ? WHERE id = ? AND product_id = ?');
                foreach ($_POST['keep_image_alts'] as $imgIdKey => $altStr) {
                    $updAlt->execute([trim((string) $altStr), (int) $imgIdKey, $productId]);
                }
            }

            log_audit($pdo, 'update_product', 'product', $productId, "Updated product '{$name}'");
        }

        // Sync product_categories link table (A7)
        $pdo->prepare('DELETE FROM product_categories WHERE product_id = ?')->execute([$productId]);
        $insPc = $pdo->prepare('INSERT IGNORE INTO product_categories (product_id, category_id, is_primary) VALUES (?, ?, ?)');
        $insPc->execute([$productId, $primaryCatId, 1]);
        foreach ($secondaryCatIds as $secId) {
            $insPc->execute([$productId, $secId, 0]);
        }

        // Handle Additional Gallery Images (DEV-I5: max 6 additional images = 7 total)
        $currentExtraCount = (int) $pdo->query("SELECT COUNT(*) FROM product_images WHERE product_id = {$productId}")->fetchColumn();
        $seqCounter = $currentExtraCount + 2;

        if (isset($_FILES['additional_image_files']) && is_array($_FILES['additional_image_files']['name'] ?? null)) {
            $files = $_FILES['additional_image_files'];
            $altInputs = $_POST['additional_image_alts'] ?? [];
            $countFiles = count($files['name']);
            for ($i = 0; $i < $countFiles; $i++) {
                if ($currentExtraCount >= 6) {
                    set_flash('error', 'Maximum 6 additional gallery images reached; extra files were skipped.');
                    break;
                }
                if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $singleFile = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => $files['error'][$i],
                        'size' => $files['size'][$i],
                    ];
                    $upExtra = upload_image_secure($singleFile, [
                        'max_bytes' => 10 * 1024 * 1024,
                        'max_width' => 1600,
                        'thumb_width' => 800,
                        'slug' => $slug,
                        'sequence' => $seqCounter++,
                        'subdir' => 'products',
                    ]);
                    if ($upExtra['success']) {
                        $altVal = trim((string) ($altInputs[$i] ?? ''));
                        $pdo->prepare('INSERT INTO product_images (product_id, image_url, thumbnail_url, alt_text, sort_order) VALUES (?, ?, ?, ?, ?)')
                            ->execute([$productId, $upExtra['path'], $upExtra['thumb_path'], $altVal, $currentExtraCount + 1]);
                        $currentExtraCount++;
                    } else {
                        set_flash('error', 'Gallery upload skipped: ' . $upExtra['error']);
                    }
                }
            }
        }

        set_flash('success', 'Product ' . ($action === 'add' ? 'added' : 'updated') . ' successfully.');
        redirect('products.php');
    }
}

// Handle Edit Fetch
$editProduct = null;
$editPrimaryCatId = 0;
$editSecondaryCatIds = [];
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editProduct = $stmt->fetch() ?: null;

    if ($editProduct) {
        $pcRows = $pdo->prepare('SELECT category_id, is_primary FROM product_categories WHERE product_id = ?');
        $pcRows->execute([$editId]);
        foreach ($pcRows->fetchAll() as $pc) {
            if (!empty($pc['is_primary'])) {
                $editPrimaryCatId = (int) $pc['category_id'];
            } else {
                $editSecondaryCatIds[] = (int) $pc['category_id'];
            }
        }
        // Fallback match by category name
        if ($editPrimaryCatId === 0 && !empty($editProduct['category'])) {
            $matchCat = find_category($pdo, (string) ($editProduct['subcategory'] ?: $editProduct['category']));
            if ($matchCat) {
                $editPrimaryCatId = (int) $matchCat['id'];
            }
        }
    }
}

$categoryTree = get_category_tree($pdo, false);
$flatCategories = [];
foreach ($categoryTree as $parent) {
    $flatCategories[] = ['id' => (int) $parent['id'], 'label' => $parent['name'] . ' (' . $parent['status'] . ')', 'is_child' => false];
    foreach ($parent['children'] as $child) {
        $flatCategories[] = ['id' => (int) $child['id'], 'label' => $parent['name'] . ' > ' . $child['name'] . ' (' . $child['status'] . ')', 'is_child' => true];
    }
}

$products = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
  <?php include __DIR__ . '/_sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header">
      <div>
        <h1>Manage Products</h1>
        <p style="color:var(--muted);margin-top:4px;font-size:0.9rem;">Upload real photos (WebP &lt; 300 KB), confirm knife specifications, assign categories, and manage quote/cart mode.</p>
      </div>
      <button onclick="document.getElementById('productForm').style.display='block'" class="btn">+ Add New Product</button>
    </header>

    <!-- Add / Edit Modal -->
    <div id="productForm" class="admin-modal" style="<?= $editProduct ? 'display:block' : 'display:none' ?>">
      <div class="modal-content">
        <header class="modal-header">
          <h3><?= $editProduct ? 'Edit Product: ' . h($editProduct['name']) : 'Add New Product' ?></h3>
          <a href="products.php" class="close-btn">&times;</a>
        </header>

        <form method="post" action="products.php" class="review-form" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'add' ?>">
          <?php if ($editProduct): ?>
            <input type="hidden" name="id" value="<?= (int) $editProduct['id'] ?>">
          <?php endif; ?>

          <div class="form-grid">
            <div class="form-group" style="grid-column: span 2;">
              <label>Product Name <span style="color:#b91c1c;">*</span></label>
              <input type="text" name="name" class="input" value="<?= h($editProduct['name'] ?? '') ?>" required oninput="autoFillProductSEO(this)">
            </div>
            <div class="form-group" style="grid-column: span 2;">
              <label>URL Slug <small style="color:var(--muted);font-weight:500;">(leave empty to auto-generate)</small></label>
              <input type="text" name="slug" class="input" value="<?= h($editProduct['slug'] ?? '') ?>" placeholder="e.g. forged-chef-knife-8in">
            </div>

            <!-- Primary & Secondary Categories (A7) -->
            <div class="form-group">
              <label>Primary Category (Breadcrumbs) <span style="color:#b91c1c;">*</span></label>
              <select name="primary_category_id" id="adminCategory" class="input" required>
                <option value="">Select Primary Category</option>
                <?php foreach ($flatCategories as $fc): ?>
                  <option value="<?= $fc['id'] ?>" <?= $editPrimaryCatId === $fc['id'] ? 'selected' : '' ?>>
                    <?= $fc['is_child'] ? '&nbsp;&nbsp;↳ ' : '' ?><?= h($fc['label']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Secondary Categories (Optional)</label>
              <div style="max-height:110px;overflow-y:auto;border:1px solid var(--line);border-radius:8px;padding:8px 10px;background:#fff;">
                <?php foreach ($flatCategories as $fc): ?>
                  <label style="display:flex;align-items:center;gap:6px;font-size:0.82rem;font-weight:500;margin-bottom:4px;cursor:pointer;">
                    <input type="checkbox" name="secondary_category_ids[]" value="<?= $fc['id'] ?>" <?= in_array($fc['id'], $editSecondaryCatIds, true) ? 'checked' : '' ?>>
                    <span><?= h($fc['label']) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-group">
              <label>SKU</label>
              <input type="text" name="sku" class="input" value="<?= h($editProduct['sku'] ?? '') ?>" placeholder="RE-CK-001">
            </div>
            <div class="form-group">
              <label>Price (<?= h(active_currency_code()) ?>) <span style="color:#b91c1c;">*</span></label>
              <input type="number" step="0.01" name="price" class="input" value="<?= h((string) ($editProduct['price'] ?? '0')) ?>" required>
            </div>
            <div class="form-group">
              <label>Stock Qty <span style="color:#b91c1c;">*</span></label>
              <input type="number" name="stock" class="input" value="<?= (int) ($editProduct['stock'] ?? 0) ?>" required>
            </div>
            <div class="form-group">
              <label>Weight</label>
              <input type="text" name="weight" class="input" value="<?= h($editProduct['weight'] ?? '') ?>" placeholder="e.g. 220 g">
            </div>
          </div>

          <h4 style="color:var(--brand);margin:20px 0 12px;border-bottom:1px dashed var(--line);padding-bottom:6px;">
            Confirmed Product Specifications (Section 4.5 — leave blank if unconfirmed)
          </h4>
          <div class="form-grid">
            <div class="form-group">
              <label>Blade Length</label>
              <input type="text" name="blade_length" class="input" value="<?= h($editProduct['blade_length'] ?? '') ?>" placeholder="e.g. 8 inches / 20 cm">
            </div>
            <div class="form-group">
              <label>Overall Length</label>
              <input type="text" name="overall_length" class="input" value="<?= h($editProduct['overall_length'] ?? '') ?>" placeholder="e.g. 13 inches / 33 cm">
            </div>
            <div class="form-group">
              <label>Steel (as stated by maker)</label>
              <input type="text" name="steel_type" class="input" value="<?= h($editProduct['steel_type'] ?? '') ?>" placeholder="e.g. High-carbon stainless steel">
            </div>
            <div class="form-group">
              <label>Hardness (only if test report exists)</label>
              <input type="text" name="hardness" class="input" value="<?= h($editProduct['hardness'] ?? '') ?>" placeholder="Leave blank if untested">
            </div>
            <div class="form-group">
              <label>Handle Material</label>
              <input type="text" name="handle_material" class="input" value="<?= h($editProduct['handle_material'] ?? '') ?>" placeholder="e.g. Walnut wood">
            </div>
            <div class="form-group">
              <label>Dimensions (LxWxH)</label>
              <input type="text" name="dimensions" class="input" value="<?= h($editProduct['dimensions'] ?? '') ?>" placeholder="e.g. 33 x 4.5 x 2 cm">
            </div>
            <div class="form-group" style="grid-column:span 2;">
              <label>Origin Wording (Confirmed by Business Manager)</label>
              <input type="text" name="origin_wording" class="input" value="<?= h($editProduct['origin_wording'] ?? '') ?>" placeholder="Made in Wazirabad, Pakistan OR Sourced from workshops in Wazirabad">
            </div>
            <div class="form-group" style="grid-column:span 2;">
              <label>Included Items (exact list of pieces)</label>
              <textarea name="included_items" class="input" rows="2" placeholder="e.g. 1x 8-inch chef knife, 1x protective sheath"><?= h($editProduct['included_items'] ?? '') ?></textarea>
            </div>
            <div class="form-group" style="grid-column:span 2;">
              <label>Care Instructions (maker-confirmed)</label>
              <input type="text" name="care_instructions" class="input" value="<?= h($editProduct['care_instructions'] ?? '') ?>" placeholder="Hand wash and dry immediately.">
            </div>
          </div>

          <div class="form-group">
            <label>Short Description <small style="color:var(--muted);font-weight:500;">(shown on listing cards)</small></label>
            <textarea name="short_description" class="input" rows="2" maxlength="500"><?= h($editProduct['short_description'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label>Full Confirmed Description <span style="color:#b91c1c;">*</span></label>
            <textarea name="description" class="input" rows="4" required><?= h($editProduct['description'] ?? '') ?></textarea>
          </div>

          <?php if (!empty($editProduct['pending_review']) || $editProduct): ?>
            <div class="form-group" style="background:#fffbeb;padding:12px;border:1px solid #fde68a;border-radius:8px;margin-bottom:15px;">
              <label style="color:#92400e;">Pending Review Archive (Internal Admin Note / Old Unconfirmed Text)</label>
              <textarea name="pending_review" class="input" rows="3" style="background:#fff;"><?= h($editProduct['pending_review'] ?? '') ?></textarea>
              <small style="color:#92400e;font-size:0.76rem;">Never displayed publicly. Keeps historical copy safe during Business Manager review.</small>
            </div>
          <?php endif; ?>

          <h4 style="color:var(--brand);margin:20px 0 12px;border-bottom:1px dashed var(--line);padding-bottom:6px;">SEO &amp; Tags</h4>
          <div class="form-group">
            <label>Meta Title <small id="metaTitleCount" style="color:var(--muted);"></small></label>
            <input type="text" name="meta_title" id="metaTitleInput" class="input" maxlength="255" value="<?= h($editProduct['meta_title'] ?? '') ?>" placeholder="[Product name] | [Blade length] | Resources Enterprises" oninput="countChars('metaTitleInput','metaTitleCount',60)">
          </div>
          <div class="form-group">
            <label>Meta Description <small id="metaDescCount" style="color:var(--muted);"></small></label>
            <textarea name="meta_description" id="metaDescInput" class="input" rows="2" maxlength="500" oninput="countChars('metaDescInput','metaDescCount',155)"><?= h($editProduct['meta_description'] ?? '') ?></textarea>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label>Meta Keywords</label>
              <input type="text" name="meta_keywords" class="input" value="<?= h($editProduct['meta_keywords'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Tags</label>
              <input type="text" name="tags" class="input" value="<?= h($editProduct['tags'] ?? '') ?>">
            </div>
          </div>

          <!-- Flags & Visibility -->
          <div style="display:flex;gap:22px;flex-wrap:wrap;margin:15px 0;padding:14px;background:var(--bg-soft);border-radius:8px;">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" name="active" value="1" <?= ($editProduct['active'] ?? 1) ? 'checked' : '' ?>>
              <span>Active / Visible</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" name="is_draft" value="1" <?= !empty($editProduct['is_draft']) ? 'checked' : '' ?>>
              <span>Save as Draft (hidden)</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" name="featured" value="1" <?= !empty($editProduct['featured']) ? 'checked' : '' ?>>
              <span>Featured on Homepage</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" name="inquiry_only" value="1" <?= !empty($editProduct['inquiry_only']) ? 'checked' : '' ?>>
              <span>Bulk / Quote Only ("Request a quote" button)</span>
            </label>
          </div>

          <!-- Main & Additional Images (1 main + max 6 additional, WebP < 300 KB, rejects PDF/scripts) -->
          <h4 style="color:var(--brand);margin:20px 0 12px;border-bottom:1px dashed var(--line);padding-bottom:6px;">
            Product Photos (JPEG, PNG, WebP up to 10 MB — auto-converted to WebP)
          </h4>
          <div class="form-group">
            <label>Main Photo</label>
            <?php
              $curImg = public_product_image($editProduct['image_url'] ?? null);
              $hasRawUnsplash = !empty($editProduct['image_url']) && $curImg === null;
            ?>
            <?php if ($hasRawUnsplash): ?>
              <div style="background:#fee2e2;color:#991b1b;padding:8px 12px;border-radius:6px;font-size:0.82rem;margin-bottom:8px;">
                Stock image detected (<code>images.unsplash.com</code>). Public visitors currently see "Photo coming soon". Please upload a real photo below.
              </div>
            <?php elseif ($curImg): ?>
              <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                <img src="<?= h(url($curImg)) ?>" width="65" height="65" style="object-fit:cover;border-radius:6px;">
                <label style="font-size:0.82rem;color:#b91c1c;"><input type="checkbox" name="clear_main_image" value="1"> Remove main photo (revert to "Photo coming soon")</label>
              </div>
            <?php endif; ?>

            <div class="image-source-toggle">
              <label class="radio-label"><input type="radio" name="image_source" value="upload" checked onchange="toggleImageInput(this)"> Upload File (Recommended)</label>
              <label class="radio-label"><input type="radio" name="image_source" value="url" onchange="toggleImageInput(this)"> Local Path / Non-Stock URL</label>
            </div>
            <div id="imageUploadInput" class="image-input-row">
              <input type="file" name="image_file" class="input" accept="image/jpeg,image/png,image/webp">
            </div>
            <div id="imageUrlInput" class="image-input-row" style="display:none;">
              <input type="text" name="image_url" class="input" placeholder="uploads/products/..." value="<?= $curImg ? h($curImg) : '' ?>">
            </div>
          </div>

          <div class="form-group">
            <label>Main Photo Honest Alt Text (DEV-I4)</label>
            <input type="text" name="image_alt" class="input" value="<?= h($editProduct['image_alt'] ?? '') ?>" placeholder="e.g. Chef knife with wooden handle on workbench">
          </div>

          <div class="form-group">
            <label>Additional Gallery Images (Max 6 additional photos = 7 total)</label>
            <div id="additionalImages">
              <?php if ($editProduct):
                $extraImages = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC');
                $extraImages->execute([$editProduct['id']]);
                foreach ($extraImages->fetchAll() as $img):
                  $pubExtra = public_product_image($img['image_url']);
                  if ($pubExtra === null) continue;
              ?>
                <div class="additional-image-row existing">
                  <img src="<?= h(url($pubExtra)) ?>" width="44" height="44" style="object-fit:cover;border-radius:4px;">
                  <input type="text" name="keep_image_alts[<?= (int) $img['id'] ?>]" class="input" placeholder="Honest alt text..." value="<?= h($img['alt_text'] ?? '') ?>">
                  <input type="hidden" name="keep_images[]" value="<?= (int) $img['id'] ?>">
                  <button type="button" class="btn-remove" onclick="this.parentElement.remove()">Remove</button>
                </div>
              <?php endforeach; endif; ?>
            </div>
            <button type="button" class="btn small-btn" onclick="addAdditionalImageRow()">+ Add Gallery Photo</button>
          </div>

          <div class="form-actions" style="margin-top:25px;">
            <button type="submit" class="btn"><?= $editProduct ? 'Update Product' : 'Add Product' ?></button>
            <a href="products.php" class="btn btn-outline">Cancel</a>
          </div>
        </form>
      </div>
    </div>

    <!-- Products Table -->
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Photo</th>
            <th>Product</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <?php $safeImg = public_product_image($p['thumbnail_url'] ?: $p['image_url']); ?>
            <tr>
              <td style="font-weight:700;">#<?= (int) $p['id'] ?></td>
              <td>
                <?php if ($safeImg): ?>
                  <img src="<?= h(url($safeImg)) ?>" width="52" height="52" style="border-radius:6px;object-fit:cover;">
                <?php else: ?>
                  <div style="width:52px;height:52px;background:#e5e7eb;color:#6b7280;font-size:0.65rem;display:flex;align-items:center;justify-content:center;text-align:center;border-radius:6px;padding:2px;">Photo soon</div>
                <?php endif; ?>
              </td>
              <td>
                <div style="font-weight:700;color:var(--brand);max-width:230px;"><?= h($p['name']) ?></div>
                <div style="font-size:0.72rem;color:var(--muted);">/<?= h($p['slug']) ?><?= !empty($p['sku']) ? ' &bull; ' . h($p['sku']) : '' ?></div>
                <?php if (!empty($p['pending_review'])): ?>
                  <span style="display:inline-block;background:#fef3c7;color:#92400e;font-size:0.68rem;font-weight:700;padding:1px 6px;border-radius:4px;margin-top:3px;">Has pending_review text</span>
                <?php endif; ?>
              </td>
              <td>
                <div style="font-weight:700;color:var(--brand);font-size:0.85rem;"><?= h($p['category']) ?></div>
                <?php if (!empty($p['subcategory'])): ?><div style="font-size:0.72rem;color:var(--muted);"><?= h($p['subcategory']) ?></div><?php endif; ?>
              </td>
              <td style="font-weight:800;color:#5D100B;"><?= h(money((float) $p['price'])) ?></td>
              <td>
                <span class="stock-badge <?= (int) $p['stock'] < 10 ? 'low-stock' : '' ?>"><?= (int) $p['stock'] ?></span>
              </td>
              <td>
                <div style="display:flex;flex-direction:column;gap:3px;font-size:0.78rem;">
                  <span><?= !empty($p['active']) && empty($p['is_draft']) ? 'Active' : (!empty($p['is_draft']) ? 'Draft' : 'Hidden') ?></span>
                  <?php if (!empty($p['featured'])): ?><span style="color:#b45309;font-weight:700;">Featured</span><?php endif; ?>
                  <?php if (!empty($p['inquiry_only'])): ?><span style="color:#1d4ed8;font-weight:700;">Quote Only</span><?php endif; ?>
                </div>
              </td>
              <td>
                <div class="table-actions">
                  <a href="../product.php?slug=<?= urlencode((string) $p['slug']) ?>" target="_blank" class="icon-btn" title="View Product" style="background:#dbeafe;color:#1e40af;">View</a>
                  <a href="products.php?edit=<?= (int) $p['id'] ?>" class="icon-btn edit-btn" title="Edit">Edit</a>
                  <form method="post" action="products.php" style="display:inline;" onsubmit="return confirm('Delete product \'<?= addslashes(h($p['name'])) ?>\'? Past orders keep their snapshots.');">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="icon-btn delete-btn" style="border:none;cursor:pointer;" title="Delete">Del</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  countChars('metaTitleInput', 'metaTitleCount', 60);
  countChars('metaDescInput', 'metaDescCount', 155);
});
function countChars(inputId, countId, max) {
  const input = document.getElementById(inputId);
  const count = document.getElementById(countId);
  if (!input || !count) return;
  const len = input.value.length;
  count.textContent = `(${len}/${max} chars)`;
  count.style.color = len > max ? '#dc2626' : 'var(--muted)';
}
function autoFillProductSEO(nameInput) {
  const name = nameInput.value.trim();
  if (!name) return;
  const metaTitle = document.getElementById('metaTitleInput');
  if (metaTitle && metaTitle.value === '') {
    metaTitle.value = (name + ' | Resources Enterprises').slice(0, 60);
    countChars('metaTitleInput', 'metaTitleCount', 60);
  }
}
function toggleImageInput(radio) {
  document.getElementById('imageUploadInput').style.display = radio.value === 'upload' ? 'block' : 'none';
  document.getElementById('imageUrlInput').style.display = radio.value === 'url' ? 'block' : 'none';
}
function addAdditionalImageRow() {
  const container = document.getElementById('additionalImages');
  if (container.children.length >= 6) {
    alert('Maximum 6 additional gallery images (7 total including main image) allowed per product.');
    return;
  }
  const row = document.createElement('div');
  row.className = 'additional-image-row existing';
  row.innerHTML = `
    <input type="file" name="additional_image_files[]" class="input" accept="image/jpeg,image/png,image/webp" required>
    <input type="text" name="additional_image_alts[]" class="input" placeholder="Honest alt text describing photo">
    <button type="button" class="btn-remove" onclick="this.parentElement.remove()">Remove</button>
  `;
  container.appendChild(row);
}
</script>

<style>
.admin-layout { display: grid; grid-template-columns: 250px 1fr; min-height: calc(100vh - 90px); background: var(--bg); }
.admin-sidebar { background: var(--brand-strong); color: #fff; padding: 40px 0; }
.admin-nav { display: flex; flex-direction: column; }
.admin-nav-item { padding: 13px 26px; color: rgba(255, 255, 255, 0.72); text-decoration: none; font-weight: 600; font-size: 0.92rem; transition: all 0.25s; border-left: 4px solid transparent; }
.admin-nav-item:hover, .admin-nav-item.active { color: var(--premium); background: rgba(255, 255, 255, 0.05); border-left-color: var(--premium); }
.admin-main { padding: 35px; min-width: 0; }
.admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid var(--line); padding-bottom: 18px; }
.admin-table-wrap { background: var(--card); border-radius: 12px; box-shadow: var(--shadow); overflow-x: auto; }
.admin-table { width: 100%; border-collapse: collapse; text-align: left; }
.admin-table th { background: rgba(0,0,0,0.02); padding: 14px 16px; font-size: 0.8rem; text-transform: uppercase; color: var(--muted); }
.admin-table td { padding: 14px 16px; border-bottom: 1px solid var(--line); vertical-align: middle; }
.stock-badge { padding: 4px 10px; border-radius: 50px; font-weight: 700; background: rgba(0,0,0,0.05); }
.stock-badge.low-stock { background: #fee2e2; color: #b91c1c; }
.admin-modal { position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 2000; padding: 30px; overflow-y: auto; }
.modal-content { background: var(--card); max-width: 860px; margin: 0 auto; padding: 35px; border-radius: 14px; position: relative; }
.modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; }
.close-btn { font-size: 2rem; text-decoration: none; color: var(--muted); }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
.image-source-toggle { display: flex; gap: 20px; margin-bottom: 10px; background: rgba(0,0,0,0.03); padding: 8px 14px; border-radius: 8px; }
.radio-label { display: flex; align-items: center; gap: 6px; font-weight: 600; cursor: pointer; }
.additional-image-row.existing { display: flex; align-items: center; gap: 10px; background: #f9f9f9; padding: 10px; border-radius: 8px; margin-bottom: 8px; }
.btn-remove { background: #fee2e2; color: #b91c1c; border: none; padding: 6px 10px; border-radius: 5px; cursor: pointer; font-size: 0.78rem; font-weight: 700; }
.table-actions { display: flex; gap: 6px; }
.icon-btn { display: inline-flex; align-items: center; justify-content: center; padding: 5px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700; text-decoration: none; }
.edit-btn { background: #fef9c3; color: #a16207; }
.delete-btn { background: #fee2e2; color: #b91c1c; }
@media (max-width: 960px) { .admin-layout, .form-grid { grid-template-columns: 1fr; } }
</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
