<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_owner($pdo);

$pageTitle = 'Manage Categories & SEO | ' . APP_NAME;

// Helper to ensure slug is clean and URL-safe
function clean_category_slug(string $input): string
{
    $s = strtolower(trim($input));
    $s = preg_replace('/[^a-z0-9\-]+/', '-', $s) ?: '';
    return trim((string) $s, '-');
}

// Handle POST Actions (100% CSRF protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();
    $action = (string) ($_POST['action'] ?? '');

    // 1. Add or Update Category
    if ($action === 'save_category') {
        $catId = (int) ($_POST['id'] ?? 0);
        $isEdit = $catId > 0;
        $oldCat = null;

        if ($isEdit) {
            $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
            $stmt->execute([$catId]);
            $oldCat = $stmt->fetch();
            if (!$oldCat) {
                set_flash('error', 'Category not found.');
                redirect('categories.php');
            }
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $slugRaw = trim((string) ($_POST['slug'] ?? ''));
        $slug = clean_category_slug($slugRaw !== '' ? $slugRaw : $name);
        $parentId = !empty($_POST['parent_id']) ? (int) $_POST['parent_id'] : null;
        $introHeading = trim((string) ($_POST['intro_heading'] ?? ''));
        $description = sanitize_rich_html((string) ($_POST['description'] ?? ''));
        $seoTitle = trim((string) ($_POST['seo_title'] ?? ''));
        $seoDescription = trim((string) ($_POST['seo_description'] ?? ''));
        $status = in_array($_POST['status'] ?? '', ['active', 'hidden', 'archived'], true)
            ? (string) $_POST['status']
            : 'hidden';
        $isDraft = isset($_POST['is_draft']) ? 1 : 0;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '' || $slug === '') {
            set_flash('error', 'Category name and web address are required.');
            redirect($isEdit ? 'categories.php?edit=' . $catId : 'categories.php');
        }

        // Duplicate slug check (A2)
        $dupStmt = $pdo->prepare('SELECT id FROM categories WHERE slug = ? AND id != ? LIMIT 1');
        $dupStmt->execute([$slug, $catId]);
        if ($dupStmt->fetch()) {
            set_flash('error', "Web address '/{$slug}' already exists. Please choose a unique web address.");
            redirect($isEdit ? 'categories.php?edit=' . $catId : 'categories.php');
        }

        // Two-level limit enforcement (A4 / DEV-C3)
        if ($parentId !== null) {
            if ($isEdit && $parentId === $catId) {
                set_flash('error', 'A category cannot be its own parent.');
                redirect('categories.php?edit=' . $catId);
            }
            $pStmt = $pdo->prepare('SELECT id, parent_id FROM categories WHERE id = ? LIMIT 1');
            $pStmt->execute([$parentId]);
            $parentRow = $pStmt->fetch();
            if (!$parentRow) {
                set_flash('error', 'Selected parent category does not exist.');
                redirect($isEdit ? 'categories.php?edit=' . $catId : 'categories.php');
            }
            if (!empty($parentRow['parent_id'])) {
                set_flash('error', 'Subcategories are limited to two levels (Main Category -> Subcategory). A third-level category cannot be created.');
                redirect($isEdit ? 'categories.php?edit=' . $catId : 'categories.php');
            }
            if ($isEdit) {
                $kStmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE parent_id = ?');
                $kStmt->execute([$catId]);
                if ((int) $kStmt->fetchColumn() > 0) {
                    set_flash('error', 'This category already has subcategories, so it cannot be turned into a subcategory itself (maximum 2 levels allowed).');
                    redirect('categories.php?edit=' . $catId);
                }
            }
        }

        // Category image upload (A9: max 2 MB, JPEG/PNG/WebP, resize 1200px)
        $imagePath = $isEdit ? (string) ($oldCat['image_path'] ?? '') : '';
        if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
            $imagePath = '';
        }
        if (isset($_FILES['category_image']) && $_FILES['category_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = upload_image_secure($_FILES['category_image'], [
                'max_bytes' => 2 * 1024 * 1024,
                'max_width' => 1200,
                'thumb_width' => null,
                'slug' => 'cat-' . $slug,
                'sequence' => 1,
                'subdir' => 'categories',
            ]);
            if (!$uploadRes['success']) {
                set_flash('error', (string) $uploadRes['error']);
                redirect($isEdit ? 'categories.php?edit=' . $catId : 'categories.php');
            }
            $imagePath = (string) $uploadRes['path'];
        }

        if ($isEdit) {
            $upd = $pdo->prepare(
                'UPDATE categories
                 SET name = ?, slug = ?, parent_id = ?, intro_heading = ?, description = ?, image_path = ?,
                     seo_title = ?, seo_description = ?, status = ?, is_draft = ?, sort_order = ?, updated_at = NOW()
                 WHERE id = ?'
            );
            $upd->execute([
                $name, $slug, $parentId, $introHeading, $description, $imagePath,
                $seoTitle, $seoDescription, $status, $isDraft, $sortOrder, $catId,
            ]);

            // Auto-create 301 redirect if slug changed (Table 7.2)
            if ($oldCat && $oldCat['slug'] !== $slug) {
                $redir = $pdo->prepare('INSERT IGNORE INTO url_redirects (old_path, new_path, status_code, created_at) VALUES (?, ?, 301, NOW())');
                $redir->execute([$oldCat['slug'], $slug]);
                $pdo->prepare('UPDATE url_redirects SET new_path = ? WHERE new_path = ?')->execute([$slug, $oldCat['slug']]);
            }

            // Sync product_categories multi-assign if submitted (A7)
            if (isset($_POST['assigned_products_submitted'])) {
                $assignedIds = isset($_POST['assigned_products']) && is_array($_POST['assigned_products'])
                    ? array_unique(array_filter(array_map('intval', $_POST['assigned_products']), fn ($v) => $v > 0))
                    : [];
                $pdo->prepare('DELETE FROM product_categories WHERE category_id = ?')->execute([$catId]);
                $insPc = $pdo->prepare('INSERT IGNORE INTO product_categories (product_id, category_id, is_primary) VALUES (?, ?, 0)');
                foreach ($assignedIds as $pid) {
                    $insPc->execute([$pid, $catId]);
                }
            }

            log_audit($pdo, 'update_category', 'category', $catId, "Updated category '{$name}' (/{$slug}, status: {$status}, draft: {$isDraft})", $oldCat, ['name' => $name, 'slug' => $slug, 'status' => $status, 'is_draft' => $isDraft]);
            set_flash('success', "Category '{$name}' updated successfully.");
            redirect('categories.php?edit=' . $catId);
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO categories (name, slug, parent_id, intro_heading, description, image_path, seo_title, seo_description, status, is_draft, sort_order, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $ins->execute([
                $name, $slug, $parentId, $introHeading, $description, $imagePath,
                $seoTitle, $seoDescription, $status, $isDraft, $sortOrder,
            ]);
            $newId = (int) $pdo->lastInsertId();

            if (isset($_POST['assigned_products']) && is_array($_POST['assigned_products'])) {
                $insPc = $pdo->prepare('INSERT IGNORE INTO product_categories (product_id, category_id, is_primary) VALUES (?, ?, 0)');
                foreach (array_unique(array_map('intval', $_POST['assigned_products'])) as $pid) {
                    if ($pid > 0) {
                        $insPc->execute([$pid, $newId]);
                    }
                }
            }

            log_audit($pdo, 'create_category', 'category', $newId, "Created category '{$name}' (/{$slug}, status: {$status}, draft: {$isDraft})");
            set_flash('success', "Category '{$name}' created (default status: {$status}).");
            redirect('categories.php?edit=' . $newId);
        }
    }

    // 2. Quick Status Change (active / hidden / archived) - never deletes products! (A5, A6)
    if ($action === 'set_status') {
        $catId = (int) ($_POST['id'] ?? 0);
        $newStatus = in_array($_POST['new_status'] ?? '', ['active', 'hidden', 'archived'], true) ? (string) $_POST['new_status'] : '';
        if ($catId > 0 && $newStatus !== '') {
            $stmt = $pdo->prepare('SELECT id, name, slug, status FROM categories WHERE id = ? LIMIT 1');
            $stmt->execute([$catId]);
            $cat = $stmt->fetch();
            if ($cat) {
                $pdo->prepare('UPDATE categories SET status = ?, is_draft = 0, updated_at = NOW() WHERE id = ?')->execute([$newStatus, $catId]);
                log_audit($pdo, 'change_category_status', 'category', $catId, "Changed '{$cat['name']}' status from {$cat['status']} to {$newStatus}", ['status' => $cat['status']], ['status' => $newStatus]);
                set_flash('success', "Category '{$cat['name']}' status updated to " . strtoupper($newStatus) . ".");
            }
        }
        redirect('categories.php');
    }

    // 3. Reorder Up / Down (A8)
    if ($action === 'move_order') {
        $catId = (int) ($_POST['id'] ?? 0);
        $dir = ($_POST['dir'] ?? 'up') === 'down' ? 1 : -1;
        $stmt = $pdo->prepare('SELECT id, name, sort_order FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$catId]);
        $cat = $stmt->fetch();
        if ($cat) {
            $newOrder = max(0, (int) $cat['sort_order'] + $dir);
            $pdo->prepare('UPDATE categories SET sort_order = ?, updated_at = NOW() WHERE id = ?')->execute([$newOrder, $catId]);
            log_audit($pdo, 'reorder_category', 'category', $catId, "Updated display order of '{$cat['name']}' to {$newOrder}");
        }
        redirect('categories.php');
    }

    // 4. Permanent Delete (A6: only allowed when archived + 0 products + 0 child categories + explicit confirmation checkbox)
    if ($action === 'permanent_delete') {
        $catId = (int) ($_POST['id'] ?? 0);
        $confirmBox = isset($_POST['confirm_permanent']) && $_POST['confirm_permanent'] === '1';

        $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$catId]);
        $cat = $stmt->fetch();

        if (!$cat) {
            set_flash('error', 'Category not found.');
            redirect('categories.php');
        }
        if ($cat['status'] !== 'archived') {
            set_flash('error', 'Only archived categories can be permanently deleted. Use "Remove (Archive)" first.');
            redirect('categories.php?edit=' . $catId);
        }
        if (!$confirmBox) {
            set_flash('error', 'Please tick the confirmation checkbox to permanently delete this archived category.');
            redirect('categories.php?edit=' . $catId);
        }

        $childStmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE parent_id = ?');
        $childStmt->execute([$catId]);
        if ((int) $childStmt->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete category because it still contains subcategories.');
            redirect('categories.php?edit=' . $catId);
        }

        $prodStmt = $pdo->prepare('SELECT COUNT(*) FROM product_categories WHERE category_id = ?');
        $prodStmt->execute([$catId]);
        $legacyProdStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category = ? OR subcategory = ?');
        $legacyProdStmt->execute([$cat['name'], $cat['name']]);
        if ((int) $prodStmt->fetchColumn() > 0 || (int) $legacyProdStmt->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete category because products are still linked to it. Reassign products first.');
            redirect('categories.php?edit=' . $catId);
        }

        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$catId]);
        log_audit($pdo, 'delete_category', 'category', $catId, "Permanently deleted empty archived category '{$cat['name']}'");
        set_flash('success', "Archived category '{$cat['name']}' permanently deleted.");
        redirect('categories.php');
    }

    // 5. Add / Delete 301 Redirect
    if ($action === 'add_redirect') {
        $oldPath = ltrim(trim((string) ($_POST['old_path'] ?? '')), '/');
        $newPath = ltrim(trim((string) ($_POST['new_path'] ?? '')), '/');
        if ($oldPath !== '' && $newPath !== '' && $oldPath !== $newPath) {
            $pdo->prepare('INSERT INTO url_redirects (old_path, new_path, status_code, created_at) VALUES (?, ?, 301, NOW()) ON DUPLICATE KEY UPDATE new_path = VALUES(new_path)')
                ->execute([$oldPath, $newPath]);
            log_audit($pdo, 'add_redirect', 'redirect', null, "Added 301 redirect /{$oldPath} -> /{$newPath}");
            set_flash('success', "301 redirect '/{$oldPath}' -> '/{$newPath}' saved.");
        } else {
            set_flash('error', 'Please enter valid, different source and destination paths.');
        }
        redirect('categories.php#redirects');
    }

    if ($action === 'delete_redirect') {
        $rid = (int) ($_POST['redirect_id'] ?? 0);
        if ($rid > 0) {
            $pdo->prepare('DELETE FROM url_redirects WHERE id = ?')->execute([$rid]);
            log_audit($pdo, 'delete_redirect', 'redirect', $rid, "Removed 301 redirect #{$rid}");
            set_flash('success', 'Redirect rule removed.');
        }
        redirect('categories.php#redirects');
    }
}

