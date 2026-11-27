<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_owner($pdo);

$pageTitle = 'Messages & Corporate Quotes | ' . APP_NAME;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    enforce_csrf();
    $action = (string) $_POST['action'];
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete_message' && $id > 0) {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
        log_audit($pdo, 'delete_message', 'contact_message', $id, "Deleted contact message #{$id}");
        set_flash('success', 'Message deleted.');
        redirect('messages.php?tab=contact');
    }

    if ($action === 'mark_read' && $id > 0) {
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$id]);
        redirect('messages.php?tab=contact');
    }

    if ($action === 'quote_status' && $id > 0) {
        $st = in_array($_POST['status'] ?? '', ['new', 'replied', 'closed'], true) ? (string) $_POST['status'] : 'new';
        $pdo->prepare('UPDATE corporate_quotes SET status = ? WHERE id = ?')->execute([$st, $id]);
        log_audit($pdo, 'update_quote_status', 'corporate_quote', $id, "Updated corporate quote #{$id} status to {$st}");
        set_flash('success', "Quote #{$id} marked as {$st}.");
        redirect('messages.php?tab=quotes');
    }

    if ($action === 'delete_quote' && $id > 0) {
        $pdo->prepare('DELETE FROM corporate_quotes WHERE id = ?')->execute([$id]);
        log_audit($pdo, 'delete_quote', 'corporate_quote', $id, "Deleted corporate quote #{$id}");
        set_flash('success', 'Corporate quote deleted.');
        redirect('messages.php?tab=quotes');
    }
}

$tab = ($_GET['tab'] ?? 'contact') === 'quotes' ? 'quotes' : 'contact';

$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
$unreadCount = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();

$quotes = $pdo->query('SELECT * FROM corporate_quotes ORDER BY created_at DESC')->fetchAll();
$newQuotesCount = (int) $pdo->query("SELECT COUNT(*) FROM corporate_quotes WHERE status = 'new'")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
  <?php include __DIR__ . '/_sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header">
      <h1>Contact Messages &amp; Corporate Quotes</h1>
      <p class="helper-text" style="margin-top: 6px;">
        General enquiries (<?= $unreadCount ?> unread) &amp; Bulk/Corporate quotes (<?= $newQuotesCount ?> new).
      </p>
    </header>

    <div style="display:flex;gap:10px;margin-bottom:20px;">
      <a href="messages.php?tab=contact" class="tab-pill <?= $tab === 'contact' ? 'active' : '' ?>">Contact Enquiries (<?= count($messages) ?>)</a>
      <a href="messages.php?tab=quotes" class="tab-pill <?= $tab === 'quotes' ? 'active' : '' ?>">Corporate &amp; Bulk Quotes (<?= count($quotes) ?>)</a>
    </div>

    <?php if ($tab === 'contact'): ?>
      <?php if ($messages === []): ?>
        <article class="empty-state"><p class="muted">No contact messages yet.</p></article>
      <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>From</th>
                <th>Country &amp; WhatsApp</th>
                <th>Topic</th>
                <th>Message</th>
                <th>Received</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($messages as $m): ?>
                <tr style="<?= (int) $m['is_read'] === 0 ? 'background: rgba(255, 179, 0, 0.06);' : '' ?>">
                  <td>#<?= (int) $m['id'] ?><?= (int) $m['is_read'] === 0 ? ' <span style="color:#b7791f;font-weight:700;">NEW</span>' : '' ?></td>
                  <td>
                    <strong><?= h($m['name']) ?></strong><br>
                    <small><?= h($m['email']) ?></small>
                  </td>
                  <td>
                    <small><?= !empty($m['country']) ? h($m['country']) : '—' ?></small><br>
                    <?php if (!empty($m['whatsapp'])): ?>
                      <small style="color:#15803d;font-weight:700;"><?= h($m['whatsapp']) ?></small>
                    <?php endif; ?>
                  </td>
                  <td><small><?= h($m['topic']) ?></small></td>
                  <td style="max-width: 340px; white-space: pre-wrap; font-size:0.86rem;"><?= h($m['message']) ?></td>
                  <td style="white-space:nowrap;font-size:0.82rem;"><?= h(date('M d, Y h:i A', strtotime((string) $m['created_at']))) ?></td>
                  <td style="white-space: nowrap;">
                    <?php if ((int) $m['is_read'] === 0): ?>
                      <form method="post" action="messages.php" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="mark_read">
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        <button type="submit" class="icon-btn" title="Mark read" style="background:#e6f4ea;color:#137333;border:none;cursor:pointer;">Read</button>
                      </form>
                    <?php endif; ?>
                    <form method="post" action="messages.php" onsubmit="return confirm('Delete this message?')" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_message">
                      <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                      <button type="submit" class="icon-btn delete-btn" title="Delete" style="border:none;cursor:pointer;">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <?php if ($quotes === []): ?>
        <article class="empty-state"><p class="muted">No corporate quote requests yet.</p></article>
      <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Company &amp; Contact</th>
                <th>Product &amp; Qty</th>
                <th>Engraving / Deadline</th>
                <th>Message</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($quotes as $q): ?>
                <tr>
                  <td>#<?= (int) $q['id'] ?></td>
                  <td>
                    <strong><?= h($q['company_name']) ?></strong><br>
                    <small><?= h($q['contact_person']) ?> (<?= h($q['country']) ?>)</small><br>
                    <small><?= h($q['email']) ?> &bull; WA: <?= h($q['whatsapp']) ?></small>
                  </td>
                  <td>
                    <strong><?= h($q['product_interest'] ?: 'General Bulk') ?></strong><br>
                    <small>Qty: <strong><?= h($q['quantity']) ?></strong></small>
                  </td>
                  <td>
                    <small>Engraving: <strong><?= !empty($q['engraving_required']) ? 'Yes' : 'No' ?></strong></small><br>
                    <small>Deadline: <?= h($q['delivery_deadline'] ?: 'Flexible') ?></small>
                  </td>
                  <td style="max-width:260px;white-space:pre-wrap;font-size:0.84rem;"><?= h($q['message']) ?></td>
                  <td>
                    <form method="post" action="messages.php" style="display:flex;gap:4px;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="quote_status">
                      <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                      <select name="status" onchange="this.form.submit()" style="padding:4px 8px;border-radius:6px;border:1px solid var(--line);font-size:0.8rem;">
                        <option value="new" <?= $q['status'] === 'new' ? 'selected' : '' ?>>New</option>
                        <option value="replied" <?= $q['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
                        <option value="closed" <?= $q['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                      </select>
                    </form>
                  </td>
                  <td>
                    <form method="post" action="messages.php" onsubmit="return confirm('Delete this quote?')" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_quote">
                      <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                      <button type="submit" class="icon-btn delete-btn" style="border:none;cursor:pointer;">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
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
.admin-table td { padding: 14px 18px; border-bottom: 1px solid var(--line); vertical-align: top; }
.icon-btn { display: inline-flex; align-items: center; justify-content: center; padding: 6px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700; }
.delete-btn { background: #fee2e2; color: #b91c1c; }
@media (max-width: 900px) { .admin-layout { grid-template-columns: 1fr; } }
</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
