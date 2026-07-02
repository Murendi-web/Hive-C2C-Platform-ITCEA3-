<?php
// © DataHive Technologies (PTY) LTD – Forgot Password
require_once __DIR__.'/../includes/config.php';
$pageTitle = 'Forgot Password';
$db = getDB();
$success = false;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $db->prepare("SELECT id, full_name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate secure token
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Store token in DB
            // Check if column exists, if not create a simple tokens table
            try {
                $db->prepare(
                    "INSERT INTO password_resets (user_id, token, expires_at)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE token = ?, expires_at = ?"
                )->execute([$user['id'], $token, $expires, $token, $expires]);
            } catch (PDOException $e) {
                // Table might not exist — create it
                $db->exec(
                    "CREATE TABLE IF NOT EXISTS password_resets (
                        id         INT AUTO_INCREMENT PRIMARY KEY,
                        user_id    INT         NOT NULL UNIQUE,
                        token      VARCHAR(64) NOT NULL,
                        expires_at TIMESTAMP   NOT NULL,
                        created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                    ) ENGINE=InnoDB"
                );
                $db->prepare(
                    "INSERT INTO password_resets (user_id, token, expires_at)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE token = ?, expires_at = ?"
                )->execute([$user['id'], $token, $expires, $token, $expires]);
            }

            $resetUrl = SITE_URL.'/pages/reset_password.php?token='.$token;

            // Send email
            $subject  = 'Hive — Reset Your Password';
            $headers  = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: Hive | DataHive Technologies <noreply@hive.co.za>\r\n";
            $body = '
            <div style="font-family:Arial,sans-serif;background:#F0EDE8;padding:32px;">
              <div style="max-width:500px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;">
                <div style="background:#1A1A1A;padding:24px;text-align:center;">
                  <span style="font-size:24px;font-weight:800;color:#F5A623;">⬡ Hive</span>
                </div>
                <div style="padding:32px;">
                  <h2 style="color:#1A1A1A;">Reset Your Password</h2>
                  <p style="color:#555;">Hi '.$user['full_name'].', we received a request to reset your Hive password.</p>
                  <div style="text-align:center;margin:24px 0;">
                    <a href="'.$resetUrl.'"
                       style="background:#F5A623;color:#1A1A1A;font-weight:700;padding:14px 32px;
                              border-radius:8px;text-decoration:none;font-size:15px;">
                      Reset My Password
                    </a>
                  </div>
                  <p style="color:#8C8C8C;font-size:13px;">
                    This link expires in <strong>1 hour</strong>. If you did not request this,
                    ignore this email — your account is safe.
                  </p>
                  <p style="color:#8C8C8C;font-size:12px;margin-top:16px;">
                    Or copy this link: <br><a href="'.$resetUrl.'" style="color:#F5A623;">'.$resetUrl.'</a>
                  </p>
                </div>
                <div style="background:#2C2C2C;padding:16px;text-align:center;">
                  <p style="color:#888;font-size:12px;margin:0;">
                    &copy; '.date('Y').' DataHive Technologies (PTY) LTD
                  </p>
                </div>
              </div>
            </div>';

            @mail($email, $subject, $body, $headers);
        }
        // Always show success (don't reveal if email exists)
        $success = true;
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-logo">⬡ Hive</div>
    <h2 style="text-align:center;font-size:1.3rem;margin-bottom:.5rem;">Forgot Password</h2>
    <p class="text-muted text-center mb-3" style="font-size:.88rem;">
      Enter your email and we'll send you a reset link.
    </p>

    <?php if ($success): ?>
      <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        If that email is registered, a reset link has been sent. Check your inbox.
      </div>
      <p class="text-center mt-2">
        <a href="<?= SITE_URL ?>/pages/login.php" style="color:var(--amber);">
          Back to Login
        </a>
      </p>
    <?php else: ?>
      <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($error) ?></div>
      <?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label>Email Address</label>
          <input class="form-control" name="email" type="email"
                 placeholder="you@email.co.za"
                 value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
        </div>
        <button class="btn btn-primary btn-full" type="submit">
          <i class="fas fa-paper-plane"></i> Send Reset Link
        </button>
      </form>
      <p class="text-center mt-2 text-muted">
        Remembered it? <a href="<?= SITE_URL ?>/pages/login.php" style="color:var(--amber);">Login</a>
      </p>
    <?php endif; ?>

    <p class="text-center mt-2 text-muted" style="font-size:.75rem;">
      &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD
    </p>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
