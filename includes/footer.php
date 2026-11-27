  </main>

  <?php if (!is_admin_panel()): ?>
    <?php
      if (site_setting_bool('show_testimonials', false)) {
          try {
              $dbReviews = $pdo->query("SELECT wr.comment, u.full_name FROM website_reviews wr LEFT JOIN users u ON wr.user_id = u.id WHERE wr.is_approved = 1 ORDER BY wr.created_at DESC LIMIT 10")->fetchAll();
              if (!empty($dbReviews)) {
                  echo '<div class="testimonials-slider"><div class="testimonials-track" id="testimonialsTrack">';
                  foreach ($dbReviews as $dr) {
                      $nameStr = !empty($dr['full_name']) ? ' - ' . h($dr['full_name']) : '';
                      echo '<div class="testimonial-slide">"' . h($dr['comment']) . '"' . $nameStr . '</div>';
                  }
                  echo '</div></div>';
              }
          } catch (Throwable) {
          }
      }

      $footerHeading = site_setting('footer_brand_heading', APP_NAME);
      $footerDesc = confirmed_text_or_empty(site_setting('footer_brand_description', ''));
      $footerPhone = confirmed_text_or_empty(site_setting('footer_phone', ''));
      $footerWhatsApp = confirmed_text_or_empty(site_setting('footer_whatsapp', ''));
      $footerEmail = confirmed_text_or_empty(site_setting('footer_email', ''));
      $headOffice = confirmed_text_or_empty(site_setting('footer_head_office', ''));
      $sourcingOffice = confirmed_text_or_empty(site_setting('footer_sourcing_office', ''));
      $legalLine = confirmed_text_or_empty(site_setting('footer_legal_line', '© ' . date('Y') . ' ' . APP_NAME));
      $regNote = confirmed_text_or_empty(site_setting('footer_registration_note', ''));

      $waDigits = preg_replace('/[^0-9]/', '', $footerWhatsApp ?: $footerPhone);
      if ($waDigits !== '' && str_starts_with($waDigits, '0')) {
          $waDigits = '92' . substr($waDigits, 1);
      }
      $waHref = $waDigits !== '' ? ('https://wa.me/' . $waDigits) : '';

      $socialLinks = array_filter([
          'Instagram' => trim(site_setting('social_instagram', '')),
          'Threads'   => trim(site_setting('social_threads', '')),
          'TikTok'    => trim(site_setting('social_tiktok', '')),
          'Facebook'  => trim(site_setting('social_facebook', '')),
          'LinkedIn'  => trim(site_setting('social_linkedin', '')),
          'WhatsApp'  => trim(site_setting('social_whatsapp', '')) ?: $waHref,
      ], fn ($u) => $u !== '' && preg_match('/^https?:\/\//i', $u));
    ?>

  <footer class="site-footer">
    <div class="footer-header">
      <h2><?= h($footerHeading) ?></h2>
      <?php if ($footerDesc !== ''): ?>
        <p class="brand-description"><?= h($footerDesc) ?></p>
      <?php endif; ?>
      <div class="header-line"></div>
    </div>

    <div class="footer-grid">
      <!-- Contact us -->
      <section class="footer-column">
        <h4>Contact us</h4>
        <div class="column-content">
          <?php if ($footerPhone !== ''): ?>
            <p>Phone: <?= h($footerPhone) ?></p>
          <?php endif; ?>
          <?php if ($footerWhatsApp !== ''): ?>
            <p>WhatsApp: <a href="<?= h($waHref) ?>" target="_blank" rel="noopener noreferrer" onclick="trackSiteEvent('whatsapp_click', {location:'footer'})" style="text-decoration:underline;"><?= h($footerWhatsApp) ?></a></p>
          <?php endif; ?>
          <?php if ($footerEmail !== ''): ?>
            <p><?= h($footerEmail) ?></p>
          <?php endif; ?>
          <a href="<?= url('contact.php') ?>" class="footer-btn">Send enquiry</a>
        </div>
      </section>

      <!-- Find us -->
      <?php if ($headOffice !== '' || $sourcingOffice !== ''): ?>
      <section class="footer-column">
        <h4>Locations</h4>
        <div class="column-content">
          <?php if ($headOffice !== ''): ?>
            <div class="location-box">Head office: <?= h($headOffice) ?></div>
          <?php endif; ?>
          <?php if ($sourcingOffice !== ''): ?>
            <div class="location-box">Sourcing office: <?= h($sourcingOffice) ?></div>
          <?php endif; ?>
        </div>
      </section>
      <?php endif; ?>

      <!-- Follow us (DEV-T11: active platforms only) -->
      <?php if (!empty($socialLinks)): ?>
      <section class="footer-column">
        <h4>Follow us</h4>
        <div class="column-content social-grid">
          <?php foreach ($socialLinks as $platform => $sUrl): ?>
            <a href="<?= h($sUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-item" <?= $platform === 'WhatsApp' ? 'onclick="trackSiteEvent(\'whatsapp_click\', {location:\'footer_social\'})"' : '' ?>>
              <span><?= h($platform) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
    </div>

    <div class="footer-navigation">
      <a href="<?= url('privacy.php') ?>" class="nav-pill">Privacy Policy</a>
      <a href="<?= url('shipping.php') ?>" class="nav-pill">Shipping</a>
      <a href="<?= url('refund.php') ?>" class="nav-pill">Returns</a>
      <a href="<?= url('terms.php') ?>" class="nav-pill">Terms of Use</a>

      <div class="back-to-top-wrap">
        <button id="backToTop" class="back-to-top">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
          Back to top
        </button>
      </div>
    </div>

    <div class="footer-copyright">
      <?= h($legalLine) ?><?= $regNote !== '' ? ' ' . h($regNote) : '' ?>
    </div>
  </footer>
  <?php endif; ?>

  <?php if (!is_admin_panel() && !empty($waHref)): ?>
    <a href="<?= h($waHref) ?>" class="floating-wa-btn" target="_blank" rel="noopener noreferrer" aria-label="Contact us on WhatsApp" onclick="trackSiteEvent('whatsapp_click', {location:'floating'})">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor">
        <path d="M20.52 3.48A11.8 11.8 0 0 0 12.12 0C5.5 0 .12 5.37.12 12c0 2.11.55 4.17 1.6 5.99L0 24l6.2-1.62A11.84 11.84 0 0 0 12.12 24C18.75 24 24 18.63 24 12c0-3.15-1.22-6.11-3.48-8.52Zm-8.4 18.53c-1.81 0-3.58-.49-5.14-1.42l-.37-.22-3.68.96.98-3.58-.24-.37a9.8 9.8 0 0 1-1.52-5.24c0-5.46 4.45-9.9 9.92-9.9a9.87 9.87 0 0 1 7.01 2.9 9.8 9.8 0 0 1 2.9 6.99c0 5.46-4.45 9.88-9.86 9.88Zm5.42-7.43c-.3-.15-1.79-.88-2.07-.99-.28-.1-.49-.15-.69.16-.2.31-.79.98-.97 1.19-.18.2-.36.23-.67.08-.3-.15-1.28-.47-2.44-1.5-.9-.8-1.5-1.8-1.67-2.1-.18-.31-.02-.48.13-.63.13-.13.3-.34.46-.5.15-.17.2-.29.31-.49.1-.2.05-.37-.03-.52-.08-.15-.69-1.67-.95-2.29-.25-.6-.5-.52-.69-.52h-.59c-.2 0-.52.08-.79.37-.27.3-1.04 1.01-1.04 2.46s1.07 2.85 1.22 3.05c.15.2 2.08 3.17 5.05 4.44.7.3 1.25.48 1.68.61.71.22 1.36.19 1.88.12.57-.08 1.79-.73 2.04-1.44.25-.72.25-1.33.18-1.45-.08-.13-.28-.2-.58-.34Z"></path>
      </svg>
      <span>WhatsApp</span>
    </a>
  <?php endif; ?>

  <script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
