<?php
$siteName = site_setting('site_name', APP_NAME);
$titleSuffix = site_setting('title_suffix', $siteName);

if (!isset($pageTitle) || $pageTitle === '') {
    $pageTitle = site_setting('home_seo_title', $siteName);
}
if (!isset($pageDescription) || $pageDescription === '') {
    $pageDescription = site_setting('home_seo_desc', 'Kitchen knives and cutting tools from Wazirabad, Pakistan with clear specifications.');
}

$defaultOgImg = site_setting('og_default_image', 'logo/logo.png');
if (!isset($pageImage) || $pageImage === '') {
    $pageImage = url($defaultOgImg);
}

$currentUser = current_user($pdo);
$cartItemCount = cart_count();
$successFlash = get_flash('success');
$errorFlash = get_flash('error');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443') ? 'https://' : 'http://';
$host = (string) ($_SERVER['HTTP_HOST'] ?? 'resourcesenterprises.com');
$reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$pageUrl = $scheme . $host . $reqUri;

// Canonical URL (DEV-S3)
$cleanPath = (string) parse_url($reqUri, PHP_URL_PATH);
$canonicalUrl = isset($pageCanonical) && $pageCanonical !== '' ? $pageCanonical : ($scheme . $host . $cleanPath);
if (!str_contains($canonicalUrl, '://')) {
    $canonicalUrl = $scheme . $host . '/' . ltrim($canonicalUrl, '/');
}

// Robots / noindex control (DEV-C1, DEV-S4, DEV-T1)
$currentScriptName = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$noindexScripts = ['cart.php', 'checkout.php', 'login.php', 'signup.php', 'favorites.php', 'orders.php', 'profile.php', 'dashboard.php', '404.php', 'feasibility.php'];
$isNoindex = is_admin_panel() || in_array($currentScriptName, $noindexScripts, true) || !empty($forceNoindex);
$robotsMeta = $isNoindex ? 'noindex, nofollow' : 'index, follow';

$gscToken = trim(site_setting('gsc_verification_meta', ''));
$ga4Id = trim(site_setting('ga4_measurement_id', ''));
$showCustomerAccounts = site_setting_bool('show_customer_accounts', true);
$headerTagline = confirmed_text_or_empty(site_setting('header_tagline', ''));
$navCategories = !is_admin_panel() ? get_category_tree($pdo, true) : [];

