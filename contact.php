<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$siteName = site_setting('site_name', APP_NAME);
$pageTitle = site_setting('contact_seo_title', 'Contact ' . $siteName . ' | Wazirabad, Pakistan');
$pageDescription = site_setting('contact_seo_desc', 'Send an enquiry, order request or bulk quote. We reply on WhatsApp or email.');
$pageCanonical = url('contact.php');

$contactH1 = confirmed_text_or_empty(site_setting('contact_h1', 'Contact us')) ?: 'Contact us';
$contactIntro = confirmed_text_or_empty(site_setting('contact_intro', 'Send us a question, an order request or a bulk quote. We reply on WhatsApp or email within one working day.'));

$headOffice = confirmed_text_or_empty(site_setting('footer_head_office'));
$sourcingOffice = confirmed_text_or_empty(site_setting('footer_sourcing_office', 'Wazirabad, Punjab, Pakistan'));
$phone = confirmed_text_or_empty(site_setting('footer_phone'));
$whatsapp = confirmed_text_or_empty(site_setting('footer_whatsapp'));
$emailPublic = confirmed_text_or_empty(site_setting('footer_email'));
$hours = confirmed_text_or_empty(site_setting('footer_business_hours'));

$notifyTo = trim(site_setting('notification_email', site_setting('footer_email', 'resourceent.operations@gmail.com')));
$waRaw = preg_replace('/[^0-9]/', '', site_setting('footer_whatsapp', '+923164169611'));
$waChatUrl = 'https://wa.me/' . $waRaw . '?text=' . rawurlencode('Hello Resources Enterprises, I have a question regarding your kitchen knives.');

