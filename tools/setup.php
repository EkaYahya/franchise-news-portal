<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/bootstrap.php';
$db = portalDB();
foreach (explode(';', file_get_contents(__DIR__ . '/../database/schema.sql')) as $statement) {
    if (trim($statement) !== '') $db->exec($statement);
}
$username = getenv('SFC_ADMIN_USERNAME');
$password = getenv('SFC_ADMIN_PASSWORD');
if ($username !== false && $password !== false) {
    if (trim($username) === '' || mb_strlen($username) > 100 || strlen($password) < 12) exit("Username wajib diisi dan password minimal 12 karakter.\n");
    $db->prepare('INSERT INTO admins(username,password) VALUES (?,?) ON DUPLICATE KEY UPDATE password=VALUES(password)')->execute([$username,password_hash($password,PASSWORD_DEFAULT)]);
    echo "Akun admin portal siap.\n";
}
echo 'Database portal siap. Total admin: ' . dbRow('SELECT COUNT(*) n FROM admins')['n'] . "\n";
