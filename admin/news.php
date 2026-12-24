<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin.php';
requireAdmin();

$base = webUrl('admin/news.php');
$id = (int) input($_GET,'id',12);
$new = isset($_GET['new']);
$article = $id > 0 ? dbRow('SELECT * FROM news_articles WHERE id=?',[$id]) : null;
if ($id > 0 && !$article) { http_response_code(404); exit('Berita tidak ditemukan.'); }
$error = '';
$labels = ['draft'=>'Draf','published'=>'Terbit','rejected'=>'Dibuang'];
$defaults = ['id'=>0,'title'=>'','summary'=>'','content'=>'','category'=>'waralaba','image'=>null,'image_caption'=>'','source_url'=>'','source_name'=>'','source_title'=>'','source_published_at'=>null,'cta_brand_slug'=>null,'status'=>'draft','origin'=>'manual','review_note'=>'','model'=>'','slug'=>null,'created_at'=>date('Y-m-d H:i:s'),'published_at'=>null];
if ($new) $article = $defaults;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $article) {
    $action = input($_POST,'action',20);
    $db = portalDB();
    $db->beginTransaction();
    try {
        if (!$new) $article = dbRow('SELECT * FROM news_articles WHERE id=? FOR UPDATE',[$id]);
        if (!$article) throw new RuntimeException('Berita tidak ditemukan.');
        if (!$new && in_array($action,['reject','withdraw'],true)) {
            // Jadwal yang dibatalkan dikosongkan, supaya saat diterbitkan ulang tidak otomatis ikut jadwal lama.
            $keepDate = $article['published_at'] && $article['published_at'] <= newsNow() ? $article['published_at'] : null;
            $db->prepare('UPDATE news_articles SET status=?,published_at=?,updated_at=? WHERE id=?')->execute([$action==='reject'?'rejected':'draft',$keepDate,date('Y-m-d H:i:s'),$id]);
        } elseif (in_array($action,['save','publish','schedule'],true)) {
            $scheduleInput = input($_POST,'publish_at',40);
            $scheduleTs = $scheduleInput !== '' ? strtotime($scheduleInput) : null;
            $isScheduled = newsIsScheduled($article);
            $title = input($_POST,'title',255);
            $summary = input($_POST,'summary',500);
            $content = safeHtml(input($_POST,'content',100000));
            $category = newsCategory(input($_POST,'category',30));
            $source = input($_POST,'source_url',700);
            $sourceName = input($_POST,'source_name',150);
            $sourceTitle = input($_POST,'source_title',500);
            $sourceDate = input($_POST,'source_published_at',40);
            $sourceTs = $sourceDate !== '' ? strtotime($sourceDate) : null;
            $publishedSource = $sourceTs ? date('Y-m-d H:i:s',$sourceTs) : null;
            $brand = input($_POST,'cta_brand_slug',180);
            $brand = isset(directoryBrands()[$brand]) ? $brand : null;
            $image = $article['image'];
            $caption = input($_POST,'image_caption',255);
            $hash = $source !== '' ? hash('sha256',strtolower($source)) : null;
            if ($title === '') $error = 'Judul wajib diisi.';
            elseif ($source !== '' && !httpUrl($source)) $error = 'URL sumber tidak valid.';
            elseif ($sourceDate !== '' && (!$sourceTs || $sourceTs > time()+300)) $error = 'Tanggal sumber tidak valid.';
            elseif ($hash && dbRow('SELECT id FROM news_articles WHERE source_hash=? AND id<>?',[$hash,$id])) $error = 'Sumber ini sudah digunakan oleh berita lain.';
            elseif ($action !== 'save' && mb_strlen(trim(strip_tags($content))) < 100) $error = 'Isi artikel minimal 100 karakter sebelum terbit.';
            elseif ($article['origin']==='ai' && ($source==='' || !$publishedSource)) $error = 'Berita AI memerlukan URL dan tanggal sumber.';
            elseif ($action !== 'save' && $article['status'] !== 'published' && newsIsExpired($article)) $error = 'Draf AI sudah kedaluwarsa.';
            elseif (($action === 'schedule' || ($action === 'save' && $isScheduled && $scheduleInput !== '')) && (!$scheduleTs || $scheduleTs <= time() + 60)) $error = 'Waktu jadwal terbit harus di masa depan (minimal 1 menit dari sekarang).';
            if ($error === '' && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = uploadNewsImage($_FILES['image']);
                if (isset($upload['error'])) $error = $upload['error'];
                else $image = $newImage = $upload['path'];
            } elseif ($error === '' && isset($_POST['remove_image'])) $image = null;
            $article = array_merge($article,['title'=>$title,'summary'=>$summary,'content'=>$content,'category'=>$category,'source_url'=>$source,'source_name'=>$sourceName,'source_title'=>$sourceTitle,'source_published_at'=>$publishedSource,'cta_brand_slug'=>$brand,'image_caption'=>$caption]);
            if ($error === '') {
                $now = date('Y-m-d H:i:s');
                if ($new) {
                    $db->prepare("INSERT INTO news_articles(title,content,category,origin,status,created_at) VALUES (?,?,?,'manual','draft',?)")->execute([$title,$content,$category,$now]);
                    $id = (int) $db->lastInsertId();
                }
                $status = $article['status']; $slug = $article['slug']; $publishedAt = $article['published_at'];
                if ($action === 'publish') {
                    // Artikel terjadwal yang diterbitkan sekarang: tanggal terbit dimajukan ke saat ini.
                    $status='published'; $slug=$slug ?: newsUniqueSlug($title,$id); $publishedAt=(!$publishedAt || $isScheduled) ? $now : $publishedAt;
                } elseif ($action === 'schedule' || ($isScheduled && $scheduleTs)) {
                    $status='published'; $slug=$slug ?: newsUniqueSlug($title,$id); $publishedAt=date('Y-m-d H:i:s',$scheduleTs);
                }
                $db->prepare('UPDATE news_articles SET title=?,summary=?,category=?,content=?,source_url=?,source_hash=?,source_name=?,source_title=?,source_published_at=?,cta_brand_slug=?,image=?,image_caption=?,status=?,slug=?,published_at=?,updated_at=? WHERE id=?')
                    ->execute([$title,$summary?:null,$category,$content,$source?:null,$hash,$sourceName?:null,$sourceTitle?:null,$publishedSource,$brand,$image,$image?($caption?:null):null,$status,$slug,$publishedAt,$now,$id]);
            }
        } else $error = 'Aksi tidak valid.';
        if ($error === '') {
            $db->commit();
            header('Location: '.$base.'?id='.$id.'&saved=1'); exit;
        }
        $db->rollBack();
    } catch (Throwable $errorObject) {
        if ($db->inTransaction()) $db->rollBack();
        if (!empty($newImage)) removeNewImage($newImage);
        error_log((string)$errorObject);
        $error = 'Perubahan gagal disimpan. Coba lagi.';
    }
}

