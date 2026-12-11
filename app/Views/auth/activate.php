<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e($title ?? 'Activate Account') ?> | <?= e(organization_name()) ?></title>
    <link rel="icon" type="image/png" href="<?= e(public_url('assets/graphtick-icon.png')) ?>">
    <link rel="stylesheet" href="assets/vendor/fontawesome.min.css">
    <link rel="stylesheet" href="assets/vendor/adminlte.min.css">
    <link rel="stylesheet" href="assets/css/graphtick.css">
</head>
<body class="gt-body" data-theme="light" style="display:flex;align-items:center;justify-content:center;min-height:100vh;background:var(--gt-surface-2)">
    <div class="gt-card" style="width:100%;max-width:440px">
        <div class="gt-card-body p-4">
            <div class="text-center mb-3"><img src="<?= e(brand_logo_url()) ?>" alt="GraphTick" style="height:40px"></div>
            <h1 class="h4 text-center mb-1">Activate your account</h1>
            <?php if ($valid): ?>
                <p class="text-muted text-center">Welcome, <?= e($name) ?>. Set a password to activate your account.</p>
                <form method="post" action="<?= url('activate') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="form-group"><label>New Password</label><input type="password" minlength="8" class="form-control" name="password" required></div>
                    <div class="form-group"><label>Confirm Password</label><input type="password" minlength="8" class="form-control" name="password_confirmation" required></div>
                    <button class="btn btn-primary btn-block">Activate Account</button>
                </form>
            <?php else: ?>
                <div class="text-center text-danger mb-3"><i class="fas fa-exclamation-circle fa-2x"></i></div>
                <p class="text-center">This invitation is invalid or has expired. Please contact an administrator.</p>
                <div class="text-center"><a class="btn btn-primary" href="<?= url('login') ?>">Back to login</a></div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
