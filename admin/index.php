<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin.php';
adminSession();
if (adminLoggedIn()) { header('Location: '.webUrl('admin/news.php')); exit; }
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verifyCsrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (adminLogin(input($_POST,'username',100),$password)) { header('Location: '.webUrl('admin/news.php')); exit; }
    $error = 'Username atau password tidak valid, atau terlalu banyak percobaan.';
}
adminHead('Masuk redaksi',false);
?>
<form class="login-card" method="post"><img src="<?= e(webUrl('assets/logo-news.webp')) ?>" alt="SeputarFranchise.com" width="1080" height="211"><h1>Masuk redaksi</h1><p>Kelola dan terbitkan berita portal.</p><?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?><?= csrfField() ?><label for="username">Username</label><input id="username" name="username" autocomplete="username" required><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required><button class="btn primary" type="submit">Masuk</button><a href="<?= e(webUrl()) ?>" class="muted">Kembali ke portal</a></form>
<?php adminFoot(); ?>
