<?php
// ════════════════════════════════════════════════════
//  admin/verify-otp.php  —  STEP 2
// ════════════════════════════════════════════════════
require_once '../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isAdminLoggedIn()) { header('Location: dashboard.php'); exit; }

if (empty($_SESSION['fp_uid'])) {
    header('Location: forgot-password.php'); exit;
}

$uid       = $_SESSION['fp_uid'];
$email     = $_SESSION['fp_email']    ?? '';
$sent_ok   = $_SESSION['fp_sent_ok']  ?? false;
$otp_show  = $_SESSION['fp_otp_show'] ?? null;
$error     = '';
$MAX_TRIES = 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered = preg_replace('/\D/', '', $_POST['otp_full'] ?? '');

    if (strlen($entered) !== 6) {
        $error = 'Poora 6-digit OTP daalo.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT otp_code, otp_expires, otp_tries FROM admin_users WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$uid]);
        $row = $stmt->fetch();

        if (!$row || !$row['otp_code']) {
            $error = 'OTP expire ho gaya. Dobara request karo.';
        } elseif ($row['otp_tries'] >= $MAX_TRIES) {
            $error = 'Bahut zyada galat tries. Dobara OTP request karo.';
        } elseif (strtotime($row['otp_expires']) < time()) {
            $error = 'OTP expire ho gaya (10 min). Dobara request karo.';
            $pdo->prepare("UPDATE admin_users SET otp_code=NULL WHERE id=?")->execute([$uid]);
        } elseif (trim($row['otp_code']) !== $entered) {
            // ✅ FIXED: plain text direct comparison — no bcrypt
            $pdo->prepare(
                "UPDATE admin_users SET otp_tries = otp_tries + 1 WHERE id = ?"
            )->execute([$uid]);
            $tries_left = $MAX_TRIES - ($row['otp_tries'] + 1);
            $error = "Galat OTP! " . max(0, $tries_left) . " attempts baaki hain.";
        } else {
            // ✅ OTP correct!
            $pdo->prepare(
                "UPDATE admin_users SET otp_code=NULL, otp_tries=0 WHERE id=?"
            )->execute([$uid]);
            $_SESSION['fp_verified'] = true;
            header('Location: reset-password.php');
            exit;
        }
    }
}

