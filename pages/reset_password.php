<?php
// © DataHive Technologies (PTY) LTD – Reset Password
require_once __DIR__.'/../includes/config.php';
$pageTitle = 'Reset Password';
$db     = getDB();
$token  = trim($_GET['token'] ?? $_POST['token'] ?? '');
$errors = [];
$success = false;

// Validate token
$stmt = $db->prepare(
    "SELECT pr.*, u.email, u.full_name
     FROM password_resets pr
     JOIN users u ON pr.user_id = u.id
     WHERE pr.token = ? AND pr.expires_at > NOW()"
);
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$token || !$reset) {
    include __DIR__.'/../includes/header.php';
    echo '<div class="section" style="max-width:500px;text-align:center;padding:3rem 1rem;">
        <i class="fas fa-times-circle" style="font-size:3rem;color:var(--danger);margin-bottom:1rem;display:block;"></i>
        <h2>Invalid or Expired Link</h2>
        <p class="text-muted mt-2">This reset link has expired or is invalid.</p>
        <a href="'.SITE_URL.'/pages/forgot_password.php" class="btn btn-primary mt-3">Request a New Link</a>
    </div>';
    include __DIR__.'/../includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (strlen($password) < 8)   $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)   $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $reset['user_id']]);
        $db->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$reset['user_id']]);
        $success = true;
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">⬡ Hive</div>

    <?php if ($success): ?>
      <div style="text-align:center;">
        <i class="fas fa-check-circle" style="font-size:3rem;color:var(--success);margin-bottom:1rem;display:block;"></i>
        <h2 style="font-size:1.3rem;margin-bottom:.5rem;">Password Reset!</h2>
        <p class="text-muted mb-3">Your password has been updated successfully.</p>
        <a href="<?= SITE_URL ?>/pages/login.php" class="btn btn-primary btn-full">
          <i class="fas fa-sign-in-alt"></i> Login Now
        </a>
      </div>
    <?php else: ?>
      <h2 style="text-align:center;font-size:1.3rem;margin-bottom:.3rem;">Set New Password</h2>
      <p class="text-muted text-center mb-3" style="font-size:.88rem;">
        For account: <strong><?= e($reset['email']) ?></strong>
      </p>
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
      <?php endforeach; ?>
      <form method="POST">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="form-group">
          <label>New Password</label>
          <div class="pw-wrap">
            <input class="form-control" id="new_password" name="password"
                   type="password" placeholder="Min 8 characters" required>
            <button type="button" class="toggle-password" data-target="new_password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
        <div class="form-group">
          <label>Confirm New Password</label>
          <div class="pw-wrap">
            <input class="form-control" id="confirm_password" name="confirm"
                   type="password" placeholder="Repeat password" required>
            <button type="button" class="toggle-password" data-target="confirm_password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
        <button class="btn btn-primary btn-full" type="submit">
          <i class="fas fa-key"></i> Reset Password
        </button>
      </form>
    <?php endif; ?>

    <p class="text-center mt-2 text-muted" style="font-size:.75rem;">
      &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD
    </p>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
