<?php
declare(strict_types=1);

http_response_code(503);
header('Retry-After: 3600');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$siteName = function_exists('site_setting') ? site_setting('site_name', 'Resources Enterprises') : 'Resources Enterprises';
$email = function_exists('site_setting') ? site_setting('footer_email', 'resourceent.operations@gmail.com') : 'resourceent.operations@gmail.com';
$whatsapp = function_exists('site_setting') ? site_setting('footer_whatsapp', '+92 316 4169611') : '+92 316 4169611';
$waDigits = preg_replace('/[^0-9]/', '', $whatsapp);
$waHref = $waDigits !== '' ? ('https://wa.me/' . $waDigits) : '#';
$logoSrc = function_exists('url') ? url('logo/logo.png') : '/logo/logo.png';
$esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Coming Soon — <?= $esc($siteName) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
      font-family: "Manrope", "Segoe UI", sans-serif;
      color: #2d1a22;
      background: radial-gradient(circle at top center, rgba(210, 173, 161, 0.25) 0%, #fffbfd 60%, #fcf1f5 100%);
    }
    .card {
      width: 100%;
      max-width: 600px;
      background: #ffffff;
      border: 1px solid rgba(45, 26, 34, 0.1);
      border-radius: 20px;
      padding: 48px 36px;
      text-align: center;
      box-shadow: 0 24px 60px rgba(45, 26, 34, 0.08);
    }
    .logo {
      height: 64px;
      width: auto;
      margin: 0 auto 24px;
      display: block;
      object-fit: contain;
    }
    .badge {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 999px;
      background: #fcf1f5;
      color: #880e4f;
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      margin-bottom: 18px;
    }
    h1 {
      font-family: "Playfair Display", serif;
      font-size: clamp(1.9rem, 4vw, 2.7rem);
      line-height: 1.2;
      color: #2d1a22;
      margin-bottom: 16px;
    }
    p {
      font-size: 1rem;
      line-height: 1.7;
      color: #6e5a5e;
      margin-bottom: 28px;
    }
    .actions {
      display: flex;
      gap: 12px;
      justify-content: center;
      flex-wrap: wrap;
      margin-bottom: 24px;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 44px;
      padding: 12px 24px;
      border-radius: 10px;
      font-size: 0.88rem;
      font-weight: 700;
      text-decoration: none;
      transition: transform 0.2s ease, opacity 0.2s ease;
    }
    .btn:hover { transform: translateY(-2px); }
    .btn-primary {
      background: #5D100B;
      color: #ffffff;
    }
    .btn-outline {
      border: 1px solid #5D100B;
      color: #5D100B;
      background: transparent;
    }
    .footer-note {
      font-size: 0.84rem;
      color: #8a767a;
      border-top: 1px solid rgba(45, 26, 34, 0.08);
      padding-top: 18px;
    }
    @media (max-width: 480px) {
      .card { padding: 34px 22px; }
      .btn { width: 100%; }
    }
  </style>
</head>
<body>
  <main class="card">
    <img src="<?= $esc($logoSrc) ?>" alt="<?= $esc($siteName) ?>" class="logo">
    <span class="badge">Coming Soon &bull; Under Maintenance</span>
    <h1>We Are Updating Our Website</h1>
    <p>
      <?= $esc($siteName) ?> is currently under scheduled maintenance as we prepare our updated storefront.
      We will be back online shortly.
    </p>

    <div class="actions">
      <?php if ($waDigits !== ''): ?>
        <a href="<?= $esc($waHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary">
          Message on WhatsApp
        </a>
      <?php endif; ?>
      <?php if ($email !== ''): ?>
        <a href="mailto:<?= $esc($email) ?>" class="btn btn-outline">
          Email Support
        </a>
      <?php endif; ?>
    </div>

    <div class="footer-note">
      &copy; <?= date('Y') ?> <?= $esc($siteName) ?> &bull; Wazirabad, Punjab, Pakistan
    </div>
  </main>
</body>
</html>