adminHead($article ? ($new?'Tambah berita':'Sunting berita') : 'Kelola berita');
?>
<div class="page-header"><div><h1><?= $article ? ($new?'Tambah berita':'Sunting berita') : 'Redaksi berita' ?></h1><p>SeputarFranchise.com · <?= $article ? 'Periksa isi, sumber, foto dan CTA.' : 'Kelola draf AI dan artikel portal.' ?></p></div><?php if ($article): ?><a class="btn outline" href="<?= e($base) ?>">← Daftar berita</a><?php else: ?><a class="btn primary" href="<?= e($base.'?new=1') ?>">+ Tambah berita</a><?php endif; ?></div>
<?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="alert success" role="status">Berita berhasil disimpan.</div><?php endif; ?>
<?php if ($article):
    $expired = $article['status'] !== 'published' && newsIsExpired($article); $cta = newsCta($article);
    $scheduled = newsIsScheduled($article);
    $lastSlot = dbRow("SELECT MAX(published_at) m FROM news_articles WHERE status='published' AND published_at>?",[newsNow()])['m'] ?? null;
    $scheduleValue = $_SERVER['REQUEST_METHOD']==='POST' ? input($_POST,'publish_at',40) : ($scheduled ? date('Y-m-d\TH:i',strtotime($article['published_at'])) : '');
