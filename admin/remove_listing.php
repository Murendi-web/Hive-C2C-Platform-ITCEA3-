<?php
require_once __DIR__.'/../includes/config.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$db->prepare("UPDATE listings SET status='removed' WHERE id=?")->execute([$id]);
flashSet('success','Listing removed.');
redirect(SITE_URL.'/admin/index.php');
