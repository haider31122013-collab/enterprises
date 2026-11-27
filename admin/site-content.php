<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_owner($pdo);

$pageTitle = 'Site Content, Pages & SEO CMS | ' . APP_NAME;

$allowedTabs = ['general', 'homepage', 'about', 'corporate', 'policies', 'seo_email'];
$activeTab = in_array($_GET['tab'] ?? '', $allowedTabs, true) ? (string) $_GET['tab'] : 'general';

// Handle Test Email action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_test_email') {
    enforce_csrf();
    $testTo = trim((string) ($_POST['test_email_to'] ?? site_setting('notification_email')));
    $err = null;
    $ok = send_site_email(
        $pdo,
        $testTo,
        'Test Email - ' . site_setting('site_name', APP_NAME),
        '<h2>Email Configuration Test</h2><p>This is a confirmation email sent from <strong>' . h(site_setting('site_name', APP_NAME)) . '</strong> Admin CMS at ' . date('Y-m-d H:i:s') . '.</p>',
        null,
        $err
    );
    if ($ok) {
        set_flash('success', "Test email sent successfully to {$testTo}. Check inbox/spam within 1-2 minutes.");
    } else {
        set_flash('error', 'Failed to send test email: ' . ($err ?: 'Unknown mail error.'));
    }
    redirect('site-content.php?tab=seo_email');
}

