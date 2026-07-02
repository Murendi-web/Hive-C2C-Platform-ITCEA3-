<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
// ============================================================
//  Hive C2C Platform
//  © 2025 DataHive Technologies (PTY) LTD
//  All Rights Reserved. Unauthorised use is prohibited.
// ============================================================

define('DB_HOST', 'sql200.infinityfree.com'); 
define('DB_NAME', 'if0_42168778_hive');       
define('DB_USER', 'if0_42168778');            
define('DB_PASS', 'IlyXE48sdhU');

define('SITE_URL',  'http://hivesa.site.je');
define('SITE_NAME', 'Hive');
define('COMPANY',   'DataHive Technologies (PTY) LTD');

define('PAYFAST_MERCHANT_ID',  '10000100');
define('PAYFAST_MERCHANT_KEY', '46f0cd694581a');
define('PAYFAST_PASSPHRASE',   '');
define('PAYFAST_SANDBOX',      true);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:2rem;color:#d94040;">
                <strong>Database Error:</strong> Could not connect to MySQL.<br>
                Make sure XAMPP is running and the database <code>hive_db</code> has been imported.<br>
                <small>'.$e->getMessage().'</small></div>');
        }
    }
    return $pdo;
}

function isLoggedIn(): bool { return isset($_SESSION['user_id']); }

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    $stmt = getDB()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function redirect(string $url): void { header('Location: '.$url); exit; }
function e(string $str): string { return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8'); }
function sanitize(string $str): string { return e($str); }
function formatZAR(float $n): string { return 'R '.number_format($n, 2); }
function requireLogin(): void { if (!isLoggedIn()) redirect(SITE_URL.'/pages/login.php'); }
function requireAdmin(): void {
    requireLogin();
    $u = currentUser();
    if (!$u || $u['role'] !== 'admin') redirect(SITE_URL.'/index.php');
}

function flashSet(string $type, string $msg): void { $_SESSION['flash'] = compact('type','msg'); }
function flashGet(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f;
}
function flashHtml(): string {
    $f = flashGet();
    if (!$f) return '';
    $icon = $f['type'] === 'success' ? 'check-circle' : 'exclamation-circle';
    return '<div class="alert alert-'.$f['type'].'" data-auto-dismiss><i class="fas fa-'.$icon.'"></i> '.e($f['msg']).'</div>';
}