?>
<form method="post" enctype="multipart/form-data" action="<?= e($base.($new?'?new=1':'?id='.$id)) ?>"><?= csrfField() ?>
<div class="editor-grid"><div class="card editor-main"><h2>Isi berita</h2><label for="title">Judul berita</label><input id="title" name="title" value="<?= e($article['title']) ?>" maxlength="255" required><label for="summary">Ringkasan</label><textarea id="summary" name="summary" rows="3" maxlength="500"><?= e($article['summary']) ?></textarea><label id="content-label" for="content">Isi artikel</label><textarea id="content" name="content" rows="20"><?= e($article['content']) ?></textarea><div id="news-editor" class="news-editor" role="textbox" aria-multiline="true" aria-labelledby="content-label" contenteditable="true" hidden><?= safeHtml($article['content']) ?></div><div class="editor-help">Gunakan Enter untuk paragraf baru. Konten dapat disunting langsung.</div></div>
<aside class="editor-aside"><section class="card"><h2>Publikasi</h2><div class="status-line"><span class="pill <?= $scheduled?'scheduled':e($article['status']) ?>"><?= $expired?'Kedaluwarsa':($scheduled?'Terjadwal':e($labels[$article['status']])) ?></span><span class="muted"><?= $article['origin']==='ai'?'Draf AI':'Artikel manual' ?></span></div><?php if ($scheduled): ?><p class="schedule-note">Tayang otomatis <strong><?= e(newsDateTime($article['published_at'])) ?> WIB</strong></p><?php endif; ?><label for="category">Rubrik</label><select id="category" name="category"><?php foreach(newsCategories() as $key=>$label): ?><option value="<?= e($key) ?>" <?= $article['category']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select>
<?php if (!$expired && ($article['status']!=='published' || $scheduled)): ?><label for="publish_at">Jadwal terbit (WIB)</label><input type="datetime-local" id="publish_at" name="publish_at" value="<?= e($scheduleValue) ?>" min="<?= e(date('Y-m-d\TH:i')) ?>"><small><?= $scheduled ? 'Ubah tanggal lalu klik Simpan perubahan.' : 'Isi tanggal lalu klik Jadwalkan. Artikel tayang otomatis di waktu itu.' ?><?php if ($lastSlot): ?> Jadwal terakhir di antrean: <?= e(newsDateTime($lastSlot)) ?> WIB.<?php endif; ?></small><?php endif; ?>
<div class="actions"><button class="btn outline" name="action" value="save">Simpan <?= $new?'draf':'perubahan' ?></button><?php if (!$expired && $article['status']!=='published'): ?><button class="btn primary" name="action" value="schedule">Jadwalkan</button><?php endif; ?><?php if (!$expired && ($article['status']!=='published' || $scheduled)): ?><button class="btn <?= $scheduled?'primary':'outline' ?>" name="action" value="publish">Terbitkan sekarang</button><?php endif; ?><?php if (!$new && $article['status']==='published'): ?><?php if (!$scheduled): ?><a class="btn outline" href="<?= e(webUrl('berita/'.$article['slug'].'/')) ?>" target="_blank" rel="noopener">Lihat artikel ↗</a><?php endif; ?><button class="btn danger" name="action" value="withdraw" formnovalidate><?= $scheduled?'Batalkan jadwal':'Tarik publikasi' ?></button><?php elseif (!$new && $article['status']!=='rejected'): ?><button class="btn danger" name="action" value="reject" formnovalidate>Buang draf</button><?php endif; ?></div></section>
<section class="card"><h2>Foto utama</h2><?php if ($url=articleImageUrl($article['image'])): ?><img class="photo-preview" src="<?= e($url) ?>" alt="Foto berita"><label class="checkbox"><input type="checkbox" name="remove_image" value="1"> Lepas foto</label><?php endif; ?><label for="image">Upload foto</label><input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, WebP · Maks. 5 MB. Jika kosong, gunakan ilustrasi rubrik.</small><label for="image_caption">Keterangan / kredit foto</label><input id="image_caption" name="image_caption" value="<?= e($article['image_caption']) ?>" maxlength="255"></section>
<section class="card"><h2>CTA kemitraan</h2><label for="cta_brand_slug">Brand terkait</label><select id="cta_brand_slug" name="cta_brand_slug"><option value="">Direktori .id</option><?php foreach(directoryBrands() as $slug=>$brand): ?><option value="<?= e($slug) ?>" <?= $article['cta_brand_slug']===$slug?'selected':'' ?>><?= e($brand['name'].' — '.($brand['type']?:'Status belum diketahui')) ?></option><?php endforeach; ?></select><p class="muted"><?= e($cta['label']) ?></p><a href="<?= e($cta['url']) ?>" target="_blank" rel="noopener" class="text-link">Cek tautan CTA ↗</a></section>
<section class="card"><h2>Sumber berita</h2><label for="source_url">URL sumber</label><input id="source_url" name="source_url" type="url" maxlength="700" value="<?= e($article['source_url']) ?>"><label for="source_name">Nama penerbit</label><input id="source_name" name="source_name" maxlength="150" value="<?= e($article['source_name']) ?>"><label for="source_title">Judul sumber</label><input id="source_title" name="source_title" maxlength="500" value="<?= e($article['source_title']) ?>"><label for="source_published_at">Tanggal terbit (WIB)</label><input type="datetime-local" id="source_published_at" name="source_published_at" value="<?= e($article['source_published_at']?date('Y-m-d\TH:i',strtotime($article['source_published_at'])):'') ?>"><?php if ($article['source_url'] && httpUrl($article['source_url'])): ?><a href="<?= e($article['source_url']) ?>" class="text-link" target="_blank" rel="noopener noreferrer">Baca sumber asli ↗</a><?php endif; ?><?php if($article['review_note']): ?><p class="review-note"><strong>Catatan AI</strong><br><?= e($article['review_note']) ?></p><?php endif; ?><?php if($article['model']): ?><small>Model <?= e($article['model']) ?></small><?php endif; ?></section></aside></div></form>
<script src="<?= e(webUrl('assets/news-editor.js')) ?>" defer></script>
<?php else:
    // "Terjadwal" adalah tab virtual: status published dengan published_at di masa depan.
    $labels = ['draft'=>'Draf','scheduled'=>'Terjadwal','published'=>'Terbit','rejected'=>'Dibuang'];
    $status = input($_GET,'status',20) ?: 'draft'; if (!isset($labels[$status])) $status='draft';
    $page = max(1,min(500,(int) input($_GET,'page',4)));
    $now = newsNow();
    $counts = array_column(dbRows("SELECT CASE WHEN status='published' AND published_at>? THEN 'scheduled' ELSE status END s,COUNT(*) n FROM news_articles GROUP BY s",[$now]),'n','s');
    $offset = ($page-1)*30;
    if ($status === 'scheduled') $rows = dbRows("SELECT * FROM news_articles WHERE status='published' AND published_at>? ORDER BY published_at ASC,id ASC LIMIT 31 OFFSET $offset",[$now]);
    elseif ($status === 'published') $rows = dbRows("SELECT * FROM news_articles WHERE status='published' AND published_at<=? ORDER BY published_at DESC,id DESC LIMIT 31 OFFSET $offset",[$now]);
    else $rows = dbRows("SELECT * FROM news_articles WHERE status=? ORDER BY created_at DESC,id DESC LIMIT 31 OFFSET $offset",[$status]);
    $nextSlot = dbRow("SELECT MIN(published_at) m FROM news_articles WHERE status='published' AND published_at>?",[$now])['m'] ?? null;
    $worker = dbRow('SELECT * FROM worker_state WHERE id=1');
