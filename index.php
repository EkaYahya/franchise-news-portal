<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

if (isset($_GET['robots'])) {
    header('Content-Type: text/plain; charset=utf-8');
    echo PREVIEW_ENABLED ? "User-agent: *\nDisallow: /\n" : "User-agent: *\nAllow: /\nSitemap: " . portalUrl('sitemap.xml') . "\n";
    exit;
}
if (isset($_GET['sitemap'])) {
    $feed = newsApi(['sitemap' => 1]);
    if ($feed['status'] !== 200) { http_response_code(503); exit; }
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . h(portalUrl()) . '</loc></url>';
    foreach (categories() as $key => $label) echo '<url><loc>' . h(portalUrl('rubrik/' . $key . '/')) . '</loc></url>';
    echo '<url><loc>' . h(portalUrl('tentang-redaksi/')) . '</loc></url>';
    foreach ($feed['items'] as $item) echo '<url><loc>' . h(storyUrl($item)) . '</loc><lastmod>' . h(date('c', strtotime($item['lastmod']))) . '</lastmod></url>';
    echo '</urlset>';
    exit;
}

$slug = queryText('slug', 200);
$category = queryText('category', 30);
$search = queryText('q', 120);
$page = max(1, min(500, (int) queryText('page', 4)));
$about = isset($_GET['about']);
$detail = $slug !== '';
$home = !$detail && !$about && $category === '' && $search === '';
$params = ['page' => $page];
if ($category !== '') $params['category'] = $category;
if ($search !== '') $params['q'] = $search;
if ($detail) $params = ['slug' => $slug];

$validRoute = ($category === '' || isset(categories()[$category])) && (!$detail || preg_match('/^[a-z0-9-]{1,200}$/D', $slug));
$feed = !$validRoute ? ['status' => 404] : ($about ? ['status' => 200] : newsApi($params));
$preview = PREVIEW_ENABLED && isset($_GET['preview']) && $validRoute;
if (PREVIEW_ENABLED && $home && $page === 1 && $feed['status'] === 200 && empty($feed['items'])) $preview = true;
if ($preview && !$about) {
    $examples = require __DIR__ . '/preview.php';
    $feed = ['status' => 200, 'has_more' => false];
    if ($detail) {
        foreach ($examples as $example) if ($example['slug'] === $slug) $feed['article'] = $example;
        if (empty($feed['article'])) $feed['status'] = 404;
    } else {
        $feed['items'] = array_values(array_filter($examples, function ($item) use ($category, $search) {
            return ($category === '' || $item['category'] === $category) && ($search === '' || mb_stripos($item['title'] . ' ' . $item['summary'], $search) !== false);
        }));
    }
}
$status = $feed['status'];
http_response_code($status);
if ($status === 503) header('Retry-After: 120');
$article = $feed['article'] ?? null;
$items = $feed['items'] ?? [];
$sectionName = $search !== '' ? 'Hasil pencarian' : ($category !== '' ? (categories()[$category] ?? 'Berita') : 'Berita terbaru');
$title = $article ? $article['title'] . ' | SeputarFranchise' : ($about ? 'Tentang Redaksi | SeputarFranchise' : ($status === 404 ? 'Berita tidak ditemukan' : ($home ? 'Berita Franchise & Kemitraan Indonesia | SeputarFranchise' : $sectionName . ' | SeputarFranchise')));
$description = $article ? ($article['summary'] ?: mb_substr(strip_tags($article['content']), 0, 155)) : 'Portal berita waralaba, kemitraan, ekspansi brand, peluang usaha, dan regulasi di Indonesia.';
$canonical = $article ? storyUrl($article) : ($about ? portalUrl('tentang-redaksi/') : listingUrl($category, $search, $page));
$latest = $article ? ($preview ? $examples : (newsApi(['page' => 1])['items'] ?? [])) : $items;
$related = $article ? array_values(array_filter($latest, fn ($item) => $item['slug'] !== $article['slug'])) : [];

