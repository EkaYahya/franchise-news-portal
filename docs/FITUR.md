# Fitur jadwal terbit, auto-jadwal AI, dan backlink SEO

Panduan untuk redaksi dan pengelola SeputarFranchise.com.

## 1. Jadwal terbit artikel

Artikel bisa disiapkan dulu (stok), lalu tayang sendiri di tanggal dan jam yang ditentukan. Tidak perlu cron job.

**Cara pakai**

1. Buka **Admin → Berita → + Tambah berita** (atau edit draf yang ada).
2. Di kartu **Publikasi**, isi **Jadwal terbit (WIB)**.
3. Klik **Jadwalkan**. Artikel masuk tab **Terjadwal**.

![Editor dengan jadwal terbit](screenshots/02-editor-jadwal.png)

Di artikel yang sudah terjadwal:

| Tombol | Hasil |
|---|---|
| Simpan perubahan | Menyimpan isi dan tanggal jadwal yang baru |
| Terbitkan sekarang | Langsung tayang, tanggal terbit menjadi saat ini |
| Batalkan jadwal | Kembali menjadi draf, jadwal dikosongkan |

Klik **Jadwalkan**, bukan **Simpan draf**. Simpan draf tidak memakai tanggal jadwal.

**Daftar antrean**

Tab **Terjadwal** diurutkan dari jadwal terdekat. Kartu **Stok terjadwal** menampilkan jumlah antrean dan jadwal berikutnya. Kolom jadwal di editor menampilkan "Jadwal terakhir di antrean" untuk membantu menentukan slot berikutnya.

![Tab Terjadwal di admin](screenshots/01-admin-terjadwal.png)

**Cara kerja**

Artikel terjadwal disimpan dengan status `published` dan `published_at` di masa depan. Halaman publik (beranda, rubrik, pencarian, halaman artikel, sitemap) hanya menampilkan artikel dengan `published_at <= sekarang`. Waktu dihitung dengan jam PHP (`Asia/Jakarta`), bukan jam MySQL. Cache API 60 detik, jadi artikel muncul paling lambat sekitar satu menit setelah jadwalnya. Sebelum waktunya, URL artikel mengembalikan 404.

![Beranda hanya menampilkan artikel yang sudah tayang](screenshots/04-beranda.png)

## 2. Draf AI otomatis dijadwalkan

Draf dari worker AI (`api/news-draft.php`) langsung masuk antrean di slot kosong pertama mulai besok. Respons API menyertakan `scheduled_at`. Draf uji (`test_draft: true`) tetap menjadi draf.

Pengaturan ada di `includes/news.php`:

```php
const NEWS_AUTO_SCHEDULE = true;                      // false = draf AI menunggu review manual
const NEWS_AUTO_SLOTS = ['08:00', '12:00', '16:00'];  // jam tayang WIB
```

Draf AI tayang tanpa review jika tidak dibatalkan dari tab Terjadwal sebelum jamnya. Kuota tetap 3 draf AI per hari.

## 3. Backlink dan internal link otomatis

Saat artikel ditampilkan, isinya ditambah link berikut. Ini juga berlaku untuk artikel lama, karena database tidak diubah:

- **Nama brand pertama** yang dikenali ditautkan ke halaman brand di direktori SeputarFranchise.id.
- **Baca juga** setelah paragraf kedua, jika artikel memiliki minimal 4 paragraf.
- **Artikel terkait** (2 link) di akhir artikel.

Artikel terkait diambil dari artikel yang sudah tayang, dengan rubrik yang sama didahulukan. Artikel terjadwal tidak pernah ditautkan.

![Artikel dengan link brand, Baca juga, dan Artikel terkait](screenshots/03-artikel-backlink.png)

## 4. Artikel AI lebih panjang

`worker-berita/worker.py` sekarang menargetkan 700–1000 kata dalam 8–12 paragraf, dengan paragraf penutup berisi pertimbangan untuk calon mitra. Draf di bawah sekitar 3000 karakter atau kurang dari 6 paragraf diminta ditulis ulang. Pemeriksa fakta mengizinkan paragraf penjelasan umum yang tidak menyebut angka, nama, atau tindakan spesifik.

Model lokal yang kecil mungkin lebih sering gagal mencapai panjang minimal. Pantau log worker setelah perubahan ini.

## File yang berubah

| File | Perubahan |
|---|---|
| `includes/news.php` | Filter jadwal di `newsFeed()`, `newsNextSlot()`, `newsRelated()`, `newsLinkify()`, `newsDateTime()` |
| `admin/news.php` | Kolom jadwal, tombol Jadwalkan / Terbitkan sekarang / Batalkan jadwal, tab Terjadwal |
| `api/news-draft.php` | Auto-jadwal draf AI |
| `assets/admin.css`, `assets/portal.css` | Style status Terjadwal dan blok link |
| `worker-berita/worker.py` | Prompt artikel lebih panjang |

Tidak ada perubahan struktur database.
