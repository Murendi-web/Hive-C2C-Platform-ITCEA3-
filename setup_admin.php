<?php
// © DataHive Technologies (PTY) LTD
// ── ADMIN SETUP SCRIPT ───────────────────────────────────────
// Run this ONCE at: http://localhost/hive/setup_admin.php
// Delete this file after running it.
// ─────────────────────────────────────────────────────────────
require_once __DIR__.'/includes/config.php';

$password  = 'Admin@1234';
$hash      = password_hash($password, PASSWORD_BCRYPT);
$db        = getDB();

// Upsert admin account
$check = $db->prepare("SELECT id FROM users WHERE email = 'admin@hive.co.za'");
$check->execute();
$existing = $check->fetch();

if ($existing) {
    $stmt = $db->prepare("UPDATE users SET password = ?, role = 'admin', is_verified = 1 WHERE email = 'admin@hive.co.za'");
    $stmt->execute([$hash]);
    $action = 'updated';
} else {
    $stmt = $db->prepare(
        "INSERT INTO users (username, email, password, full_name, role, is_verified)
         VALUES ('hivadmin', 'admin@hive.co.za', ?, 'Hive Administrator', 'admin', 1)"
    );
    $stmt->execute([$hash]);
    $action = 'created';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Hive Admin Setup</title>
<style>
  body { font-family: sans-serif; background: #1a1a1a; color: #fff; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
  .box { background: #2c2c2c; border-radius: 12px; padding: 2.5rem; max-width: 480px; width: 100%; text-align: center; }
  .icon { font-size: 3rem; margin-bottom: 1rem; }
  h1 { color: #F5A623; font-size: 1.5rem; margin-bottom: 1rem; }
  .cred { background: #1a1a1a; border-radius: 8px; padding: 1rem; margin: 1.2rem 0; text-align: left; font-family: monospace; font-size: .95rem; line-height: 1.8; }
  .cred span { color: #F5A623; }
  .warn { background: #d94040; border-radius: 8px; padding: .8rem 1rem; font-size: .88rem; margin-top: 1rem; }
  a { color: #F5A623; }
</style>
</head>
<body>
<div class="box">
  <div class="icon"></div>
  <h1>Admin Account <?= $action === 'created' ? 'Created' : 'Updated' ?> Successfully</h1>
  <div class="cred">
    <span>Email:</span> admin@hive.co.za<br>
    <span>Password:</span> Admin@1234<br>
    <span>Role:</span> Administrator<br>
    <span>Hash verified:</span> <?= password_verify($password, $hash) ? ' OK' : ' FAIL' ?>
  </div>
  <p>You can now <a href="<?= SITE_URL ?>/pages/login.php">login here</a> with the credentials above.</p>
  <div class="warn">
    ⚠️ <strong>Delete this file immediately after use.</strong><br>
    Remove <code>setup_admin.php</code> from your project folder for security.
  </div>
</div>
</body>
</html>
