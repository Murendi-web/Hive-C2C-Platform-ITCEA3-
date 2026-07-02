<?php
// © DataHive Technologies (PTY) LTD
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
if (isLoggedIn()) redirect(SITE_URL.'/pages/dashboard.php');
$pageTitle = 'Register';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $phone     = trim($_POST['phone']     ?? '');
    $password  = $_POST['password']  ?? '';
    $confirm   = $_POST['confirm']   ?? '';

    if (!$full_name)                                  $errors[] = 'Full name is required.';
    if (strlen($username) < 3)                        $errors[] = 'Username must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))   $errors[] = 'A valid email address is required.';
    if (strlen($password) < 8)                        $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)                       $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $db  = getDB();
        $chk = $db->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
        $chk->execute([$email, $username]);
        if ($chk->fetch()) {
            $errors[] = 'That email or username is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare(
                'INSERT INTO users (username, email, password, full_name, phone, role)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$username, $email, $hash, $full_name, $phone ?: null, 'seller']);
            $newId = (int)$db->lastInsertId();
            $_SESSION['user_id'] = $newId;

            // Welcome notification to new user
            notify($newId, 'register',
                '👋 Welcome to Hive!',
                'Your account is ready. Start by listing an item or browsing what\'s available.',
                SITE_URL.'/pages/listings.php'
            );
            // Notify admins
            notifyAdmins('register',
                '👤 New User Registered',
                $full_name.' ('.$email.') just joined Hive.',
                SITE_URL.'/admin/index.php'
            );

            flashSet('success', 'Welcome to Hive, '.$full_name.'!');
            redirect(SITE_URL.'/pages/dashboard.php');
        }
    }
}
include __DIR__.'/../includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">⬡ Hive</div>
    <h2 style="text-align:center;font-size:1.3rem;margin-bottom:1.5rem;">Create Your Account</h2>
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="POST">
      <div class="form-group">
        <label>Full Name</label>
        <input class="form-control" name="full_name" type="text" placeholder="Thabo Nkosi"
               value="<?= e($_POST['full_name'] ?? '') ?>" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Username</label>
          <input class="form-control" name="username" type="text" placeholder="thabo_sells"
                 value="<?= e($_POST['username'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>Phone (optional)</label>
          <input class="form-control" name="phone" type="tel" placeholder="0821234567"
                 value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input class="form-control" name="email" type="email" placeholder="you@email.co.za"
               value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Password</label>
          <div class="pw-wrap">
            <input class="form-control" id="reg_password" name="password"
                   type="password" placeholder="Min 8 characters" required>
            <button type="button" class="toggle-password" data-target="reg_password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
        <div class="form-group">
          <label>Confirm Password</label>
          <div class="pw-wrap">
            <input class="form-control" id="reg_confirm" name="confirm"
                   type="password" placeholder="Repeat password" required>
            <button type="button" class="toggle-password" data-target="reg_confirm">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
      </div>
      <button class="btn btn-primary btn-full" type="submit">Create Account</button>
    </form>
    <p class="text-center mt-2 text-muted">
      Already have an account? <a href="<?= SITE_URL ?>/pages/login.php" style="color:var(--amber);">Login</a>
    </p>
    <p class="text-center mt-2 text-muted" style="font-size:.75rem;">
      &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD
    </p>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
