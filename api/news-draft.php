<?php
declare(strict_types=1);
require __DIR__ . '/../includes/news.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function reply(int $code, array $body): void { http_response_code($code); echo jsonValue($body); exit; }
function validSourceDate($timestamp): bool {
    return $timestamp !== false && $timestamp <= time()+300 && $timestamp >= time()-NEWS_SOURCE_DAYS*86400;
}

try {
    if (strlen(SFC_NEWS_TOKEN) < 32) reply(503, ['ok'=>false,'error'=>'Token intake portal belum dikonfigurasi.']);
    if (!hash_equals(SFC_NEWS_TOKEN, (string) ($_SERVER['HTTP_X_SF_TOKEN'] ?? ''))) {
        reply(rateLimit('intake_bad',10,3600) ? 403 : 429, ['ok'=>false,'error'=>'Token tidak valid atau batas percobaan terlampaui.']);
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $url = input($_GET,'source_url',700);
        $exists = $url !== '' && dbRow('SELECT id FROM news_articles WHERE source_hash=?',[hash('sha256',strtolower($url))]);
        $recent = $url === '' ? dbRows('SELECT COALESCE(source_title,title) title FROM news_articles WHERE created_at>=? ORDER BY id DESC LIMIT 90',[date('Y-m-d H:i:s',time()-NEWS_SOURCE_DAYS*86400)]) : [];
        reply(200,['ok'=>true,'remaining_today'=>max(0,NEWS_DAILY_CAP-newsDailyCount()),'source_exists'=>(bool)$exists,'recent_titles'=>array_column($recent,'title'),'source_window_days'=>NEWS_SOURCE_DAYS,'test_draft_supported'=>true]);
    }
    if ($method !== 'POST') reply(405,['ok'=>false,'error'=>'Gunakan POST.']);
    $data = json_decode((string) file_get_contents('php://input',false,null,0,400000),true);
    if (!is_array($data)) reply(400,['ok'=>false,'error'=>'Body harus JSON.']);
    $title = input($data,'title',255);
    $summary = input($data,'summary',500);
    $content = safeHtml(input($data,'content',100000));
    $url = input($data,'source_url',700);
    $source = input($data,'source_name',150);
    $sourceTitle = input($data,'source_title',500);
    $category = newsCategory(input($data,'category',30));
    $model = input($data,'model',120);
    $note = input($data,'review_note',1000);
    $test = ($data['test_draft'] ?? false) === true;
    $ts = strtotime(input($data,'source_published_at',40));
    if ($title === '' || mb_strlen(trim(strip_tags($content))) < 600) reply(422,['ok'=>false,'error'=>'Judul wajib diisi dan isi minimal 600 karakter.']);
    if (!httpUrl($url)) reply(422,['ok'=>false,'error'=>'URL sumber tidak valid.']);
    if (!validSourceDate($ts)) reply(422,['ok'=>false,'error'=>'Sumber harus terbit dalam '.NEWS_SOURCE_DAYS.' hari terakhir (WIB).']);
    if ($test) $note=mb_substr('[UJI AI] Draf contoh berdasarkan berita '.NEWS_SOURCE_DAYS.' hari terakhir. Periksa fakta sebelum diterbitkan. ' . $note,0,1000);
    $hash = hash('sha256',strtolower($url));
    $lock = 'sfc_intake_' . substr(hash('sha256',SFC_DB_NAME),0,32);
    if ((int) dbRow('SELECT GET_LOCK(?,5) acquired',[$lock])['acquired'] !== 1) reply(503,['ok'=>false,'error'=>'Intake sedang sibuk.']);
    try {
        $count = newsDailyCount();
        if (dbRow('SELECT id FROM news_articles WHERE source_hash=?',[$hash])) {
            $status=409; $result=['ok'=>false,'error'=>'Sumber sudah pernah masuk.'];
        } elseif ($count >= NEWS_DAILY_CAP) {
            $status=429; $result=['ok'=>false,'error'=>'Kuota draf AI hari ini sudah penuh.'];
        } elseif (!validSourceDate($ts)) {
            $status=422; $result=['ok'=>false,'error'=>'Sumber harus terbit dalam '.NEWS_SOURCE_DAYS.' hari terakhir (WIB).'];
        } else {
            // Draf AI langsung masuk antrean terjadwal (slot kosong mulai besok), kecuali draf uji.
            $scheduleAt = (!$test && NEWS_AUTO_SCHEDULE) ? newsNextSlot() : null;
            portalDB()->prepare("INSERT INTO news_articles(title,summary,category,content,source_url,source_hash,source_name,source_title,source_published_at,cta_brand_slug,review_note,model,origin,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'ai','draft',?)")
                ->execute([$title,$summary?:null,$category,$content,$url,$hash,$source?:null,$sourceTitle?:null,date('Y-m-d H:i:s',$ts),newsMatchBrand($title.' '.$content),$note?:null,$model?:null,date('Y-m-d H:i:s')]);
            $newId = (int)portalDB()->lastInsertId();
            if ($scheduleAt) portalDB()->prepare("UPDATE news_articles SET status='published',slug=?,published_at=? WHERE id=?")->execute([newsUniqueSlug($title,$newId),$scheduleAt,$newId]);
            $status=201; $result=['ok'=>true,'id'=>$newId,'scheduled_at'=>$scheduleAt,'remaining_today'=>NEWS_DAILY_CAP-$count-1];
        }
    } finally { dbRow('SELECT RELEASE_LOCK(?)',[$lock]); }
    reply($status,$result);
} catch (Throwable $error) {
    error_log((string)$error);
    reply(503,['ok'=>false,'error'=>'Layanan intake sementara tidak tersedia.']);
}
