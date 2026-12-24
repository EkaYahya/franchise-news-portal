<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin.php';
requireAdmin();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
$_SESSION = [];
session_destroy();
header('Location: '.webUrl('admin/'));
