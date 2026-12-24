# SeputarFranchise.com — portal berita mandiri

![Tab Terjadwal di admin](docs/screenshots/01-admin-terjadwal.png)

Panduan fitur jadwal terbit, auto-jadwal AI, dan backlink SEO: [docs/FITUR.md](docs/FITUR.md).

Website portal, admin, database berita, upload foto dan API draf berada di proyek ini. CTA artikel mengarah ke direktori SeputarFranchise.id dengan parameter UTM. Data brand untuk CTA berasal dari salinan daftar brand publik pada `includes/directory-brands.json`.

## Lokal

- Portal `http://localhost/seputarfranchise-com/`
- Admin `http://localhost/seputarfranchise-com/admin/`
- Database `seputarfranchise_com`. Akun admin lokal disalin dari akun admin .id saat setup, sehingga login menggunakan username dan password yang sama. Keduanya memiliki sesi dan database tersendiri.
- Draf AI dikirim ke `http://localhost/seputarfranchise-com/api/news-draft.php`.
- Di admin, gunakan Tambah berita untuk upload atau membuat artikel manual. Draf AI dapat disunting, diberi foto, ditinjau, kemudian diterbitkan atau dibuang.
- Jadwal terbit: isi "Jadwal terbit (WIB)" di kartu Publikasi lalu klik Jadwalkan. Artikel tersimpan sebagai `published` dengan `published_at` di masa depan dan baru tampil di beranda, rubrik, halaman artikel, dan sitemap saat waktunya tiba. Tidak perlu cron. Antrean ada di tab Terjadwal. Jadwal bisa diubah lewat Simpan perubahan, dimajukan lewat Terbitkan sekarang, atau dibatalkan (kembali ke draf).
- Draf AI otomatis dijadwalkan ke slot kosong mulai besok (`NEWS_AUTO_SLOTS` 08.00, 12.00, 16.00 WIB di `includes/news.php`; matikan dengan `NEWS_AUTO_SCHEDULE = false`). Draf uji tetap jadi draf. Review atau batalkan dari tab Terjadwal sebelum tayang.
- SEO: saat artikel ditampilkan, nama brand pertama ditautkan ke halaman brand di direktori .id, ditambah "Baca juga" setelah paragraf kedua dan "Artikel terkait" di akhir. Berlaku juga untuk artikel lama.
- Jika belum ada berita terbit, beranda lokal menampilkan konten contoh berlabel pratinjau. Konten tersebut tidak masuk database atau paket produksi.

## Deploy ke hosting .com

1. Buat database MySQL/MariaDB dan user database khusus .com di cPanel. Buat paket dengan `php tools/build_zip.php` dan ekstrak paket portal ke document root `seputarfranchise.com`.
2. Salin `config.local.example.php` ke `config.local.php`. Isi kredensial database .com, URL dan `news_token` acak minimal 32 karakter. File konfigurasi tidak boleh diakses publik.
3. Impor `database/schema.sql` melalui phpMyAdmin atau jalankan `php tools/setup.php` dari document root. Untuk membuat akun admin, jalankan dengan environment variable `SFC_ADMIN_USERNAME` dan `SFC_ADMIN_PASSWORD` (password minimal 12 karakter). Script menyimpan password dalam bentuk hash. Pastikan PHP 8.0+, PDO MySQL, DOM, mbstring, fileinfo, dan HTTPS tersedia.
4. Buka `https://seputarfranchise.com/admin/` dan masuk menggunakan akun .com. Uji pembuatan berita manual, upload foto, dan penerbitan. Jika masih ada halaman sementara `index.html`, pindahkan ke salinan cadangan agar `index.php` menjadi halaman utama.
5. Pada PC Windows, ubah `worker-berita/config.local.json` menjadi `https://seputarfranchise.com/api/news-draft.php`, isi token yang sama dengan server. Jalankan worker setelah model lokal tersedia. Jadwal tetap pukul 06.00, 12.00, dan 18.00 WIB, maksimal tiga draf AI per hari dari berita tujuh hari terakhir.

Konfigurasi lokal dan worker PC tidak dimasukkan ke zip hosting. Artikel dan foto yang sudah dibuat lokal perlu dimigrasikan secara terpisah jika ingin dipakai di server.
