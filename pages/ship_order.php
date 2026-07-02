<?php
require_once __DIR__.'/../includes/config.php';
requireLogin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM orders WHERE id=? AND seller_id=?');
$stmt->execute([$id, $_SESSION['user_id']]);
if ($stmt->fetch()) {
    $db->prepare("UPDATE orders SET order_status='shipped' WHERE id=?")->execute([$id]);
    flashSet('success','Order marked as shipped!');
} else {
    flashSet('danger','Order not found.');
}
redirect(SITE_URL.'/pages/orders.php');
