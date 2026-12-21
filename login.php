<?php
// login.php - Logs a user in with mobile number and password.
// Uses password_verify() and locks the form after too many failed attempts.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$oldMobile = '';

// Very simple rate limiting to slow down brute force attempts
if (empty($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_attempt_time'] = time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $oldMobile = trim($_POST['mobile_number'] ?? '');
    $password  = (string) ($_POST['password'] ?? '');

    if (time() - $_SESSION['login_attempt_time'] > 300) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_attempt_time'] = time();
    }

    if ($_SESSION['login_attempts'] >= 8) {
        $errors['general'] = 'Too many login attempts. Please try again in a few minutes.';
    } elseif (empty($oldMobile) || empty($password)) {
        $errors['general'] = 'Please enter your mobile number and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE mobile_number = ? LIMIT 1');
        $stmt->execute([$oldMobile]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['login_attempts'] = 0;

            header('Location: dashboard.php');
            exit;
        } else {
            $_SESSION['login_attempts']++;
            $errors['general'] = 'Invalid mobile number or password.';
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <h2>Welcome back</h2>
    <p class="muted" style="margin-top:-10px;">Log in to access your PayEasy wallet.</p>

    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" data-validate novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="mobile_number">Mobile Number</label>
        <input type="text" id="mobile_number" name="mobile_number" data-type="mobile" class="form-control" value="<?= e($oldMobile) ?>" placeholder="017XXXXXXXX" required>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" required>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Log In</button>
    </form>

    <p class="muted-link">Don't have an account? <a href="register.php">Register now</a></p>
    <p class="muted-link" style="font-size:0.78rem;">Demo account: 01711000001 / Test@1234</p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