// Fetch Data for View
$tree = get_category_tree($pdo, false);
$topLevelParents = $pdo->query('SELECT id, name, status FROM categories WHERE parent_id IS NULL ORDER BY sort_order ASC, name ASC')->fetchAll();

$editCat = null;
$editChildCount = 0;
$editProductCount = 0;
$assignedProductIds = [];

if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $s = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $s->execute([$editId]);
    $editCat = $s->fetch() ?: null;

    if ($editCat) {
        $cs = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE parent_id = ?');
        $cs->execute([$editId]);
        $editChildCount = (int) $cs->fetchColumn();

        $ps = $pdo->prepare('SELECT product_id FROM product_categories WHERE category_id = ?');
        $ps->execute([$editId]);
        $assignedProductIds = array_map('intval', $ps->fetchAll(PDO::FETCH_COLUMN));
        $editProductCount = count($assignedProductIds);
    }
}

$allProducts = $pdo->query('SELECT id, name, category, active FROM products ORDER BY name ASC')->fetchAll();
$redirects = $pdo->query('SELECT * FROM url_redirects ORDER BY id DESC')->fetchAll();
$auditLogs = $pdo->query("SELECT * FROM audit_logs WHERE entity_type IN ('category', 'redirect') ORDER BY id DESC LIMIT 20")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
  <?php include __DIR__ . '/_sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
      <div>
        <h1>Manage Categories &amp; Navigation</h1>
        <p style="color:var(--muted);margin-top:4px;font-size:0.92rem;">
          Organise 2-level categories, control visibility (`active` / `hidden` / `archived`), upload category photos, and manage 301 SEO redirects.
        </p>
      </div>
      <a href="categories.php" class="btn small-btn">+ New Category</a>
    </header>

    <!-- Split Screen: Tree Left, Editor Right (Section 7.4) -->
    <div class="cat-split-grid">
      <!-- LEFT: Category Tree -->
      <div class="cat-panel">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
          <h2 style="margin:0;font-size:1.15rem;color:var(--brand);">Category Tree</h2>
          <span style="font-size:0.78rem;color:var(--muted);">Max 2 levels</span>
        </div>

        <?php if (empty($tree)): ?>
          <p class="muted">No categories found yet.</p>
        <?php else: ?>
          <div class="cat-tree-list">
            <?php
              $renderTreeItem = function (array $node, bool $isChild = false) use ($editCat): void {
                  $id = (int) $node['id'];
                  $isEditing = $editCat && (int) $editCat['id'] === $id;
                  $status = (string) ($node['status'] ?? 'hidden');
                  $isDraft = !empty($node['is_draft']);
                  $badgeStyle = match ($status) {
                      'active' => 'background:#dcfce7;color:#166534;',
                      'archived' => 'background:#f1f5f9;color:#475569;text-decoration:line-through;',
                      default => 'background:#fef3c7;color:#92400e;',
                  };
                  $statusLabel = $status === 'hidden' ? 'Hidden' : ucfirst($status);
            ?>
              <div class="cat-tree-row <?= $isChild ? 'is-child' : 'is-parent' ?> <?= $isEditing ? 'is-selected' : '' ?>">
                <div style="min-width:0;flex:1;">
                  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <a href="categories.php?edit=<?= $id ?>" style="font-weight:<?= $isChild ? '600' : '800' ?>;color:var(--brand);text-decoration:none;">
                      <?= $isChild ? '↳ ' : '' ?><?= h($node['name']) ?>
                    </a>
                    <span class="cat-badge" style="<?= $badgeStyle ?>"><?= h($statusLabel) ?></span>
                    <?php if ($isDraft): ?>
                      <span class="cat-badge" style="background:#e0e7ff;color:#3730a3;">Draft</span>
                    <?php endif; ?>
                  </div>
                  <div style="font-size:0.76rem;color:var(--muted);margin-top:3px;">
                    /<?= h($node['slug']) ?> &bull; <strong><?= (int) ($node['product_count'] ?? 0) ?></strong> products &bull; Order: <?= (int) $node['sort_order'] ?>
                  </div>
                </div>

                <div class="cat-row-actions">
                  <!-- Reorder -->
                  <form method="post" action="categories.php" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="move_order">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="dir" value="up">
                    <button type="submit" class="mini-btn" title="Move order up">▲</button>
                  </form>
                  <form method="post" action="categories.php" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="move_order">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="dir" value="down">
                    <button type="submit" class="mini-btn" title="Move order down">▼</button>
                  </form>

                  <!-- Quick Activate / Hide / Restore -->
                  <?php if ($status !== 'active'): ?>
                    <form method="post" action="categories.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="set_status">
                      <input type="hidden" name="id" value="<?= $id ?>">
                      <input type="hidden" name="new_status" value="active">
                      <button type="submit" class="mini-btn" style="background:#dcfce7;color:#166534;" title="<?= $status === 'archived' ? 'Restore to active' : 'Show on website' ?>">
                        <?= $status === 'archived' ? 'Restore' : 'Activate' ?>
                      </button>
                    </form>
                  <?php else: ?>
                    <form method="post" action="categories.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="set_status">
                      <input type="hidden" name="id" value="<?= $id ?>">
                      <input type="hidden" name="new_status" value="hidden">
                      <button type="submit" class="mini-btn" style="background:#fef3c7;color:#92400e;" title="Hide from website">Hide</button>
                    </form>
                  <?php endif; ?>

                  <?php if ($status !== 'archived'): ?>
                    <form method="post" action="categories.php" style="display:inline;" onsubmit="return confirm('Archive (remove from public site without deleting products) \'<?= addslashes(h($node['name'])) ?>\'?');">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="set_status">
                      <input type="hidden" name="id" value="<?= $id ?>">
                      <input type="hidden" name="new_status" value="archived">
                      <button type="submit" class="mini-btn" style="background:#fee2e2;color:#b91c1c;" title="Remove (Archive)">Remove</button>
                    </form>
                  <?php endif; ?>

                  <a href="categories.php?edit=<?= $id ?>" class="mini-btn" style="background:#f3f4f6;color:var(--brand);text-decoration:none;">Edit</a>
                </div>
              </div>
            <?php
              };
              foreach ($tree as $parent) {
                  $renderTreeItem($parent, false);
                  foreach ($parent['children'] as $child) {
                      $renderTreeItem($child, true);
                  }
              }
            ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- RIGHT: Add / Edit Category Form -->
      <div class="cat-panel">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px;">
          <h2 style="margin:0;font-size:1.25rem;color:var(--brand);">
            <?= $editCat ? 'Edit Category: ' . h($editCat['name']) : 'Add New Category' ?>
          </h2>
          <?php if ($editCat): ?>
            <a href="<?= h(url($editCat['slug']) . '?preview=1') ?>" target="_blank" class="mini-btn" style="background:#dbeafe;color:#1e40af;padding:6px 12px;text-decoration:none;font-weight:700;">
              Preview Page &rarr;
            </a>
          <?php endif; ?>
        </div>

        <form method="post" action="categories.php" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="save_category">
          <?php if ($editCat): ?>
            <input type="hidden" name="id" value="<?= (int) $editCat['id'] ?>">
          <?php endif; ?>

          <div class="form-row-2">
            <div class="f-group">
              <label>Category Name <span style="color:#b91c1c;">*</span></label>
              <input type="text" name="name" id="catNameInput" class="f-input" required
                     value="<?= h($editCat['name'] ?? '') ?>"
                     oninput="suggestCategorySlug(this.value)">
            </div>
            <div class="f-group">
              <label>Web address (URL slug) <span style="color:#b91c1c;">*</span></label>
              <input type="text" name="slug" id="catSlugInput" class="f-input" required
                     value="<?= h($editCat['slug'] ?? '') ?>"
                     placeholder="e.g. kitchen-knives">
              <small class="f-hint">Changing this automatically creates a 301 redirect from the old web address.</small>
            </div>
          </div>

          <div class="form-row-2">
            <div class="f-group">
              <label>Parent Category (Optional)</label>
              <select name="parent_id" class="f-input">
                <option value="">— None (Main top-level category) —</option>
                <?php foreach ($topLevelParents as $tp): ?>
                  <?php if ($editCat && (int) $tp['id'] === (int) $editCat['id']) continue; ?>
                  <option value="<?= (int) $tp['id'] ?>" <?= ((int) ($editCat['parent_id'] ?? 0) === (int) $tp['id']) ? 'selected' : '' ?>>
                    <?= h($tp['name']) ?> (<?= h($tp['status']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="f-hint">Only 2 levels allowed: Main Category &rarr; Subcategory.</small>
            </div>
            <div class="f-group">
              <label>Visibility Status</label>
              <select name="status" class="f-input">
                <?php $curStatus = $editCat['status'] ?? 'hidden'; ?>
                <option value="hidden" <?= $curStatus === 'hidden' ? 'selected' : '' ?>>Hidden from website (default)</option>
                <option value="active" <?= $curStatus === 'active' ? 'selected' : '' ?>>Active (Visible on website)</option>
                <option value="archived" <?= $curStatus === 'archived' ? 'selected' : '' ?>>Removed (Archived)</option>
              </select>
              <small class="f-hint">Hiding or archiving keeps all products and data intact.</small>
            </div>
          </div>

          <div class="form-row-2">
            <div class="f-group">
              <label>Navigation Display Order</label>
              <input type="number" name="sort_order" class="f-input" value="<?= (int) ($editCat['sort_order'] ?? 0) ?>">
            </div>
            <div class="f-group" style="justify-content:flex-end;">
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:10px 12px;background:var(--bg-soft);border-radius:8px;">
                <input type="checkbox" name="is_draft" value="1" <?= !empty($editCat['is_draft']) ? 'checked' : '' ?> style="width:18px;height:18px;">
                <span>Save as Draft (hidden from visitors)</span>
              </label>
            </div>
          </div>

          <div class="f-group">
            <label>Page Heading (H1)</label>
            <input type="text" name="intro_heading" class="f-input" value="<?= h($editCat['intro_heading'] ?? '') ?>" placeholder="e.g. Kitchen knives">
          </div>

          <!-- Sanitized Rich Text Description (A10) -->
          <div class="f-group">
            <label>Description <small style="color:var(--muted);font-weight:normal;">(Paragraphs, bold, bullet lists, and links only — pasted HTML is cleaned automatically)</small></label>
            <div class="rich-toolbar">
              <button type="button" onclick="wrapDescTag('strong')"><b>Bold</b></button>
              <button type="button" onclick="insertDescList()">&bull; Bullet List</button>
              <button type="button" onclick="insertDescLink()">Link</button>
              <button type="button" onclick="wrapDescTag('p')">Paragraph</button>
            </div>
            <textarea name="description" id="catDescArea" class="f-input" rows="4" placeholder="<p>Describe what this category offers...</p>"><?= h($editCat['description'] ?? '') ?></textarea>
          </div>

          <!-- Category Image Upload <= 2 MB, 1200px WebP (A9) -->
          <div class="f-group">
            <label>Category Image <small style="color:var(--muted);font-weight:normal;">(JPEG, PNG, WebP up to 2 MB — auto-resized to 1200px WebP)</small></label>
            <?php if (!empty($editCat['image_path'])): ?>
              <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;background:var(--bg-soft);padding:10px;border-radius:8px;">
                <img src="<?= h(url($editCat['image_path'])) ?>" alt="" style="width:80px;height:60px;object-fit:cover;border-radius:6px;">
                <div style="font-size:0.8rem;color:var(--muted);flex:1;word-break:break-all;"><?= h($editCat['image_path']) ?></div>
                <label style="font-size:0.8rem;color:#b91c1c;display:flex;align-items:center;gap:4px;">
                  <input type="checkbox" name="remove_image" value="1"> Remove
                </label>
              </div>
            <?php endif; ?>
            <input type="file" name="category_image" accept="image/jpeg,image/png,image/webp" class="f-input">
          </div>

          <!-- SEO Fields (60 / 155 char guides) -->
          <div class="form-row-2">
            <div class="f-group">
              <label>SEO Title <small id="catSeoTitleCount" style="color:var(--muted);"></small></label>
              <input type="text" name="seo_title" id="catSeoTitle" class="f-input" maxlength="255"
                     value="<?= h($editCat['seo_title'] ?? '') ?>"
                     oninput="updateCharMeter('catSeoTitle','catSeoTitleCount',60)"
                     placeholder="Max 60 chars recommended">
            </div>
            <div class="f-group">
              <label>SEO Meta Description <small id="catSeoDescCount" style="color:var(--muted);"></small></label>
              <input type="text" name="seo_description" id="catSeoDesc" class="f-input" maxlength="500"
                     value="<?= h($editCat['seo_description'] ?? '') ?>"
                     oninput="updateCharMeter('catSeoDesc','catSeoDescCount',155)"
                     placeholder="Max 155 chars recommended">
            </div>
          </div>

          <!-- Multi-Select Products Assignment (A7) -->
          <?php if ($editCat): ?>
            <div class="f-group" style="margin-top:10px;padding:15px;background:var(--bg-soft);border-radius:10px;">
              <label style="margin-bottom:8px;">Assign Products to "<?= h($editCat['name']) ?>" (Secondary / Category Links)</label>
              <input type="hidden" name="assigned_products_submitted" value="1">
              <div style="max-height:170px;overflow-y:auto;display:grid;grid-template-columns:1fr;gap:6px;">
                <?php foreach ($allProducts as $ap): ?>
                  <label style="display:flex;align-items:center;gap:8px;font-size:0.85rem;font-weight:500;cursor:pointer;">
                    <input type="checkbox" name="assigned_products[]" value="<?= (int) $ap['id'] ?>"
                           <?= in_array((int) $ap['id'], $assignedProductIds, true) ? 'checked' : '' ?>>
                    <span><?= h($ap['name']) ?> <small style="color:var(--muted);">(<?= h($ap['category']) ?><?= empty($ap['active']) ? ', Hidden' : '' ?>)</small></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;">
            <button type="submit" class="btn"><?= $editCat ? 'Save Category Changes' : 'Create Category' ?></button>
            <?php if ($editCat): ?>
              <a href="categories.php" class="btn btn-outline">Cancel Edit</a>
            <?php endif; ?>
          </div>
        </form>

        <!-- Permanent Deletion Box (A6: only when archived + 0 products + 0 subcategories + 2 confirmations) -->
        <?php if ($editCat && $editCat['status'] === 'archived' && $editProductCount === 0 && $editChildCount === 0): ?>
          <div style="margin-top:28px;padding:16px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;">
            <h4 style="margin:0 0 8px;color:#991b1b;">Permanent Deletion (Empty Archived Category)</h4>
            <p style="font-size:0.82rem;color:#7f1d1d;margin:0 0 12px;">
              This archived category has 0 products and 0 subcategories. Permanent deletion cannot be undone.
            </p>
            <form method="post" action="categories.php" onsubmit="return confirm('FINAL CONFIRMATION: Permanently delete archived category \'<?= addslashes(h($editCat['name'])) ?>\'?');">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="permanent_delete">
              <input type="hidden" name="id" value="<?= (int) $editCat['id'] ?>">
              <label style="display:flex;align-items:center;gap:8px;font-size:0.85rem;color:#7f1d1d;margin-bottom:10px;cursor:pointer;">
                <input type="checkbox" name="confirm_permanent" value="1" required>
                <span>I confirm I want to permanently delete this empty archived category.</span>
              </label>
              <button type="submit" class="btn small-btn" style="background:#dc2626;">Permanently Delete Category</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- 301 Redirects Manager & Audit Log (DEV-C2 & A11) -->
    <div class="cat-split-grid" style="margin-top:30px;">
      <div class="cat-panel" id="redirects">
        <h3 style="margin:0 0 10px;color:var(--brand);">301 Redirects (Preserves SEO &amp; Old Links)</h3>
        <form method="post" action="categories.php" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:15px;">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="add_redirect">
          <input type="text" name="old_path" class="f-input" style="flex:1;min-width:140px;" placeholder="Old path (e.g. cutlery)" required>
          <input type="text" name="new_path" class="f-input" style="flex:1;min-width:140px;" placeholder="New path (e.g. kitchen-knives)" required>
          <button type="submit" class="btn small-btn">Add 301</button>
        </form>
        <div style="max-height:220px;overflow-y:auto;">
          <table class="admin-table">
            <thead><tr><th>Old Path</th><th>Target</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($redirects as $rd): ?>
                <tr>
                  <td><code>/<?= h($rd['old_path']) ?></code></td>
                  <td><code>/<?= h($rd['new_path']) ?></code></td>
                  <td>
                    <form method="post" action="categories.php" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_redirect">
                      <input type="hidden" name="redirect_id" value="<?= (int) $rd['id'] ?>">
                      <button type="submit" class="mini-btn" style="background:#fee2e2;color:#b91c1c;">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Last 20 Category Changes Audit Trail (A11) -->
      <div class="cat-panel">
        <h3 style="margin:0 0 10px;color:var(--brand);">Category Audit Trail (Last 20 Changes)</h3>
        <?php if (empty($auditLogs)): ?>
          <p class="muted" style="font-size:0.85rem;">No category changes logged yet.</p>
        <?php else: ?>
          <div style="max-height:260px;overflow-y:auto;">
            <?php foreach ($auditLogs as $al): ?>
              <div style="padding:8px 0;border-bottom:1px solid var(--line);font-size:0.82rem;">
                <div style="font-weight:700;color:var(--brand);"><?= h($al['summary']) ?></div>
                <div style="color:var(--muted);font-size:0.75rem;">
                  By <?= h($al['user_name']) ?> &bull; <?= date('M d, Y h:i A', strtotime($al['created_at'])) ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<script>
const isEditingCategory = <?= $editCat ? 'true' : 'false' ?>;
function suggestCategorySlug(val) {
  if (isEditingCategory) return;
  const slugEl = document.getElementById('catSlugInput');
  if (!slugEl) return;
  slugEl.value = val.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}
function updateCharMeter(inputId, countId, max) {
  const inp = document.getElementById(inputId);
  const cnt = document.getElementById(countId);
  if (!inp || !cnt) return;
  const n = inp.value.length;
  cnt.textContent = `(${n}/${max})`;
  cnt.style.color = n > max ? '#dc2626' : '#166534';
}
function wrapDescTag(tag) {
  const area = document.getElementById('catDescArea');
  if (!area) return;
  const start = area.selectionStart, end = area.selectionEnd;
  const sel = area.value.substring(start, end) || 'Text here';
  area.setRangeText(`<${tag}>${sel}</${tag}>`, start, end, 'end');
}
function insertDescList() {
  const area = document.getElementById('catDescArea');
  if (!area) return;
  const start = area.selectionStart;
  area.setRangeText(`\n<ul>\n  <li>Item 1</li>\n  <li>Item 2</li>\n</ul>\n`, start, area.selectionEnd, 'end');
}
function insertDescLink() {
  const url = prompt('Enter link URL (must start with https:// or /):', 'https://');
  if (!url) return;
  const label = prompt('Enter link text:', 'View details') || 'Link';
  const area = document.getElementById('catDescArea');
  if (!area) return;
  area.setRangeText(`<a href="${url}">${label}</a>`, area.selectionStart, area.selectionEnd, 'end');
}
document.addEventListener('DOMContentLoaded', () => {
  updateCharMeter('catSeoTitle', 'catSeoTitleCount', 60);
  updateCharMeter('catSeoDesc', 'catSeoDescCount', 155);
});
</script>

<style>
.admin-layout { display: grid; grid-template-columns: 250px 1fr; min-height: calc(100vh - 90px); background: var(--bg); }
.admin-sidebar { background: var(--brand-strong); color: #fff; padding: 40px 0; }
.admin-nav { display: flex; flex-direction: column; }
.admin-nav-item { padding: 13px 26px; color: rgba(255, 255, 255, 0.72); text-decoration: none; font-weight: 600; font-size: 0.92rem; transition: all 0.25s; border-left: 4px solid transparent; }
.admin-nav-item:hover, .admin-nav-item.active { color: var(--premium); background: rgba(255, 255, 255, 0.05); border-left-color: var(--premium); }
.admin-main { padding: 35px; min-width: 0; }
.admin-header { margin-bottom: 25px; border-bottom: 1px solid var(--line); padding-bottom: 18px; }

.cat-split-grid { display: grid; grid-template-columns: 1.05fr 1.15fr; gap: 25px; align-items: start; }
.cat-panel { background: var(--card); border-radius: 12px; box-shadow: var(--shadow); padding: 24px; min-width: 0; }
.cat-tree-list { display: flex; flex-direction: column; gap: 8px; }
.cat-tree-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 14px; border: 1px solid var(--line); border-radius: 8px; background: #fff; flex-wrap: wrap; }
.cat-tree-row.is-child { margin-left: 24px; background: #fafafa; }
.cat-tree-row.is-selected { border-color: var(--brand); background: var(--bg-soft); }
.cat-badge { font-size: 0.68rem; font-weight: 800; padding: 2px 7px; border-radius: 4px; text-transform: uppercase; }
.cat-row-actions { display: flex; gap: 4px; align-items: center; flex-wrap: wrap; }
.mini-btn { border: none; padding: 4px 8px; border-radius: 5px; font-size: 0.75rem; font-weight: 700; cursor: pointer; background: #f3f4f6; color: #374151; }
.mini-btn:hover { opacity: 0.85; }

.form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
.f-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
.f-group label { font-size: 0.84rem; font-weight: 700; color: var(--brand); }
.f-input { width: 100%; padding: 9px 12px; border: 1px solid var(--line); border-radius: 7px; font-size: 0.9rem; font-family: inherit; box-sizing: border-box; background: #fff; }
.f-hint { font-size: 0.75rem; color: var(--muted); }
.rich-toolbar { display: flex; gap: 6px; margin-bottom: 4px; }
.rich-toolbar button { padding: 4px 10px; border: 1px solid var(--line); background: #fff; border-radius: 5px; font-size: 0.78rem; cursor: pointer; }
.admin-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
.admin-table th, .admin-table td { padding: 8px 10px; border-bottom: 1px solid var(--line); text-align: left; }

@media (max-width: 1024px) {
  .admin-layout { grid-template-columns: 1fr; }
  .cat-split-grid, .form-row-2 { grid-template-columns: 1fr; }
}
</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
