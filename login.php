<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Validator.php';
require_once __DIR__ . '/includes/functions.php';

if (Auth::isLoggedIn()) {
    redirect('pages/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi tidak valid, silakan muat ulang halaman dan coba lagi.';
    } else {
        $username = Validator::sanitizeString($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if (!Validator::required($username) || !Validator::required($password)) {
            $error = 'Username dan password wajib diisi.';
        } else {
            $auth = new Auth();
            $result = $auth->login($username, $password);
            if ($result['success']) {
                redirect('pages/dashboard.php');
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
        <h1 class="login-title">SIM Inventaris Barang</h1>
        <p class="login-sub">Masuk untuk mengelola data inventaris</p>

        <?php if ($error): ?>
            <div class="alert-toast alert-danger">
                <i class="fa-solid fa-triangle-exclamation"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="form-modern" autocomplete="off">
            <?= Auth::csrfField() ?>
            <div class="mb-3">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required maxlength="50" autofocus>
            </div>
            <div class="mb-4">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required maxlength="255">
            </div>
            <button type="submit" class="btn-primary-modern w-100 justify-content-center">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk
            </button>
        </form>

        <div class="text-center mt-4" style="font-size:12.5px;color:var(--text-muted)">
            <i class="fa-solid fa-shield-halved"></i> Koneksi dilindungi sesi aman &amp; CSRF protection
        </div>
    </div>
</div>
</body>
</html>