// Verified contact details for Organization schema
$verifiedPhone = confirmed_text_or_empty(site_setting('footer_phone', ''));
$verifiedEmail = confirmed_text_or_empty(site_setting('footer_email', ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?></title>
  <meta name="description" content="<?= h($pageDescription) ?>">
  <meta name="author" content="<?= h($siteName) ?>">
  <meta name="robots" content="<?= h($robotsMeta) ?>">
  <link rel="canonical" href="<?= h($canonicalUrl) ?>">
  <?php if ($gscToken !== ''): ?>
    <meta name="google-site-verification" content="<?= h($gscToken) ?>">
  <?php endif; ?>

  <!-- Open Graph / Facebook (DEV-S2) -->
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= h($canonicalUrl) ?>">
  <meta property="og:title" content="<?= h($pageTitle) ?>">
  <meta property="og:description" content="<?= h($pageDescription) ?>">
  <meta property="og:image" content="<?= h($pageImage) ?>">
  <meta property="og:site_name" content="<?= h($siteName) ?>">

  <!-- Twitter -->
  <meta property="twitter:card" content="summary_large_image">
  <meta property="twitter:url" content="<?= h($canonicalUrl) ?>">
  <meta property="twitter:title" content="<?= h($pageTitle) ?>">
  <meta property="twitter:description" content="<?= h($pageDescription) ?>">
  <meta property="twitter:image" content="<?= h($pageImage) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
  <link rel="icon" type="image/png" href="<?= url('logo/logo.png') ?>">

  <?php if (!is_admin_panel()): ?>
  <!-- Organization Structured Data (DEV-S5: verified facts only) -->
  <script type="application/ld+json">
  <?= json_encode(array_filter([
      '@context' => 'https://schema.org',
      '@type' => 'Organization',
      'name' => $siteName,
      'url' => $scheme . $host . '/',
      'logo' => $scheme . $host . url('logo/logo.png'),
      'contactPoint' => ($verifiedPhone !== '' || $verifiedEmail !== '') ? array_filter([
          '@type' => 'ContactPoint',
          'contactType' => 'customer service',
          'telephone' => $verifiedPhone !== '' ? $verifiedPhone : null,
          'email' => $verifiedEmail !== '' ? $verifiedEmail : null,
      ]) : null,
  ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
  </script>
  <?php endif; ?>

  <!-- Product Structured Data (DEV-S5: confirmed price & active currency only, no fake rating/review schema) -->
  <?php if (isset($product) && is_array($product) && !empty($product['active']) && empty($product['is_draft']) && (float) ($product['price'] ?? 0) > 0):
    $schemaImg = public_product_image($product['image_url'] ?? null);
  ?>
  <script type="application/ld+json">
  <?= json_encode(array_filter([
      '@context' => 'https://schema.org/',
      '@type' => 'Product',
      'name' => (string) $product['name'],
      'image' => $schemaImg ? [$scheme . $host . url($schemaImg)] : null,
      'description' => (string) ($product['short_description'] ?: $product['description']),
      'sku' => !empty($product['sku']) ? (string) $product['sku'] : null,
      'brand' => [
          '@type' => 'Brand',
          'name' => $siteName,
      ],
      'offers' => [
          '@type' => 'Offer',
          'url' => $canonicalUrl,
          'priceCurrency' => active_currency_code(),
          'price' => (string) $product['price'],
          'availability' => 'https://schema.org/' . ((int) $product['stock'] > 0 ? 'InStock' : 'OutOfStock'),
      ],
  ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
  </script>
  <?php endif; ?>

  <?php if ($ga4Id !== '' && !is_admin_panel()): ?>
  <!-- Google Analytics 4 (DEV-S6) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= h($ga4Id) ?>"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', <?= json_encode($ga4Id) ?>);
  </script>
  <?php endif; ?>
  <script>
    function trackSiteEvent(eventName, params) {
      if (typeof window.gtag === 'function') {
        window.gtag('event', eventName, params || {});
      }
    }
  </script>
</head>
<body>
  <header class="top-nav">
    <div class="nav-left">
      <?php if (!is_admin_panel()): ?>
        <button class="hamburger-btn" id="luxuryMenuToggle" aria-label="Toggle menu">
          <span></span>
          <span></span>
          <span></span>
        </button>
      <?php endif; ?>
      <?php if ($headerTagline !== '' && !is_admin_panel()): ?>
        <span class="header-tagline-text" style="font-size:0.78rem;color:var(--muted);font-weight:600;margin-left:10px;display:inline-block;"><?= h($headerTagline) ?></span>
      <?php endif; ?>
    </div>

    <div class="logo-wrap">
      <a href="<?= url('index.php') ?>" class="logo" aria-label="<?= h($siteName) ?> homepage">
        <img src="<?= url('logo/logo.png') ?>" alt="<?= h($siteName) ?> Logo" class="main-logo">
      </a>
    </div>

    <div class="nav-actions">
      <?php if ($showCustomerAccounts): ?>
        <a href="<?= url('favorites.php') ?>" class="icon-btn" aria-label="Favorites">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l8.78-8.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
          </svg>
        </a>
      <?php endif; ?>

      <a href="<?= url('cart.php') ?>" class="icon-btn cart-btn" aria-label="Open cart">
        <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="9" cy="20" r="1"></circle>
          <circle cx="18" cy="20" r="1"></circle>
          <path d="M3 4h2l2.6 11.2A2 2 0 0 0 9.55 17h8.94a2 2 0 0 0 1.95-1.57L22 7H7"></path>
        </svg>
        <span class="cart-count"><?= h($cartItemCount) ?></span>
      </a>

      <?php if ($currentUser): ?>
        <a href="<?= url(is_admin($pdo) ? 'admin/dashboard.php' : 'profile.php') ?>" class="icon-btn" aria-label="<?= is_admin($pdo) ? 'Admin Panel' : 'User profile' ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 21a8 8 0 0 0-16 0"></path>
            <circle cx="12" cy="8" r="4"></circle>
          </svg>
        </a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Dynamic Site Navigation Menu -->
  <aside class="luxury-side-menu" id="luxurySideMenu">
    <div class="menu-inner">
      <div class="menu-header">
        <span class="menu-title">MENU</span>
        <button class="menu-close-btn" id="luxuryMenuClose">&times;</button>
      </div>

      <div class="menu-body">
        <nav class="side-nav">
          <a href="<?= url('index.php') ?>" class="menu-item main-link">
            <span class="item-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
            </span>
            <span>Home</span>
          </a>

          <!-- Dynamic Active Categories from Database (DEV-C1, A5, A8) -->
          <?php if (!empty($navCategories)): ?>
            <div class="menu-dropdown-container open">
              <button class="menu-item dropdown-toggle" data-target="shopDropdown">
                <span class="item-icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                </span>
                <span>Shop</span>
                <span class="arrow-icon">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-9"></path></svg>
                </span>
              </button>
              <div class="dropdown-content" id="shopDropdown">
                <?php foreach ($navCategories as $navCat): ?>
                  <a href="<?= h(url($navCat['slug'])) ?>" class="dropdown-item" style="font-weight:700;"><?= h($navCat['name']) ?></a>
                  <?php foreach ($navCat['children'] as $navChild): ?>
                    <a href="<?= h(url($navCat['slug'] . '/' . $navChild['slug'])) ?>" class="dropdown-item" style="padding-left:24px;font-size:0.86rem;">&rsaquo; <?= h($navChild['name']) ?></a>
                  <?php endforeach; ?>
                <?php endforeach; ?>
                <a href="<?= url('products.php') ?>" class="dropdown-item">All Products</a>
              </div>
            </div>
          <?php else: ?>
            <a href="<?= url('products.php') ?>" class="menu-item main-link">
              <span class="item-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"></path><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path></svg>
              </span>
              <span>Products</span>
            </a>
          <?php endif; ?>

          <a href="<?= url('corporate-orders.php') ?>" class="menu-item main-link">
            <span class="item-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </span>
            <span>Corporate Orders</span>
          </a>

          <a href="<?= url('about.php') ?>" class="menu-item main-link">
            <span class="item-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            </span>
            <span>About</span>
          </a>

          <a href="<?= url('contact.php') ?>" class="menu-item main-link">
            <span class="item-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
            </span>
            <span>Contact</span>
          </a>

          <?php if ($currentUser || $showCustomerAccounts): ?>
            <div class="menu-dropdown-container">
              <button class="menu-item dropdown-toggle" data-target="accountDropdown">
                <span class="item-icon">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </span>
                <span>Account</span>
                <span class="arrow-icon">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-9"></path></svg>
                </span>
              </button>
              <div class="dropdown-content" id="accountDropdown">
                <?php if ($currentUser): ?>
                  <?php if (is_admin($pdo)): ?>
                    <a href="<?= url('admin/dashboard.php') ?>" class="dropdown-item" style="color: var(--premium); font-weight: 800;">Admin Panel</a>
                  <?php endif; ?>
                  <a href="<?= url('dashboard.php') ?>" class="dropdown-item">Dashboard</a>
                  <a href="<?= url('orders.php') ?>" class="dropdown-item">My Orders</a>
                  <a href="<?= url('favorites.php') ?>" class="dropdown-item">Favorites</a>
                  <a href="<?= url('profile.php') ?>" class="dropdown-item">Profile</a>
                  <a href="<?= url('logout.php') ?>" class="dropdown-item">Logout</a>
                <?php else: ?>
                  <a href="<?= url('login.php') ?>" class="dropdown-item">Login</a>
                  <a href="<?= url('signup.php') ?>" class="dropdown-item">Create Account</a>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>
        </nav>

        <div class="menu-section footer-section">
          <nav class="footer-nav">
            <a href="<?= url('shipping.php') ?>">Shipping</a>
            <a href="<?= url('refund.php') ?>">Returns</a>
            <a href="<?= url('privacy.php') ?>">Privacy Policy</a>
            <a href="<?= url('terms.php') ?>">Terms of Use</a>
          </nav>
        </div>
      </div>
    </div>
  </aside>

  <div id="luxuryMenuOverlay" class="luxury-menu-overlay" aria-hidden="true"></div>

  <!-- Custom Notification -->
  <div id="customNotification" class="custom-notification">
    <div class="notification-content">
      <span class="notification-icon"></span>
      <p class="notification-message"></p>
    </div>
    <div class="notification-progress"></div>
  </div>

  <?php if ($successFlash || $errorFlash): ?>
    <div class="flash-wrap">
      <?php if ($successFlash): ?>
        <p class="flash success"><?= h($successFlash) ?></p>
      <?php endif; ?>
      <?php if ($errorFlash): ?>
        <p class="flash error"><?= h($errorFlash) ?></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <main>
