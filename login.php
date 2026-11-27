<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$forceNoindex = true;
$pageTitle = 'Login | ' . site_setting('site_name', APP_NAME);
$pageDescription = 'Sign in to manage your orders or store administration.';

$redirectTo = validate_redirect_target((string) ($_GET['redirect'] ?? 'dashboard.php'));
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_csrf();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $redirectTo = validate_redirect_target((string) ($_POST['redirect'] ?? 'dashboard.php'));

    $rateKeyEmail = 'login:' . client_ip() . ':' . $email;
    $rateKeyIp = 'login_ip:' . client_ip();
    $lockedSeconds = check_rate_limit($pdo, $rateKeyEmail, 5, 900) ?? check_rate_limit($pdo, $rateKeyIp, 15, 900);

    if ($lockedSeconds !== null) {
        $mins = max(1, (int) ceil($lockedSeconds / 60));
        $errors[] = "Too many failed login attempts. Please wait {$mins} minute(s) before trying again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Enter a valid email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, password_hash, role, email_verified FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $requireVerify = site_setting_bool('require_email_verification', false);
            $isCustomer = (($user['role'] ?? 'user') === 'user');
            if ($requireVerify && $isCustomer && empty($user['email_verified'])) {
                $errors[] = 'Please verify your email address using the link sent to your inbox before signing in.';
            } else {
                clear_rate_limit($pdo, $rateKeyEmail);
                clear_rate_limit($pdo, $rateKeyIp);
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                set_flash('success', 'Welcome back.');

                if (in_array(($user['role'] ?? 'user'), ['admin', 'staff'], true)) {
                    log_audit($pdo, 'login', 'user', (int) $user['id'], 'Admin/Staff signed in: ' . $email);
                    if ($redirectTo === 'dashboard.php') {
                        redirect(url('admin/dashboard.php'));
                    }
                }

                redirect(url($redirectTo));
            }
        } else {
            record_rate_limit_hit($pdo, $rateKeyEmail, 5, 900, 900);
            record_rate_limit_hit($pdo, $rateKeyIp, 15, 900, 900);
            $errors[] = 'Invalid credentials.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap fade">
  <article class="auth-card">
    <p class="eyebrow">Account Access</p>
    <h1>Login</h1>
    <p class="helper-text">Use your account to place orders and track all purchases.</p>

    <?php if ($errors !== []): ?>
      <div class="flash error">
        <?= h(implode(' ', $errors)) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= h(url('login.php')) ?>">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="redirect" value="<?= h($redirectTo) ?>">

      <label class="input-label" for="email">Email Address</label>
      <input class="input" id="email" name="email" type="email" value="<?= h($email) ?>" placeholder="Enter your email" required>

      <label class="input-label" for="password">Password</label>
      <div class="password-input-group">
        <input class="input" id="password" name="password" type="password" placeholder="Enter your password" required>
        <button type="button" class="password-toggle-btn" aria-label="Toggle password visibility">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
          </svg>
        </button>
      </div>

      <button type="submit" class="btn">Login to Account</button>
    </form>

    <?php if (site_setting_bool('show_customer_accounts', true)): ?>
      <p class="helper-text" style="margin-top: 30px;">New user? <a href="<?= h(url('signup.php')) ?>" style="color: #D2ADA1; font-weight: 700;">Create account</a></p>
    <?php endif; ?>
  </article>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