function maskEmail(string $e): string {
    $parts = explode('@', $e);
    if (count($parts) < 2) return $e;
    [$local, $domain] = $parts;
    $masked = substr($local, 0, min(2, strlen($local))) . str_repeat('*', max(3, strlen($local) - 2));
    return $masked . '@' . $domain;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
    <title>Verify OTP — Shivolution Admin</title>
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
            left:calc(50% + 18px);right:calc(-50% + 18px);height:1px;z-index:0}
        .si.d:not(:last-child)::after{background:rgba(34,197,94,.35)}
        .si:not(.d):not(:last-child)::after{background:var(--b2)}
        .sc{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;
            justify-content:center;font-size:12px;font-weight:700;z-index:1;
            border:2px solid var(--b2);background:var(--sur2);color:var(--mu)}
        .sc.a{border-color:var(--acc);background:rgba(138,155,176,.15);color:var(--tx)}
        .sc.d{border-color:var(--ok);background:rgba(34,197,94,.15);color:var(--ok)}
        .sl{font-size:10px;color:var(--mu);white-space:nowrap}
        .si.a .sl,.si.d .sl{color:var(--tx)}

        .ibox{width:56px;height:56px;border-radius:16px;margin:0 auto 16px;
            display:flex;align-items:center;justify-content:center;font-size:22px;
            background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.2);color:var(--ok)}
        .ttl{font-family:'Rajdhani',sans-serif;font-size:22px;font-weight:700;
            text-align:center;margin-bottom:4px}
        .sub{text-align:center;font-size:12.5px;color:var(--mu);margin-bottom:20px;line-height:1.6}

        .ebadge{background:rgba(96,165,250,.08);border:1px solid rgba(96,165,250,.2);
            border-radius:9px;padding:10px 14px;margin-bottom:18px;
            display:flex;align-items:center;gap:9px;font-size:13px;color:#93c5fd}
        .ebadge i{flex-shrink:0;font-size:16px}
        .ebadge strong{color:var(--tx)}

        .otpshow{background:rgba(245,158,11,.07);border:1px solid rgba(245,158,11,.25);
            border-radius:10px;padding:14px 16px;margin-bottom:18px;text-align:center}
        .otpshow .lbl2{font-size:10px;font-weight:700;text-transform:uppercase;
            letter-spacing:.6px;color:var(--warn);margin-bottom:6px}
        .otpshow .ocode{font-family:'Rajdhani',sans-serif;font-size:38px;font-weight:700;
            color:var(--warn);letter-spacing:8px;cursor:pointer;user-select:all}
        .otpshow .hint2{font-size:10.5px;color:var(--mu);margin-top:4px}

        .errmsg{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);
            border-radius:9px;padding:11px 14px;color:#f87171;font-size:13px;
            display:flex;gap:8px;align-items:flex-start;margin-bottom:16px;animation:fu .3s ease}
        .errmsg i{flex-shrink:0;margin-top:1px}
        @keyframes fu{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:none}}

        .otp-row{display:flex;gap:8px;justify-content:center;margin-bottom:20px}
        .otp-box{width:48px;height:56px;background:var(--sur2);border:2px solid var(--b2);
            border-radius:10px;font-size:22px;font-weight:700;text-align:center;
            color:var(--tx);outline:none;transition:border-color .2s,box-shadow .2s;
            -webkit-appearance:none;caret-color:transparent}
        .otp-box:focus{border-color:var(--acc);box-shadow:0 0 0 3px rgba(138,155,176,.18)}
        .otp-box.filled{border-color:rgba(34,197,94,.4);background:rgba(34,197,94,.06)}
        .otp-box.err{border-color:rgba(239,68,68,.5)!important;
            box-shadow:0 0 0 3px rgba(239,68,68,.12)!important;animation:shake .3s ease}
        @keyframes shake{0%,100%{transform:none}25%{transform:translateX(-4px)}75%{transform:translateX(4px)}}

        .sbtn{width:100%;padding:12px;background:linear-gradient(135deg,#22c55e,#16a34a);
            border:none;border-radius:10px;color:#fff;font-size:15px;font-weight:600;
            cursor:pointer;min-height:48px;display:flex;align-items:center;
            justify-content:center;gap:8px;transition:all .22s;touch-action:manipulation}
        .sbtn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(34,197,94,.35)}
        .sbtn:disabled{opacity:.5;pointer-events:none}

        .timer-row{display:flex;align-items:center;justify-content:space-between;
            margin-top:16px;font-size:12px;color:var(--mu)}
        .timer{font-weight:700;color:var(--ok);font-variant-numeric:tabular-nums}
        .timer.red{color:var(--err)}
        .resend-btn{background:none;border:none;color:#60a5fa;font-size:12px;
            font-weight:600;cursor:pointer;padding:0;transition:color .2s}
        .resend-btn:hover{color:#93c5fd}
        .resend-btn:disabled{color:var(--mu);cursor:default}

        hr{border:none;border-top:1px solid var(--b1);margin:18px 0}
        .back{text-align:center;margin-top:18px}
        .back a{color:var(--mu);text-decoration:none;font-size:12.5px;
            display:inline-flex;align-items:center;gap:6px;padding:8px 0}
        .back a:hover{color:var(--tx)}
        @media(max-width:480px){.card{padding:26px 20px}.otp-box{width:42px;height:50px;font-size:20px}}
        @media(max-width:360px){.otp-box{width:36px;height:46px;font-size:18px}}
    </style>
</head>
<body>
<div class="wrap">
<div class="card">

    <div class="steps">
        <div class="si d"><div class="sc d"><i class="fas fa-check" style="font-size:10px"></i></div><div class="sl">Details</div></div>
        <div class="si a"><div class="sc a">2</div><div class="sl">OTP</div></div>
        <div class="si">  <div class="sc">3</div><div class="sl">New Pass</div></div>
    </div>

    <div class="ibox"><i class="fas fa-shield-halved"></i></div>
    <h1 class="ttl">OTP Verify Karo</h1>
    <p class="sub">6-digit code type karo jo email pe aaya hai.</p>

    <?php if ($email): ?>
    <div class="ebadge">
        <i class="fas fa-envelope"></i>
        <div>OTP bheja gaya: <strong><?= htmlspecialchars(maskEmail($email)) ?></strong>
            <?php if (!$sent_ok): ?>
            <br><span style="color:var(--warn);font-size:11px">⚠ Mail send nahi hua — neeche OTP dekho</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($otp_show): ?>
    <div class="otpshow">
        <div class="lbl2"><i class="fas fa-triangle-exclamation"></i> Mail fail — Yahan OTP hai</div>
        <div class="ocode" onclick="autoFill('<?= htmlspecialchars($otp_show) ?>')" title="Click to auto-fill">
            <?= chunk_split($otp_show, 1, ' ') ?>
        </div>
        <div class="hint2">👆 Click karke auto-fill karo</div>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="errmsg">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="otpForm" novalidate autocomplete="off">
        <input type="hidden" name="otp_full" id="otpFull" value="">

        <div class="otp-row">
            <?php for ($i = 0; $i < 6; $i++): ?>
            <input type="tel" maxlength="1"
                   class="otp-box <?= $error ? 'err' : '' ?>"
                   inputmode="numeric" pattern="[0-9]"
                   data-idx="<?= $i ?>"
                   autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>">
            <?php endfor; ?>
        </div>

        <button type="submit" class="sbtn" id="verifyBtn" disabled>
            <i class="fas fa-check-circle"></i>
            <span>Verify Karo</span>
        </button>
    </form>

    <div class="timer-row">
        <span><i class="fas fa-clock"></i> OTP expire: <span class="timer" id="timer">10:00</span></span>
        <form method="POST" action="forgot-password.php" style="margin:0">
            <input type="hidden" name="username" value="<?= htmlspecialchars($_SESSION['fp_uname'] ?? '') ?>">
            <input type="hidden" name="email"    value="<?= htmlspecialchars($email) ?>">
            <button type="submit" class="resend-btn" id="resendBtn" disabled>
                <i class="fas fa-rotate-right"></i> Resend OTP
            </button>
        </form>
    </div>

    <hr>
    <div style="text-align:center;font-size:11.5px;color:var(--mu)">
        <i class="fas fa-envelope" style="color:#60a5fa"></i>
        Inbox + Spam folder check karo &nbsp;·&nbsp;
        <i class="fas fa-shield" style="color:var(--ok)"></i>
        5 attempts max
    </div>
</div>
<div class="back">
    <a href="forgot-password.php"><i class="fas fa-arrow-left"></i> Wapas jao</a>
</div>
</div>

<script>
const boxes   = Array.from(document.querySelectorAll('.otp-box'));
const btn     = document.getElementById('verifyBtn');
const otpFull = document.getElementById('otpFull');

function syncHidden() {
    const val = boxes.map(b => b.value).join('');
    otpFull.value = val;
    btn.disabled  = val.replace(/\D/g, '').length < 6;
}

boxes.forEach((box, i) => {
    box.addEventListener('focus', () => box.select());

    box.addEventListener('input', () => {
        const v = box.value.replace(/\D/g, '');
        box.value = v ? v[v.length - 1] : '';
        box.classList.toggle('filled', !!box.value);
        box.classList.remove('err');
        if (box.value && i < 5) boxes[i + 1].focus();
        syncHidden();
        if (boxes.every(b => b.value.match(/[0-9]/))) {
            setTimeout(() => document.getElementById('otpForm').submit(), 80);
        }
    });

    box.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !box.value && i > 0) {
            boxes[i - 1].value = '';
            boxes[i - 1].classList.remove('filled');
            boxes[i - 1].focus();
            syncHidden();
        }
        if (e.key === 'ArrowLeft'  && i > 0) boxes[i - 1].focus();
        if (e.key === 'ArrowRight' && i < 5) boxes[i + 1].focus();
    });

    box.addEventListener('paste', e => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData)
                        .getData('text').replace(/\D/g, '');
        text.split('').slice(0, 6).forEach((ch, j) => {
            if (boxes[j]) { boxes[j].value = ch; boxes[j].classList.add('filled'); }
        });
        syncHidden();
        boxes[Math.min(text.length, 5)].focus();
        if (text.length >= 6) {
            setTimeout(() => document.getElementById('otpForm').submit(), 80);
        }
    });
});

boxes[0].focus();

function autoFill(otp) {
    otp.replace(/\D/g, '').split('').slice(0, 6).forEach((ch, i) => {
        if (boxes[i]) { boxes[i].value = ch; boxes[i].classList.add('filled'); }
    });
    syncHidden();
}

let sec = 10 * 60;
const timerEl   = document.getElementById('timer');
const resendBtn = document.getElementById('resendBtn');

const tick = setInterval(() => {
    sec--;
    if (sec <= 0) {
        clearInterval(tick);
        timerEl.textContent = 'Expired';
        timerEl.classList.add('red');
        btn.disabled = true;
        resendBtn.disabled = false;
        return;
    }
    const m = Math.floor(sec / 60);
    const s = sec % 60;
    timerEl.textContent = m + ':' + String(s).padStart(2, '0');
    if (sec <= 60) timerEl.classList.add('red');
    if (sec <= 30) resendBtn.disabled = false;
}, 1000);
</script>
</body>
</html>