$productRows = $pdo->query("
    SELECT DISTINCT p.name
    FROM products p
    INNER JOIN product_categories pc ON pc.product_id = p.id
    INNER JOIN categories c ON c.id = pc.category_id AND c.status = 'active' AND c.is_draft = 0
    WHERE p.active = 1 AND p.is_draft = 0
    ORDER BY p.name ASC
")->fetchAll();
$productNames = array_map(static fn (array $r): string => (string) $r['name'], $productRows);

$errors = [];
$prefillProduct = trim((string) ($_GET['product'] ?? ''));
$form = [
    'name' => '',
    'email' => '',
    'whatsapp' => '',
    'country' => '',
    'topic' => $prefillProduct !== '' ? $prefillProduct : 'General Inquiry',
    'message' => '',
];

$justSubmitted = !empty($_SESSION['ga_form_event']) && $_SESSION['ga_form_event'] === 'contact_form';
if ($justSubmitted) {
    unset($_SESSION['ga_form_event']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();

    foreach ($form as $k => $v) {
        $form[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    $rateKey = 'contact_form:' . client_ip();
    $waitSeconds = check_rate_limit($pdo, $rateKey, 6, 900);
    if ($waitSeconds !== null) {
        $mins = max(1, (int) ceil($waitSeconds / 60));
        $errors[] = "Too many messages submitted from your network. Please wait {$mins} minute(s) or reach us on WhatsApp.";
    } elseif (!verify_form_antispam(2)) {
        $errors[] = 'Spam check failed. Please submit the form again.';
    }

    if ($form['name'] === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }
    if ($form['country'] === '') {
        $errors[] = 'Country is required.';
    }
    if ($form['message'] === '') {
        $errors[] = 'Message cannot be empty.';
    }

    if ($errors === []) {
        record_rate_limit_hit($pdo, $rateKey, 6, 900, 900);

        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (name, email, whatsapp, country, topic, message, created_at)
             VALUES (:name, :email, :whatsapp, :country, :topic, :message, :created_at)'
        );
        $stmt->execute([
            ':name' => $form['name'],
            ':email' => $form['email'],
            ':whatsapp' => $form['whatsapp'] !== '' ? $form['whatsapp'] : null,
            ':country' => $form['country'],
            ':topic' => $form['topic'] !== '' ? $form['topic'] : 'General Inquiry',
            ':message' => $form['message'],
            ':created_at' => date('Y-m-d H:i:s'),
        ]);

        // Notify owner/operations via SMTP / mail
        if ($notifyTo !== '' && filter_var($notifyTo, FILTER_VALIDATE_EMAIL)) {
            $emailBody = '<h2 style="margin:0 0 12px;">New Contact Enquiry</h2>'
                . '<table cellpadding="6" cellspacing="0" border="1" style="border-collapse:collapse;border-color:#ddd;font-family:Arial,sans-serif;font-size:14px;">'
                . '<tr><td><strong>Name</strong></td><td>' . h($form['name']) . '</td></tr>'
                . '<tr><td><strong>Email</strong></td><td>' . h($form['email']) . '</td></tr>'
                . '<tr><td><strong>WhatsApp</strong></td><td>' . h($form['whatsapp'] ?: 'Not provided') . '</td></tr>'
                . '<tr><td><strong>Country</strong></td><td>' . h($form['country']) . '</td></tr>'
                . '<tr><td><strong>Topic</strong></td><td>' . h($form['topic']) . '</td></tr>'
                . '<tr><td><strong>Message</strong></td><td>' . nl2br(h($form['message'])) . '</td></tr>'
                . '</table>';

            $mailErr = null;
            send_site_email(
                $pdo,
                $notifyTo,
                'Website Enquiry: ' . $form['topic'] . ' — ' . $form['name'],
                $emailBody,
                $form['email'],
                $mailErr
            );
        }

        $_SESSION['ga_form_event'] = 'contact_form';
        set_flash('success', 'Thank you. Your message has been sent and we will reply within one working day.');
        redirect('contact.php');
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="section-inner">
    <p class="eyebrow">Get In Touch</p>
    <h1><?= h($contactH1) ?></h1>
    <?php if ($contactIntro !== ''): ?>
      <p><?= nl2br(h($contactIntro)) ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="section-inner">
    <div class="contact-grid">
      <div class="contact-list">
        <?php if ($headOffice !== ''): ?>
          <div class="contact-item">
            <p class="label">Head Office</p>
            <p><?= nl2br(h($headOffice)) ?></p>
          </div>
        <?php endif; ?>

        <?php if ($sourcingOffice !== ''): ?>
          <div class="contact-item">
            <p class="label">Sourcing &amp; Workshop Hub</p>
            <p><?= nl2br(h($sourcingOffice)) ?></p>
          </div>
        <?php endif; ?>

        <?php if ($phone !== ''): ?>
          <div class="contact-item">
            <p class="label">Phone</p>
            <p><a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= h($phone) ?></a></p>
          </div>
        <?php endif; ?>

        <?php if ($whatsapp !== ''): ?>
          <div class="contact-item">
            <p class="label">WhatsApp</p>
            <p>
              <a href="<?= h($waChatUrl) ?>" target="_blank" rel="noopener noreferrer" onclick="trackSiteEvent('whatsapp_click', {location:'contact_page'})" style="text-decoration:underline;font-weight:600;">
                <?= h($whatsapp) ?>
              </a>
            </p>
          </div>
        <?php endif; ?>

        <?php if ($emailPublic !== ''): ?>
          <div class="contact-item">
            <p class="label">Email</p>
            <p><a href="mailto:<?= h($emailPublic) ?>"><?= h($emailPublic) ?></a></p>
          </div>
        <?php endif; ?>

        <?php if ($hours !== ''): ?>
          <div class="contact-item">
            <p class="label">Business Hours</p>
            <p><?= h($hours) ?></p>
          </div>
        <?php endif; ?>

        <div class="contact-item">
          <p class="label">Corporate or Bulk Orders?</p>
          <p style="margin-bottom:10px;">Looking for large quantities, trade pricing, or custom engraving?</p>
          <a href="<?= h(url('corporate-orders.php')) ?>" class="btn btn-outline" style="min-height:44px;display:inline-flex;align-items:center;">
            Go to Corporate Quote Form
          </a>
        </div>
      </div>

      <div class="form-card" style="margin:0;">
        <h2 style="font-family:'Playfair Display',serif;font-size:1.8rem;color:var(--brand);margin-bottom:8px;">Send Us a Message</h2>
        <p class="helper-text" style="margin-bottom:20px;">Tell us what you need and where you are ordering from.</p>

        <?php if ($errors !== []): ?>
          <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
              <div><?= h($error) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= h(url('contact.php')) ?>">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <?= render_antispam_fields() ?>

          <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-row">
              <label for="contact_name">Your Name *</label>
              <input id="contact_name" type="text" name="name" value="<?= h($form['name']) ?>" required>
            </div>
            <div class="form-row">
              <label for="contact_email">Email Address *</label>
              <input id="contact_email" type="email" name="email" value="<?= h($form['email']) ?>" required>
            </div>
          </div>

          <div class="form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div class="form-row">
              <label for="contact_whatsapp">WhatsApp Number (Optional)</label>
              <input id="contact_whatsapp" type="text" name="whatsapp" value="<?= h($form['whatsapp']) ?>" placeholder="+92 3xx xxxxxxx">
            </div>
            <div class="form-row">
              <label for="contact_country">Country *</label>
              <input id="contact_country" type="text" name="country" value="<?= h($form['country']) ?>" placeholder="e.g. Pakistan, UAE, UK, USA" required>
            </div>
          </div>

          <div class="form-row">
            <label for="contact_topic">Topic / Product</label>
            <select id="contact_topic" name="topic">
              <option value="General Inquiry" <?= $form['topic'] === 'General Inquiry' ? 'selected' : '' ?>>General Inquiry</option>
              <option value="Order Support" <?= $form['topic'] === 'Order Support' ? 'selected' : '' ?>>Order Support</option>
              <option value="Shipping & International Quote" <?= $form['topic'] === 'Shipping & International Quote' ? 'selected' : '' ?>>Shipping &amp; International Quote</option>
              <option value="Returns & Refunds" <?= $form['topic'] === 'Returns & Refunds' ? 'selected' : '' ?>>Returns &amp; Refunds</option>
              <?php foreach ($productNames as $pName): ?>
                <option value="<?= h($pName) ?>" <?= $form['topic'] === $pName ? 'selected' : '' ?>><?= h($pName) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-row">
            <label for="contact_message">Message *</label>
            <textarea id="contact_message" name="message" rows="5" required><?= h($form['message']) ?></textarea>
          </div>

          <button type="submit" class="btn" style="width:100%;min-height:48px;">Send Message</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php if ($justSubmitted): ?>
<script>
  if (typeof trackSiteEvent === 'function') {
    trackSiteEvent('form_submit', {form_name: 'contact_form'});
  }
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
