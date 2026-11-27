<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$siteName = site_setting('site_name', APP_NAME);
$pageTitle = site_setting('about_seo_title', 'About ' . $siteName . ' | Wazirabad, Pakistan');
$pageDescription = site_setting('about_seo_desc', 'Who we are, how we work with knife makers in Wazirabad, and how we support buyers.');
$pageCanonical = url('about.php');

$aboutH1 = confirmed_text_or_empty(site_setting('about_h1', 'About ' . $siteName)) ?: ('About ' . $siteName);
$aboutOpening = confirmed_text_or_empty(site_setting('about_opening'));
$aboutLegalNote = confirmed_text_or_empty(site_setting('about_legal_note'));
$aboutHowWeWork = confirmed_text_or_empty(site_setting('about_how_we_work'));
$aboutSpecs = confirmed_text_or_empty(site_setting('about_specifications'));
$aboutComm = confirmed_text_or_empty(site_setting('about_communication'));
$aboutMission = confirmed_text_or_empty(site_setting('about_mission'));

$aboutImage = public_product_image(site_setting('about_image', ''));
$aboutImageAlt = site_setting('about_image_alt', $siteName . ' workshop in Wazirabad, Pakistan');

include __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="section-inner">
    <p class="eyebrow">Wazirabad, Punjab, Pakistan</p>
    <h1><?= h($aboutH1) ?></h1>
    <?php if ($aboutOpening !== ''): ?>
      <p><?= nl2br(h($aboutOpening)) ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="about-section">
  <div class="about-container">

    <?php if ($aboutImage !== null): ?>
      <div class="split fade" style="margin-bottom: 56px; align-items: center;">
        <div class="copy">
          <span class="about-section-number">01 &bull; WHO WE ARE</span>
          <h2 style="font-family:'Playfair Display',serif; font-size:2rem; color:var(--brand); margin:8px 0 14px;">Origin &amp; Sourcing</h2>
          <?php if ($aboutOpening !== ''): ?>
            <p style="color:var(--muted); margin-bottom:14px;"><?= nl2br(h($aboutOpening)) ?></p>
          <?php endif; ?>
          <?php if ($aboutLegalNote !== ''): ?>
            <p style="color:var(--muted); font-size:0.92rem; padding:12px 16px; background:var(--bg-soft); border-radius:8px; border-left:3px solid var(--accent);">
              <?= nl2br(h($aboutLegalNote)) ?>
            </p>
          <?php endif; ?>
        </div>
        <div class="media" style="border-radius:var(--radius); overflow:hidden; box-shadow:var(--shadow);">
          <?= render_responsive_image($aboutImage, $aboutImageAlt, true) ?>
        </div>
      </div>
    <?php elseif ($aboutLegalNote !== ''): ?>
      <div class="about-story fade">
        <div class="about-section-header">
          <span class="about-section-number">01</span>
          <h2>Who We Are</h2>
        </div>
        <div class="about-content">
          <p><?= nl2br(h($aboutLegalNote)) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <div class="about-mission-pillars fade" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:24px; margin-bottom:56px;">
      <?php if ($aboutHowWeWork !== ''): ?>
        <article class="value-card" style="background:var(--card); padding:28px; border-radius:var(--radius); border:1px solid var(--line); box-shadow:var(--shadow);">
          <div class="value-card-number">01</div>
          <h3>How We Work</h3>
          <p><?= nl2br(h($aboutHowWeWork)) ?></p>
        </article>
      <?php endif; ?>

      <?php if ($aboutSpecs !== ''): ?>
        <article class="value-card" style="background:var(--card); padding:28px; border-radius:var(--radius); border:1px solid var(--line); box-shadow:var(--shadow);">
          <div class="value-card-number">02</div>
          <h3>Confirmed Specifications</h3>
          <p><?= nl2br(h($aboutSpecs)) ?></p>
        </article>
      <?php endif; ?>

      <?php if ($aboutComm !== ''): ?>
        <article class="value-card" style="background:var(--card); padding:28px; border-radius:var(--radius); border:1px solid var(--line); box-shadow:var(--shadow);">
          <div class="value-card-number">03</div>
          <h3>Direct Communication</h3>
          <p><?= nl2br(h($aboutComm)) ?></p>
        </article>
      <?php endif; ?>
    </div>

    <?php if ($aboutMission !== ''): ?>
      <article class="about-mission fade" style="margin-bottom:56px;">
        <div class="about-section-header">
          <span class="about-section-number">OUR MISSION</span>
          <h2>Clear information, honest pricing</h2>
        </div>
        <div class="about-content">
          <p><?= nl2br(h($aboutMission)) ?></p>
        </div>
      </article>
    <?php endif; ?>

    <div class="about-cta fade">
      <div class="about-cta-content">
        <h2>Explore Kitchen Knives &amp; Bulk Supply</h2>
        <p>Browse verified specifications by knife type or request a direct quote for hotel, restaurant, catering, or corporate gifting orders.</p>
        <div class="about-cta-buttons">
          <a href="<?= url('kitchen-knives') ?>" class="btn btn-dark" style="padding: 16px 32px;">Shop Kitchen Knives</a>
          <a href="<?= url('corporate-orders.php') ?>" class="btn btn-outline-dark" style="padding: 16px 32px;">Corporate &amp; Bulk Orders</a>
          <a href="<?= url('contact.php') ?>" class="btn btn-outline-dark" style="padding: 16px 32px;">Contact Us</a>
        </div>
      </div>
    </div>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
