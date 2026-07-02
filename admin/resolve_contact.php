<?php
require_once __DIR__.'/../includes/config.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$db->prepare("UPDATE contact_requests SET status='resolved' WHERE id=?")->execute([$id]);
flashSet('success','Contact request marked as resolved.');
redirect(SITE_URL.'/admin/index.php');
