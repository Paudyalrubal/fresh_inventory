<?php
session_start();
require_once 'includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid username or password.';
    } else {
        $error = 'Please enter both username and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fresh Inventory — Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            overflow: hidden;
            background: #0a1628;
        }

        /* ── Left Panel — Afghanistan Scene ── */
        .left-panel {
            flex: 1;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 48px;
        }

        /* Sky gradient */
        .sky {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                #0a1628 0%,
                #1a2f5e 20%,
                #2d4a8a 40%,
                #4a6fa5 55%,
                #e8a87c 70%,
                #f4c18a 80%,
                #ffd9a0 88%,
                #ffe4b5 100%
            );
        }

        /* Stars */
        .stars {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 55%;
            overflow: hidden;
        }
        .star {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: twinkle var(--d) ease-in-out infinite alternate;
        }
        @keyframes twinkle {
            from { opacity: .2; transform: scale(1); }
            to   { opacity: 1;  transform: scale(1.4); }
        }

        /* Moon */
        .moon {
            position: absolute;
            top: 8%;
            right: 22%;
            width: 70px;
            height: 70px;
            background: radial-gradient(circle at 35% 35%, #fff9e6, #ffeaa0);
            border-radius: 50%;
            box-shadow: 0 0 40px 15px rgba(255,240,160,0.35), 0 0 80px 30px rgba(255,220,100,0.15);
            animation: moonGlow 4s ease-in-out infinite alternate;
        }
        @keyframes moonGlow {
            from { box-shadow: 0 0 40px 15px rgba(255,240,160,.35), 0 0 80px 30px rgba(255,220,100,.15); }
            to   { box-shadow: 0 0 60px 25px rgba(255,240,160,.5),  0 0 120px 50px rgba(255,220,100,.25); }
        }

        /* Mountains back */
        .mountains-back {
            position: absolute;
            bottom: 28%;
            left: 0; right: 0;
            height: 45%;
        }
        .mountains-back svg { width: 100%; height: 100%; }

        /* Mountains front */
        .mountains-front {
            position: absolute;
            bottom: 18%;
            left: 0; right: 0;
            height: 38%;
        }
        .mountains-front svg { width: 100%; height: 100%; }

        /* Ground / valley */
        .ground {
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 25%;
            background: linear-gradient(180deg, #1a3a1a 0%, #0d2010 50%, #071508 100%);
            clip-path: ellipse(120% 60% at 50% 100%);
        }

        /* River */
        .river {
            position: absolute;
            bottom: 5%;
            left: 30%;
            width: 40%;
            height: 6px;
            background: linear-gradient(90deg, transparent, rgba(100,180,255,.6), rgba(150,210,255,.8), rgba(100,180,255,.6), transparent);
            border-radius: 3px;
            filter: blur(1px);
            animation: riverShimmer 3s ease-in-out infinite alternate;
        }
        @keyframes riverShimmer {
            from { opacity: .5; }
            to   { opacity: 1; }
        }

        /* Trees */
        .trees {
            position: absolute;
            bottom: 17%;
            left: 0; right: 0;
            height: 120px;
            display: flex;
            align-items: flex-end;
            gap: 4px;
            padding: 0 20px;
        }
        .tree {
            width: 0;
            height: 0;
            border-left: solid transparent;
            border-right: solid transparent;
            border-bottom: solid #0d2b0d;
            position: relative;
            flex-shrink: 0;
        }
        .tree::before {
            content: '';
            position: absolute;
            width: 0; height: 0;
            border-left: solid transparent;
            border-right: solid transparent;
            border-bottom: solid #0f320f;
            bottom: -2px;
            transform: translateX(-50%);
            left: 0;
        }

        /* Afghanistan Flag Banner */
        .flag-banner {
            position: absolute;
            top: 32px;
            left: 48px;
            display: flex;
            align-items: center;
            gap: 14px;
            z-index: 10;
        }
        .flag {
            width: 56px;
            height: 34px;
            border-radius: 4px;
            overflow: hidden;
            display: flex;
            box-shadow: 0 4px 15px rgba(0,0,0,.4);
            border: 1px solid rgba(255,255,255,.2);
        }
        .flag-black  { flex: 1; background: #000000; }
        .flag-red    { flex: 1; background: #D32011; position: relative; display: flex; align-items: center; justify-content: center; }
        .flag-green  { flex: 1; background: #007A36; }
        .flag-emblem {
            position: absolute;
            font-size: 11px;
            color: rgba(255,255,255,.9);
            line-height: 1;
        }
        .flag-label {
            color: rgba(255,255,255,.9);
            font-family: 'Syne', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            text-shadow: 0 2px 8px rgba(0,0,0,.5);
        }

        /* Quote on left panel */
        .panel-quote {
            position: relative;
            z-index: 10;
            color: white;
        }
        .panel-quote h2 {
            font-family: 'Syne', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.2;
            text-shadow: 0 2px 20px rgba(0,0,0,.6);
            margin-bottom: 12px;
        }
        .panel-quote p {
            font-size: 0.9rem;
            color: rgba(255,255,255,.75);
            text-shadow: 0 1px 10px rgba(0,0,0,.5);
            max-width: 320px;
            line-height: 1.6;
        }
        .panel-quote .dari {
            font-size: 1.1rem;
            color: rgba(255,255,255,.6);
            margin-top: 8px;
            font-style: italic;
        }

        /* ── Right Panel — Login Form ── */
        .right-panel {
            width: 440px;
            min-height: 100vh;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 48px 44px;
            position: relative;
            overflow: hidden;
            box-shadow: -20px 0 60px rgba(0,0,0,.3);
        }

        /* Decorative circles */
        .right-panel::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 220px; height: 220px;
            background: radial-gradient(circle, rgba(0,200,150,.12), transparent 70%);
            border-radius: 50%;
        }
        .right-panel::after {
            content: '';
            position: absolute;
            bottom: -60px; left: -60px;
            width: 180px; height: 180px;
            background: radial-gradient(circle, rgba(0,122,54,.1), transparent 70%);
            border-radius: 50%;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 40px;
        }
        .brand-icon {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, #00c896, #007a36);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: white;
            box-shadow: 0 6px 20px rgba(0,200,150,.35);
        }
        .brand-text h1 {
            font-family: 'Syne', sans-serif;
            font-size: 1.3rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
        }
        .brand-text span {
            font-size: 0.72rem;
            color: #64748b;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .login-heading {
            margin-bottom: 28px;
        }
        .login-heading h2 {
            font-family: 'Syne', sans-serif;
            font-size: 1.7rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .login-heading p {
            font-size: 0.88rem;
            color: #64748b;
        }

        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            letter-spacing: .3px;
        }
        .input-wrapper {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.85rem;
            transition: .2s;
        }
        .form-control {
            width: 100%;
            padding: 13px 14px 13px 40px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            color: #0f172a;
            background: #f8fafc;
            transition: all .2s;
            outline: none;
        }
        .form-control:focus {
            border-color: #00c896;
            background: white;
            box-shadow: 0 0 0 4px rgba(0,200,150,.12);
        }
        .form-control:focus + .input-icon,
        .input-wrapper:focus-within .input-icon {
            color: #00c896;
        }
        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%; transform: translateY(-50%);
            cursor: pointer;
            color: #94a3b8;
            font-size: 0.85rem;
            transition: .2s;
        }
        .toggle-pw:hover { color: #00c896; }

        .error-box {
            background: #fff1f2;
            border: 1.5px solid #fecdd3;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.85rem;
            color: #be123c;
            animation: shake .4s ease;
        }
        @keyframes shake {
            0%,100%{transform:translateX(0)}
            20%{transform:translateX(-6px)}
            40%{transform:translateX(6px)}
            60%{transform:translateX(-4px)}
            80%{transform:translateX(4px)}
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #00c896, #00a87e);
            color: white;
            border: none;
            border-radius: 12px;
            font-family: 'Syne', sans-serif;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 6px 20px rgba(0,200,150,.35);
            margin-top: 8px;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0,200,150,.45);
            background: linear-gradient(135deg, #00d9a6, #00c896);
        }
        .btn-login:active { transform: translateY(0); }

        .credentials-hint {
            text-align: center;
            margin-top: 24px;
            padding: 14px;
            background: #f0fdf4;
            border-radius: 10px;
            border: 1px solid #bbf7d0;
        }
        .credentials-hint p {
            font-size: 0.78rem;
            color: #166534;
        }
        .credentials-hint strong { color: #00c896; }

        .bottom-bar {
            position: absolute;
            bottom: 28px;
            left: 0; right: 0;
            text-align: center;
            font-size: 0.72rem;
            color: #94a3b8;
        }

        /* Floating particles on left panel */
        .particle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,.15);
            animation: float var(--d) ease-in-out infinite alternate;
        }
        @keyframes float {
            from { transform: translateY(0) rotate(0deg); opacity: .3; }
            to   { transform: translateY(-20px) rotate(180deg); opacity: .7; }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .left-panel { display: none; }
            .right-panel { width: 100%; padding: 40px 28px; }
        }
    </style>
</head>
<body>

<!-- ══ LEFT PANEL ═══════════════════════════════════════════════════════ -->
<div class="left-panel">

    <!-- Sky background -->
    <div class="sky"></div>

    <!-- Stars -->
    <div class="stars" id="stars"></div>

    <!-- Moon -->
    <div class="moon"></div>

    <!-- Afghanistan Flag -->
    <div class="flag-banner">
        <div class="flag">
            <div class="flag-black"></div>
            <div class="flag-red">
                <span class="flag-emblem">☪</span>
            </div>
            <div class="flag-green"></div>
        </div>
        <span class="flag-label">Afghanistan</span>
    </div>

    <!-- Background mountains (snow-capped Hindu Kush) -->
    <div class="mountains-back">
        <svg viewBox="0 0 1200 400" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="mtn1" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%"  stop-color="#c8d8e8"/>
                    <stop offset="30%" stop-color="#8fa8c0"/>
                    <stop offset="100%" stop-color="#3d5a78"/>
                </linearGradient>
                <linearGradient id="mtn2" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%"  stop-color="#b0c8e0"/>
                    <stop offset="25%" stop-color="#7090b0"/>
                    <stop offset="100%" stop-color="#2d4a6a"/>
                </linearGradient>
            </defs>
            <!-- Far mountains -->
            <path d="M0,400 L0,250 L80,160 L160,220 L260,100 L340,170 L420,80 L500,150 L580,60 L660,140 L740,50 L820,130 L900,70 L980,150 L1060,90 L1140,160 L1200,120 L1200,400 Z" fill="url(#mtn2)" opacity=".6"/>
            <!-- Main range -->
            <path d="M0,400 L0,280 L100,190 L200,240 L320,120 L420,200 L520,90 L620,180 L700,70 L800,160 L900,80 L1000,170 L1100,100 L1200,180 L1200,400 Z" fill="url(#mtn1)"/>
            <!-- Snow caps -->
            <path d="M320,120 L360,160 L300,165 Z" fill="white" opacity=".9"/>
            <path d="M520,90  L565,140 L490,145 Z" fill="white" opacity=".9"/>
            <path d="M700,70  L745,115 L668,118 Z" fill="white" opacity=".9"/>
            <path d="M900,80  L940,120 L868,122 Z" fill="white" opacity=".85"/>
            <path d="M1100,100 L1135,138 L1072,140 Z" fill="white" opacity=".8"/>
        </svg>
    </div>

    <!-- Foreground mountains (darker) -->
    <div class="mountains-front">
        <svg viewBox="0 0 1200 350" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="fg1" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%"  stop-color="#2a4a2a"/>
                    <stop offset="100%" stop-color="#0d1f0d"/>
                </linearGradient>
                <linearGradient id="fg2" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%"  stop-color="#1e3a1e"/>
                    <stop offset="100%" stop-color="#081408"/>
                </linearGradient>
            </defs>
            <path d="M0,350 L0,220 L150,140 L250,190 L380,100 L480,170 L580,120 L680,180 L780,110 L880,175 L980,130 L1080,185 L1200,140 L1200,350 Z" fill="url(#fg1)"/>
            <path d="M0,350 L0,260 L100,200 L220,240 L340,160 L440,215 L560,170 L660,220 L760,160 L860,210 L960,170 L1060,220 L1200,180 L1200,350 Z" fill="url(#fg2)" opacity=".8"/>
        </svg>
    </div>

    <!-- Ground -->
    <div class="ground"></div>

    <!-- River shimmer -->
    <div class="river"></div>

    <!-- Trees -->
    <div class="trees" id="trees"></div>

    <!-- Floating particles -->
    <div id="particles"></div>

    <!-- Quote -->
    <div class="panel-quote">
        <h2>Fresh Inventory<br>Management System</h2>
        <p>Track your stock, monitor expiry dates, and keep your shop organised — all in one place.</p>
        <p class="dari">د تازه توکو مدیریت سیستم</p>
    </div>

</div>

<!-- ══ RIGHT PANEL ══════════════════════════════════════════════════════ -->
<div class="right-panel">

    <div class="brand">
        <div class="brand-icon"><i class="fas fa-leaf"></i></div>
        <div class="brand-text">
            <h1>Fresh</h1>
            <span>Inventory</span>
        </div>
    </div>

    <div class="login-heading">
        <h2>Welcome back 👋</h2>
        <p>Sign in to manage your inventory</p>
    </div>

    <?php if ($error): ?>
    <div class="error-box">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
        <div class="form-group">
            <label for="username">Username</label>
            <div class="input-wrapper">
                <input type="text" name="username" id="username" class="form-control"
                       placeholder="Enter your username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus>
                <i class="fas fa-user input-icon"></i>
            </div>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
                <input type="password" name="password" id="password" class="form-control"
                       placeholder="Enter your password" required>
                <i class="fas fa-lock input-icon"></i>
                <i class="fas fa-eye toggle-pw" id="togglePw" onclick="togglePassword()"></i>
            </div>
        </div>

        <button type="submit" class="btn-login" id="loginBtn">
            <i class="fas fa-sign-in-alt"></i> Sign In
        </button>
    </form>

    <div class="credentials-hint">
        <p>Default credentials: <strong>admin</strong> / <strong>admin123</strong></p>
    </div>

    <div class="bottom-bar">
        Fresh Inventory © <?= date('Y') ?> — DMU Computer Science
    </div>

</div>

<script>
// ── Generate stars ──────────────────────────────────────────────────────
const starsEl = document.getElementById('stars');
for (let i = 0; i < 80; i++) {
    const s = document.createElement('div');
    const size = Math.random() * 2.5 + 0.5;
    s.className = 'star';
    s.style.cssText = `
        width:${size}px; height:${size}px;
        top:${Math.random()*95}%;
        left:${Math.random()*100}%;
        --d:${(Math.random()*3+1.5).toFixed(1)}s;
        animation-delay:${(Math.random()*3).toFixed(1)}s;
    `;
    starsEl.appendChild(s);
}

// ── Generate trees ──────────────────────────────────────────────────────
const treesEl = document.getElementById('trees');
const treeCount = 60;
for (let i = 0; i < treeCount; i++) {
    const t = document.createElement('div');
    const w = Math.random() * 10 + 6;
    const h = Math.random() * 50 + 30;
    t.className = 'tree';
    t.style.cssText = `
        border-left-width:${w/2}px;
        border-right-width:${w/2}px;
        border-bottom-width:${h}px;
        opacity:${Math.random()*.4+.6};
    `;
    const before = document.createElement('style');
    treesEl.appendChild(t);
}

// ── Generate floating particles ─────────────────────────────────────────
const partEl = document.getElementById('particles');
for (let i = 0; i < 12; i++) {
    const p = document.createElement('div');
    const size = Math.random() * 30 + 8;
    p.className = 'particle';
    p.style.cssText = `
        width:${size}px; height:${size}px;
        top:${Math.random()*80+5}%;
        left:${Math.random()*80+5}%;
        --d:${(Math.random()*5+3).toFixed(1)}s;
        animation-delay:${(Math.random()*4).toFixed(1)}s;
    `;
    partEl.appendChild(p);
}

// ── Password toggle ─────────────────────────────────────────────────────
function togglePassword() {
    const pw  = document.getElementById('password');
    const ico = document.getElementById('togglePw');
    if (pw.type === 'password') {
        pw.type = 'text';
        ico.classList.replace('fa-eye','fa-eye-slash');
    } else {
        pw.type = 'password';
        ico.classList.replace('fa-eye-slash','fa-eye');
    }
}

// ── Loading state on submit ─────────────────────────────────────────────
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in...';
    btn.style.opacity = '.85';
});
</script>

</body>
</html>