pageHead($title, $description, $canonical, $article, $preview, $category, $search, $status, $about);
?>
<main id="main" class="container">
<?php if ($status !== 200): ?>
    <section class="empty-state"><h1><?= $status === 404 ? 'Halaman tidak ditemukan' : 'Berita sedang tidak tersedia' ?></h1><p><?= $status === 404 ? 'Coba cari berita lain atau kembali ke beranda.' : 'Silakan coba lagi beberapa saat.' ?></p><a class="button" href="<?= h(portalUrl()) ?>">Kembali ke beranda</a></section>
<?php elseif ($about): ?>
    <div class="article-layout"><article class="article"><nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= h(portalUrl()) ?>">Beranda</a><span>›</span>Tentang redaksi</nav><h1>Tentang Redaksi SeputarFranchise</h1><div class="article-copy"><p>SeputarFranchise.com menyajikan berita dan informasi bisnis waralaba, kemitraan, ekspansi brand, peluang usaha, serta regulasi di Indonesia.</p><h2>Proses redaksi</h2><p>Draf berita disusun dengan bantuan AI berdasarkan sumber yang dapat diperiksa. Redaksi meninjau isi dan tautan sumber sebelum menerbitkan artikel. Ilustrasi digital pada artikel diberi keterangan.</p><h2>Informasi dan koreksi</h2><p>Pembaca dapat melihat sumber asli pada setiap artikel dan meneruskan masukan melalui kontak SeputarFranchise.id.</p><p><a href="<?= h(DIRECTORY_URL . '/tentang-kami/') ?>">Tentang SeputarFranchise.id</a></p></div></article><aside class="sidebar"><?php directoryBox(); ?></aside></div>
<?php elseif ($article): ?>
    <div class="article-layout">
      <article class="article">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= h(withPreview(portalUrl(), $preview)) ?>">Beranda</a><span>›</span><a href="<?= h(withPreview(listingUrl($article['category'] ?? 'waralaba'), $preview)) ?>"><?= h(categoryLabel($article)) ?></a></nav>
        <header class="article-header"><a class="kicker" href="<?= h(withPreview(listingUrl($article['category'] ?? 'waralaba'), $preview)) ?>"><?= h(categoryLabel($article)) ?></a><h1><?= h($article['title']) ?></h1><?php if (!empty($article['summary'])): ?><p class="dek"><?= h($article['summary']) ?></p><?php endif; ?>
          <div class="byline"><div><strong>Redaksi SeputarFranchise</strong><span><?= h(newsDate($article['published_at'], true)) ?> · <?= h(date('H:i', strtotime($article['published_at']))) ?> WIB</span></div><div class="share"><a href="<?= h('https://wa.me/?text=' . rawurlencode($article['title'] . ' ' . storyUrl($article))) ?>" target="_blank" rel="noopener" aria-label="Bagikan lewat WhatsApp">WhatsApp ↗</a><button type="button" data-copy-link="<?= h(storyUrl($article)) ?>">Salin tautan</button></div></div>
        </header>
        <figure class="article-figure"><?php storyImage($article, 'article-image', false); ?><figcaption><?= h(!empty($article['image']) ? ($article['image_caption'] ?: 'Foto redaksi') : 'Ilustrasi bisnis franchise (dibuat dengan AI).') ?></figcaption></figure>
        <div class="article-copy"><?= $article['content'] ?></div>
        <?php if (!$preview): ?><aside class="source"><?php if ($article['source_url']): ?><div><strong>Sumber berita</strong><p><a href="<?= h($article['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($article['source_name'] ?: 'Baca sumber asli') ?> ↗</a><?= $article['source_published_at'] ? ' · ' . h(newsDate($article['source_published_at'])) : '' ?></p></div><?php endif; ?><small><?= ($article['origin'] ?? 'ai') === 'ai' ? 'Disusun dengan bantuan AI dan diperiksa redaksi.' : 'Diterbitkan oleh Redaksi SeputarFranchise.' ?></small></aside><?php endif; ?>
        <?php articleCta($article); ?>
      </article>
      <aside class="sidebar article-sidebar"><?php if ($related): ?><div class="section-title"><h2>Berita lainnya</h2></div><div class="small-list"><?php foreach (array_slice($related, 0, 5) as $item) smallStory($item, $preview); ?></div><?php endif; ?><?php directoryBox(); ?><?php topicList($preview); ?></aside>
    </div>
