<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';

function portalDB(): PDO
{
    static $db;
    if (!$db) {
        $db = new PDO('mysql:host=' . SFC_DB_HOST . ';dbname=' . SFC_DB_NAME . ';charset=utf8mb4', SFC_DB_USER, SFC_DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $db;
}
function dbRows(string $sql, array $params = []): array {
    $statement = portalDB()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}
function dbRow(string $sql, array $params = []): ?array { return dbRows($sql, $params)[0] ?? null; }
function e($value): string { return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function input(array $data, string $key, int $limit = 255): string {
    $value = $data[$key] ?? '';
    return is_scalar($value) ? mb_substr(trim(str_replace("\0", '', (string) $value)), 0, $limit) : '';
}
function webUrl(string $path = ''): string { return PORTAL_URL . '/' . ltrim($path, '/'); }
function jsonValue($value): string { return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP); }
function httpUrl(string $url): bool { return filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('~^https?://~i', $url); }
function safeHtml(string $html): string
{
    if (trim(strip_tags($html)) === '') return '';
    $doc = new DOMDocument();
    $old = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8" ?><div id="sfc-content">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    $root = $doc->getElementById('sfc-content');
    $allowed = ['div','p','br','strong','b','em','i','u','ul','ol','li','h2','h3','h4','blockquote','a','table','thead','tbody','tr','th','td'];
    $clean = static function (DOMNode $node) use (&$clean, $allowed): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (!$child instanceof DOMElement) continue;
            if (!in_array(strtolower($child->tagName), $allowed, true)) {
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                if ($child->tagName === 'a' && $attr->name === 'href' && httpUrl($attr->value)) continue;
                $child->removeAttribute($attr->name);
            }
            $clean($child);
        }
    };
    $out = '';
    if ($root) {
        $clean($root);
        foreach ($root->childNodes as $child) $out .= $doc->saveHTML($child);
    }
    libxml_clear_errors();
    libxml_use_internal_errors($old);
    return $out;
}
function slugify(string $title): string {
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) ?: $title;
    return trim(strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii)), '-');
}
function rateLimit(string $scope, int $limit, int $seconds): bool {
    $now = time();
    $key = hash('sha256', $scope . '|' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') . '|' . intdiv($now, $seconds));
    portalDB()->prepare('INSERT INTO rate_limits(bucket,attempts,expires_at) VALUES (?,1,?) ON DUPLICATE KEY UPDATE attempts=attempts+1')->execute([$key, $now + $seconds]);
    return (int) dbRow('SELECT attempts FROM rate_limits WHERE bucket=?', [$key])['attempts'] <= $limit;
}
function uploadNewsImage(array $file): array
{
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return ['error' => 'Upload foto tidak valid.'];
    if (filesize($file['tmp_name']) > 5 * 1024 * 1024) return ['error' => 'Ukuran foto maksimal 5 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    $size = @getimagesize($file['tmp_name']);
    if (!isset($types[$mime]) || !$size || $size[0] * $size[1] > 25000000) return ['error' => 'Gunakan foto JPG, PNG atau WebP yang valid.'];
    if (!is_dir(SFC_UPLOAD_DIR) && !mkdir(SFC_UPLOAD_DIR, 0755, true)) return ['error' => 'Folder upload tidak tersedia.'];
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], SFC_UPLOAD_DIR . $name)) return ['error' => 'Gagal menyimpan foto.'];
    return ['path' => $name];
}
function articleImageUrl(?string $path): ?string {
    return $path && preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $path) ? webUrl('assets/uploads/' . $path) : null;
}
function removeNewImage(?string $path): void {
    if (articleImageUrl($path) && is_file(SFC_UPLOAD_DIR . $path)) unlink(SFC_UPLOAD_DIR . $path);
}
