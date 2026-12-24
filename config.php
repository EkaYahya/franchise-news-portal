<?php
declare(strict_types=1);
$local = is_file(__DIR__ . '/config.local.php') ? (array) require __DIR__ . '/config.local.php' : [];
$setting = static function (string $name, string $default = '') use ($local): string {
    $value = getenv('SFC_' . strtoupper($name));
    return $value !== false ? $value : (string) ($local[$name] ?? $default);
};
define('PORTAL_URL', rtrim($setting('portal_url', 'https://seputarfranchise.com'), '/'));
define('DIRECTORY_URL', rtrim($setting('directory_url', 'https://seputarfranchise.id'), '/'));
define('SFC_DB_HOST', $setting('db_host', 'localhost'));
define('SFC_DB_USER', $setting('db_user'));
define('SFC_DB_PASS', $setting('db_pass'));
define('SFC_DB_NAME', $setting('db_name'));
define('SFC_NEWS_TOKEN', $setting('news_token'));
define('SFC_UPLOAD_DIR', __DIR__ . '/assets/uploads/');
define('PREVIEW_ENABLED', !empty($local['preview_enabled']) && in_array(parse_url(PORTAL_URL, PHP_URL_HOST), ['localhost', '127.0.0.1'], true));
unset($setting, $local);
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
