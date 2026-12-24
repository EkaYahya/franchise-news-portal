<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/news.php';

function h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function portalUrl(string $path = ''): string { return PORTAL_URL . '/' . ltrim($path, '/'); }
function directoryUrl(): string { return DIRECTORY_URL . '/?utm_source=seputarfranchise.com&utm_medium=berita'; }
function storyUrl(array $article): string { return portalUrl('berita/' . rawurlencode($article['slug']) . '/'); }
function queryText(string $key, int $limit): string { return is_string($_GET[$key] ?? null) ? mb_substr(trim($_GET[$key]), 0, $limit) : ''; }
function categories(): array { return newsCategories(); }
function categoryLabel(array $article): string { return categories()[$article['category'] ?? 'waralaba'] ?? 'Waralaba'; }
function listingUrl(string $category = '', string $search = '', int $page = 1): string {
    $path = isset(categories()[$category]) ? 'rubrik/' . $category . '/' : '';
    $query = array_filter(['q' => $search, 'page' => $page > 1 ? $page : null]);
    return portalUrl($path) . ($query ? '?' . http_build_query($query) : '');
}
function withPreview(string $url, bool $preview): string { return $preview ? $url . (str_contains($url, '?') ? '&' : '?') . 'preview=1' : $url; }
function newsDate(?string $value, bool $long = false): string {
    if (!$value || ($ts = strtotime($value)) === false) return '';
    $months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $month = $months[(int) date('n', $ts)-1];
    return date('j', $ts) . ' ' . ($long ? $month : mb_substr($month, 0, 3)) . ' ' . date('Y', $ts);
}
function currentDate(): string {
    $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    return $days[(int) date('w')] . ', ' . newsDate(date('Y-m-d'), true);
}
function newsApi(array $params = []): array {
    try { return newsFeed($params); }
    catch (Throwable $error) { error_log((string) $error); return ['status'=>503]; }
}
function imageInfo(array $article): array {
    $url = $article['image'] ?? '';
    if (is_string($url) && preg_match('~^https?://~i', $url)) return ['src' => $url, 'alt' => $article['image_caption'] ?: $article['title'], 'illustration' => false];
    $images = ['waralaba' => 'editorial-retail.webp', 'kemitraan' => 'editorial-kemitraan.webp', 'ekspansi' => 'editorial-gerai.webp', 'peluang-usaha' => 'editorial-peluang.webp', 'regulasi' => 'editorial-regulasi.webp'];
    return ['src' => portalUrl('assets/' . ($images[$article['category'] ?? 'waralaba'] ?? $images['waralaba'])), 'alt' => 'Ilustrasi ' . categoryLabel($article), 'illustration' => true];
}
function storyImage(array $article, string $class, bool $lazy = true): void {
    $image = imageInfo($article);
    ?><span class="media <?= h($class) ?>"><img src="<?= h($image['src']) ?>" alt="<?= h($image['alt']) ?>" <?= $lazy ? 'loading="lazy"' : 'fetchpriority="high"' ?> decoding="async" width="1672" height="941"><?php if ($image['illustration']): ?><small class="image-credit">Ilustrasi AI</small><?php endif; ?></span><?php
}
function metaMarkup(array $article): string { return '<time class="story-meta" datetime="' . h(date('c', strtotime($article['published_at']))) . '">' . h(newsDate($article['published_at'])) . ' · ' . h(date('H:i', strtotime($article['published_at']))) . ' WIB</time>'; }
function smallStory(array $article, bool $preview, bool $headline = false): void {
    $url = withPreview(storyUrl($article), $preview);
    ?><article class="small-story<?= $headline ? ' headline-small' : '' ?>"><a class="small-media" href="<?= h($url) ?>"><?php storyImage($article, 'small-image'); ?></a><div><a class="kicker" href="<?= h(withPreview(listingUrl($article['category'] ?? 'waralaba'), $preview)) ?>"><?= h(categoryLabel($article)) ?></a><h3><a href="<?= h($url) ?>"><?= h($article['title']) ?></a></h3><?= metaMarkup($article) ?></div></article><?php
}
function topicList(bool $preview): void { ?>
    <section class="topic-box"><div class="section-title"><h2>Jelajahi rubrik</h2></div><ul><?php foreach (categories() as $key => $label): ?><li><a href="<?= h(withPreview(listingUrl($key), $preview)) ?>"><?= h($label) ?><span>→</span></a></li><?php endforeach; ?></ul></section>
<?php }
function directoryBox(): void { ?>
    <aside class="directory-box"><img src="<?= h(portalUrl('assets/directory-illustration.webp')) ?>" width="640" height="336" alt="Ilustrasi gerai" loading="lazy"><div><h2>Temukan franchise pilihan Anda</h2><p>Jelajahi brand dan bandingkan modal untuk memulai usaha.</p><a class="button" href="<?= h(directoryUrl()) ?>">Cari franchise ↗</a></div></aside>
<?php }
function articleCta(array $article): void {
    $cta = $article['cta'];
    ?><aside class="article-cta"><div><h2><?= h($cta['label']) ?></h2><p><?= h($cta['text']) ?></p><a href="<?= h($cta['url']) ?>" class="button"><?= h($cta['label']) ?> ↗</a></div><img src="<?= h(portalUrl('assets/directory-illustration.webp')) ?>" alt="Ilustrasi gerai franchise" width="640" height="336" loading="lazy"></aside><?php
}
function pageHead(string $title, string $description, string $canonical, ?array $article, bool $preview, string $category, string $search, int $status, bool $about): void {
    $socialImage = $article ? imageInfo($article)['src'] : portalUrl('assets/og-news.jpg');
    ?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($title) ?></title><meta name="description" content="<?= h($description) ?>">
    <?php if ($status !== 200 || PREVIEW_ENABLED || $search !== '' || $preview): ?><meta name="robots" content="noindex,follow"><?php endif; ?>
    <link rel="canonical" href="<?= h($canonical) ?>"><meta property="og:title" content="<?= h($title) ?>"><meta property="og:description" content="<?= h($description) ?>"><meta property="og:type" content="<?= $article ? 'article' : 'website' ?>"><meta property="og:url" content="<?= h($canonical) ?>"><meta property="og:image" content="<?= h($socialImage) ?>"><meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="<?= h(portalUrl('assets/icon-news.png')) ?>"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="<?= h(portalUrl('assets/portal.css')) ?>?v=<?= filemtime(__DIR__ . '/assets/portal.css') ?>">
    <?php if ($article && !$preview): $schema = ['@context'=>'https://schema.org','@type'=>'NewsArticle','headline'=>$article['title'],'description'=>$description,'mainEntityOfPage'=>$canonical,'image'=>[$socialImage],'datePublished'=>date('c', strtotime($article['published_at'])),'dateModified'=>date('c', strtotime($article['updated_at'] ?: $article['published_at'])),'inLanguage'=>'id-ID','articleSection'=>categoryLabel($article),'author'=>['@type'=>'Organization','name'=>'Redaksi SeputarFranchise','url'=>portalUrl('tentang-redaksi/')],'publisher'=>['@type'=>'Organization','name'=>'SeputarFranchise','logo'=>['@type'=>'ImageObject','url'=>portalUrl('assets/logo-news.webp')]],'citation'=>$article['source_url']]; ?><script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><?php endif; ?>
    </head><body><a href="#main" class="skip-link">Lewati ke isi</a>
    <?php if ($preview): ?><div class="preview-strip">Pratinjau desain · Konten contoh untuk tampilan lokal</div><?php endif; ?>
    <header class="masthead"><div class="utility"><div class="container utility-inner"><time datetime="<?= date('Y-m-d') ?>"><?= h(currentDate()) ?></time><div><a href="<?= h(withPreview(portalUrl('tentang-redaksi/'), $preview)) ?>">Tentang redaksi</a><span class="utility-divider"></span><a href="<?= h(directoryUrl()) ?>">Direktori franchise ↗</a></div></div></div>
    <div class="container masthead-inner"><a class="logo" href="<?= h(withPreview(portalUrl(), $preview)) ?>"><picture><source media="(max-width: 760px)" srcset="<?= h(portalUrl('assets/logo-news-mobile.webp')) ?>"><img src="<?= h(portalUrl('assets/logo-news.webp')) ?>" alt="Beranda SeputarFranchise.com" width="1080" height="211"></picture></a><form action="<?= h(portalUrl()) ?>" method="get" role="search" class="search-form"><?php if ($preview): ?><input type="hidden" name="preview" value="1"><?php endif; ?><input name="q" type="search" placeholder="Cari berita..." value="<?= h($search) ?>" maxlength="120" aria-label="Cari berita"><button type="submit" aria-label="Cari"><span class="search-icon"></span></button></form><a class="button header-cta" href="<?= h(directoryUrl()) ?>">Cari franchise ↗</a></div>
    <nav class="nav" aria-label="Rubrik berita"><div class="container nav-inner"><a href="<?= h(withPreview(portalUrl(), $preview)) ?>"<?= $category === '' && !$article && !$about && $search === '' ? ' aria-current="page"' : '' ?>>Beranda</a><?php foreach (categories() as $key => $label): ?><a href="<?= h(withPreview(listingUrl($key), $preview)) ?>"<?= ($category === $key || ($article && ($article['category'] ?? '') === $key)) ? ' aria-current="page"' : '' ?>><?= h($label) ?></a><?php endforeach; ?></div></nav></header>
<?php }
function pageFoot(bool $preview): void { ?>
    <footer class="footer"><div class="container footer-grid"><div><a href="<?= h(withPreview(portalUrl(), $preview)) ?>"><img src="<?= h(portalUrl('assets/logo-news-footer.webp')) ?>" width="960" height="187" alt="SeputarFranchise.com"></a><p>Portal berita waralaba, kemitraan, dan bisnis di Indonesia.</p></div><div><h2>Rubrik</h2><ul><?php foreach (categories() as $key => $label): ?><li><a href="<?= h(withPreview(listingUrl($key), $preview)) ?>"><?= h($label) ?></a></li><?php endforeach; ?></ul></div><div><h2>SeputarFranchise</h2><ul><li><a href="<?= h(withPreview(portalUrl('tentang-redaksi/'), $preview)) ?>">Tentang redaksi</a></li><li><a href="<?= h(directoryUrl()) ?>">Direktori franchise ↗</a></li><li><a href="<?= h(DIRECTORY_URL . '/kebijakan-privasi/') ?>">Kebijakan privasi</a></li></ul></div></div><div class="container copyright">© <?= date('Y') ?> SeputarFranchise.com</div></footer>
    <script src="<?= h(portalUrl('assets/portal.js')) ?>?v=<?= filemtime(__DIR__ . '/assets/portal.js') ?>" defer></script></body></html>
<?php }
