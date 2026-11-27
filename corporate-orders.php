<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$siteName = site_setting('site_name', APP_NAME);
$pageTitle = site_setting('corp_seo_title', 'Corporate and Bulk Knife Orders | ' . $siteName);
$pageDescription = site_setting('corp_seo_desc', 'Bulk and engraved kitchen knife orders for companies, hotels and gifting. Send your quantity for a quote.');
$pageCanonical = url('corporate-orders.php');

$corpH1 = confirmed_text_or_empty(site_setting('corp_h1', 'Corporate and bulk orders')) ?: 'Corporate and bulk orders';
$corpIntro = confirmed_text_or_empty(site_setting('corp_intro'));
$corpOptions = confirmed_text_or_empty(site_setting('corp_options'));
$corpMoq = confirmed_text_or_empty(site_setting('corp_moq'));
$corpLeadTime = confirmed_text_or_empty(site_setting('corp_lead_time'));
$corpReplyTime = confirmed_text_or_empty(site_setting('corp_reply_time', 'one working day')) ?: 'one working day';

$recipientEmail = trim(site_setting('corp_recipient_email', site_setting('notification_email', site_setting('footer_email', 'resourceent.operations@gmail.com'))));
$waRaw = preg_replace('/[^0-9]/', '', site_setting('footer_whatsapp', '+923164169611'));
$waBulkUrl = 'https://wa.me/' . $waRaw . '?text=' . rawurlencode('Hello Resources Enterprises, I would like to request a corporate/bulk knife quote.');

