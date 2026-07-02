<?php
// © DataHive Technologies (PTY) LTD
require_once __DIR__.'/../includes/config.php';
if (isLoggedIn()) redirect(SITE_URL.'/pages/dashboard.php');
$pageTitle = 'Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Both fields are required.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            flashSet('success', 'Welcome back, '.$user['full_name'].'!');
            redirect(SITE_URL.'/pages/dashboard.php');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
include __DIR__.'/../includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">⬡ Hive</div>
    <h2 style="text-align:center;font-size:1.3rem;margin-bottom:1.5rem;">Login to Your Account</h2>
    <?php if ($error): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($error) ?></div>
    <?php endif; ?>
    <?= flashHtml() ?>
    <form method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <input class="form-control" name="email" type="email"
               placeholder="you@email.co.za"
               value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="pw-wrap">
          <input class="form-control" id="login_password" name="password"
                 type="password" placeholder="Your password" required>
          <button type="button" class="toggle-password" data-target="login_password">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>
      <div style="text-align:right;margin-top:-.5rem;margin-bottom:1rem;">
        <a href="<?= SITE_URL ?>/pages/forgot_password.php"
           style="font-size:.85rem;color:var(--amber);">Forgot password?</a>
      </div>
      <button class="btn btn-primary btn-full" type="submit">Login</button>
    </form>
    <p class="text-center mt-2 text-muted">
      No account? <a href="<?= SITE_URL ?>/pages/register.php" style="color:var(--amber);">Join Hive Free</a>
    </p>
    <p class="text-center mt-2 text-muted" style="font-size:.75rem;">
      &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD
    </p>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
