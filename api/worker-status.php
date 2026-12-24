<?php
declare(strict_types=1);
require __DIR__ . '/../includes/news.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
function statusReply(int $code, array $body): void { http_response_code($code); echo jsonValue($body); exit; }
try {
    if (strlen(SFC_NEWS_TOKEN)<32 || !hash_equals(SFC_NEWS_TOKEN,(string)($_SERVER['HTTP_X_SF_TOKEN']??''))) statusReply(403,['ok'=>false]);
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST') statusReply(405,['ok'=>false]);
    $data = json_decode((string)file_get_contents('php://input',false,null,0,8000),true);
    if (!is_array($data)) statusReply(400,['ok'=>false]);
    $run = input($data,'run_id',32); $status=input($data,'status',12); $message=input($data,'message',1000); $drafts=max(0,min(3,(int)input($data,'drafts',4)));
    if (!preg_match('/^[a-f0-9]{32}$/D',$run) || !in_array($status,['running','finished','failed'],true)) statusReply(422,['ok'=>false]);
    $now=date('Y-m-d H:i:s');
    if ($status==='running') {
        portalDB()->prepare('INSERT INTO worker_state(id,run_id,status,message,started_at,updated_at,drafts) VALUES(1,?,?,?,?,?,0) ON DUPLICATE KEY UPDATE run_id=VALUES(run_id),status=VALUES(status),message=VALUES(message),started_at=VALUES(started_at),updated_at=VALUES(updated_at),drafts=0')->execute([$run,$status,$message,$now,$now]);
    } else {
        portalDB()->prepare('UPDATE worker_state SET status=?,message=?,updated_at=?,drafts=? WHERE id=1 AND run_id=?')->execute([$status,$message,$now,$drafts,$run]);
    }
    statusReply(200,['ok'=>true]);
} catch (Throwable $error) { error_log((string)$error); statusReply(503,['ok'=>false]); }