?>
<div class="stats"><div class="stat"><span>Draf menunggu review</span><strong><?= (int)($counts['draft']??0) ?></strong></div><div class="stat"><span>Berita terbit</span><strong><?= (int)($counts['published']??0) ?></strong></div><div class="stat"><span>Stok terjadwal</span><strong><?= (int)($counts['scheduled']??0) ?></strong><small><?= $nextSlot ? 'Berikutnya '.e(newsDateTime($nextSlot)).' WIB' : 'Belum ada antrean' ?></small></div><div class="stat"><span>Draf AI hari ini</span><strong><?= newsDailyCount() ?> / <?= NEWS_DAILY_CAP ?></strong><small>Jadwal 06.00 · 12.00 · 18.00 WIB</small></div></div>
<section class="card worker-status"><div><h2>Status AI lokal</h2><?php if($worker): ?><p><strong><?= e(['running'=>'Sedang berjalan','finished'=>'Selesai','failed'=>'Terkendala'][$worker['status']]) ?></strong> · <?= e($worker['updated_at']) ?> WIB</p><p class="muted"><?= e($worker['message']) ?></p><?php else: ?><p class="muted">Menunggu laporan pertama dari PC AI lokal.</p><?php endif; ?></div><span class="pill <?= $worker && $worker['status']==='finished'?'published':'draft' ?>">06.00 · 12.00 · 18.00 WIB</span></section>
<section class="card"><div class="tabs" aria-label="Status berita"><?php foreach($labels as $key=>$label): ?><a class="<?= $key===$status?'active':'' ?>" href="<?= e($base.'?status='.$key) ?>"><?= e($label) ?> <span><?= (int)($counts[$key]??0) ?></span></a><?php endforeach; ?></div>
<?php if (!$rows): ?><div class="empty"><h2>Belum ada <?= e(mb_strtolower($labels[$status])) ?> berita</h2><p><?= $status==='draft'?'Draf AI akan muncul di sini. Lu juga bisa membuat artikel secara manual.':'Berita dengan status ini akan tampil di sini.' ?></p><?php if ($status==='draft'): ?><a class="btn primary" href="<?= e($base.'?new=1') ?>">Tambah berita manual</a><?php endif; ?></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Berita</th><th>Jenis</th><th>Rubrik</th><th>Waktu (WIB)</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php foreach(array_slice($rows,0,30) as $row): ?><tr><td><strong><?= e($row['title']) ?></strong><small><?= e($row['summary']) ?></small></td><td><?= $row['origin']==='ai'?'AI':'Manual' ?></td><td><?= e(newsCategories()[$row['category']]??'Waralaba') ?></td><td><?= e(in_array($status,['published','scheduled'],true) ? newsDateTime($row['published_at']) : ($row['source_published_at']?:$row['created_at'])) ?></td><td><span class="pill <?= e($status) ?>"><?= $status==='draft'&&newsIsExpired($row)?'Kedaluwarsa':e($labels[$status]) ?></span></td><td><a class="btn outline small" href="<?= e($base.'?id='.$row['id']) ?>">Edit</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<div class="actions pagination"><?php if($page>1): ?><a class="btn outline" href="<?= e($base.'?status='.$status.'&page='.($page-1)) ?>">Sebelumnya</a><?php endif; ?><?php if(count($rows)>30): ?><a class="btn outline" href="<?= e($base.'?status='.$status.'&page='.($page+1)) ?>">Berikutnya</a><?php endif; ?></div></section>
<?php endif; adminFoot(); ?>
