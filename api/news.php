<?php
declare(strict_types=1);
require __DIR__ . '/../includes/news.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
header('X-Robots-Tag: noindex');
try {
    $data = newsFeed($_GET);
    http_response_code($data['status']);
    unset($data['status']);
    echo jsonValue($data);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(503);
    echo jsonValue(['ok'=>false,'error'=>'Layanan berita sementara tidak tersedia.']);
}
