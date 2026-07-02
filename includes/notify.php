<?php
// ============================================================
//  Hive Notification Helper
//  © DataHive Technologies (PTY) LTD
//  Include via: require_once __DIR__.'/../includes/notify.php';
// ============================================================

// Send a notification to any user
function notify(int $userId, string $type, string $title, string $message, string $link = ''): void {
    $db = getDB();
    $db->prepare(
        "INSERT INTO notifications (user_id, type, title, message, link)
         VALUES (?, ?, ?, ?, ?)"
    )->execute([$userId, $type, $title, $message, $link ?: null]);
}

// Get admin user IDs (notify all admins)
function notifyAdmins(string $type, string $title, string $message, string $link = ''): void {
    $db    = getDB();
    $admins = $db->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
    foreach ($admins as $a) {
        notify((int)$a['id'], $type, $title, $message, $link);
    }
}

// Count unread notifications for current user
function unreadCount(): int {
    if (!isLoggedIn()) return 0;
    $stmt = getDB()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    return (int)$stmt->fetchColumn();
}

// Mark all as read for current user
function markAllRead(): void {
    if (!isLoggedIn()) return;
    getDB()->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")
           ->execute([$_SESSION['user_id']]);
}
