<?php
require_once __DIR__.'/../includes/config.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$chk = $db->prepare("SELECT role FROM users WHERE id=?");
$chk->execute([$id]);
$u = $chk->fetch();
if ($u && $u['role'] !== 'admin') {
    $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    flashSet('success','User deleted.');
} else { flashSet('danger','Cannot delete admin or user not found.'); }
redirect(SITE_URL.'/admin/index.php');
