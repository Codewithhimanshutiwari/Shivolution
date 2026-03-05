<?php
// ════════════════════════════════════════════════════
//  admin/forgot-password.php  —  STEP 1
// ════════════════════════════════════════════════════
require_once '../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isAdminLoggedIn()) { header('Location: dashboard.php'); exit; }

// Ensure OTP columns exist
try {
    $pdo->exec("ALTER TABLE admin_users
        ADD COLUMN IF NOT EXISTS otp_code    VARCHAR(10)  DEFAULT NULL,
        ADD COLUMN IF NOT EXISTS otp_expires DATETIME     DEFAULT NULL,
        ADD COLUMN IF NOT EXISTS otp_tries   TINYINT      DEFAULT 0");
} catch(Exception $e) {}

// ── Email Sender ──────────────────────────────────────
function sendOtpEmail(string $to, string $otp, string $username): bool {
    $from_email = defined('ADMIN_EMAIL_FROM') ? ADMIN_EMAIL_FROM : 'no-reply@shivolution.world';
    $from_name  = defined('ADMIN_EMAIL_NAME') ? ADMIN_EMAIL_NAME : 'Shivolution Admin';

    $subject = "=?UTF-8?B?" . base64_encode("Shivolution Admin — OTP: $otp") . "?=";
    $body =
"Namaste $username,

Aapka Password Reset OTP Code hai:

    ► $otp ◄

Yeh code 10 minutes mein expire ho jayega.
Agar aapne request nahi ki toh is email ko ignore karein.

— $from_name
https://shivolution.world";

    $headers  = "From: {$from_name} <{$from_email}>\r\n";
    $headers .= "Reply-To: {$from_email}\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    return @mail($to, $subject, $body, $headers);
}

// ── Form Handler ──────────────────────────────────────
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');

    if (!$username)
        $error = 'Admin username daalo.';
    elseif (!$email)
        $error = 'Email address daalo.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $error = 'Valid email address daalo.';
    else {
        $stmt = $pdo->prepare("SELECT id, username FROM admin_users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Yeh username exist nahi karta.';
        } else {
            // ✅ Store OTP as PLAIN TEXT (no bcrypt)
            $otp     = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expires = date('Y-m-d H:i:s', time() + 600);

            $pdo->prepare(
                "UPDATE admin_users SET otp_code=?, otp_expires=?, otp_tries=0 WHERE id=?"
            )->execute([$otp, $expires, $user['id']]);

            $sent = sendOtpEmail($email, $otp, $username);

            $_SESSION['fp_uid']      = $user['id'];
            $_SESSION['fp_uname']    = $username;
            $_SESSION['fp_email']    = $email;
            $_SESSION['fp_sent_ok']  = $sent;
            $_SESSION['fp_otp_show'] = (!$sent) ? $otp : null;
            unset($_SESSION['fp_verified']);

            header('Location: verify-otp.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
    <title>Forgot Password — Shivolution Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg:#0b0c0e;--sur:#131519;--sur2:#1a1d23;
            --b2:rgba(255,255,255,.12);--b1:rgba(255,255,255,.07);
            --acc:#8a9bb0;--tx:#e8ecf0;--mu:#6b7280;
            --ok:#22c55e;--err:#ef4444;--warn:#f59e0b;
        }
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        html,body{min-height:100dvh}
        body{background:var(--bg);font-family:'DM Sans',sans-serif;color:var(--tx);
            display:flex;flex-direction:column;align-items:center;justify-content:center;
            padding:20px 16px;-webkit-tap-highlight-color:transparent}
        body::before{content:'';position:fixed;inset:0;pointer-events:none;z-index:0;
            background:linear-gradient(rgba(255,255,255,.015) 1px,transparent 1px),
                        linear-gradient(90deg,rgba(255,255,255,.015) 1px,transparent 1px);
            background-size:40px 40px}
        .wrap{width:100%;max-width:440px;position:relative;z-index:1}
        .card{background:var(--sur);border:1px solid var(--b2);border-radius:20px;
            padding:36px 32px;box-shadow:0 30px 80px rgba(0,0,0,.5)}

        .steps{display:flex;margin-bottom:28px}
        .si{display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;position:relative}
        .si:not(:last-child)::after{content:'';position:absolute;top:15px;
            left:calc(50% + 18px);right:calc(-50% + 18px);height:1px;background:var(--b2);z-index:0}
        .sc{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;
            justify-content:center;font-size:12px;font-weight:700;z-index:1;
            border:2px solid var(--b2);background:var(--sur2);color:var(--mu)}
        .sc.a{border-color:var(--acc);background:rgba(138,155,176,.15);color:var(--tx)}
        .sc.d{border-color:var(--ok);background:rgba(34,197,94,.15);color:var(--ok)}
        .sl{font-size:10px;color:var(--mu);white-space:nowrap}
        .si.a .sl{color:var(--tx)}

        .ibox{width:56px;height:56px;border-radius:16px;margin:0 auto 16px;
            display:flex;align-items:center;justify-content:center;font-size:22px;
            background:rgba(96,165,250,.1);border:1px solid rgba(96,165,250,.2);color:#60a5fa}
        .ttl{font-family:'Rajdhani',sans-serif;font-size:22px;font-weight:700;
            text-align:center;margin-bottom:4px}
        .sub{text-align:center;font-size:12.5px;color:var(--mu);margin-bottom:22px;line-height:1.6}

        .errmsg{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);
            border-radius:9px;padding:11px 14px;color:#f87171;font-size:13px;
            display:flex;gap:8px;align-items:flex-start;margin-bottom:16px;animation:fu .3s ease}
        .errmsg i{flex-shrink:0;margin-top:1px}
        @keyframes fu{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:none}}

        .lbl{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
            color:var(--mu);margin-bottom:6px;display:block}
        .iw{position:relative}
        .ii{position:absolute;left:13px;top:50%;transform:translateY(-50%);
            font-size:14px;color:var(--mu);pointer-events:none;transition:color .2s}
        .iw:focus-within .ii{color:var(--acc)}
        .fc{background:var(--sur2)!important;border:1px solid var(--b2)!important;
            color:var(--tx)!important;border-radius:10px!important;
            padding:11px 16px 11px 40px!important;font-size:14px;width:100%;
            min-height:46px;-webkit-appearance:none;transition:border-color .2s,box-shadow .2s}
        .fc::placeholder{color:var(--mu)!important}
        .fc:focus{outline:none!important;border-color:var(--acc)!important;
            box-shadow:0 0 0 3px rgba(138,155,176,.18)!important}
        .fc.err{border-color:rgba(239,68,68,.5)!important;
            box-shadow:0 0 0 3px rgba(239,68,68,.12)!important}

        .sbtn{width:100%;padding:12px;margin-top:20px;
            background:linear-gradient(135deg,#60a5fa,#3b82f6);
            border:none;border-radius:10px;color:#fff;font-size:15px;font-weight:600;
            cursor:pointer;min-height:48px;display:flex;align-items:center;
            justify-content:center;gap:8px;transition:all .22s;touch-action:manipulation}
        .sbtn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(59,130,246,.35)}

        hr{border:none;border-top:1px solid var(--b1);margin:20px 0}
        .hint{text-align:center;font-size:11.5px;color:var(--mu);line-height:1.9}
        .back{text-align:center;margin-top:18px}
        .back a{color:var(--mu);text-decoration:none;font-size:12.5px;
            display:inline-flex;align-items:center;gap:6px;padding:8px 0}
        .back a:hover{color:var(--tx)}
        @media(max-width:480px){.card{padding:26px 20px;border-radius:16px}}
    </style>
</head>
<body>
<div class="wrap">
<div class="card">

    <div class="steps">
        <div class="si a"><div class="sc a">1</div><div class="sl">Details</div></div>
        <div class="si">   <div class="sc">2</div> <div class="sl">OTP</div></div>
        <div class="si">   <div class="sc">3</div> <div class="sl">New Pass</div></div>
    </div>

    <div class="ibox"><i class="fas fa-key"></i></div>
    <h1 class="ttl">Forgot Password?</h1>
    <p class="sub">Username aur email daalo.<br>Aapke email pe OTP bheja jayega.</p>

    <?php if ($error): ?>
    <div class="errmsg">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="fpForm" novalidate autocomplete="off">
        <div class="mb-3">
            <label class="lbl">Admin Username</label>
            <div class="iw">
                <i class="fas fa-user ii"></i>
                <input type="text" name="username"
                       class="fc <?= $error ? 'err' : '' ?>"
                       placeholder="admin username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       autocomplete="off" autocapitalize="none"
                       spellcheck="false" required autofocus>
            </div>
        </div>

        <div>
            <label class="lbl">Email Address</label>
            <div class="iw">
                <i class="fas fa-envelope ii"></i>
                <input type="email" name="email"
                       class="fc <?= $error ? 'err' : '' ?>"
                       placeholder="aapka@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       autocomplete="off" inputmode="email"
                       spellcheck="false" required>
            </div>
        </div>

        <button type="submit" class="sbtn" id="sbtn">
            <i class="fas fa-paper-plane"></i>
            <span id="stxt">Email pe OTP Bhejo</span>
        </button>
    </form>

    <hr>
    <div class="hint">
        <i class="fas fa-clock" style="color:var(--warn)"></i>
        OTP <strong style="color:var(--tx)">10 minutes</strong> valid &nbsp;·&nbsp;
        <i class="fas fa-envelope" style="color:#60a5fa"></i>
        Spam folder bhi check karo
    </div>
</div>
<div class="back">
    <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
</div>
</div>
<script>
document.getElementById('fpForm').addEventListener('submit', function() {
    const b = document.getElementById('sbtn');
    b.style.opacity = '.65';
    b.style.pointerEvents = 'none';
    document.getElementById('stxt').textContent = 'Bhej rahe hain…';
});
</script>
</body>
</html>