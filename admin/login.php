<?php
// ═══════════════════════════════════════════════════
//  admin/login.php  —  Admin Login Page
// ═══════════════════════════════════════════════════
require_once '../config/db.php';

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if (!$username || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username']  = $user['username'];
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Login — Shivolution</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:       #0b0c0e;
            --surface:  #131519;
            --surface2: #1a1d23;
            --border:   rgba(255,255,255,0.07);
            --border2:  rgba(255,255,255,0.12);
            --accent:   #8a9bb0;
            --text:     #e8ecf0;
            --text-muted: #6b7280;
            --danger:   #ef4444;
            --success:  #22c55e;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            min-height: 100%; min-height: 100dvh;
        }
        body {
            background: var(--bg);
            font-family: 'DM Sans', sans-serif; color: var(--text);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 20px 16px;
            /* iOS safe area */
            padding-bottom: max(20px, env(safe-area-inset-bottom));
            -webkit-tap-highlight-color: transparent;
            overflow-x: hidden;
        }

        /* Grid background */
        body::before {
            content: ''; position: fixed; inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.015) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.015) 1px, transparent 1px);
            background-size: 40px 40px; pointer-events: none; z-index: 0;
        }

        /* Subtle glow behind card */
        body::after {
            content: ''; position: fixed;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(138,155,176,0.06) 0%, transparent 70%);
            top: 50%; left: 50%; transform: translate(-50%, -50%);
            pointer-events: none; z-index: 0;
        }

        /* ══════════════════════════
           LOGIN WRAP
        ══════════════════════════ */
        .login-wrap {
            width: 100%; max-width: 420px;
            position: relative; z-index: 1;
        }

        /* ══════════════════════════
           LOGIN CARD
        ══════════════════════════ */
        .login-card {
            background: var(--surface); border: 1px solid var(--border2);
            border-radius: 20px; padding: 36px 32px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.5);
            transition: transform 0.1s;
        }

        /* Shake on error */
        .login-card.shake {
            animation: shake 0.42s cubic-bezier(.36,.07,.19,.97) both;
        }
        @keyframes shake {
            10%, 90%  { transform: translateX(-3px); }
            20%, 80%  { transform: translateX(4px); }
            30%, 50%, 70% { transform: translateX(-5px); }
            40%, 60%  { transform: translateX(5px); }
        }

        /* ══════════════════════════
           LOGO
        ══════════════════════════ */
        .login-logo-wrap { display: flex; justify-content: center; margin-bottom: 20px; }
        .login-logo-img  {
            height: 72px; width: auto; max-width: 200px; object-fit: contain;
            filter: drop-shadow(0 4px 16px rgba(0,0,0,0.4));
        }
        /* Fallback icon when logo missing */
        .login-logo-fallback {
            width: 64px; height: 64px; border-radius: 16px;
            background: linear-gradient(135deg, #8a9bb0, #4a5568);
            display: none; align-items: center; justify-content: center;
            font-size: 26px; color: #fff;
        }

        /* ══════════════════════════
           HEADINGS
        ══════════════════════════ */
        .login-title {
            font-family: 'Rajdhani', sans-serif;
            font-size: 24px; font-weight: 700;
            text-align: center; letter-spacing: 1px; margin-bottom: 3px;
        }
        .login-sub {
            text-align: center; font-size: 12.5px;
            color: var(--text-muted); margin-bottom: 26px;
        }

        /* ══════════════════════════
           FORM ELEMENTS
        ══════════════════════════ */
        .form-label {
            font-size: 10.5px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.6px; color: var(--text-muted);
            margin-bottom: 6px; display: block;
        }

        .input-wrap { position: relative; }
        .input-icon {
            position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
            color: var(--text-muted); font-size: 14px; pointer-events: none;
            transition: color 0.2s;
        }
        .input-eye {
            position: absolute; right: 0; top: 0; bottom: 0;
            width: 44px; display: flex; align-items: center; justify-content: center;
            background: none; border: none; color: var(--text-muted);
            cursor: pointer; font-size: 14px; transition: color 0.18s;
        }
        .input-eye:hover { color: var(--text); }

        .form-control {
            background: var(--surface2) !important;
            border: 1px solid var(--border2) !important;
            color: var(--text) !important;
            border-radius: 10px !important;
            padding: 11px 44px 11px 40px !important;
            font-size: 14px; width: 100%;
            min-height: 46px;
            transition: border-color 0.2s, box-shadow 0.2s;
            -webkit-appearance: none;
        }
        .form-control::placeholder { color: var(--text-muted) !important; }
        .form-control:focus {
            outline: none !important;
            border-color: var(--accent) !important;
            box-shadow: 0 0 0 3px rgba(138,155,176,0.18) !important;
        }
        /* Error state */
        .form-control.is-error {
            border-color: rgba(239,68,68,0.5) !important;
            box-shadow: 0 0 0 3px rgba(239,68,68,0.12) !important;
        }
        /* Focus icon color */
        .input-wrap:focus-within .input-icon { color: var(--accent); }

        /* ══════════════════════════
           SUBMIT BUTTON
        ══════════════════════════ */
        .btn-login {
            width: 100%; padding: 12px;
            background: linear-gradient(135deg, #8a9bb0, #4a5568);
            border: none; border-radius: 10px;
            color: #fff; font-size: 15px; font-weight: 600;
            cursor: pointer; transition: all 0.22s;
            letter-spacing: 0.4px; min-height: 48px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            touch-action: manipulation;
        }
        .btn-login:hover  { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(0,0,0,0.35); }
        .btn-login:active { transform: translateY(0); }
        .btn-login.loading { opacity: 0.75; pointer-events: none; }
        .btn-login .spinner {
            display: none; width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #fff; border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ══════════════════════════
           ERROR MESSAGE
        ══════════════════════════ */
        .error-msg {
            background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.25);
            border-radius: 9px; padding: 11px 14px; color: #f87171; font-size: 13px;
            display: flex; align-items: center; gap: 8px; margin-bottom: 18px;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }

        /* ══════════════════════════
           DIVIDER & CREDS
        ══════════════════════════ */
        .divider { border: none; border-top: 1px solid var(--border); margin: 22px 0; }

        .default-creds {
            background: rgba(138,155,176,0.07);
            border: 1px solid rgba(138,155,176,0.15);
            border-radius: 9px; padding: 11px 14px;
            font-size: 12px; color: var(--text-muted);
            text-align: center; line-height: 1.9;
        }
        .default-creds code {
            background: var(--surface2); padding: 1px 8px;
            border-radius: 5px; color: var(--accent); font-size: 12px;
            font-family: 'Courier New', monospace;
            cursor: pointer; transition: background 0.15s;
            user-select: all;
        }
        .default-creds code:hover { background: rgba(138,155,176,0.2); }

        /* ══════════════════════════
           BACK LINK
        ══════════════════════════ */
        .back-link {
            text-align: center; margin-top: 18px;
        }
        .back-link a {
            color: var(--text-muted); text-decoration: none;
            font-size: 12.5px; transition: color 0.2s;
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 0; /* bigger tap target */
        }
        .back-link a:hover { color: var(--text); }

        /* ══════════════════════════
           RESPONSIVE
        ══════════════════════════ */
        @media (max-width: 480px) {
            .login-card { padding: 26px 20px; border-radius: 16px; }
            .login-title { font-size: 22px; }
            .login-logo-img { height: 60px; }
        }

        @media (max-width: 360px) {
            .login-card { padding: 22px 16px; }
            .login-title { font-size: 20px; }
        }

        /* Very tall phones — add top breathing room */
        @media (min-height: 800px) {
            body { padding-top: 40px; }
        }
    </style>
</head>
<body>

<div class="login-wrap">
    <div class="login-card <?= $error ? 'shake' : '' ?>" id="loginCard">

        <!-- LOGO -->
        <div class="login-logo-wrap">
            <img src="/images/logo-new.png"
                 alt="Shivolution Logo"
                 class="login-logo-img"
                 id="logoImg"
                 onerror="this.style.display='none';document.getElementById('logoFallback').style.display='flex'">
            <div class="login-logo-fallback" id="logoFallback">
                <i class="fas fa-solar-panel"></i>
            </div>
        </div>

        <h1 class="login-title">Admin Panel</h1>
        <p class="login-sub">Shivolution Private Limited</p>

        <?php if ($error): ?>
        <div class="error-msg">
            <i class="fas fa-exclamation-circle" style="flex-shrink:0"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate id="loginForm">

            <!-- Username -->
            <div class="mb-3">
                <label class="form-label">Username</label>
                <div class="input-wrap">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" name="username" id="usernameInput"
                           class="form-control <?= $error ? 'is-error' : '' ?>"
                           placeholder="Enter username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           autocomplete="username"
                           autocapitalize="none"
                           spellcheck="false"
                           required>
                </div>
            </div>

            <!-- Password -->
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-wrap">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" id="passwordInput"
                           class="form-control <?= $error ? 'is-error' : '' ?>"
                           placeholder="Enter password"
                           autocomplete="current-password"
                           required>
                    <button type="button" class="input-eye" id="eyeBtn"
                            onclick="togglePassword()" tabindex="-1" aria-label="Show/hide password">
                        <i class="fas fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Forgot Password -->
            <div style="text-align:right;margin-bottom:14px;margin-top:-8px">
                <a href="forgot-password.php"
                   style="font-size:12px;color:var(--text-muted);text-decoration:none;
                          transition:color 0.2s;display:inline-flex;align-items:center;gap:5px"
                   onmouseover="this.style.color='var(--accent)'"
                   onmouseout="this.style.color='var(--text-muted)'">
                    <i class="fas fa-key" style="font-size:11px"></i> Forgot Password?
                </a>
            </div>

            <!-- Submit -->
            <button type="submit" class="btn-login" id="loginBtn">
                <div class="spinner" id="loginSpinner"></div>
                <i class="fas fa-sign-in-alt" id="loginIcon"></i>
                <span id="loginBtnText">Login to Admin</span>
            </button>

        </form>

    </div>

    <div class="back-link">
        <a href="<?= SITE_URL ?>">
            <i class="fas fa-arrow-left"></i> Back to Website
        </a>
    </div>
</div>

<script>
// ── Show / Hide Password ──────────────────────────
function togglePassword() {
    const inp  = document.getElementById('passwordInput');
    const icon = document.getElementById('eyeIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        inp.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// ── Click code to fill field ─────────────────────
function copyToField(fieldId, el) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.value = el.textContent.trim();
        field.focus();
        field.classList.remove('is-error');
    }
}

// ── Loading state on submit ───────────────────────
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const u = document.getElementById('usernameInput').value.trim();
    const p = document.getElementById('passwordInput').value.trim();

    if (!u || !p) return; // let browser handle

    const btn     = document.getElementById('loginBtn');
    const spinner = document.getElementById('loginSpinner');
    const icon    = document.getElementById('loginIcon');
    const text    = document.getElementById('loginBtnText');

    btn.classList.add('loading');
    spinner.style.display = 'block';
    icon.style.display    = 'none';
    text.textContent      = 'Logging in...';
});

// ── Remove error state on input ───────────────────
['usernameInput', 'passwordInput'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', function() {
        this.classList.remove('is-error');
    });
});

// ── Remove shake class after animation ───────────
<?php if ($error): ?>
setTimeout(() => {
    document.getElementById('loginCard')?.classList.remove('shake');
}, 500);
<?php endif; ?>

// ── Auto focus username (unless already filled) ───
window.addEventListener('load', () => {
    const u = document.getElementById('usernameInput');
    const p = document.getElementById('passwordInput');
    if (u && !u.value) u.focus();
    else if (p) p.focus();
});
</script>

</body>
</html>