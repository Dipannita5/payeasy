<?php
// profile.php - Lets the user update name/email and change their password.
// Access is limited to logged-in users via require_login().
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'update_info') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');

        if (mb_strlen($fullName) < 3) {
            $errors['full_name'] = 'Please enter your full name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $stmt->execute([$email, $user['id']]);
            if ($stmt->fetch()) {
                $errors['email'] = 'This email is already used by another account.';
            }
        }

        if (empty($errors)) {
            $pdo->prepare('UPDATE users SET full_name = ?, email = ? WHERE id = ?')
                ->execute([$fullName, $email, $user['id']]);
            set_flash('success', 'Profile updated successfully.');
            header('Location: profile.php');
            exit;
        }
    }

    if ($formType === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword     = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_new_password'] ?? '');

        if (!password_verify($currentPassword, $user['password_hash'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors['confirm_new_password'] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([$hash, $user['id']]);
            set_flash('success', 'Password changed successfully.');
            header('Location: profile.php');
            exit;
        }
    }

    $user = current_user($pdo);
}

$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width:640px;padding-top:30px;padding-bottom:50px;">

  <div class="card">
    <h3>Account Information</h3>
    <form method="POST" action="profile.php" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="update_info">

      <div class="form-group">
        <label>Mobile Number</label>
        <input type="text" class="form-control" value="<?= e($user['mobile_number']) ?>" disabled>
        <div class="form-hint">Mobile number cannot be changed.</div>
      </div>

      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'input-error' : '' ?>" value="<?= e($user['full_name']) ?>" required>
        <?php if (isset($errors['full_name'])): ?><div class="field-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control <?= isset($errors['email']) ? 'input-error' : '' ?>" value="<?= e($user['email']) ?>" required>
        <?php if (isset($errors['email'])): ?><div class="field-error"><?= e($errors['email']) ?></div><?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
  </div>

  <div class="card">
    <h3>Change Password</h3>
    <form method="POST" action="profile.php" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form_type" value="change_password">

      <div class="form-group">
        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" class="form-control <?= isset($errors['current_password']) ? 'input-error' : '' ?>" required>
        <?php if (isset($errors['current_password'])): ?><div class="field-error"><?= e($errors['current_password']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" class="form-control <?= isset($errors['new_password']) ? 'input-error' : '' ?>" required minlength="8">
        <?php if (isset($errors['new_password'])): ?><div class="field-error"><?= e($errors['new_password']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="confirm_new_password">Confirm New Password</label>
        <input type="password" id="confirm_new_password" name="confirm_new_password" class="form-control <?= isset($errors['confirm_new_password']) ? 'input-error' : '' ?>" required minlength="8">
        <?php if (isset($errors['confirm_new_password'])): ?><div class="field-error"><?= e($errors['confirm_new_password']) ?></div><?php endif; ?>
      </div>

      <button type="submit" class="btn btn-dark">Change Password</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
