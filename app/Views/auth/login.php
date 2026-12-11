<?php use App\Core\Csrf; ?><!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>Sign in | GraphTick Management System</title>
    <link rel="icon" type="image/png" href="<?= e(public_url('assets/graphtick-icon.png')) ?>">
    <link rel="manifest" href="<?= e(public_url('manifest.webmanifest')) ?>">
    <link rel="stylesheet" href="assets/vendor/fontawesome.min.css">
    <link rel="stylesheet" href="assets/vendor/adminlte.min.css">
    <style>
        :root {
            --gt-bg:#07090d;
            --gt-surface:#0d1018;
            --gt-surface-2:#111522;
            --gt-border:#242a3a;
            --gt-text:#f6f7fb;
            --gt-muted:#8d96a8;
            --gt-purple:#783bee;
            --gt-cyan:#079dc1;
        }
        * { box-sizing:border-box; }
        body.gt-login {
            min-height:100vh;
            margin:0;
            overflow:auto;
            color:var(--gt-text);
            background-color:var(--gt-bg);
            background-image:
                linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),
                linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px);
            background-size:42px 42px;
            position:relative;
        }
        body.gt-login:before,
        body.gt-login:after {
            content:"";
            position:fixed;
            width:420px;
            height:420px;
            border-radius:50%;
            pointer-events:none;
            filter:blur(55px);
            opacity:.18;
        }
        body.gt-login:before { left:calc(50% - 330px); top:8%; background:#7138e8; }
        body.gt-login:after { right:calc(50% - 330px); top:32%; background:#079dc1; opacity:.12; }
        .gt-login-shell {
            width:100%;
            min-height:100vh;
            display:flex;
            justify-content:center;
            align-items:flex-start;
            padding:clamp(54px,10vh,105px) 18px 42px;
            position:relative;
            z-index:1;
        }
        .gt-login-column { width:100%; max-width:380px; }
        .gt-brand {
            text-align:center;
            margin-bottom:18px;
        }
        .gt-brand-mark {
            width:42px;
            height:42px;
            display:inline-block;
            object-fit:contain;
            border-radius:11px;
            margin-bottom:10px;
            box-shadow:0 0 22px rgba(120,59,238,.28);
        }
        .gt-brand-name {
            margin:0;
            color:#fff;
            font-size:1.05rem;
            line-height:1.2;
            font-weight:700;
            letter-spacing:.01em;
        }
        .gt-brand-caption {
            margin:5px 0 0;
            color:var(--gt-muted);
            font-size:.78rem;
        }
        .gt-login-card {
            position:relative;
            padding:1px;
            border-radius:20px;
            background:linear-gradient(145deg,rgba(190,105,255,.9),rgba(61,44,93,.6) 40%,rgba(7,157,193,.9));
            box-shadow:0 0 0 1px rgba(255,255,255,.03),0 18px 55px rgba(0,0,0,.45),0 0 42px rgba(100,49,196,.14);
        }
        .gt-login-card:before {
            content:"";
            position:absolute;
            inset:18% -12% auto;
            height:55%;
            border-radius:50%;
            background:linear-gradient(90deg,rgba(120,59,238,.22),rgba(7,157,193,.16));
            filter:blur(38px);
            z-index:-1;
        }
        .gt-login-card-inner {
            border-radius:19px;
            background:rgba(13,16,24,.97);
            padding:28px 28px 23px;
        }
        .gt-login-card h1 {
            margin:0;
            color:#fff;
            font-size:1.42rem;
            line-height:1.25;
            letter-spacing:-.025em;
            font-weight:700;
        }
        .gt-login-subtitle {
            color:var(--gt-muted);
            font-size:.86rem;
            margin:7px 0 25px;
        }
        .gt-label-row {
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:10px;
            margin-bottom:7px;
        }
        .gt-label {
            color:#d8dce7;
            font-size:.76rem;
            font-weight:600;
            margin:0;
        }
        .gt-forgot {
            color:#b99bff;
            font-size:.72rem;
            text-decoration:none;
        }
        .gt-forgot:hover, .gt-forgot:focus { color:#d9caff; text-decoration:underline; }
        .gt-input-group {
            display:flex;
            align-items:center;
            min-height:44px;
            border:1px solid var(--gt-border);
            border-radius:11px;
            background:var(--gt-surface-2);
            transition:border-color .2s ease,box-shadow .2s ease;
        }
        .gt-input-group:focus-within {
            border-color:#8159e8;
            box-shadow:0 0 0 3px rgba(120,59,238,.16),0 0 18px rgba(7,157,193,.08);
        }
        .gt-input-group .form-control {
            min-width:0;
            height:42px;
            flex:1;
            color:#fff;
            border:0;
            outline:0;
            background:transparent;
            box-shadow:none;
            padding:0 13px;
            font-size:.86rem;
        }
        .gt-input-group .form-control::placeholder { color:#687287; }
        .gt-input-addon {
            width:43px;
            display:flex;
            justify-content:center;
            align-items:center;
            color:#707b90;
            background:transparent;
            border:0;
        }
        .gt-password-toggle { cursor:pointer; }
        .gt-password-toggle:hover, .gt-password-toggle:focus { color:#c6b1ff; outline:0; }
        .gt-field { margin-bottom:18px; }
        .gt-submit {
            width:100%;
            min-height:45px;
            margin-top:4px;
            border:0;
            border-radius:11px;
            color:#fff;
            font-size:.86rem;
            font-weight:700;
            background:linear-gradient(105deg,var(--gt-purple),#4f66e4 52%,var(--gt-cyan));
            box-shadow:0 10px 24px rgba(79,75,221,.25);
            transition:transform .2s ease,box-shadow .2s ease,filter .2s ease;
        }
        .gt-submit:hover, .gt-submit:focus {
            color:#fff;
            filter:brightness(1.1);
            transform:translateY(-1px);
            box-shadow:0 12px 28px rgba(62,133,225,.3);
            outline:0;
        }
        .gt-submit:disabled { opacity:.7; cursor:wait; transform:none; }
        .gt-alert {
            border-radius:10px;
            border:1px solid rgba(248,113,113,.35);
            background:rgba(127,29,29,.22);
            color:#fecaca;
            font-size:.8rem;
            padding:10px 12px;
            margin-bottom:17px;
        }
        .gt-success {
            border-color:rgba(52,211,153,.35);
            background:rgba(6,78,59,.25);
            color:#a7f3d0;
        }
        .gt-kiosk {
            display:block;
            color:#9de7ef;
            font-size:.78rem;
            text-align:center;
            text-decoration:none;
            margin-top:18px;
            padding-top:17px;
            border-top:1px solid rgba(255,255,255,.08);
        }
        .gt-kiosk:hover, .gt-kiosk:focus { color:#fff; }
        .gt-footer {
            color:#687287;
            font-size:.72rem;
            line-height:1.5;
            text-align:center;
            margin:14px 0 0;
        }
        @media (max-width:520px) {
            .gt-login-shell { padding:32px 14px 28px; }
            .gt-login-column { max-width:100%; }
            .gt-login-card-inner { padding:24px 20px 21px; }
            .gt-login-card h1 { font-size:1.3rem; }
            body.gt-login:before, body.gt-login:after { width:260px; height:260px; filter:blur(45px); opacity:.12; }
        }
        @media (prefers-reduced-motion:reduce) {
            *, *:before, *:after { transition-duration:.01ms !important; animation-duration:.01ms !important; }
        }
    </style>
</head>

<body class="gt-login">
    <main class="gt-login-shell">
        <div class="gt-login-column">
            <header class="gt-brand">
                <img class="gt-brand-mark" src="<?= e(public_url('assets/graphtick-icon.png')) ?>" alt="GraphTick logo">
                <p class="gt-brand-name">GraphTick</p>
                <p class="gt-brand-caption">Management System</p>
            </header>

            <section class="gt-login-card" aria-labelledby="loginHeading">
                <div class="gt-login-card-inner">
                    <h1 id="loginHeading">Welcome back to GraphTick Management System</h1>
                    <p class="gt-login-subtitle">Attendance and workforce management, simplified.</p>

                    <?php if ($m = flash('error')): ?>
                        <div class="gt-alert" role="alert"><?= e($m) ?></div>
                    <?php endif; ?>
                    <?php if ($m = flash('success')): ?>
                        <div class="gt-alert gt-success" role="status"><?= e($m) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= url('login') ?>" id="loginForm">
                        <?= csrf_field() ?>
                        <div class="gt-field">
                            <div class="gt-label-row">
                                <label class="gt-label" for="loginIdentity">Username or work email</label>
                            </div>
                            <div class="gt-input-group">
                                <input id="loginIdentity" name="login" class="form-control"
                                    placeholder="Username or work email" value="<?= e(old('login')) ?>"
                                    autocomplete="username" required autofocus>
                                <span class="gt-input-addon" aria-hidden="true"><i class="fas fa-user"></i></span>
                            </div>
                        </div>

                        <div class="gt-field">
                            <div class="gt-label-row">
                                <label class="gt-label" for="loginPassword">Password</label>
                                <a class="gt-forgot" href="<?= url('forgot-password') ?>">Forgot password?</a>
                            </div>
                            <div class="gt-input-group">
                                <input id="loginPassword" type="password" name="password" class="form-control"
                                    placeholder="Enter your password" autocomplete="current-password" required>
                                <button type="button" class="gt-input-addon gt-password-toggle" id="togglePassword"
                                    aria-label="Show password"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>

                        <button class="gt-submit" id="loginSubmit" type="submit">
                            <span class="login-submit-text">Sign in to GraphTick Management System</span>
                            <span class="login-submit-loading d-none"><i class="fas fa-spinner fa-spin mr-1"></i>Signing in…</span>
                        </button>
                    </form>

                    <?php if (setting('public_kiosk_enabled', '1') === '1' && trim((string) setting('kiosk_access_key', '')) === ''): ?>
                        <a class="gt-kiosk" href="<?= e(kiosk_url()) ?>"><i class="fas fa-qrcode mr-1"></i> Open Attendance Kiosk</a>
                    <?php endif; ?>
                </div>
            </section>

            <p class="gt-footer">GraphTick Management System · Developer: Malick Umair Rehan · <a href="mailto:seakumbdigital@gmail.com">seakumbdigital@gmail.com</a> · <a href="https://wa.me/923122384584" target="_blank" rel="noopener">WhatsApp</a></p>
        </div>
    </main>

    <script>
        (() => {
            const password = document.getElementById('loginPassword');
            const toggle = document.getElementById('togglePassword');
            const form = document.getElementById('loginForm');
            const submit = document.getElementById('loginSubmit');
            toggle?.addEventListener('click', () => {
                const visible = password.type === 'text';
                password.type = visible ? 'password' : 'text';
                toggle.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
                toggle.querySelector('i').className = visible ? 'fas fa-eye' : 'fas fa-eye-slash';
            });
            form?.addEventListener('submit', () => {
                submit.disabled = true;
                submit.querySelector('.login-submit-text')?.classList.add('d-none');
                submit.querySelector('.login-submit-loading')?.classList.remove('d-none');
            });
        })();
        if ('serviceWorker' in navigator) navigator.serviceWorker.register('./sw.js', {scope:'./'}).catch(() => {});
    </script>
</body>

</html>
