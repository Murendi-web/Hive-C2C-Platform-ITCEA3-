<?php
// © DataHive Technologies (PTY) LTD
if (!defined('SITE_URL')) require_once __DIR__.'/config.php';
if (file_exists(__DIR__.'/notify.php')) require_once __DIR__.'/notify.php';
$user   = currentUser();
$unread = isLoggedIn() ? unreadCount() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle).' – ' : '' ?>Hive | DataHive Technologies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <a class="brand" href="<?= SITE_URL ?>/index.php"><span class="brand-hex">⬡</span> Hive</a>

  <div class="nav-search">
    <form action="<?= SITE_URL ?>/pages/listings.php" method="GET">
      <input type="text" name="q" placeholder="Search listings…"
             value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>">
      <button type="submit"><i class="fas fa-search"></i></button>
    </form>
  </div>

  <div class="nav-links">
    <a href="<?= SITE_URL ?>/pages/listings.php">Browse</a>
    <a href="<?= SITE_URL ?>/pages/contact.php">Contact</a>

    <?php if ($user): ?>
      <!-- Notification bell -->
      <a href="<?= SITE_URL ?>/pages/notifications.php"
         style="position:relative;color:#ccc;font-size:1.1rem;line-height:1;">
        <i class="fas fa-bell"></i>
        <?php if ($unread > 0): ?>
        <span style="position:absolute;top:-6px;right:-8px;background:var(--danger);
                     color:#fff;border-radius:999px;font-size:.65rem;font-weight:700;
                     padding:.1rem .35rem;font-family:'Syne',sans-serif;min-width:16px;
                     text-align:center;line-height:1.4;">
          <?= $unread > 9 ? '9+' : $unread ?>
        </span>
        <?php endif; ?>
      </a>

      <a href="<?= SITE_URL ?>/pages/sell.php" class="btn-sell">+ Sell</a>

      <div class="nav-avatar-wrap">
        <img src="<?= SITE_URL ?>/assets/img/avatar.png" class="nav-avatar"
             alt="<?= e($user['username']) ?>">
        <div class="nav-dropdown">
          <a href="<?= SITE_URL ?>/pages/dashboard.php">
            <i class="fas fa-th-large"></i> Dashboard
          </a>
          <a href="<?= SITE_URL ?>/pages/wallet.php">
            <i class="fas fa-wallet"></i> My Wallet
            <?php
            $wStmt = $db->prepare('SELECT wallet_balance FROM users WHERE id=?');
            $wStmt->execute([$user['id']]);
            $wBal = (float)$wStmt->fetchColumn();
            if ($wBal > 0): ?>
            <span style="margin-left:auto;font-size:.74rem;color:var(--success);font-weight:700;">
              <?= formatZAR($wBal) ?>
            </span>
            <?php endif; ?>
          </a>
          <a href="<?= SITE_URL ?>/pages/orders.php">
            <i class="fas fa-box"></i> My Orders
          </a>
          <a href="<?= SITE_URL ?>/pages/notifications.php">
            <i class="fas fa-bell"></i> Notifications
            <?php if ($unread > 0): ?>
            <span style="margin-left:auto;background:var(--danger);color:#fff;
                         border-radius:999px;font-size:.7rem;padding:.1rem .4rem;font-weight:700;">
              <?= $unread ?>
            </span>
            <?php endif; ?>
          </a>
          <?php if ($user['role'] === 'admin'): ?>
          <a href="<?= SITE_URL ?>/admin/index.php">
            <i class="fas fa-shield-alt"></i> Admin Panel
          </a>
          <?php endif; ?>
          <a href="<?= SITE_URL ?>/pages/logout.php" class="danger">
            <i class="fas fa-sign-out-alt"></i> Logout
          </a>
        </div>
      </div>

    <?php else: ?>
      <a href="<?= SITE_URL ?>/pages/login.php">Login</a>
      <a href="<?= SITE_URL ?>/pages/register.php" class="btn-register">Join Hive</a>
    <?php endif; ?>
  </div>
</nav>
