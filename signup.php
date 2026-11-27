<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

if (!site_setting_bool('show_customer_accounts', true)) {
    require_once __DIR__ . '/404.php';
    exit;
}

$forceNoindex = true;
$pageTitle = 'Create Account | ' . site_setting('site_name', APP_NAME);
$pageDescription = 'Create your account to place and track kitchen knife orders.';

$fullName = '';
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    $rateKey = 'signup:' . client_ip();
    $lockedSeconds = check_rate_limit($pdo, $rateKey, 5, 900);
    if ($lockedSeconds !== null) {
        $mins = max(1, (int) ceil($lockedSeconds / 60));
        $errors[] = "Too many signup attempts. Please try again in {$mins} minute(s).";
    } elseif (!verify_form_antispam(2)) {
        $errors[] = 'Spam check triggered. Please wait a moment and try again.';
    }

    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and include both letters and numbers.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if ($errors === []) {
        record_rate_limit_hit($pdo, $rateKey, 5, 900, 900);
        $requireVerify = site_setting_bool('require_email_verification', false);
        $verifyToken = $requireVerify ? bin2hex(random_bytes(24)) : null;

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, email_verified, verification_token, created_at)
                 VALUES (:full_name, :email, :password_hash, "user", :verified, :token, :created_at)'
            );
            $stmt->execute([
                ':full_name' => $fullName,
                ':email' => $email,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':verified' => $requireVerify ? 0 : 1,
                ':token' => $verifyToken,
                ':created_at' => date('Y-m-d H:i:s'),
            ]);

            $newUserId = (int) $pdo->lastInsertId();

            if ($requireVerify && $verifyToken !== null) {
                $verifyLink = absolute_url('verify-email.php?token=' . urlencode($verifyToken));
                $siteName = site_setting('site_name', APP_NAME);
                $body = '<p>Hi ' . h($fullName) . ',</p>'
                    . '<p>Thank you for registering at ' . h($siteName) . '. Please confirm your email address by clicking the link below:</p>'
                    . '<p><a href="' . h($verifyLink) . '" style="display:inline-block;padding:12px 22px;background:#2d1a22;color:#fff;text-decoration:none;border-radius:6px;">Verify Email Address</a></p>'
                    . '<p>Or copy this link: ' . h($verifyLink) . '</p>';
                $mailErr = null;
                send_site_email($pdo, $email, 'Verify your email — ' . $siteName, $body, null, $mailErr);
                set_flash('success', 'Account created! Please check your email inbox and click the verification link before signing in.');
                redirect(url('login.php'));
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $newUserId;
            set_flash('success', 'Welcome! Your account has been created.');
            redirect(url('dashboard.php'));
        } catch (Throwable $exception) {
            $errors[] = 'This email is already registered.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap fade">
  <article class="auth-card">
    <p class="eyebrow">Create Account</p>
    <h1>Signup</h1>
    <p class="helper-text">Register once to place orders and track your purchase history.</p>

    <?php if ($errors !== []): ?>
      <div class="flash error">
        <?= h(implode(' ', $errors)) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= h(url('signup.php')) ?>">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <?= render_antispam_fields() ?>

      <label class="input-label" for="full_name">Full Name</label>
      <input class="input" id="full_name" name="full_name" value="<?= h($fullName) ?>" placeholder="Enter your full name" required>

      <label class="input-label" for="email">Email Address</label>
      <input class="input" id="email" name="email" type="email" value="<?= h($email) ?>" placeholder="Enter your email" required>

      <label class="input-label" for="password">Password</label>
      <div class="password-input-group">
        <input class="input" id="password" name="password" type="password" placeholder="Create a password" required>
        <button type="button" class="password-toggle-btn" aria-label="Toggle password visibility">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
          </svg>
        </button>
      </div>

      <label class="input-label" for="confirm_password">Confirm Password</label>
      <div class="password-input-group">
        <input class="input" id="confirm_password" name="confirm_password" type="password" placeholder="Confirm your password" required>
        <button type="button" class="password-toggle-btn" aria-label="Toggle password visibility">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
          </svg>
        </button>
      </div>

      <button type="submit" class="btn">Create Account</button>
    </form>

    <p class="helper-text" style="margin-top: 30px;">Already have an account? <a href="login.php" style="color: #D2ADA1; font-weight: 700;">Login</a></p>
  </article>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
