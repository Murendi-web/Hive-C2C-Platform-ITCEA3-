<?php
require_once __DIR__.'/../includes/config.php';
requireLogin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("UPDATE listings SET status='removed' WHERE id=? AND seller_id=?");
$stmt->execute([$id, $_SESSION['user_id']]);
flashSet('success','Listing removed.');
redirect(SITE_URL.'/pages/dashboard.php');