// Handle Settings Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_cms') {
    enforce_csrf();
    $tab = in_array($_POST['tab'] ?? '', $allowedTabs, true) ? (string) $_POST['tab'] : 'general';

    $saveText = function (string $key, string $group) use ($pdo): void {
        if (array_key_exists($key, $_POST)) {
            update_site_setting($pdo, $key, trim((string) $_POST[$key]), $group);
        }
    };
    $saveBool = function (string $key, string $group) use ($pdo): void {
        $val = isset($_POST[$key]) ? '1' : '0';
        update_site_setting($pdo, $key, $val, $group);
    };
    $saveRich = function (string $key, string $group) use ($pdo): void {
        if (array_key_exists($key, $_POST)) {
            $clean = sanitize_rich_html((string) $_POST[$key]);
            update_site_setting($pdo, $key, $clean, $group);
        }
    };

    if ($tab === 'general') {
        foreach ([
            'site_name', 'header_tagline', 'title_suffix', 'footer_brand_heading',
            'footer_brand_description', 'footer_head_office', 'footer_sourcing_office',
            'footer_phone', 'footer_whatsapp', 'footer_email', 'footer_business_hours',
            'footer_legal_line', 'footer_registration_note', 'quote_currency_note_text',
            'cart_button_label',
        ] as $k) {
            $saveText($k, 'general');
        }
        foreach ([
            'show_customer_accounts', 'require_email_verification', 'show_testimonials',
            'show_product_reviews', 'show_quote_currency_note',
        ] as $bk) {
            $saveBool($bk, 'general');
        }
        foreach ([
            'social_instagram', 'social_threads', 'social_tiktok',
            'social_facebook', 'social_linkedin', 'social_whatsapp',
        ] as $sk) {
            $saveText($sk, 'social');
        }
    } elseif ($tab === 'homepage') {
        foreach ([
            'home_hero_h1', 'home_hero_intro', 'home_hero_cta1_text', 'home_hero_cta1_url',
            'home_hero_cta2_text', 'home_hero_cta2_url', 'home_why_eyebrow', 'home_why_heading',
            'home_why_text', 'home_why_image_alt', 'home_empty_featured_text',
            'home_bulk_eyebrow', 'home_bulk_heading', 'home_bulk_text', 'home_bulk_cta_text',
        ] as $k) {
            $saveText($k, 'homepage');
        }
        $saveBool('home_show_why_section', 'homepage');
        $saveBool('home_show_legacy_sections', 'homepage');

        if (isset($_POST['remove_home_why_image']) && $_POST['remove_home_why_image'] === '1') {
            update_site_setting($pdo, 'home_why_image', '', 'homepage');
        }
        if (isset($_FILES['home_why_image_file']) && $_FILES['home_why_image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = upload_image_secure($_FILES['home_why_image_file'], [
                'max_bytes' => 5 * 1024 * 1024,
                'max_width' => 1400,
                'thumb_width' => null,
                'slug' => 'wazirabad-workshop',
                'sequence' => 1,
                'subdir' => 'site',
            ]);
            if ($up['success']) {
                update_site_setting($pdo, 'home_why_image', (string) $up['path'], 'homepage');
            } else {
                set_flash('error', (string) $up['error']);
                redirect('site-content.php?tab=homepage');
            }
        }

        // Dynamic FAQs
        $faqQs = $_POST['faq_q'] ?? [];
        $faqAs = $_POST['faq_a'] ?? [];
        $faqs = [];
        if (is_array($faqQs) && is_array($faqAs)) {
            foreach ($faqQs as $idx => $qText) {
                $qText = trim((string) $qText);
                $aText = trim((string) ($faqAs[$idx] ?? ''));
                if ($qText !== '' && $aText !== '') {
                    $faqs[] = ['q' => $qText, 'a' => $aText];
                }
            }
        }
        update_site_setting($pdo, 'home_faqs_json', json_encode($faqs, JSON_UNESCAPED_UNICODE), 'homepage');
    } elseif ($tab === 'about') {
        foreach ([
            'about_h1', 'about_opening', 'about_legal_note', 'about_how_we_work',
            'about_specifications', 'about_communication', 'about_mission', 'about_image_alt',
        ] as $k) {
            $saveText($k, 'about');
        }
        if (isset($_POST['remove_about_image']) && $_POST['remove_about_image'] === '1') {
            update_site_setting($pdo, 'about_image', '', 'about');
        }
        if (isset($_FILES['about_image_file']) && $_FILES['about_image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = upload_image_secure($_FILES['about_image_file'], [
                'max_bytes' => 5 * 1024 * 1024,
                'max_width' => 1400,
                'thumb_width' => null,
                'slug' => 'about-workshop',
                'sequence' => 1,
                'subdir' => 'site',
            ]);
            if ($up['success']) {
                update_site_setting($pdo, 'about_image', (string) $up['path'], 'about');
            } else {
                set_flash('error', (string) $up['error']);
                redirect('site-content.php?tab=about');
            }
        }
    } elseif ($tab === 'corporate') {
        foreach ([
            'corp_h1', 'corp_intro', 'corp_options', 'corp_moq', 'corp_lead_time',
            'corp_reply_time', 'corp_recipient_email', 'corp_success_msg',
        ] as $k) {
            $saveText($k, 'corporate');
        }
        foreach (['contact_h1', 'contact_intro'] as $ck) {
            $saveText($ck, 'contact');
        }
    } elseif ($tab === 'policies') {
        foreach (['shipping_seo_title', 'shipping_seo_desc', 'shipping_updated_date',
                  'returns_seo_title', 'returns_seo_desc', 'returns_updated_date',
                  'terms_seo_title', 'terms_seo_desc', 'terms_updated_date',
                  'privacy_seo_title', 'privacy_seo_desc', 'privacy_updated_date'] as $pk) {
            $saveText($pk, 'policies');
        }
        $saveBool('terms_published', 'policies');
        $saveRich('shipping_content', 'policies');
        $saveRich('returns_content', 'policies');
        $saveRich('terms_content', 'policies');
        $saveRich('privacy_content', 'policies');
    } elseif ($tab === 'seo_email') {
        foreach ([
            'home_seo_title', 'home_seo_desc', 'about_seo_title', 'about_seo_desc',
            'contact_seo_title', 'contact_seo_desc', 'corp_seo_title', 'corp_seo_desc',
            'ga4_measurement_id', 'gsc_verification_meta', 'notification_email',
            'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_user', 'smtp_from_name',
        ] as $sk) {
            $saveText($sk, 'seo_email');
        }
        if (!empty($_POST['smtp_pass'])) {
            update_site_setting($pdo, 'smtp_pass', (string) $_POST['smtp_pass'], 'seo_email');
        }
        if (isset($_FILES['og_image_file']) && $_FILES['og_image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $up = upload_image_secure($_FILES['og_image_file'], [
                'max_bytes' => 5 * 1024 * 1024,
                'max_width' => 1200,
                'crop_height' => 630,
                'thumb_width' => null,
                'slug' => 'social-share-og',
                'sequence' => 1,
                'subdir' => 'site',
            ]);
            if ($up['success']) {
                update_site_setting($pdo, 'og_default_image', (string) $up['path'], 'seo_email');
            } else {
                set_flash('error', (string) $up['error']);
                redirect('site-content.php?tab=seo_email');
            }
        }
    }

    log_audit($pdo, 'update_cms', 'site_settings', null, "Updated CMS settings in '{$tab}' tab");
    set_flash('success', 'Site content & configuration updated successfully.');
    redirect('site-content.php?tab=' . urlencode($tab));
}

$settings = get_all_settings($pdo, true);
$faqs = json_decode((string) ($settings['home_faqs_json'] ?? '[]'), true);
if (!is_array($faqs)) {
    $faqs = [];
}

function confirm_badge(string $val): string
{
    if (is_placeholder_confirm($val)) {
        return '<span style="display:inline-block;background:#fef3c7;color:#92400e;font-size:0.72rem;font-weight:700;padding:2px 8px;border-radius:4px;margin-left:6px;">Pending [CONFIRM] — hidden on public site until confirmed</span>';
    }
    return '';
}

