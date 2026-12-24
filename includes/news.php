<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

const NEWS_DAILY_CAP = 3;
const NEWS_SOURCE_DAYS = 7;
const NEWS_REVIEW_DAYS = 3;
const NEWS_AUTO_SCHEDULE = true;                 // draf AI langsung dijadwalkan tayang
const NEWS_AUTO_SLOTS = ['08:00', '12:00', '16:00']; // jam tayang WIB, mulai besok

function newsCategories(): array {
    return ['waralaba'=>'Waralaba','kemitraan'=>'Kemitraan','ekspansi'=>'Ekspansi Brand','peluang-usaha'=>'Peluang Usaha','regulasi'=>'Regulasi'];
}
function newsCategory(string $key): string { return isset(newsCategories()[$key]) ? $key : 'waralaba'; }
function newsIsExpired(array $row): bool {
    if ($row['origin'] !== 'ai') return false;
    $base = strtotime($row['created_at']);
    return $base !== false && $base < time() - NEWS_REVIEW_DAYS * 86400;
}
// Artikel terjadwal = status 'published' dengan published_at di masa depan.
// Waktu dibandingkan dengan jam PHP (WIB), bukan NOW() MySQL, supaya zona waktu server DB tidak berpengaruh.
function newsNow(): string { return date('Y-m-d H:i:s'); }
function newsIsScheduled(array $row): bool {
    return $row['status'] === 'published' && $row['published_at'] && $row['published_at'] > newsNow();
}
// Slot pertama yang masih kosong, mulai besok (maks. 60 hari ke depan).
function newsNextSlot(): string {
    $taken = array_flip(array_column(dbRows("SELECT DATE_FORMAT(published_at,'%Y-%m-%d %H:%i') t FROM news_articles WHERE status='published' AND published_at>=?", [date('Y-m-d 00:00:00', strtotime('tomorrow'))]), 't'));
    for ($day = 1; $day <= 60; $day++) {
        $date = date('Y-m-d', strtotime("+$day day"));
        foreach (NEWS_AUTO_SLOTS as $slot) if (!isset($taken["$date $slot"])) return "$date $slot:00";
    }
    return date('Y-m-d', strtotime('+61 day')) . ' ' . NEWS_AUTO_SLOTS[0] . ':00';
}
// Artikel terkait yang sudah tayang (rubrik sama didahulukan) untuk internal link.
function newsRelated(array $row, int $limit = 3): array {
    return dbRows("SELECT slug,title FROM news_articles WHERE status='published' AND published_at<=? AND id<>? AND slug IS NOT NULL ORDER BY (category=?) DESC, published_at DESC LIMIT $limit", [newsNow(), (int) ($row['id'] ?? 0), $row['category'] ?? '']);
}
// Tambah link SEO ke isi artikel saat ditampilkan (berlaku juga untuk artikel lama):
// nama brand pertama -> halaman brand di direktori .id, "Baca juga" di tengah, dan "Artikel terkait" di akhir.
function newsLinkify(string $html, array $row): string {
    if ($html === '') return $html;
    $related = newsRelated($row);
    $brand = directoryBrands()[$row['cta_brand_slug'] ?? ''] ?? directoryBrands()[newsMatchBrand($html) ?? ''] ?? null;
    $doc = new DOMDocument();
    $old = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8" ?><div id="sfc-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    $root = $doc->getElementById('sfc-root');
    if (!$root) { libxml_use_internal_errors($old); return $html; }
    if ($brand && mb_strlen($brand['name']) >= 4) {
        $xpath = new DOMXPath($doc);
        $pattern = '~(?<![\p{L}\p{N}])' . preg_quote($brand['name'], '~') . '(?![\p{L}\p{N}])~iu';
        foreach ($xpath->query('.//text()[not(ancestor::a) and not(ancestor::h2) and not(ancestor::h3)]', $root) as $text) {
            if (!preg_match($pattern, $text->nodeValue, $m, PREG_OFFSET_CAPTURE)) continue;
            $after = $text->splitText(mb_strlen(substr($text->nodeValue, 0, $m[0][1])));
            $after->splitText(mb_strlen($m[0][0]));
            $a = $doc->createElement('a');
            $a->setAttribute('href', DIRECTORY_URL . '/franchise/' . rawurlencode($brand['slug']) . '/');
            $a->appendChild($doc->createTextNode($m[0][0]));
            $after->parentNode->replaceChild($a, $after);
            break;
        }
    }
    $paragraphs = [];
    foreach ($root->childNodes as $child) if ($child instanceof DOMElement && $child->tagName === 'p') $paragraphs[] = $child;
    if ($related && count($paragraphs) >= 4) {
        $p = $doc->createElement('p');
        $p->setAttribute('class', 'read-also');
        $p->appendChild($doc->createElement('strong', 'Baca juga: '));
        $a = $doc->createElement('a');
        $a->setAttribute('href', webUrl('berita/' . $related[0]['slug'] . '/'));
        $a->appendChild($doc->createTextNode($related[0]['title']));
        $p->appendChild($a);
        $paragraphs[1]->parentNode->insertBefore($p, $paragraphs[1]->nextSibling);
    }
    if (count($related) > 1) {
        $h = $doc->createElement('h3', 'Artikel terkait');
        $ul = $doc->createElement('ul');
        $ul->setAttribute('class', 'related-links');
        foreach (array_slice($related, 1) as $item) {
            $li = $doc->createElement('li');
            $a = $doc->createElement('a');
            $a->setAttribute('href', webUrl('berita/' . $item['slug'] . '/'));
            $a->appendChild($doc->createTextNode($item['title']));
            $li->appendChild($a);
            $ul->appendChild($li);
        }
        $root->appendChild($h);
        $root->appendChild($ul);
    }
    $out = '';
    foreach ($root->childNodes as $child) $out .= $doc->saveHTML($child);
    libxml_clear_errors();
    libxml_use_internal_errors($old);
    return $out;
}
function newsDateTime(?string $value): string {
    $ts = $value ? strtotime($value) : false;
    if ($ts === false) return '';
    $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return date('j ', $ts) . $months[(int) date('n', $ts) - 1] . date(' Y · H:i', $ts);
}
function newsUniqueSlug(string $title, int $id): string {
    $base = substr(slugify($title), 0, 180) ?: 'berita';
    $slug = $base;
    $n = 1;
    while (dbRow('SELECT id FROM news_articles WHERE slug=? AND id<>?', [$slug, $id])) $slug = $base . '-' . ++$n;
    return $slug;
}
function directoryBrands(): array {
    static $brands;
    if ($brands === null) {
        $raw = is_file(__DIR__ . '/directory-brands.json') ? json_decode(file_get_contents(__DIR__ . '/directory-brands.json'), true) : [];
        $brands = array_column(is_array($raw) ? $raw : [], null, 'slug');
    }
    return $brands;
}
function newsMatchBrand(string $text): ?string {
    $plain = mb_strtolower(strip_tags($text));
    $best = null;
    $score = 0;
    foreach (directoryBrands() as $slug => $brand) {
        $name = mb_strtolower(trim($brand['name']));
        if (mb_strlen($name) < 4) continue;
        $hits = preg_match_all('~(?<![\p{L}\p{N}])' . preg_quote($name, '~') . '(?![\p{L}\p{N}])~u', $plain);
        $rank = $hits * 100 + mb_strlen($name);
        if ($hits > 0 && $rank > $score) { $best = $slug; $score = $rank; }
    }
    return $best;
}
function newsCta(array $row): array {
    $brand = directoryBrands()[$row['cta_brand_slug'] ?? ''] ?? null;
    $partnership = $brand && in_array($brand['type'], ['Franchise','Kemitraan','Master franchise','Lisensi'], true);
    $path = $partnership ? '/franchise/' . rawurlencode($brand['slug']) . '/' : '/';
    return [
        'label' => $partnership ? 'Minta info kemitraan ' . $brand['name'] : 'Cari franchise sesuai modal',
        'text' => $partnership ? 'Tanyakan paket, biaya, dan kebutuhan lokasi ' . $brand['name'] . ' melalui SeputarFranchise.id.' : 'Bandingkan brand, biaya, dan syarat kemitraan di direktori SeputarFranchise.id.',
        'url' => DIRECTORY_URL . $path . '?' . http_build_query(['utm_source'=>'seputarfranchise.com','utm_medium'=>'berita','utm_campaign'=>$row['slug'] ?? '']),
    ];
}
function newsPublic(array $row, bool $full): array {
    $out = [
        'slug'=>$row['slug'], 'title'=>$row['title'], 'summary'=>(string) $row['summary'], 'category'=>newsCategory($row['category']),
        'image'=>articleImageUrl($row['image']), 'image_caption'=>(string) $row['image_caption'],
        'source_name'=>(string) $row['source_name'], 'source_url'=>(string) $row['source_url'], 'source_published_at'=>$row['source_published_at'],
        'published_at'=>$row['published_at'], 'updated_at'=>$row['updated_at'], 'origin'=>$row['origin'],
    ];
    if ($full) {
        $out['content'] = newsLinkify(safeHtml($row['content']), $row);
        $out['cta'] = newsCta($row);
    }
    return $out;
}
function newsFeed(array $query): array {
    $slug = input($query, 'slug', 200);
    if ($slug !== '') {
        $row = dbRow("SELECT * FROM news_articles WHERE slug=? AND status='published' AND published_at<=?", [$slug, newsNow()]);
        return $row ? ['status'=>200,'ok'=>true,'article'=>newsPublic($row, true)] : ['status'=>404,'ok'=>false,'error'=>'Berita tidak ditemukan.'];
    }
    if (isset($query['sitemap'])) {
        return ['status'=>200,'ok'=>true,'items'=>dbRows("SELECT slug,GREATEST(COALESCE(updated_at,published_at),published_at) lastmod FROM news_articles WHERE status='published' AND published_at<=? ORDER BY published_at DESC LIMIT 5000", [newsNow()])];
    }
    $page = max(1, min(500, (int) input($query, 'page', 4)));
    $conditions = ["status='published'", 'published_at<=?'];
    $params = [newsNow()];
    $category = input($query, 'category', 30);
    if (isset(newsCategories()[$category])) { $conditions[] = 'category=?'; $params[] = $category; }
    $search = input($query, 'q', 120);
    if ($search !== '') {
        $conditions[] = '(title LIKE ? OR summary LIKE ?)';
        $term = '%' . str_replace(['\\','%','_'],['\\\\','\\%','\\_'],$search) . '%';
        array_push($params, $term, $term);
    }
    $rows = dbRows('SELECT * FROM news_articles WHERE ' . implode(' AND ', $conditions) . ' ORDER BY published_at DESC,id DESC LIMIT 21 OFFSET ' . (($page - 1) * 20), $params);
    return ['status'=>200,'ok'=>true,'page'=>$page,'has_more'=>count($rows)>20,'items'=>array_map(fn($row)=>newsPublic($row,false),array_slice($rows,0,20))];
}
function newsDailyCount(): int {
    return (int) dbRow("SELECT COUNT(*) n FROM news_articles WHERE origin='ai' AND status IN ('draft','published') AND created_at>=?", [date('Y-m-d 00:00:00')])['n'];
}