$activeProducts = $pdo->query("
    SELECT DISTINCT p.id, p.name
    FROM products p
    INNER JOIN product_categories pc ON pc.product_id = p.id
    INNER JOIN categories c ON c.id = pc.category_id AND c.status = 'active' AND c.is_draft = 0
    WHERE p.active = 1 AND p.is_draft = 0
    ORDER BY p.name ASC
")->fetchAll();

$errors = [];
$formData = [
    'company_name' => '',
    'contact_person' => '',
    'email' => '',
    'whatsapp' => '',
    'country' => '',
    'product_interest' => trim((string) ($_GET['product'] ?? '')),
    'quantity' => '',
    'delivery_deadline' => '',
    'engraving_required' => '0',
    'message' => '',
];

$justSubmitted = !empty($_SESSION['ga_form_event']) && $_SESSION['ga_form_event'] === 'corporate_quote';
if ($justSubmitted) {
    unset($_SESSION['ga_form_event']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();

    foreach ($formData as $k => $v) {
        $formData[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $engravingFlag = ($formData['engraving_required'] === '1') ? 1 : 0;

    $rateKey = 'corp_quote:' . client_ip();
    $waitSeconds = check_rate_limit($pdo, $rateKey, 5, 900);
    if ($waitSeconds !== null) {
        $mins = max(1, (int) ceil($waitSeconds / 60));
        $errors[] = "Too many quote submissions from your network. Please try again in {$mins} minute(s) or message us on WhatsApp.";
    } elseif (!verify_form_antispam(2)) {
        $errors[] = 'Spam check triggered. Please review the form carefully and submit again.';
    }

    if ($formData['company_name'] === '') {
        $errors[] = 'Company or organisation name is required.';
    }
    if ($formData['contact_person'] === '') {
        $errors[] = 'Contact person name is required.';
    }
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($formData['whatsapp'] === '') {
        $errors[] = 'WhatsApp or phone number is required.';
    }
    if ($formData['country'] === '') {
        $errors[] = 'Destination country is required.';
    }
    if ($formData['quantity'] === '') {
        $errors[] = 'Estimated quantity is required.';
    }
    if ($formData['message'] === '') {
        $errors[] = 'Please include a short description of your order requirements.';
    }

    if ($errors === []) {
        record_rate_limit_hit($pdo, $rateKey, 5, 900, 900);

        $stmt = $pdo->prepare(
            'INSERT INTO corporate_quotes
             (company_name, contact_person, email, whatsapp, country, product_interest, quantity, delivery_deadline, engraving_required, message, status, created_at)
             VALUES (:comp, :person, :email, :wa, :country, :prod, :qty, :deadline, :eng, :msg, "new", NOW())'
        );
        $stmt->execute([
            ':comp' => $formData['company_name'],
            ':person' => $formData['contact_person'],
            ':email' => $formData['email'],
            ':wa' => $formData['whatsapp'],
            ':country' => $formData['country'],
            ':prod' => $formData['product_interest'] !== '' ? $formData['product_interest'] : null,
            ':qty' => $formData['quantity'],
            ':deadline' => $formData['delivery_deadline'] !== '' ? $formData['delivery_deadline'] : null,
            ':eng' => $engravingFlag,
            ':msg' => $formData['message'],
        ]);

        // Notify operations / owner by email (best-effort)
        if ($recipientEmail !== '' && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $emailBody = '<h2 style="margin:0 0 12px;">New Corporate / Bulk Quote Request</h2>'
                . '<table cellpadding="6" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#ddd;font-family:Arial,sans-serif;font-size:14px;">'
                . '<tr><td><strong>Company</strong></td><td>' . h($formData['company_name']) . '</td></tr>'
                . '<tr><td><strong>Contact</strong></td><td>' . h($formData['contact_person']) . '</td></tr>'
                . '<tr><td><strong>Email</strong></td><td>' . h($formData['email']) . '</td></tr>'
                . '<tr><td><strong>WhatsApp</strong></td><td>' . h($formData['whatsapp']) . '</td></tr>'
                . '<tr><td><strong>Country</strong></td><td>' . h($formData['country']) . '</td></tr>'
                . '<tr><td><strong>Product / Set</strong></td><td>' . h($formData['product_interest'] ?: 'Custom / General') . '</td></tr>'
                . '<tr><td><strong>Quantity</strong></td><td>' . h($formData['quantity']) . '</td></tr>'
                . '<tr><td><strong>Deadline</strong></td><td>' . h($formData['delivery_deadline'] ?: 'Flexible / Not specified') . '</td></tr>'
                . '<tr><td><strong>Engraving Needed</strong></td><td>' . ($engravingFlag ? 'Yes' : 'No') . '</td></tr>'
                . '<tr><td><strong>Message</strong></td><td>' . nl2br(h($formData['message'])) . '</td></tr>'
                . '</table>';

            $mailErr = null;
            send_site_email(
                $pdo,
                $recipientEmail,
                'Bulk Quote Request — ' . $formData['company_name'] . ' (' . $formData['quantity'] . ')',
                $emailBody,
                $formData['email'],
                $mailErr
            );
        }

        $_SESSION['ga_form_event'] = 'corporate_quote';
        $successMsg = site_setting('corp_success_msg', 'Thank you. We have received your bulk quote request and will reply shortly.');
        set_flash('success', $successMsg);
        redirect('corporate-orders.php');
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="section-inner">
    <p class="eyebrow">B2B &amp; Trade Supply</p>
    <h1><?= h($corpH1) ?></h1>
    <?php if ($corpIntro !== ''): ?>
      <p><?= nl2br(h($corpIntro)) ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="section-inner">
    <div class="contact-grid">
      <div class="contact-list">
        <div class="contact-item">
          <p class="label">How We Supply</p>
          <p><?= $corpIntro !== '' ? nl2br(h($corpIntro)) : 'Direct supply for companies, hotels, restaurants, catering kitchens, culinary schools, and corporate gifting.' ?></p>
        </div>

        <?php if ($corpOptions !== ''): ?>
          <div class="contact-item">
            <p class="label">Available Options</p>
            <p><?= nl2br(h($corpOptions)) ?></p>
          </div>
        <?php endif; ?>

        <?php if ($corpMoq !== ''): ?>
          <div class="contact-item">
            <p class="label">Minimum Order Quantity</p>
            <p><?= nl2br(h($corpMoq)) ?></p>
          </div>
        <?php endif; ?>

        <?php if ($corpLeadTime !== ''): ?>
          <div class="contact-item">
            <p class="label">Typical Lead Time</p>
            <p><?= nl2br(h($corpLeadTime)) ?></p>
          </div>
        <?php endif; ?>

        <div class="contact-item">
          <p class="label">Response Time</p>
          <p>We review every quote request directly and typically reply within <strong><?= h($corpReplyTime) ?></strong>.</p>
        </div>

        <div class="contact-item">
          <p class="label">Direct WhatsApp</p>
          <p style="margin-bottom: 10px;">Need fast pricing for an urgent bulk order?</p>
          <a href="<?= h($waBulkUrl) ?>" target="_blank" rel="noopener noreferrer" onclick="trackSiteEvent('whatsapp_click', {location:'corporate_orders'})" class="btn btn-outline" style="min-height:44px;display:inline-flex;align-items:center;">
            Message on WhatsApp
          </a>
        </div>
      </div>

      <div class="form-card" style="margin:0;">
        <h2 style="font-family:'Playfair Display',serif;font-size:1.8rem;color:var(--brand);margin-bottom:8px;">Request a Bulk Quote</h2>
        <p class="helper-text" style="margin-bottom:20px;">Share your quantity, destination country, and any customisation or engraving requirements.</p>

        <?php if ($errors !== []): ?>
          <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
              <div><?= h($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= h(url('corporate-orders.php')) ?>">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <?= render_antispam_fields() ?>

          <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-row">
              <label for="corp_company">Company / Organisation *</label>
              <input type="text" id="corp_company" name="company_name" value="<?= h($formData['company_name']) ?>" required>
            </div>
            <div class="form-row">
              <label for="corp_person">Contact Person *</label>
              <input type="text" id="corp_person" name="contact_person" value="<?= h($formData['contact_person']) ?>" required>
            </div>
          </div>

          <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-row">
              <label for="corp_email">Business Email *</label>
              <input type="email" id="corp_email" name="email" value="<?= h($formData['email']) ?>" required>
            </div>
            <div class="form-row">
              <label for="corp_whatsapp">WhatsApp / Phone *</label>
              <input type="text" id="corp_whatsapp" name="whatsapp" value="<?= h($formData['whatsapp']) ?>" placeholder="+92 3xx xxxxxxx" required>
            </div>
          </div>

          <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-row">
              <label for="corp_country">Destination Country *</label>
              <input type="text" id="corp_country" name="country" value="<?= h($formData['country']) ?>" placeholder="e.g. Pakistan, UAE, UK, USA" required>
            </div>
            <div class="form-row">
              <label for="corp_qty">Quantity Needed *</label>
              <input type="text" id="corp_qty" name="quantity" value="<?= h($formData['quantity']) ?>" placeholder="e.g. 50 sets / 200 knives" required>
            </div>
          </div>

          <div class="form-row">
            <label for="corp_product">Product or Set</label>
            <select id="corp_product" name="product_interest">
              <option value="Custom / Multiple Kitchen Knife Sets">Custom / Multiple Kitchen Knife Sets</option>
              <?php foreach ($activeProducts as $ap): ?>
                <option value="<?= h($ap['name']) ?>" <?= $formData['product_interest'] === $ap['name'] ? 'selected' : '' ?>>
                  <?= h($ap['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-row">
              <label for="corp_deadline">Target Delivery Deadline (Optional)</label>
              <input type="text" id="corp_deadline" name="delivery_deadline" value="<?= h($formData['delivery_deadline']) ?>" placeholder="e.g. End of next month">
            </div>
            <div class="form-row">
              <label for="corp_engraving">Custom Logo / Engraving Needed?</label>
              <select id="corp_engraving" name="engraving_required">
                <option value="0" <?= $formData['engraving_required'] === '0' ? 'selected' : '' ?>>No — standard branding / blank</option>
                <option value="1" <?= $formData['engraving_required'] === '1' ? 'selected' : '' ?>>Yes — custom engraving / logo</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <label for="corp_message">Order Details &amp; Message *</label>
            <textarea id="corp_message" name="message" rows="4" required placeholder="Specify knife styles, packaging preferences, shipping destination, or any questions..."><?= h($formData['message']) ?></textarea>
          </div>

          <button type="submit" class="btn" style="width:100%;min-height:48px;">Submit Quote Request</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php if ($justSubmitted): ?>
<script>
  if (typeof trackSiteEvent === 'function') {
    trackSiteEvent('form_submit', {form_name: 'corporate_quote'});
  }
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
