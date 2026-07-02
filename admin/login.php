<?php
// © DataHive Technologies (PTY) LTD – Admin Login
require_once __DIR__.'/../includes/config.php';

// Already logged in as admin
$u = currentUser();
if ($u && $u['role'] === 'admin') redirect(SITE_URL.'/admin/index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Both fields are required.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['user_id'] = $admin['id'];
            redirect(SITE_URL.'/admin/index.php');
        } else {
            // Small delay to slow brute force
            sleep(1);
            $error = 'Invalid admin credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login – Hive | DataHive Technologies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body style="background:#111;">

<div class="auth-wrap" style="background:#111;">
  <div class="auth-card" style="border:1.5px solid #333;">

    <div style="text-align:center;margin-bottom:1.5rem;">
      <div style="font-family:'Syne',sans-serif;font-size:2rem;font-weight:800;color:var(--amber);">⬡ Hive</div>
      <div style="font-size:.78rem;color:var(--stone);margin-top:.3rem;letter-spacing:.08em;text-transform:uppercase;">
        Admin Control Panel
      </div>
      <div style="margin-top:.4rem;font-size:.75rem;color:#555;">DataHive Technologies (PTY) LTD</div>
    </div>

    <div style="background:#1a1a1a;border-radius:8px;padding:.8rem 1rem;margin-bottom:1.2rem;
                display:flex;align-items:center;gap:.6rem;font-size:.85rem;color:#aaa;">
      <i class="fas fa-shield-alt" style="color:var(--amber);"></i>
      Restricted access. Authorised personnel only.
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label style="color:#aaa;">Admin Email</label>
        <input class="form-control" name="email" type="email"
               placeholder="admin@hive.co.za"
               value="<?= e($_POST['email'] ?? '') ?>"
               style="background:#1a1a1a;border-color:#333;color:#fff;"
               required autofocus>
      </div>

      <div class="form-group">
        <label style="color:#aaa;">Password</label>
        <div class="pw-wrap">
          <input class="form-control" id="admin_password" name="password"
                 type="password" placeholder="Admin password"
                 style="background:#1a1a1a;border-color:#333;color:#fff;"
                 required>
          <button type="button" class="toggle-password" data-target="admin_password">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>

      <button class="btn btn-primary btn-full" type="submit">
        <i class="fas fa-sign-in-alt"></i> Login to Admin Panel
      </button>
    </form>

    <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid #2a2a2a;text-align:center;">
      <a href="<?= SITE_URL ?>/index.php" style="color:var(--stone);font-size:.85rem;">
        <i class="fas fa-arrow-left"></i> Back to Hive
      </a>
    </div>

    <p style="text-align:center;margin-top:1rem;font-size:.72rem;color:#444;">
      &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD
    </p>
  </div>
</div>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
