<?php
// ============================================================
//  Hive Security Layer
//  © DataHive Technologies (PTY) LTD
//  Include this in config.php via: require_once 'security.php'
// ============================================================

// ── Get real IP (handles proxies) ────────────────────────────
function getClientIP(): string {
    $keys = ['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','HTTP_X_REAL_IP','REMOTE_ADDR'];
    foreach ($keys as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

// ── Brute force protection ────────────────────────────────────
// Max 5 failed attempts per IP per 15 minutes
function checkBruteForce(string $email): bool {
    $db  = getDB();
    $ip  = getClientIP();
    $ago = date('Y-m-d H:i:s', strtotime('-15 minutes'));

    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE (ip_address = ? OR email = ?) AND attempted_at > ?"
    );
    $stmt->execute([$ip, $email, $ago]);
    return (int)$stmt->fetchColumn() >= 5;
}

function recordFailedLogin(string $email): void {
    $db = getDB();
    $db->prepare(
        "INSERT INTO login_attempts (ip_address, email) VALUES (?, ?)"
    )->execute([getClientIP(), $email]);
}

function clearLoginAttempts(string $email): void {
    $db = getDB();
    $db->prepare(
        "DELETE FROM login_attempts WHERE email = ? OR ip_address = ?"
    )->execute([$email, getClientIP()]);
}

// ── Audit logger ──────────────────────────────────────────────
function auditLog(string $action, string $description, ?int $userId = null): void {
    $db = getDB();
    $uid = $userId ?? ($_SESSION['user_id'] ?? null);
    $db->prepare(
        "INSERT INTO audit_log (user_id, action, description, ip_address)
         VALUES (?, ?, ?, ?)"
    )->execute([$uid, $action, $description, getClientIP()]);
}

// ── CSRF token ────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="'.csrfToken().'">';
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        auditLog('CSRF_FAIL', 'CSRF token mismatch on '.($_SERVER['REQUEST_URI'] ?? ''));
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem;color:#d94040;">
             <strong>403 – Security Check Failed.</strong><br>
             Please go back and try again.</div>');
    }
}

// ── Rate limiting for withdrawals ─────────────────────────────
// Max 2 withdrawal requests per user per 24 hours
function checkWithdrawalRateLimit(int $userId): bool {
    $db  = getDB();
    $ago = date('Y-m-d H:i:s', strtotime('-24 hours'));
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM withdrawals WHERE user_id = ? AND requested_at > ?"
    );
    $stmt->execute([$userId, $ago]);
    return (int)$stmt->fetchColumn() >= 2;
}

// ── Session security ──────────────────────────────────────────
// Call on every page to detect session hijacking
function validateSession(): void {
    if (!isLoggedIn()) return;

    $currentUA = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $currentIP = getClientIP();

    if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $currentUA) {
        // User agent changed mid-session — possible hijack
        auditLog('SESSION_HIJACK_ATTEMPT', 'UA mismatch: was '.$_SESSION['user_agent'].' now '.$currentUA);
        session_destroy();
        redirect(SITE_URL.'/pages/login.php');
    }

    if (!isset($_SESSION['user_agent'])) {
        $_SESSION['user_agent'] = $currentUA;
        $_SESSION['login_ip']   = $currentIP;
    }

    // Regenerate session ID every 30 minutes to prevent fixation
    if (!isset($_SESSION['last_regenerated'])) {
        $_SESSION['last_regenerated'] = time();
    }
    if (time() - $_SESSION['last_regenerated'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['last_regenerated'] = time();
    }
}
