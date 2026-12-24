<?php
declare(strict_types=1);
require_once __DIR__ . '/news.php';

function adminSession(): void {
    if (session_status() !== PHP_SESSION_NONE) return;
    session_name('SFC_PORTAL_ADMIN');
    ini_set('session.use_strict_mode','1');
    session_set_cookie_params(['lifetime'=>0,'path'=>(parse_url(PORTAL_URL,PHP_URL_PATH) ?: '') . '/','secure'=>str_starts_with(PORTAL_URL,'https://'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
}
function csrfToken(): string { return $_SESSION['csrf'] ?? ($_SESSION['csrf'] = bin2hex(random_bytes(32))); }
function csrfField(): string { return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">'; }
function verifyCsrf(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrfToken(),$_POST['csrf'])) { http_response_code(403); exit('Form kedaluwarsa. Muat ulang halaman.'); }
}
function adminLoggedIn(): bool { return !empty($_SESSION['admin_id']); }
function requireAdmin(): void {
    adminSession();
    if (!adminLoggedIn()) { header('Location: '.webUrl('admin/')); exit; }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') verifyCsrf();
}
function adminLogin(string $user, string $password): bool {
    if (!rateLimit('portal_login',10,900)) return false;
    $admin = dbRow('SELECT id,username,password FROM admins WHERE username=?',[$user]);
    if (!$admin || !password_verify($password,$admin['password'])) return false;
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['username'] = $admin['username'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return true;
}
function adminHead(string $title, bool $loggedIn = true): void { ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title><?= e($title) ?> | Redaksi SeputarFranchise.com</title><link rel="icon" href="<?= e(webUrl('assets/icon-news.png')) ?>"><link rel="stylesheet" href="<?= e(webUrl('assets/admin.css')) ?>?v=<?= filemtime(__DIR__.'/../assets/admin.css') ?>"></head><body>
<?php if ($loggedIn): ?><header class="topbar"><div class="topbar-inner"><a href="<?= e(webUrl('admin/news.php')) ?>" class="logo"><img src="<?= e(webUrl('assets/logo-news.webp')) ?>" alt="SeputarFranchise.com"></a><nav aria-label="Navigasi redaksi"><a href="<?= e(webUrl('admin/news.php')) ?>">Berita</a><a href="<?= e(webUrl()) ?>" target="_blank" rel="noopener">Buka portal ↗</a></nav><form action="<?= e(webUrl('admin/logout.php')) ?>" method="post"><?= csrfField() ?><button class="btn outline" type="submit">Keluar</button></form></div></header><main class="admin-container"><?php else: ?><main class="login-page"><?php endif; ?>
<?php }
function adminFoot(): void { ?></main></body></html><?php }