<?php else: ?>
    <?php if ($home && $page === 1 && $items): ?>
      <section class="headline" aria-labelledby="headline-title"><div class="section-title"><h1 id="headline-title">Headline</h1><a href="#terbaru">Berita terbaru <span>↓</span></a></div><div class="headline-grid">
        <?php $lead = $items[0]; ?>
        <article class="lead-story"><a class="lead-media" href="<?= h(withPreview(storyUrl($lead), $preview)) ?>"><?php storyImage($lead, 'lead-image', false); ?></a><div class="lead-body"><a class="kicker" href="<?= h(withPreview(listingUrl($lead['category'] ?? 'waralaba'), $preview)) ?>"><?= h(categoryLabel($lead)) ?></a><h2><a href="<?= h(withPreview(storyUrl($lead), $preview)) ?>"><?= h($lead['title']) ?></a></h2><p><?= h($lead['summary'] ?: '') ?></p><?= metaMarkup($lead) ?></div></article>
        <div class="headline-side"><?php foreach (array_slice($items, 1, 3) as $item) smallStory($item, $preview, true); ?><?php if (count($items) === 1) directoryBox(); ?></div>
      </div></section>
    <?php endif; ?>
    <div class="main-grid" id="terbaru">
      <section class="latest" aria-labelledby="latest-title"><div class="section-title"><<?= $home && $page === 1 && $items ? 'h2' : 'h1' ?> id="latest-title"><?= h($sectionName) ?></<?= $home && $page === 1 && $items ? 'h2' : 'h1' ?>><?php if ($search !== ''): ?><span>“<?= h($search) ?>”</span><?php elseif ($page > 1): ?><span>Halaman <?= $page ?></span><?php endif; ?></div>
        <?php if (!$items): ?><div class="empty-state"><h2><?= $search !== '' ? 'Berita tidak ditemukan' : 'Belum ada berita terbit' ?></h2><p><?= $search !== '' ? 'Coba kata kunci lain.' : 'Nantikan berita yang telah diperiksa redaksi.' ?></p><?php if (!$home): ?><a class="button outline" href="<?= h(withPreview(portalUrl(), $preview)) ?>">Semua berita</a><?php endif; ?></div><?php else: ?>
          <div class="latest-list"><?php foreach ($items as $item): ?><article class="latest-story"><a class="latest-media" href="<?= h(withPreview(storyUrl($item), $preview)) ?>"><?php storyImage($item, 'list-image'); ?></a><div class="latest-body"><a class="kicker" href="<?= h(withPreview(listingUrl($item['category'] ?? 'waralaba'), $preview)) ?>"><?= h(categoryLabel($item)) ?></a><h3><a href="<?= h(withPreview(storyUrl($item), $preview)) ?>"><?= h($item['title']) ?></a></h3><?php if (!empty($item['summary'])): ?><p><?= h($item['summary']) ?></p><?php endif; ?><?= metaMarkup($item) ?></div></article><?php endforeach; ?></div>
        <?php endif; ?>
        <div class="pagination"><?php if ($page > 1): ?><a class="button outline" href="<?= h(withPreview(listingUrl($category, $search, $page - 1), $preview)) ?>">← Sebelumnya</a><?php endif; ?><?php if (!empty($feed['has_more'])): ?><a class="button outline" href="<?= h(withPreview(listingUrl($category, $search, $page + 1), $preview)) ?>">Berikutnya →</a><?php endif; ?></div>
      </section>
      <aside class="sidebar"><?php topicList($preview); directoryBox(); ?><div class="sidebar-note"><strong>Informasi bagi calon mitra</strong><p>Temukan profil brand, kisaran modal, dan ketentuan kemitraan di SeputarFranchise.id.</p><a href="<?= h(directoryUrl()) ?>">Lihat direktori ↗</a></div></aside>
    </div>
<?php endif; ?>
</main>
<?php pageFoot($preview); ?>
