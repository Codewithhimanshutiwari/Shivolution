<?php
// ════════════════════════════════════════════════════
//  admin/reset-password.php  —  STEP 3
//  Naya password set karo
// ════════════════════════════════════════════════════
require_once '../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isAdminLoggedIn()) { header('Location: dashboard.php'); exit; }

// Guard: OTP verified hona chahiye
if (empty($_SESSION['fp_verified']) || empty($_SESSION['fp_uid'])) {
    header('Location: forgot-password.php'); exit;
}

$uid   = $_SESSION['fp_uid'];
$uname = $_SESSION['fp_uname'] ?? '';
$error = '';
$done  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $np = $_POST['np'] ?? '';
    $cp = $_POST['cp'] ?? '';

    if (strlen($np) < 8) {
        $error = 'Password minimum 8 characters ka hona chahiye.';
    } elseif ($np !== $cp) {
        $error = 'Dono passwords match nahi kar rahe.';
    } else {
        $hash = password_hash($np, PASSWORD_BCRYPT);
        $pdo->prepare(
            "UPDATE admin_users SET password=?, otp_code=NULL, otp_tries=0 WHERE id=?"
        )->execute([$hash, $uid]);

        // Clear session
        foreach (['fp_uid','fp_uname','fp_email','fp_sent_ok','fp_otp_show','fp_verified'] as $k) {
            unset($_SESSION[$k]);
        }
        $done = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
    <title>Reset Password — Shivolution Admin</title>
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

        /* Steps */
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
            background:rgba(138,155,176,.1);border:1px solid rgba(138,155,176,.2);color:var(--acc)}
        .ttl{font-family:'Rajdhani',sans-serif;font-size:22px;font-weight:700;
            text-align:center;margin-bottom:4px}
        .sub{text-align:center;font-size:12.5px;color:var(--mu);margin-bottom:22px;line-height:1.6}

        .errmsg{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);
            border-radius:9px;padding:11px 14px;color:#f87171;font-size:13px;
            display:flex;gap:8px;align-items:flex-start;margin-bottom:16px;
            animation:fu .3s ease}
        .errmsg i{flex-shrink:0;margin-top:1px}
        @keyframes fu{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:none}}

        .lbl{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
            color:var(--mu);margin-bottom:6px;display:block}
        .iw{position:relative}
        .ii{position:absolute;left:13px;top:50%;transform:translateY(-50%);
            font-size:14px;color:var(--mu);pointer-events:none}
        .iw:focus-within .ii{color:var(--acc)}
        .eye{position:absolute;right:0;top:0;bottom:0;width:44px;display:flex;
            align-items:center;justify-content:center;background:none;border:none;
            color:var(--mu);cursor:pointer;font-size:14px;transition:color .18s}
        .eye:hover{color:var(--tx)}
        .fc{background:var(--sur2)!important;border:1px solid var(--b2)!important;
            color:var(--tx)!important;border-radius:10px!important;
            padding:11px 44px 11px 40px!important;font-size:14px;width:100%;
            min-height:46px;-webkit-appearance:none;
            transition:border-color .2s,box-shadow .2s}
        .fc::placeholder{color:var(--mu)!important}
        .fc:focus{outline:none!important;border-color:var(--acc)!important;
            box-shadow:0 0 0 3px rgba(138,155,176,.18)!important}
        .fc.err{border-color:rgba(239,68,68,.5)!important;
            box-shadow:0 0 0 3px rgba(239,68,68,.12)!important}

        /* Strength bar */
        .sbar{height:4px;background:var(--sur2);border-radius:4px;margin-top:8px;overflow:hidden}
        .sfill{height:100%;width:0;border-radius:4px;transition:width .3s,background .3s}
        .slbl{font-size:10.5px;margin-top:4px;min-height:16px;color:var(--mu)}
        .reqs{display:grid;grid-template-columns:1fr 1fr;gap:5px;margin-top:10px}
        .req{font-size:11px;color:var(--mu);display:flex;align-items:center;gap:5px}
        .req i{font-size:10px;width:12px;flex-shrink:0}
        .req.met{color:var(--ok)}
        .match{font-size:11px;margin-top:6px;min-height:16px;display:flex;align-items:center;gap:5px}

        .sbtn{width:100%;padding:12px;margin-top:20px;
            background:linear-gradient(135deg,#8a9bb0,#4a5568);
            border:none;border-radius:10px;color:#fff;font-size:15px;font-weight:600;
            cursor:pointer;min-height:48px;display:flex;align-items:center;
            justify-content:center;gap:8px;transition:all .22s;touch-action:manipulation}
        .sbtn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(0,0,0,.35)}

        /* Success */
        .suc-wrap{text-align:center;padding:8px 0}
        .suc-ring{width:80px;height:80px;border-radius:50%;margin:0 auto 20px;
            background:rgba(34,197,94,.12);border:2px solid rgba(34,197,94,.3);
            display:flex;align-items:center;justify-content:center;font-size:32px;
            color:var(--ok);animation:pop .5s cubic-bezier(.34,1.56,.64,1)}
        @keyframes pop{from{transform:scale(0);opacity:0}to{transform:scale(1);opacity:1}}
        .suc-ttl{font-family:'Rajdhani',sans-serif;font-size:26px;font-weight:700;
            color:var(--ok);margin-bottom:8px}
        .suc-sub{font-size:13px;color:var(--mu);margin-bottom:24px;line-height:1.7}
        .lbtn{display:flex;width:100%;padding:13px;background:linear-gradient(135deg,#22c55e,#16a34a);
            border:none;border-radius:10px;color:#fff;font-size:15px;font-weight:600;
            cursor:pointer;min-height:50px;align-items:center;justify-content:center;
            gap:8px;text-decoration:none;transition:all .22s}
        .lbtn:hover{transform:translateY(-1px);box-shadow:0 8px 28px rgba(34,197,94,.3);color:#fff}

        hr{border:none;border-top:1px solid var(--b1);margin:20px 0}
        .back{text-align:center;margin-top:18px}
        .back a{color:var(--mu);text-decoration:none;font-size:12.5px;
            display:inline-flex;align-items:center;gap:6px;padding:8px 0}
        .back a:hover{color:var(--tx)}
        @media(max-width:480px){.card{padding:26px 20px}.reqs{grid-template-columns:1fr}}
    </style>
</head>
<body>
<div class="wrap">
<div class="card">

    <div class="steps">
        <div class="si d"><div class="sc d"><i class="fas fa-check" style="font-size:10px"></i></div><div class="sl">Details</div></div>
        <div class="si d"><div class="sc d"><i class="fas fa-check" style="font-size:10px"></i></div><div class="sl">OTP</div></div>
        <div class="si <?= $done ? 'd' : 'a' ?>">
            <div class="sc <?= $done ? 'd' : 'a' ?>">
                <?= $done ? '<i class="fas fa-check" style="font-size:10px"></i>' : '3' ?>
            </div>
            <div class="sl">New Pass</div>
        </div>
    </div>

    <?php if ($done): ?>
    <!-- ✅ SUCCESS -->
    <div class="suc-wrap">
        <div class="suc-ring"><i class="fas fa-check"></i></div>
        <div class="suc-ttl">Password Reset Ho Gaya! 🎉</div>
        <div class="suc-sub">
            <?php if ($uname): ?>
            <strong style="color:var(--tx)"><?= htmlspecialchars($uname) ?></strong> ka<br>
            <?php endif; ?>
            password successfully update ho gaya hai.<br>
            Ab naye password se login karo.
        </div>
        <a href="login.php" class="lbtn">
            <i class="fas fa-sign-in-alt"></i> Login Karo
        </a>
    </div>

    <?php else: ?>
    <!-- FORM -->
    <div class="ibox"><i class="fas fa-lock"></i></div>
    <h1 class="ttl">Naya Password Set Karo</h1>
    <p class="sub">
        <?php if ($uname): ?>
        <strong style="color:var(--tx)"><?= htmlspecialchars($uname) ?></strong> ke liye<br>
        <?php endif; ?>
        ek strong password choose karo.
    </p>

    <?php if ($error): ?>
    <div class="errmsg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="rpf" novalidate>
        <div class="mb-3">
            <label class="lbl">New Password</label>
            <div class="iw">
                <i class="fas fa-lock ii"></i>
                <input type="password" name="np" id="np"
                       class="fc <?= $error ? 'err' : '' ?>"
                       placeholder="Min. 8 characters"
                       autocomplete="new-password" required autofocus
                       oninput="chkStr(this.value);chkMatch()">
                <button type="button" class="eye" onclick="tog('np',this)" tabindex="-1">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
            <div class="sbar"><div class="sfill" id="sf"></div></div>
            <div class="slbl" id="sl"></div>
            <div class="reqs">
                <div class="req" id="r1"><i class="fas fa-circle-xmark"></i> Min 8 chars</div>
                <div class="req" id="r2"><i class="fas fa-circle-xmark"></i> Uppercase</div>
                <div class="req" id="r3"><i class="fas fa-circle-xmark"></i> Number</div>
                <div class="req" id="r4"><i class="fas fa-circle-xmark"></i> Special char</div>
            </div>
        </div>

        <div>
            <label class="lbl">Confirm Password</label>
            <div class="iw">
                <i class="fas fa-lock ii"></i>
                <input type="password" name="cp" id="cp"
                       class="fc <?= $error ? 'err' : '' ?>"
                       placeholder="Password dobara type karo"
                       autocomplete="new-password" required
                       oninput="chkMatch()">
                <button type="button" class="eye" onclick="tog('cp',this)" tabindex="-1">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
            <div class="match" id="mt"></div>
        </div>

        <button type="submit" class="sbtn">
            <i class="fas fa-save"></i> Password Reset Karo
        </button>
    </form>

    <hr>
    <div style="text-align:center;font-size:11.5px;color:var(--mu)">
        <i class="fas fa-shield-halved" style="color:var(--ok)"></i>
        Password bcrypt ke saath securely save hoga
    </div>
    <?php endif; ?>

</div>
<div class="back">
    <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
</div>
</div>

<script>
function tog(id, btn) {
    const i = document.getElementById(id), ic = btn.querySelector('i');
    i.type = i.type === 'password' ? 'text' : 'password';
    ic.classList.toggle('fa-eye');
    ic.classList.toggle('fa-eye-slash');
}
function setR(id, ok) {
    const el = document.getElementById(id); if (!el) return;
    el.classList.toggle('met', ok);
    el.querySelector('i').className = ok ? 'fas fa-circle-check' : 'fas fa-circle-xmark';
}
function chkStr(v) {
    const r = { l: v.length >= 8, u: /[A-Z]/.test(v), n: /[0-9]/.test(v), s: /[^A-Za-z0-9]/.test(v) };
    setR('r1', r.l); setR('r2', r.u); setR('r3', r.n); setR('r4', r.s);
    const sc = Object.values(r).filter(Boolean).length;
    const m = [
        { w: '0%',   bg: 'transparent', t: '' },
        { w: '25%',  bg: '#ef4444',     t: 'Weak 😟' },
        { w: '50%',  bg: '#f59e0b',     t: 'Fair 🤔' },
        { w: '75%',  bg: '#60a5fa',     t: 'Good 👍' },
        { w: '100%', bg: '#22c55e',     t: 'Strong 💪' },
    ];
    const sf = document.getElementById('sf'), sl = document.getElementById('sl');
    if (sf) { sf.style.width = m[sc].w; sf.style.background = m[sc].bg; }
    if (sl) { sl.textContent = v.length ? m[sc].t : ''; sl.style.color = m[sc].bg; }
}
function chkMatch() {
    const np = document.getElementById('np')?.value;
    const cp = document.getElementById('cp')?.value;
    const el = document.getElementById('mt');
    if (!el || !cp) return;
    el.innerHTML = np === cp
        ? '<i class="fas fa-check-circle" style="color:var(--ok)"></i><span style="color:var(--ok)">Passwords match ✓</span>'
        : '<i class="fas fa-times-circle" style="color:var(--err)"></i><span style="color:var(--err)">Match nahi ho raha ✗</span>';
}
document.getElementById('rpf')?.addEventListener('submit', e => {
    if (document.getElementById('np').value !== document.getElementById('cp').value) {
        e.preventDefault(); chkMatch(); document.getElementById('cp').focus();
    }
});
['np','cp'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', function() {
        this.classList.remove('err');
    });
});
</script>
</body>
</html>