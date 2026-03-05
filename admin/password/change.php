<?php
// ═══════════════════════════════════════════════════
//  admin/password/change.php  —  Change Password
// ═══════════════════════════════════════════════════
require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Change Password';
$activeMenu = 'password';
$depth      = 2;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = trim($_POST['current_password'] ?? '');
    $new     = trim($_POST['new_password']     ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare("SELECT password FROM admin_users WHERE username=?");
    $stmt->execute([$_SESSION['admin_username']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current, $user['password'])) {
        setFlash('Current password is incorrect.', 'danger');
    } elseif (strlen($new) < 8) {
        setFlash('New password must be at least 8 characters.', 'danger');
    } elseif ($new !== $confirm) {
        setFlash('New passwords do not match.', 'danger');
    } else {
        $hash = password_hash($new, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE admin_users SET password=? WHERE username=?")
            ->execute([$hash, $_SESSION['admin_username']]);
        setFlash('Password changed successfully!', 'success');
    }
    header('Location: change.php'); exit;
}

include '../_layout.php';
?>

<style>
/* ══════════════════════════
   PASSWORD FORM WRAPPER
══════════════════════════ */
.pw-wrap {
    max-width: 480px;
    margin: 0 auto;
}

/* ══════════════════════════
   INPUT WITH SHOW/HIDE EYE
══════════════════════════ */
.pw-field {
    position: relative;
}
.pw-field .form-control {
    padding-right: 44px !important;
}
.pw-eye {
    position: absolute; right: 0; top: 0; bottom: 0;
    width: 44px; display: flex; align-items: center; justify-content: center;
    background: none; border: none; color: var(--text-muted);
    cursor: pointer; font-size: 14px; transition: color 0.18s;
    -webkit-tap-highlight-color: transparent;
}
.pw-eye:hover { color: var(--text); }

/* ══════════════════════════
   STRENGTH METER
══════════════════════════ */
.strength-bar {
    height: 4px; border-radius: 4px;
    background: var(--surface2); margin-top: 8px;
    overflow: hidden;
}
.strength-fill {
    height: 100%; width: 0; border-radius: 4px;
    transition: width 0.3s ease, background 0.3s ease;
}
.strength-label {
    font-size: 10.5px; margin-top: 4px;
    color: var(--text-muted); min-height: 16px;
}

/* ══════════════════════════
   REQUIREMENTS LIST
══════════════════════════ */
.req-list {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 5px; margin-top: 10px;
}
.req-item {
    font-size: 11px; color: var(--text-muted);
    display: flex; align-items: center; gap: 5px;
    transition: color 0.2s;
}
.req-item i { font-size: 10px; width: 12px; text-align: center; }
.req-item.met { color: var(--success); }
.req-item.met i::before { content: '\f00c'; }  /* fa-check */

/* ══════════════════════════
   MATCH INDICATOR
══════════════════════════ */
.match-indicator {
    font-size: 11px; margin-top: 6px; min-height: 16px;
    display: flex; align-items: center; gap: 5px;
}

/* ══════════════════════════
   RESPONSIVE
══════════════════════════ */
@media (max-width: 575.98px) {
    .pw-wrap { max-width: 100%; }
    .req-list { grid-template-columns: 1fr; }
}
</style>

<!-- Page Header -->
<div class="mb-3">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;
               color:var(--text);margin:0;letter-spacing:0.5px">
        <i class="fas fa-key me-2" style="color:var(--accent2)"></i>Change Password
    </h2>
    <p style="font-size:12.5px;color:var(--text-muted);margin:6px 0 0">
        Account: <strong style="color:var(--accent)"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?></strong>
    </p>
</div>

<div class="pw-wrap">
    <div class="adm-card">

        <form method="POST" id="pwForm" novalidate>

            <!-- Current Password -->
            <div class="mb-4">
                <label class="form-label">Current Password</label>
                <div class="pw-field">
                    <input type="password" name="current_password" id="currentPw"
                           class="form-control" placeholder="Apna current password dalo"
                           required autocomplete="current-password">
                    <button type="button" class="pw-eye" onclick="togglePw('currentPw', this)" tabindex="-1">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <hr class="adm-divider">

            <!-- New Password -->
            <div class="mb-3">
                <label class="form-label">New Password</label>
                <div class="pw-field">
                    <input type="password" name="new_password" id="newPw"
                           class="form-control" placeholder="Min. 8 characters"
                           required minlength="8" autocomplete="new-password"
                           oninput="checkStrength(this.value); checkMatch()">
                    <button type="button" class="pw-eye" onclick="togglePw('newPw', this)" tabindex="-1">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <!-- Strength bar -->
                <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                <div class="strength-label" id="strengthLabel"></div>

                <!-- Requirements -->
                <div class="req-list">
                    <div class="req-item" id="req-len"><i class="fas fa-circle"></i> Min 8 characters</div>
                    <div class="req-item" id="req-upper"><i class="fas fa-circle"></i> Uppercase letter</div>
                    <div class="req-item" id="req-num"><i class="fas fa-circle"></i> Number</div>
                    <div class="req-item" id="req-special"><i class="fas fa-circle"></i> Special character</div>
                </div>
            </div>

            <!-- Confirm Password -->
            <div class="mb-4">
                <label class="form-label">Confirm New Password</label>
                <div class="pw-field">
                    <input type="password" name="confirm_password" id="confirmPw"
                           class="form-control" placeholder="Password dobara dalo"
                           required autocomplete="new-password"
                           oninput="checkMatch()">
                    <button type="button" class="pw-eye" onclick="togglePw('confirmPw', this)" tabindex="-1">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div class="match-indicator" id="matchIndicator"></div>
            </div>

            <!-- Submit -->
            <button type="submit" class="btn-adm-primary w-100" id="submitBtn">
                <i class="fas fa-save"></i> Change Password
            </button>

        </form>

    </div>

    <!-- Security tip -->
    <div style="margin-top:14px;padding:12px 16px;background:rgba(251,191,36,0.07);
                border:1px solid rgba(251,191,36,0.18);border-radius:10px;
                font-size:12px;color:var(--text-muted);line-height:1.6">
        <i class="fas fa-shield-halved me-1" style="color:#fbbf24"></i>
        <strong style="color:#fbbf24">Security tip:</strong>
        Strong password mein uppercase, numbers, aur special characters (@#$%) use karo.
        Apna password kisi ke saath share mat karo.
    </div>
</div>

<script>
// ── Show / Hide Password ──────────────────────────
function togglePw(inputId, btn) {
    const inp  = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        inp.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// ── Password Strength ─────────────────────────────
function checkStrength(val) {
    const fill  = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');

    const checks = {
        len:     val.length >= 8,
        upper:   /[A-Z]/.test(val),
        num:     /[0-9]/.test(val),
        special: /[^A-Za-z0-9]/.test(val),
    };

    // Update requirement items
    setReq('req-len',     checks.len);
    setReq('req-upper',   checks.upper);
    setReq('req-num',     checks.num);
    setReq('req-special', checks.special);

    const score = Object.values(checks).filter(Boolean).length;
    const map = [
        { w: '0%',   bg: 'transparent', text: '' },
        { w: '25%',  bg: '#ef4444',     text: 'Weak' },
        { w: '50%',  bg: '#f59e0b',     text: 'Fair' },
        { w: '75%',  bg: '#60a5fa',     text: 'Good' },
        { w: '100%', bg: '#22c55e',     text: 'Strong 💪' },
    ];
    fill.style.width      = map[score].w;
    fill.style.background = map[score].bg;
    label.textContent     = val.length ? map[score].text : '';
    label.style.color     = map[score].bg;
}

function setReq(id, met) {
    const el = document.getElementById(id);
    if (met) el.classList.add('met'); else el.classList.remove('met');
}

// ── Password Match ────────────────────────────────
function checkMatch() {
    const np = document.getElementById('newPw').value;
    const cp = document.getElementById('confirmPw').value;
    const el = document.getElementById('matchIndicator');

    if (!cp) { el.innerHTML = ''; return; }

    if (np === cp) {
        el.innerHTML = '<i class="fas fa-check-circle" style="color:var(--success)"></i>'
                     + '<span style="color:var(--success)">Passwords match</span>';
    } else {
        el.innerHTML = '<i class="fas fa-times-circle" style="color:var(--danger)"></i>'
                     + '<span style="color:var(--danger)">Passwords do not match</span>';
    }
}

// ── Client-side validation before submit ─────────
document.getElementById('pwForm').addEventListener('submit', function(e) {
    const np = document.getElementById('newPw').value;
    const cp = document.getElementById('confirmPw').value;
    if (np !== cp) {
        e.preventDefault();
        document.getElementById('matchIndicator').innerHTML =
            '<i class="fas fa-times-circle" style="color:var(--danger)"></i>'
          + '<span style="color:var(--danger)">Passwords do not match</span>';
        document.getElementById('confirmPw').focus();
    }
});
</script>

<?php include '../_layout_end.php'; ?>