<?php
require_once __DIR__.'/../includes/config.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$cur = $db->prepare('SELECT is_verified FROM users WHERE id=?');
$cur->execute([$id]);
$row = $cur->fetch();
if ($row) {
    $db->prepare('UPDATE users SET is_verified=? WHERE id=?')->execute([($row['is_verified']?0:1), $id]);
    flashSet('success','User verification updated.');
} else { flashSet('danger','User not found.'); }
redirect(SITE_URL.'/admin/index.php');
