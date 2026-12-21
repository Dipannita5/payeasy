<?php 
// register.php - Creates a new user account.
// Validates name, mobile number, email and password, then saves the user
// with a hashed password and a demo starting balance.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$old = ['full_name' => '', 'mobile_number' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['full_name']     = trim($_POST['full_name'] ?? '');
    $old['mobile_number'] = trim($_POST['mobile_number'] ?? '');
    $old['email']         = trim($_POST['email'] ?? '');
    $password             = (string) ($_POST['password'] ?? '');
    $confirmPassword      = (string) ($_POST['confirm_password'] ?? '');

    // Validation
    if (mb_strlen($old['full_name']) < 3) {
        $errors['full_name'] = 'Please enter your full name (at least 3 characters).';
    }
    if (!is_valid_bd_mobile($old['mobile_number'])) {
        $errors['mobile_number'] = 'Enter a valid Bangladeshi mobile number (e.g. 017XXXXXXXX).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // Uniqueness checks
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE mobile_number = ? OR email = ? LIMIT 1');
        $stmt->execute([$old['mobile_number'], $old['email']]);
        if ($stmt->fetch()) {
            $errors['general'] = 'An account with this mobile number or email already exists.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, mobile_number, email, password_hash, balance, role)
             VALUES (?, ?, ?, ?, 500.00, ?)'
        );
        // New accounts start with a simulated ৳500.00 demo balance.
        $stmt->execute([$old['full_name'], $old['mobile_number'], $old['email'], $hash, 'user']);

        set_flash('success', 'Account created successfully! Please log in.');
        header('Location: login.php');
        exit;
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <h2>Create your PayEasy account</h2>
    <p class="muted" style="margin-top:-10px;">Start with a free ৳500.00 demo balance.</p>

    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-error"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php" data-validate novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'input-error' : '' ?>" value="<?= e($old['full_name']) ?>" required>
        <?php if (isset($errors['full_name'])): ?><div class="field-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="mobile_number">Mobile Number</label>
        <input type="text" id="mobile_number" name="mobile_number" data-type="mobile" class="form-control <?= isset($errors['mobile_number']) ? 'input-error' : '' ?>" value="<?= e($old['mobile_number']) ?>" placeholder="017XXXXXXXX" required>
        <?php if (isset($errors['mobile_number'])): ?><div class="field-error"><?= e($errors['mobile_number']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control <?= isset($errors['email']) ? 'input-error' : '' ?>" value="<?= e($old['email']) ?>" required>
        <?php if (isset($errors['email'])): ?><div class="field-error"><?= e($errors['email']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control <?= isset($errors['password']) ? 'input-error' : '' ?>" required minlength="8">
        <div class="form-hint">At least 8 characters.</div>
        <?php if (isset($errors['password'])): ?><div class="field-error"><?= e($errors['password']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control <?= isset($errors['confirm_password']) ? 'input-error' : '' ?>" required minlength="8">
        <?php if (isset($errors['confirm_password'])): ?><div class="field-error"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p class="muted-link">Already have an account? <a href="login.php">Log in</a></p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
