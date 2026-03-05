<?php
// ═══════════════════════════════════════════════════
//  config/db.php  —  DATABASE CONFIGURATION
// ═══════════════════════════════════════════════════

define('DB_HOST', 'localhost');
define('DB_NAME', 'u309611931_shivolution_db');
define('DB_USER', 'u309611931_shivolution_us');
define('DB_PASS', 'Shiv@2025#Secure');
define('SITE_URL', 'https://shivolution.world');
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/uploads/');
define('ADMIN_EMAIL_FROM', 'himanshutiwari8368738010@gmail.com'); // ya koi bhi email
define('ADMIN_EMAIL_NAME', 'Shivolution Admin');
define('UPLOAD_URL',  SITE_URL . '/uploads/');

// ── Session (safe — double start nahi hogi) ────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── PDO Connection ─────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    echo '<!DOCTYPE html><html><head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>DB Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{background:#0b0c0e;color:#e8ecf0;font-family:sans-serif;
             display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}
        .box{background:#131519;border:1px solid rgba(239,68,68,0.3);
             border-radius:16px;padding:36px;max-width:580px;width:100%}
        code{background:#1a1d23;padding:2px 8px;border-radius:5px;color:#f87171;font-size:13px}
        .err{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);
             border-radius:10px;padding:14px;margin:16px 0;font-size:13px;color:#f87171}
        li{font-size:13px;color:#9ca3af;margin-bottom:5px;line-height:1.7}
        h5{color:#fbbf24;font-size:14px;margin-bottom:10px}
    </style></head><body>
    <div class="box">
        <h2 style="color:#f87171;margin-bottom:8px">❌ Database Connection Failed</h2>
        <p style="color:#9ca3af;font-size:14px">
            <code>config/db.php</code> mein credentials galat hain ya database exist nahi karta.
        </p>
        <div class="err"><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>
        <div style="background:#1a1d23;border-radius:10px;padding:16px">
            <h5>✅ Ye karo:</h5>
            <ol>
                <li>Hostinger hPanel → <strong>MySQL Databases</strong> open karo</li>
                <li>Exact <strong>Database Name</strong> aur <strong>Username</strong> copy karo</li>
                <li>File Manager → <code>public_html/config/db.php</code> edit karo</li>
                <li><code>DB_NAME</code> aur <code>DB_USER</code> update karo</li>
            </ol>
        </div>
    </div></body></html>';
    exit;
}

// ── Auth Helpers ───────────────────────────────────
function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function requireAdminLogin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}

// ── Flash Messages ─────────────────────────────────
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
?>