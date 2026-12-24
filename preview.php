<?php
// Local design demonstration only. This file is excluded from the production zip.
return (static function (): array {
$examples = [
    ['ekspansi', 'Ekspansi gerai menjadi langkah strategis untuk memperkuat jaringan bisnis kuliner', 'Lokasi, kesiapan operasional, dan konsistensi pelayanan menjadi faktor penting saat bisnis memperluas jangkauan.'],
    ['kemitraan', 'Calon mitra perlu mencermati model kerja sama sebelum memilih brand', 'Pahami pembagian tanggung jawab, dukungan mitra, dan ketentuan perjanjian sejak awal.'],
    ['waralaba', 'Bisnis waralaba kuliner dan minuman terus menarik minat calon pelaku usaha', 'Pilihan format gerai dan karakter pelanggan menjadi pertimbangan dalam memilih konsep usaha.'],
    ['peluang-usaha', 'Menimbang format usaha sesuai lokasi dan kemampuan modal', 'Rencana usaha yang matang membantu calon pengusaha memperkirakan kebutuhan awal dan operasional.'],
    ['regulasi', 'Dokumen dan informasi yang perlu diperiksa sebelum menandatangani kemitraan', 'Pemeriksaan dokumen, hak merek, dan perjanjian membantu calon mitra memahami kerja sama.'],
    ['ekspansi', 'Strategi pengelolaan gerai ketika jaringan usaha mulai berkembang', 'Standar layanan dan pelatihan tim perlu diperhatikan seiring pertumbuhan jaringan.'],
    ['waralaba', 'Mengenal peran pelatihan dan pendampingan dalam operasional waralaba', 'Calon mitra dapat memeriksa cakupan pelatihan serta dukungan yang tersedia sebelum memulai usaha.'],
    ['peluang-usaha', 'Memilih konsep bisnis makanan yang sesuai dengan target pasar', 'Pertimbangkan karakter lingkungan, kebiasaan pelanggan, dan kebutuhan operasional.'],
    ['kemitraan', 'Hal yang perlu dibicarakan dengan pemilik brand sebelum menjadi mitra', 'Gunakan pertemuan awal untuk memastikan rincian biaya dan dukungan serta menanyakan proses pendaftaran.'],
];
$rows = [];
foreach ($examples as $index => [$category, $title, $summary]) {
    $rows[] = [
        'slug' => 'contoh-' . ($index + 1), 'category' => $category, 'title' => $title, 'summary' => $summary,
        'published_at' => date('Y-m-d H:i:s', strtotime('-' . ($index * 75) . ' minutes')), 'updated_at' => null,
        'source_name' => 'Contoh redaksi', 'source_url' => '', 'source_published_at' => null, 'image' => null, 'image_caption' => '',
        'content' => '<p>' . h($summary) . '</p><p>Ini adalah artikel contoh untuk memperlihatkan susunan halaman portal. Berita yang sebenarnya akan ditampilkan setelah redaksi memeriksa draf dan menerbitkannya dari admin.</p><h2>Aspek yang perlu dicermati</h2><p>Dalam merencanakan suatu usaha, calon pelaku bisnis dapat memeriksa informasi yang disediakan pemilik brand dan menyesuaikannya dengan target pasar serta kemampuan operasional. Pertanyaan mengenai biaya awal, ketentuan kerja sama, dan dukungan operasional perlu disampaikan sebelum mengambil keputusan.</p><p>Artikel nyata pada portal akan mencantumkan rujukan penerbit asli, tanggal berita, serta tautan menuju informasi kemitraan yang relevan.</p>',
        'cta' => ['label' => 'Cari franchise sesuai modal', 'text' => 'Jelajahi direktori brand dan informasi kemitraan untuk membantu merencanakan usaha Anda.', 'url' => directoryUrl()],
    ];
}
return $rows;
})();
