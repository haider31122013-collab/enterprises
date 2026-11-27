<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$forceNoindex = true;
$siteName = site_setting('site_name', APP_NAME);
$pageTitle = 'Verify Email | ' . $siteName;
$pageDescription = 'Verify your email address for ' . $siteName . '.';

$token = trim((string) ($_GET['token'] ?? ''));
$verified = false;
$errorMessage = '';

if ($token === '' || !preg_match('/^[a-f0-9]{20,100}$/i', $token)) {
    http_response_code(400);
    $errorMessage = 'Invalid or missing email verification token.';
} else {
    $stmt = $pdo->prepare('SELECT id, full_name, email_verified FROM users WHERE verification_token = :tok LIMIT 1');
    $stmt->execute([':tok' => $token]);
    $userRow = $stmt->fetch();

    if (!$userRow) {
        http_response_code(400);
        $errorMessage = 'This verification link is invalid or has already been used.';
    } else {
        $upd = $pdo->prepare('UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = :id');
        $upd->execute([':id' => (int) $userRow['id']]);
        set_flash('success', 'Your email address has been verified! You can now log in.');
        redirect(url('login.php'));
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap fade">
  <article class="auth-card" style="text-align:center;">
    <p class="eyebrow">Email Verification</p>
    <h1 style="font-size:2.1rem;">Verification Issue</h1>
    <div class="flash error" style="margin:20px 0;">
      <?= h($errorMessage) ?>
    </div>
    <a href="<?= h(url('login.php')) ?>" class="btn" style="display:inline-flex;align-items:center;justify-content:center;">Return to Login</a>
  </article>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