include __DIR__ . '/../includes/header.php';
?>
<div class="admin-layout">
  <?php include __DIR__ . '/_sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header">
      <h1>Site Content, Pages &amp; CMS</h1>
      <p style="color:var(--muted);margin-top:4px;font-size:0.92rem;">
        Edit every page, homepage block, policy, contact detail, SEO tag, GA4 analytics, and feature toggle without touching any code.
      </p>
    </header>

    <!-- Navigation Tabs -->
    <div class="cms-tabs">
      <a href="site-content.php?tab=general" class="cms-tab <?= $activeTab === 'general' ? 'active' : '' ?>">Global, Header, Footer &amp; Toggles</a>
      <a href="site-content.php?tab=homepage" class="cms-tab <?= $activeTab === 'homepage' ? 'active' : '' ?>">Homepage &amp; FAQs</a>
      <a href="site-content.php?tab=about" class="cms-tab <?= $activeTab === 'about' ? 'active' : '' ?>">About Page</a>
      <a href="site-content.php?tab=corporate" class="cms-tab <?= $activeTab === 'corporate' ? 'active' : '' ?>">Corporate &amp; Contact</a>
      <a href="site-content.php?tab=policies" class="cms-tab <?= $activeTab === 'policies' ? 'active' : '' ?>">Shipping, Returns, Terms &amp; Privacy</a>
      <a href="site-content.php?tab=seo_email" class="cms-tab <?= $activeTab === 'seo_email' ? 'active' : '' ?>">SEO, Analytics &amp; Email/SMTP</a>
    </div>

    <div class="cms-card">
      <form method="post" action="site-content.php?tab=<?= h($activeTab) ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_cms">
        <input type="hidden" name="tab" value="<?= h($activeTab) ?>">

        <?php if ($activeTab === 'general'): ?>
          <h2 class="cms-section-title">1. Global Branding &amp; Header</h2>
          <div class="cms-grid-2">
            <div class="cms-field">
              <label>Website / Brand Name</label>
              <input type="text" name="site_name" class="cms-input" value="<?= h($settings['site_name']) ?>">
            </div>
            <div class="cms-field">
              <label>Browser Title Suffix</label>
              <input type="text" name="title_suffix" class="cms-input" value="<?= h($settings['title_suffix']) ?>">
            </div>
            <div class="cms-field" style="grid-column:span 2;">
              <label>Header Tagline</label>
              <input type="text" name="header_tagline" class="cms-input" value="<?= h($settings['header_tagline']) ?>">
            </div>
          </div>

          <h2 class="cms-section-title">2. Storefront Feature Switches</h2>
          <div class="toggle-grid">
            <label class="toggle-item">
              <input type="checkbox" name="show_customer_accounts" value="1" <?= site_setting_bool('show_customer_accounts') ? 'checked' : '' ?>>
              <span><strong>Enable Customer Accounts (Login &amp; Signup)</strong><br><small>If unchecked, Login/Create Account links hide and Signup returns 404 (DEV-T7).</small></span>
            </label>
            <label class="toggle-item">
              <input type="checkbox" name="require_email_verification" value="1" <?= site_setting_bool('require_email_verification') ? 'checked' : '' ?>>
              <span><strong>Require Email Verification on Signup</strong><br><small>New customers must click verification link sent to their email before signing in.</small></span>
            </label>
            <label class="toggle-item">
              <input type="checkbox" name="show_testimonials" value="1" <?= site_setting_bool('show_testimonials') ? 'checked' : '' ?>>
              <span><strong>Show Website Testimonials Section &amp; Slider</strong><br><small>Keep OFF to hide invented testimonials (DEV-T2).</small></span>
            </label>
            <label class="toggle-item">
              <input type="checkbox" name="show_product_reviews" value="1" <?= site_setting_bool('show_product_reviews') ? 'checked' : '' ?>>
              <span><strong>Show Product Reviews on Product Pages</strong><br><small>Disable if you only want to show specs without customer reviews.</small></span>
            </label>
            <label class="toggle-item">
              <input type="checkbox" name="show_quote_currency_note" value="1" <?= site_setting_bool('show_quote_currency_note') ? 'checked' : '' ?>>
              <span><strong>Show International Currency Quote Note</strong><br><small>Displays USD/GBP quote note next to product prices (DEV-T3).</small></span>
            </label>
          </div>

          <div class="cms-grid-2" style="margin-top:15px;">
            <div class="cms-field">
              <label>International Quote Note Text</label>
              <input type="text" name="quote_currency_note_text" class="cms-input" value="<?= h($settings['quote_currency_note_text']) ?>">
            </div>
            <div class="cms-field">
              <label>Add to Cart Button Label</label>
              <input type="text" name="cart_button_label" class="cms-input" value="<?= h($settings['cart_button_label']) ?>">
            </div>
          </div>

          <h2 class="cms-section-title">3. Footer &amp; Verified Contact Details</h2>
          <div class="cms-grid-2">
            <div class="cms-field">
              <label>Footer Brand Heading</label>
              <input type="text" name="footer_brand_heading" class="cms-input" value="<?= h($settings['footer_brand_heading']) ?>">
            </div>
            <div class="cms-field">
              <label>Verified Public Email</label>
              <input type="email" name="footer_email" class="cms-input" value="<?= h($settings['footer_email']) ?>">
            </div>
            <div class="cms-field" style="grid-column:span 2;">
              <label>Footer Brand Description</label>
              <textarea name="footer_brand_description" class="cms-input" rows="2"><?= h($settings['footer_brand_description']) ?></textarea>
            </div>
            <div class="cms-field">
              <label>Phone Number</label>
              <input type="text" name="footer_phone" class="cms-input" value="<?= h($settings['footer_phone']) ?>">
            </div>
            <div class="cms-field">
              <label>WhatsApp Number (Shown separately + used on product button)</label>
              <input type="text" name="footer_whatsapp" class="cms-input" value="<?= h($settings['footer_whatsapp']) ?>">
            </div>
            <div class="cms-field">
              <label>Head Office Address <?= confirm_badge($settings['footer_head_office']) ?></label>
              <input type="text" name="footer_head_office" class="cms-input" value="<?= h($settings['footer_head_office']) ?>">
            </div>
            <div class="cms-field">
              <label>Sourcing Office Address <?= confirm_badge($settings['footer_sourcing_office']) ?></label>
              <input type="text" name="footer_sourcing_office" class="cms-input" value="<?= h($settings['footer_sourcing_office']) ?>">
            </div>
            <div class="cms-field">
              <label>Business Hours</label>
              <input type="text" name="footer_business_hours" class="cms-input" value="<?= h($settings['footer_business_hours']) ?>">
            </div>
            <div class="cms-field">
              <label>Copyright Line</label>
              <input type="text" name="footer_legal_line" class="cms-input" value="<?= h($settings['footer_legal_line']) ?>">
            </div>
            <div class="cms-field" style="grid-column:span 2;">
              <label>Legal Registration Note <?= confirm_badge($settings['footer_registration_note']) ?></label>
              <input type="text" name="footer_registration_note" class="cms-input" value="<?= h($settings['footer_registration_note']) ?>">
            </div>
          </div>

          <h2 class="cms-section-title">4. Social Profiles (Leave any platform blank to hide it — DEV-T11)</h2>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Instagram URL</label><input type="text" name="social_instagram" class="cms-input" value="<?= h($settings['social_instagram']) ?>"></div>
            <div class="cms-field"><label>Threads URL</label><input type="text" name="social_threads" class="cms-input" value="<?= h($settings['social_threads']) ?>"></div>
            <div class="cms-field"><label>TikTok URL</label><input type="text" name="social_tiktok" class="cms-input" value="<?= h($settings['social_tiktok']) ?>"></div>
            <div class="cms-field"><label>Facebook URL</label><input type="text" name="social_facebook" class="cms-input" value="<?= h($settings['social_facebook']) ?>"></div>
            <div class="cms-field"><label>LinkedIn URL</label><input type="text" name="social_linkedin" class="cms-input" value="<?= h($settings['social_linkedin']) ?>"></div>
            <div class="cms-field"><label>WhatsApp Link (`https://wa.me/...`)</label><input type="text" name="social_whatsapp" class="cms-input" value="<?= h($settings['social_whatsapp']) ?>"></div>
          </div>

        <?php elseif ($activeTab === 'homepage'): ?>
          <h2 class="cms-section-title">1. Hero Banner</h2>
          <div class="cms-grid-2">
            <div class="cms-field" style="grid-column:span 2;">
              <label>Main Heading (H1)</label>
              <input type="text" name="home_hero_h1" class="cms-input" value="<?= h($settings['home_hero_h1']) ?>">
            </div>
            <div class="cms-field" style="grid-column:span 2;">
              <label>Intro Line</label>
              <textarea name="home_hero_intro" class="cms-input" rows="2"><?= h($settings['home_hero_intro']) ?></textarea>
            </div>
            <div class="cms-field"><label>Button 1 Text</label><input type="text" name="home_hero_cta1_text" class="cms-input" value="<?= h($settings['home_hero_cta1_text']) ?>"></div>
            <div class="cms-field"><label>Button 1 Link</label><input type="text" name="home_hero_cta1_url" class="cms-input" value="<?= h($settings['home_hero_cta1_url']) ?>"></div>
            <div class="cms-field"><label>Button 2 Text</label><input type="text" name="home_hero_cta2_text" class="cms-input" value="<?= h($settings['home_hero_cta2_text']) ?>"></div>
            <div class="cms-field"><label>Button 2 Link</label><input type="text" name="home_hero_cta2_url" class="cms-input" value="<?= h($settings['home_hero_cta2_url']) ?>"></div>
          </div>

          <h2 class="cms-section-title">2. Origin / "Why Buy From Wazirabad" Block</h2>
          <div class="toggle-grid" style="margin-bottom:15px;">
            <label class="toggle-item">
              <input type="checkbox" name="home_show_why_section" value="1" <?= site_setting_bool('home_show_why_section', true) ? 'checked' : '' ?>>
              <span><strong>Display this Origin / Workshop section on Homepage</strong></span>
            </label>
            <label class="toggle-item">
              <input type="checkbox" name="home_show_legacy_sections" value="1" <?= site_setting_bool('home_show_legacy_sections', false) ? 'checked' : '' ?>>
              <span><strong>Show Legacy Category Showcase Blocks (Footwear / Salt / Collections)</strong><br><small>Keep OFF per brief until non-knife categories are ready.</small></span>
            </label>
          </div>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Eyebrow Label</label><input type="text" name="home_why_eyebrow" class="cms-input" value="<?= h($settings['home_why_eyebrow']) ?>"></div>
            <div class="cms-field"><label>Section Heading</label><input type="text" name="home_why_heading" class="cms-input" value="<?= h($settings['home_why_heading']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;">
              <label>Body Copy <?= confirm_badge($settings['home_why_text']) ?></label>
              <textarea name="home_why_text" class="cms-input" rows="3"><?= h($settings['home_why_text']) ?></textarea>
            </div>
            <div class="cms-field">
              <label>Owner Workshop / Origin Photo (WebP auto-optimized)</label>
              <?php if (!empty($settings['home_why_image'])): ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                  <img src="<?= h(url($settings['home_why_image'])) ?>" alt="" style="width:70px;height:50px;object-fit:cover;border-radius:6px;">
                  <label style="font-size:0.8rem;color:#b91c1c;"><input type="checkbox" name="remove_home_why_image" value="1"> Remove photo</label>
                </div>
              <?php endif; ?>
              <input type="file" name="home_why_image_file" accept="image/jpeg,image/png,image/webp" class="cms-input">
            </div>
            <div class="cms-field">
              <label>Photo Honest Alt Text (DEV-I4)</label>
              <input type="text" name="home_why_image_alt" class="cms-input" value="<?= h($settings['home_why_image_alt']) ?>">
            </div>
          </div>

          <h2 class="cms-section-title">3. Featured Products Empty Notice &amp; Bulk Banner</h2>
          <div class="cms-grid-2">
            <div class="cms-field" style="grid-column:span 2;">
              <label>Message shown when 0 active featured products exist</label>
              <input type="text" name="home_empty_featured_text" class="cms-input" value="<?= h($settings['home_empty_featured_text']) ?>">
            </div>
            <div class="cms-field"><label>Bulk Section Heading</label><input type="text" name="home_bulk_heading" class="cms-input" value="<?= h($settings['home_bulk_heading']) ?>"></div>
            <div class="cms-field"><label>Bulk CTA Button Label</label><input type="text" name="home_bulk_cta_text" class="cms-input" value="<?= h($settings['home_bulk_cta_text']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Bulk Section Description</label><input type="text" name="home_bulk_text" class="cms-input" value="<?= h($settings['home_bulk_text']) ?>"></div>
            <input type="hidden" name="home_bulk_eyebrow" value="<?= h($settings['home_bulk_eyebrow']) ?>">
          </div>

          <h2 class="cms-section-title">4. Homepage FAQs Manager</h2>
          <div id="faqList" style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($faqs as $fItem): ?>
              <div class="faq-edit-row">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                  <strong style="font-size:0.85rem;color:var(--brand);">FAQ Item <?= confirm_badge($fItem['a'] ?? '') ?></strong>
                  <button type="button" onclick="this.closest('.faq-edit-row').remove()" style="background:#fee2e2;color:#b91c1c;border:none;padding:3px 8px;border-radius:4px;cursor:pointer;font-size:0.78rem;">Remove</button>
                </div>
                <input type="text" name="faq_q[]" class="cms-input" placeholder="Question" value="<?= h($fItem['q'] ?? '') ?>" style="margin-bottom:6px;">
                <textarea name="faq_a[]" class="cms-input" rows="2" placeholder="Answer"><?= h($fItem['a'] ?? '') ?></textarea>
              </div>
            <?php endforeach; ?>
          </div>
          <button type="button" onclick="addFaqRow()" class="btn small-btn" style="margin-top:12px;">+ Add FAQ Question</button>

        <?php elseif ($activeTab === 'about'): ?>
          <h2 class="cms-section-title">About Page Content (Section 4.3)</h2>
          <div class="cms-grid-2">
            <div class="cms-field" style="grid-column:span 2;"><label>Main Heading (H1)</label><input type="text" name="about_h1" class="cms-input" value="<?= h($settings['about_h1']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Opening Paragraph <?= confirm_badge($settings['about_opening']) ?></label><textarea name="about_opening" class="cms-input" rows="3"><?= h($settings['about_opening']) ?></textarea></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Registration / Background Note <?= confirm_badge($settings['about_legal_note']) ?></label><textarea name="about_legal_note" class="cms-input" rows="2"><?= h($settings['about_legal_note']) ?></textarea></div>
            <div class="cms-field" style="grid-column:span 2;"><label>How We Work</label><textarea name="about_how_we_work" class="cms-input" rows="2"><?= h($settings['about_how_we_work']) ?></textarea></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Specifications Commitment</label><textarea name="about_specifications" class="cms-input" rows="2"><?= h($settings['about_specifications']) ?></textarea></div>
            <div class="cms-field"><label>Communication &amp; Reply Time <?= confirm_badge($settings['about_communication']) ?></label><input type="text" name="about_communication" class="cms-input" value="<?= h($settings['about_communication']) ?>"></div>
            <div class="cms-field"><label>Mission</label><input type="text" name="about_mission" class="cms-input" value="<?= h($settings['about_mission']) ?>"></div>
            <div class="cms-field">
              <label>Owner / Workshop Photo</label>
              <?php if (!empty($settings['about_image'])): ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                  <img src="<?= h(url($settings['about_image'])) ?>" alt="" style="width:70px;height:50px;object-fit:cover;border-radius:6px;">
                  <label style="font-size:0.8rem;color:#b91c1c;"><input type="checkbox" name="remove_about_image" value="1"> Remove</label>
                </div>
              <?php endif; ?>
              <input type="file" name="about_image_file" accept="image/jpeg,image/png,image/webp" class="cms-input">
            </div>
            <div class="cms-field"><label>Photo Alt Text</label><input type="text" name="about_image_alt" class="cms-input" value="<?= h($settings['about_image_alt']) ?>"></div>
          </div>

        <?php elseif ($activeTab === 'corporate'): ?>
          <h2 class="cms-section-title">1. Corporate &amp; Bulk Orders Page (Section 4.6)</h2>
          <div class="cms-grid-2">
            <div class="cms-field" style="grid-column:span 2;"><label>H1 Heading</label><input type="text" name="corp_h1" class="cms-input" value="<?= h($settings['corp_h1']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Intro Paragraph</label><textarea name="corp_intro" class="cms-input" rows="2"><?= h($settings['corp_intro']) ?></textarea></div>
            <div class="cms-field"><label>Available Options (Engraving/Packaging) <?= confirm_badge($settings['corp_options']) ?></label><input type="text" name="corp_options" class="cms-input" value="<?= h($settings['corp_options']) ?>"></div>
            <div class="cms-field"><label>Minimum Order Quantity <?= confirm_badge($settings['corp_moq']) ?></label><input type="text" name="corp_moq" class="cms-input" value="<?= h($settings['corp_moq']) ?>"></div>
            <div class="cms-field"><label>Lead Time After Payment <?= confirm_badge($settings['corp_lead_time']) ?></label><input type="text" name="corp_lead_time" class="cms-input" value="<?= h($settings['corp_lead_time']) ?>"></div>
            <div class="cms-field"><label>Reply Time Window</label><input type="text" name="corp_reply_time" class="cms-input" value="<?= h($settings['corp_reply_time']) ?>"></div>
            <div class="cms-field"><label>Form Recipient Business Email</label><input type="email" name="corp_recipient_email" class="cms-input" value="<?= h($settings['corp_recipient_email']) ?>"></div>
            <div class="cms-field"><label>Form Success Message</label><input type="text" name="corp_success_msg" class="cms-input" value="<?= h($settings['corp_success_msg']) ?>"></div>
          </div>

          <h2 class="cms-section-title">2. Contact Us Page (Section 4.8)</h2>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Contact Page H1</label><input type="text" name="contact_h1" class="cms-input" value="<?= h($settings['contact_h1']) ?>"></div>
            <div class="cms-field"><label>Contact Intro</label><input type="text" name="contact_intro" class="cms-input" value="<?= h($settings['contact_intro']) ?>"></div>
          </div>

        <?php elseif ($activeTab === 'policies'): ?>
          <p style="font-size:0.86rem;color:var(--muted);margin-bottom:20px;">
            Allowed HTML in policy content: <code>&lt;p&gt;</code>, <code>&lt;strong&gt;</code>, <code>&lt;ul&gt;</code>, <code>&lt;li&gt;</code>, <code>&lt;a href&gt;</code>. Any scripts or unsafe tags are stripped automatically.
          </p>

          <h2 class="cms-section-title">1. Shipping Information Page (`/shipping`)</h2>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Last Updated Label</label><input type="text" name="shipping_updated_date" class="cms-input" value="<?= h($settings['shipping_updated_date']) ?>"></div>
            <div class="cms-field"><label>SEO Title</label><input type="text" name="shipping_seo_title" class="cms-input" value="<?= h($settings['shipping_seo_title']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>SEO Description</label><input type="text" name="shipping_seo_desc" class="cms-input" value="<?= h($settings['shipping_seo_desc']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Shipping Policy Content <?= confirm_badge($settings['shipping_content']) ?></label><textarea name="shipping_content" class="cms-input" rows="5"><?= h($settings['shipping_content']) ?></textarea></div>
          </div>

          <h2 class="cms-section-title">2. Returns &amp; Refund Policy (`/returns`)</h2>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Last Updated Label</label><input type="text" name="returns_updated_date" class="cms-input" value="<?= h($settings['returns_updated_date']) ?>"></div>
            <div class="cms-field"><label>SEO Title</label><input type="text" name="returns_seo_title" class="cms-input" value="<?= h($settings['returns_seo_title']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>SEO Description</label><input type="text" name="returns_seo_desc" class="cms-input" value="<?= h($settings['returns_seo_desc']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Returns Policy Content</label><textarea name="returns_content" class="cms-input" rows="5"><?= h($settings['returns_content']) ?></textarea></div>
          </div>

          <h2 class="cms-section-title">3. Terms of Use (`/terms`)</h2>
          <div class="toggle-grid" style="margin-bottom:12px;">
            <label class="toggle-item">
              <input type="checkbox" name="terms_published" value="1" <?= site_setting_bool('terms_published', false) ? 'checked' : '' ?>>
              <span><strong>Terms Approved &amp; Published</strong><br><small>If unchecked, page stays a skeleton notice with <code>noindex</code> until legal adviser text is added.</small></span>
            </label>
          </div>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Last Updated Label</label><input type="text" name="terms_updated_date" class="cms-input" value="<?= h($settings['terms_updated_date']) ?>"></div>
            <div class="cms-field"><label>SEO Title</label><input type="text" name="terms_seo_title" class="cms-input" value="<?= h($settings['terms_seo_title']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>SEO Description</label><input type="text" name="terms_seo_desc" class="cms-input" value="<?= h($settings['terms_seo_desc']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Terms Content</label><textarea name="terms_content" class="cms-input" rows="5"><?= h($settings['terms_content']) ?></textarea></div>
          </div>

          <h2 class="cms-section-title">4. Privacy Policy (`privacy.php`)</h2>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Effective / Updated Date</label><input type="text" name="privacy_updated_date" class="cms-input" value="<?= h($settings['privacy_updated_date']) ?>"></div>
            <div class="cms-field"><label>SEO Title</label><input type="text" name="privacy_seo_title" class="cms-input" value="<?= h($settings['privacy_seo_title']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>SEO Description</label><input type="text" name="privacy_seo_desc" class="cms-input" value="<?= h($settings['privacy_seo_desc']) ?>"></div>
            <div class="cms-field" style="grid-column:span 2;"><label>Privacy Policy Content</label><textarea name="privacy_content" class="cms-input" rows="5"><?= h($settings['privacy_content']) ?></textarea></div>
          </div>

        <?php elseif ($activeTab === 'seo_email'): ?>
          <h2 class="cms-section-title">1. Page SEO Titles (&le; 60 chars) &amp; Descriptions (&le; 155 chars)</h2>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Homepage SEO Title</label><input type="text" name="home_seo_title" class="cms-input" value="<?= h($settings['home_seo_title']) ?>"></div>
            <div class="cms-field"><label>Homepage SEO Description</label><input type="text" name="home_seo_desc" class="cms-input" value="<?= h($settings['home_seo_desc']) ?>"></div>
            <div class="cms-field"><label>About SEO Title</label><input type="text" name="about_seo_title" class="cms-input" value="<?= h($settings['about_seo_title']) ?>"></div>
            <div class="cms-field"><label>About SEO Description</label><input type="text" name="about_seo_desc" class="cms-input" value="<?= h($settings['about_seo_desc']) ?>"></div>
            <div class="cms-field"><label>Contact SEO Title</label><input type="text" name="contact_seo_title" class="cms-input" value="<?= h($settings['contact_seo_title']) ?>"></div>
            <div class="cms-field"><label>Contact SEO Description</label><input type="text" name="contact_seo_desc" class="cms-input" value="<?= h($settings['contact_seo_desc']) ?>"></div>
            <div class="cms-field"><label>Corporate Orders SEO Title</label><input type="text" name="corp_seo_title" class="cms-input" value="<?= h($settings['corp_seo_title']) ?>"></div>
            <div class="cms-field"><label>Corporate Orders SEO Description</label><input type="text" name="corp_seo_desc" class="cms-input" value="<?= h($settings['corp_seo_desc']) ?>"></div>
          </div>

          <h2 class="cms-section-title">2. Social Share OG Image (1200 &times; 630), Search Console &amp; GA4 Analytics</h2>
          <div class="cms-grid-2">
            <div class="cms-field">
              <label>Default Social Preview Image (Auto-cropped to 1200&times;630 WebP)</label>
              <?php if (!empty($settings['og_default_image'])): ?>
                <img src="<?= h(url($settings['og_default_image'])) ?>" alt="OG Preview" style="height:60px;object-fit:cover;border-radius:6px;margin-bottom:6px;">
              <?php endif; ?>
              <input type="file" name="og_image_file" accept="image/jpeg,image/png,image/webp" class="cms-input">
            </div>
            <div class="cms-field">
              <label>Google Analytics 4 Measurement ID</label>
              <input type="text" name="ga4_measurement_id" class="cms-input" placeholder="G-XXXXXXXXXX" value="<?= h($settings['ga4_measurement_id']) ?>">
              <small class="f-hint">Automatically tracks pageviews, form submissions, WhatsApp clicks, and Add to cart events (DEV-S6).</small>
            </div>
            <div class="cms-field" style="grid-column:span 2;">
              <label>Google Search Console Verification Token (`content` attribute only)</label>
              <input type="text" name="gsc_verification_meta" class="cms-input" placeholder="e.g. abc123xyz_verification_string" value="<?= h($settings['gsc_verification_meta']) ?>">
            </div>
          </div>

          <h2 class="cms-section-title">3. Email Notifications &amp; SMTP (Order confirmations &amp; Inquiries)</h2>
          <div class="cms-grid-2">
            <div class="cms-field"><label>Notification Inbox Email (Owner)</label><input type="email" name="notification_email" class="cms-input" value="<?= h($settings['notification_email']) ?>"></div>
            <div class="cms-field"><label>Sender Display Name</label><input type="text" name="smtp_from_name" class="cms-input" value="<?= h($settings['smtp_from_name']) ?>"></div>
            <div class="cms-field"><label>SMTP Host <small>(Leave blank to use Hostinger PHP mail())</small></label><input type="text" name="smtp_host" class="cms-input" placeholder="smtp.hostinger.com" value="<?= h($settings['smtp_host']) ?>"></div>
            <div class="cms-field">
              <label>SMTP Port &amp; Encryption</label>
              <div style="display:flex;gap:8px;">
                <input type="number" name="smtp_port" class="cms-input" value="<?= h($settings['smtp_port']) ?>" style="width:100px;">
                <select name="smtp_encryption" class="cms-input">
                  <option value="tls" <?= ($settings['smtp_encryption'] ?? '') === 'tls' ? 'selected' : '' ?>>TLS (587)</option>
                  <option value="ssl" <?= ($settings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
                </select>
              </div>
            </div>
            <div class="cms-field"><label>SMTP Username</label><input type="text" name="smtp_user" class="cms-input" placeholder="info@resourcesenterprises.com" value="<?= h($settings['smtp_user']) ?>"></div>
            <div class="cms-field"><label>SMTP Password <small>(Leave blank to keep existing)</small></label><input type="password" name="smtp_pass" class="cms-input" placeholder="••••••••"></div>
          </div>
        <?php endif; ?>

        <div style="margin-top:25px;padding-top:20px;border-top:1px solid var(--line);display:flex;justify-content:flex-end;">
          <button type="submit" class="btn">Save Changes</button>
        </div>
      </form>

      <?php if ($activeTab === 'seo_email'): ?>
        <div style="margin-top:25px;padding:18px;background:var(--bg-soft);border-radius:10px;">
          <h4 style="margin:0 0 10px;color:var(--brand);">Send Test Email</h4>
          <form method="post" action="site-content.php?tab=seo_email" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="send_test_email">
            <input type="email" name="test_email_to" class="cms-input" style="max-width:320px;" value="<?= h($settings['notification_email']) ?>" required>
            <button type="submit" class="btn small-btn">Send Test Email</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>

<script>
function addFaqRow() {
  const wrap = document.getElementById('faqList');
  if (!wrap) return;
  const div = document.createElement('div');
  div.className = 'faq-edit-row';
  div.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
      <strong style="font-size:0.85rem;color:var(--brand);">New FAQ Item</strong>
      <button type="button" onclick="this.closest('.faq-edit-row').remove()" style="background:#fee2e2;color:#b91c1c;border:none;padding:3px 8px;border-radius:4px;cursor:pointer;font-size:0.78rem;">Remove</button>
    </div>
    <input type="text" name="faq_q[]" class="cms-input" placeholder="Question" style="margin-bottom:6px;">
    <textarea name="faq_a[]" class="cms-input" rows="2" placeholder="Answer"></textarea>
  `;
  wrap.appendChild(div);
}
</script>

<style>
.admin-layout { display: grid; grid-template-columns: 250px 1fr; min-height: calc(100vh - 90px); background: var(--bg); }
.admin-sidebar { background: var(--brand-strong); color: #fff; padding: 40px 0; }
.admin-nav { display: flex; flex-direction: column; }
.admin-nav-item { padding: 13px 26px; color: rgba(255, 255, 255, 0.72); text-decoration: none; font-weight: 600; font-size: 0.92rem; transition: all 0.25s; border-left: 4px solid transparent; }
.admin-nav-item:hover, .admin-nav-item.active { color: var(--premium); background: rgba(255, 255, 255, 0.05); border-left-color: var(--premium); }
.admin-main { padding: 35px; min-width: 0; }
.admin-header { margin-bottom: 22px; border-bottom: 1px solid var(--line); padding-bottom: 16px; }

.cms-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
.cms-tab { padding: 10px 16px; border-radius: 8px; background: var(--card); border: 1px solid var(--line); font-weight: 700; font-size: 0.85rem; color: var(--muted); text-decoration: none; }
.cms-tab.active { background: var(--brand); color: #fff; border-color: var(--brand); }
.cms-card { background: var(--card); border-radius: 12px; box-shadow: var(--shadow); padding: 28px; }
.cms-section-title { font-family: 'Playfair Display', serif; font-size: 1.25rem; color: var(--brand); margin: 24px 0 14px; border-bottom: 1px solid var(--line); padding-bottom: 8px; }
.cms-section-title:first-child { margin-top: 0; }
.cms-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.cms-field { display: flex; flex-direction: column; gap: 5px; }
.cms-field label { font-size: 0.84rem; font-weight: 700; color: var(--brand); }
.cms-input { width: 100%; padding: 10px 12px; border: 1px solid var(--line); border-radius: 7px; font-size: 0.9rem; font-family: inherit; box-sizing: border-box; background: #fff; }
.toggle-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 12px; }
.toggle-item { display: flex; gap: 10px; align-items: flex-start; padding: 12px; background: var(--bg-soft); border-radius: 8px; cursor: pointer; font-size: 0.86rem; }
.toggle-item input { width: 18px; height: 18px; margin-top: 2px; flex-shrink: 0; }
.faq-edit-row { padding: 14px; border: 1px solid var(--line); border-radius: 8px; background: #fafafa; }
.f-hint { font-size: 0.75rem; color: var(--muted); }

@media (max-width: 960px) {
  .admin-layout, .cms-grid-2 { grid-template-columns: 1fr; }
}
</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
