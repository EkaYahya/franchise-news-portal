# Franchise News Portal

Portal berita bisnis waralaba (franchise) Indonesia yang berjalan di [seputarfranchise.com](https://seputarfranchise.com). Isinya website publik, panel redaksi, API, dan worker AI lokal yang menulis draf berita dari sumber tujuh hari terakhir.

Dibuat dengan PHP 8 + MySQL tanpa framework dan tanpa Composer. Bisa langsung jalan di shared hosting cPanel.

![Panel redaksi, tab Terjadwal](docs/screenshots/01-admin-terjadwal.png)

---

## Daftar isi

1. [Fitur](#fitur)
2. [Cara kerja sistem](#cara-kerja-sistem)
3. [Struktur folder](#struktur-folder)
4. [Persyaratan](#persyaratan)
5. [Instalasi lokal (XAMPP)](#instalasi-lokal-xampp)
6. [Konfigurasi](#konfigurasi)
7. [Deploy ke cPanel](#deploy-ke-cpanel)
8. [Panduan redaksi](#panduan-redaksi)
9. [Worker AI](#worker-ai)
10. [SEO](#seo)
11. [Referensi API](#referensi-api)
12. [Database](#database)
13. [Keamanan](#keamanan)
14. [Troubleshooting](#troubleshooting)
15. [Alur update dan rilis](#alur-update-dan-rilis)

Panduan bergambar untuk fitur jadwal, auto-jadwal AI, dan backlink ada di [docs/FITUR.md](docs/FITUR.md).

---

## Fitur

**Website publik**
- Beranda dengan headline, daftar berita terbaru, dan pagination.
- Lima rubrik: Waralaba, Kemitraan, Ekspansi Brand, Peluang Usaha, Regulasi.
- Pencarian judul dan ringkasan.
- Halaman artikel dengan sumber asli, tombol bagikan WhatsApp, dan CTA ke direktori [seputarfranchise.id](https://seputarfranchise.id) (dengan parameter UTM).
- Ilustrasi bawaan per rubrik untuk artikel yang tidak punya foto.
- `sitemap.xml`, `robots.txt`, canonical URL, Open Graph, dan Twitter Card dibuat otomatis.

**Panel redaksi (`/admin/`)**
- Login dengan password ter-hash, sesi aman, proteksi CSRF, dan batas percobaan login.
- Editor artikel: judul, ringkasan, isi (editor langsung), rubrik, foto utama (JPG/PNG/WebP, maks. 5 MB), keterangan foto, sumber berita, dan brand untuk CTA.
- Status artikel: **Draf**, **Terjadwal**, **Terbit**, dan **Dibuang**.
- **Jadwal terbit:** artikel bisa disiapkan sebagai stok dan tayang sendiri di jam yang ditentukan, tanpa cron.
- Kartu statistik dan status worker AI.

**Worker AI lokal**
- Mencari berita waralaba usaha dari Google News RSS, khusus tujuh hari terakhir.
- Menyaring topik di luar niche (franchise film, game, anime, dan sejenisnya).
- Menulis artikel orisinal 700–1000 kata dengan model lokal di LM Studio, tanpa API berbayar.
- Pemeriksaan otomatis: angka harus ada di sumber, tidak boleh menyalin rangkaian kata, plus cek fakta oleh AI.
- Maksimal 3 draf per hari. Draf **otomatis dijadwalkan tayang** mulai besok.

**SEO otomatis**
- Nama brand di artikel ditautkan ke halaman brand di direktori .id.
- Blok "Baca juga" dan "Artikel terkait" ditambahkan ke setiap artikel, termasuk artikel lama.

---

## Cara kerja sistem

```mermaid
flowchart LR
    subgraph PC["PC Windows (lokal)"]
        TS[Task Scheduler<br/>06.00 · 12.00 · 18.00] --> W[worker.py]
        W <--> LM[LM Studio<br/>Qwen3 lokal]
    end
    GN[Google News RSS<br/>+ situs sumber] --> W
    W -- "POST draf (X-SF-Token)" --> API[api/news-draft.php]
    W -- status run --> WS[api/worker-status.php]
    subgraph HOST["Hosting cPanel"]
        API --> DB[(MySQL)]
        WS --> DB
        ADM[admin/news.php] <--> DB
        DB --> WEB[index.php<br/>beranda · rubrik · artikel · sitemap]
    end
    R[Redaksi] --> ADM
    P[Pembaca / Google] --> WEB
    WEB -- CTA + link brand --> ID[seputarfranchise.id]
```

**Siklus hidup artikel**

```mermaid
stateDiagram-v2
    [*] --> Draf: Tambah berita manual
    [*] --> Terjadwal: Draf AI masuk (auto-jadwal)
    Draf --> Terjadwal: Jadwalkan
    Draf --> Terbit: Terbitkan sekarang
    Draf --> Dibuang: Buang draf
    Terjadwal --> Terbit: waktu jadwal tiba (otomatis)
    Terjadwal --> Terbit: Terbitkan sekarang
    Terjadwal --> Draf: Batalkan jadwal
    Terbit --> Draf: Tarik publikasi
```

"Terjadwal" bukan status terpisah di database. Artikel terjadwal disimpan sebagai `status='published'` dengan `published_at` di masa depan, dan semua halaman publik hanya menampilkan `published_at <= sekarang`. Karena itu artikel tayang tepat waktu tanpa cron job.

---

## Struktur folder

```
.
├── index.php                # Router halaman publik (beranda, rubrik, artikel, sitemap, robots)
├── layout.php               # Komponen tampilan (header, kartu berita, CTA)
├── preview.php              # Konten contoh untuk lokal saat database kosong
├── config.php               # Membaca konfigurasi (config.local.php / env var)
├── config.local.example.php # Contoh konfigurasi, salin jadi config.local.php
├── .htaccess                # URL rapi, HTTPS, blokir folder internal
├── admin/
│   ├── index.php            # Login redaksi
│   ├── news.php             # Daftar & editor berita, jadwal terbit
│   └── logout.php
├── api/
│   ├── news.php             # API baca berita (publik, JSON)
│   ├── news-draft.php       # Intake draf dari worker AI (pakai token)
│   └── worker-status.php    # Laporan status worker (pakai token)
├── includes/
│   ├── bootstrap.php        # Koneksi DB, sanitasi HTML, upload foto, rate limit
│   ├── news.php             # Logika berita: feed, jadwal, slot, backlink
│   ├── admin.php            # Sesi, login, CSRF, kerangka halaman admin
│   └── directory-brands.json# Daftar brand dari direktori .id (untuk CTA & link)
├── assets/                  # CSS, JS, logo, ilustrasi; uploads/ untuk foto
├── database/schema.sql      # Struktur tabel
├── tools/
│   ├── setup.php            # Membuat tabel + akun admin (CLI)
│   └── build_zip.php        # Membuat paket zip untuk hosting (CLI)
├── worker-berita/           # Worker AI, dijalankan di PC Windows (tidak di-upload ke hosting)
└── docs/                    # Dokumentasi & screenshot (tidak masuk zip hosting)
```

---

## Persyaratan

**Server (hosting atau lokal)**
- PHP **8.0+** dengan ekstensi `pdo_mysql`, `dom`, `mbstring`, `fileinfo`, `iconv`, dan `zip` (untuk build zip).
- MySQL 5.7+ atau MariaDB 10.3+.
- Apache dengan `mod_rewrite`. `mod_headers` disarankan.
- HTTPS di produksi.

**PC worker AI (opsional)**
- Windows 10/11, menyala di jam 06.00, 12.00, dan 18.00.
- [LM Studio](https://lmstudio.ai) dengan salah satu model: Qwen3 8B (GGUF Q4_K_M), Qwen3.5 9B, atau Qwen3 4B (lebih ringan).
- Python 3.10+.
- RAM ±16 GB disarankan untuk model 8B.

---

## Instalasi lokal (XAMPP)

1. **Taruh project** di `C:\xampp\htdocs\seputarfranchise-com`, lalu jalankan Apache dan MySQL dari XAMPP Control Panel.
2. **Buat database** `seputarfranchise_com` di phpMyAdmin (`http://localhost/phpmyadmin`) dengan collation `utf8mb4_unicode_ci`.
3. **Buat konfigurasi lokal:**
   ```powershell
   copy config.local.example.php config.local.php
   ```
   Isi seperti ini:
   ```php
   return [
       'portal_url'      => 'http://localhost/seputarfranchise-com',
       'directory_url'   => 'http://localhost/seputarfranchise',
       'db_host'         => 'localhost',
       'db_user'         => 'root',
       'db_pass'         => '',
       'db_name'         => 'seputarfranchise_com',
       'news_token'      => 'isi-string-acak-minimal-32-karakter',
       'preview_enabled' => true,   // tampilkan konten contoh saat belum ada berita
   ];
   ```
4. **Buat tabel dan akun admin:**
   ```powershell
   $env:SFC_ADMIN_USERNAME = "redaksi"
   $env:SFC_ADMIN_PASSWORD = "passwordMinimal12Karakter"
   C:\xampp\php\php.exe tools\setup.php
   ```
   Hasilnya: `Akun admin portal siap.` dan `Database portal siap.`
5. **Buka:**
   - Portal: http://localhost/seputarfranchise-com/
   - Admin: http://localhost/seputarfranchise-com/admin/

Kalau belum ada berita terbit dan `preview_enabled` aktif, beranda lokal menampilkan konten contoh berlabel pratinjau. Konten ini tidak masuk database maupun zip hosting.

---

## Konfigurasi

Semua pengaturan dibaca dari `config.local.php`. Setiap kunci juga bisa diisi lewat environment variable `SFC_<NAMA_KUNCI>` (misalnya `SFC_DB_PASS`), dan env var lebih diutamakan.

| Kunci | Wajib | Contoh | Keterangan |
|---|---|---|---|
| `portal_url` | ya | `https://seputarfranchise.com` | URL dasar portal, tanpa garis miring di akhir |
| `directory_url` | ya | `https://seputarfranchise.id` | URL direktori, tujuan CTA dan link brand |
| `db_host` | ya | `localhost` | Host MySQL |
| `db_user` | ya | `cpaneluser_portal` | User database |
| `db_pass` | ya | — | Password database |
| `db_name` | ya | `cpaneluser_portal` | Nama database |
| `news_token` | untuk AI | 64 karakter acak | Kunci rahasia bersama worker AI, minimal 32 karakter |
| `preview_enabled` | tidak | `true` | Konten contoh, hanya berlaku di `localhost` |

Membuat token acak:
```powershell
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"
```

**Pengaturan di kode** (`includes/news.php`):

| Konstanta | Default | Fungsi |
|---|---|---|
| `NEWS_DAILY_CAP` | `3` | Maksimal draf AI per hari |
| `NEWS_SOURCE_DAYS` | `7` | Umur maksimal berita sumber (hari) |
| `NEWS_REVIEW_DAYS` | `3` | Draf AI yang belum terbit kedaluwarsa setelah N hari |
| `NEWS_AUTO_SCHEDULE` | `true` | Draf AI langsung dijadwalkan. `false` berarti menunggu review |
| `NEWS_AUTO_SLOTS` | `['08:00','12:00','16:00']` | Jam tayang otomatis (WIB) |

---

## Deploy ke cPanel

### Instalasi pertama

1. **Buat database:** cPanel → *MySQL® Databases*:
   - Buat database, misalnya `cpaneluser_portal`.
   - Buat user dengan password kuat.
   - Di *Add User To Database*, centang **ALL PRIVILEGES**. Kalau dilewati, muncul error `1044 Access denied ... to database`.
2. **Buat paket zip** di PC:
   ```powershell
   C:\xampp\php\php.exe tools\build_zip.php
   ```
   Hasilnya ada di `C:\xampp\htdocs\seputarfranchise_deploy\seputarfranchise_com_standalone_YYYY-MM-DD.zip`. Zip tidak memuat `config.local.php`, `worker-berita/`, `docs/`, `.git/`, foto upload, atau file `.md`.
3. **Upload:** cPanel → *File Manager* → buka document root domain (misalnya `/home/cpaneluser/seputarfranchise.com`). Upload zip, klik kanan → *Extract*, lalu hapus file zip-nya.
4. **Konfigurasi:** di File Manager, salin `config.local.example.php` menjadi `config.local.php`, lalu isi kredensial database, URL produksi, dan `news_token`. File `config*.php` sudah diblokir dari akses publik oleh `.htaccess`.
5. **Buat tabel:** phpMyAdmin → pilih database → *Import* → `database/schema.sql`.
6. **Buat akun admin:**
   - Kalau ada Terminal di cPanel:
     ```bash
     cd ~/seputarfranchise.com
     SFC_ADMIN_USERNAME=redaksi SFC_ADMIN_PASSWORD='passwordMinimal12Karakter' php tools/setup.php
     ```
   - Kalau tidak ada Terminal: buat hash password di PC dengan
     `C:\xampp\php\php.exe -r "echo password_hash('passwordKamu', PASSWORD_DEFAULT);"`,
     lalu di phpMyAdmin jalankan
     `INSERT INTO admins(username,password) VALUES ('redaksi','<hash>');`
7. **PHP versi 8+:** cPanel → *MultiPHP Manager* (atau *Select PHP Version*) → pilih 8.1 atau lebih baru, lalu pastikan ekstensi `pdo_mysql`, `dom`, `mbstring`, dan `fileinfo` aktif.
8. **HTTPS:** cPanel → *SSL/TLS Status* → *Run AutoSSL*. `.htaccess` otomatis mengalihkan `http` dan `www` ke `https://seputarfranchise.com`.
9. **Uji coba:**
   - Buka `https://seputarfranchise.com/admin/`, login, buat berita manual, upload foto, lalu terbitkan.
   - Cek `https://seputarfranchise.com/sitemap.xml` dan `/robots.txt`.
   - Kalau masih ada `index.html` bawaan hosting, ganti namanya agar `index.php` yang tampil.
10. **Google Search Console:** daftarkan domain dan kirim `https://seputarfranchise.com/sitemap.xml`.

### Update versi

1. Buat zip baru dengan `tools/build_zip.php`.
2. Upload, extract, dan timpa file lama. `config.local.php` dan `assets/uploads/` di server tidak tersentuh karena tidak ada di zip.
3. Kalau `database/schema.sql` berubah, jalankan bagian yang baru di phpMyAdmin. Perintahnya memakai `CREATE TABLE IF NOT EXISTS`, jadi aman dijalankan ulang.

Upload **semua file dari zip yang sama**. Kalau hanya sebagian file diganti, `includes/` dan `api/` bisa berbeda versi dan memunculkan error seperti `Undefined constant "NEWS_SOURCE_DAYS"`.

---

## Panduan redaksi

### Masuk
Buka `/admin/` dan login. Login dikunci sementara setelah 10 percobaan gagal dalam 15 menit.

### Membuat artikel
1. Klik **+ Tambah berita**.
2. Isi **Judul**, **Ringkasan** (tampil di kartu berita dan meta description), dan **Isi artikel**. Tekan Enter untuk paragraf baru. Teks yang di-paste otomatis dibersihkan dari format.
3. Pilih **Rubrik**.
4. Opsional:
   - **Foto utama** beserta keterangan atau kreditnya.
   - **Brand terkait** untuk CTA "Minta info kemitraan [brand]". Kalau dikosongkan, CTA mengarah ke direktori umum.
   - **Sumber berita**: URL, nama penerbit, judul, dan tanggal.
5. Pilih salah satu:
   - **Simpan draf**: simpan tanpa tayang.
   - **Jadwalkan**: isi *Jadwal terbit (WIB)* dulu, lalu klik. Artikel tayang otomatis di jam itu.
   - **Terbitkan sekarang**: langsung tayang.

Isi artikel minimal 100 karakter sebelum bisa dijadwalkan atau diterbitkan.

![Editor artikel dengan jadwal terbit](docs/screenshots/02-editor-jadwal.png)

### Menyiapkan stok artikel
- Tulis beberapa artikel lalu **Jadwalkan** masing-masing ke tanggal berbeda.
- Kolom jadwal menampilkan *Jadwal terakhir di antrean* sebagai patokan slot berikutnya.
- Semua stok terlihat di tab **Terjadwal**, urut dari jadwal terdekat. Kartu **Stok terjadwal** menampilkan jumlah antrean dan jadwal berikutnya.
- Mengubah jadwal: ganti tanggal lalu klik **Simpan perubahan**.
- Membatalkan jadwal: klik **Batalkan jadwal**. Artikel kembali menjadi draf.

### Draf dari AI
- Draf AI otomatis masuk tab **Terjadwal** dan tayang mulai besok di slot 08.00, 12.00, atau 16.00 WIB.
- **Periksa sebelum jamnya.** Edit kalau perlu, atau klik **Batalkan jadwal** lalu **Buang draf** kalau isinya tidak layak.
- *Catatan AI* di kartu Sumber berisi fakta yang perlu dicek editor.
- Kalau `NEWS_AUTO_SCHEDULE = false`, draf AI masuk tab **Draf** dan kedaluwarsa setelah 3 hari jika tidak diterbitkan.

### Arti tab dan label

| Label | Arti |
|---|---|
| Draf | Belum tayang, belum dijadwalkan |
| Terjadwal | Akan tayang otomatis pada waktu yang tertera |
| Terbit | Sudah tayang di website |
| Dibuang | Ditolak, tidak tayang |
| Kedaluwarsa | Draf AI lewat 3 hari, tidak bisa diterbitkan |

### Kartu "Status AI lokal"

| Status | Arti |
|---|---|
| Sedang berjalan | Worker sedang mencari sumber atau menulis |
| Selesai | Run terakhir berhasil, beserta jumlah draf baru |
| Terkendala | Run gagal. Pesan di bawahnya menjelaskan penyebabnya |
| Menunggu laporan pertama | Worker belum pernah terhubung ke server ini |

---

## Worker AI

Worker berjalan di **PC Windows**, bukan di hosting. Hosting hanya menerima hasilnya lewat API.

### Alur kerja satu run

1. Mengecek kuota hari ini ke `api/news-draft.php`. Kalau kuota penuh, worker berhenti.
2. Mengambil kandidat dari Google News RSS dengan empat kata kunci waralaba, khusus tujuh hari terakhir, tanpa topik hiburan.
3. Melewati judul yang mirip dengan berita yang sudah ada, lalu membaca isi sumber (minimal 140 kata) dan memastikan sumbernya belum pernah dipakai.
4. AI menyusun 8–15 catatan fakta dari sumber.
5. AI menulis artikel 700–1000 kata (8–12 paragraf) dari catatan fakta tersebut.
6. Pemeriksaan otomatis. Kalau gagal, AI diminta merevisi sekali:
   - Panjang minimal sekitar 450 kata dan 6 paragraf.
   - Tetap dalam niche waralaba usaha.
   - Semua angka ada di sumber.
   - Tidak menyalin rangkaian 8 kata atau lebih dari sumber.
   - Cek fakta oleh AI terhadap sumber asli.
7. Draf dikirim ke server, lalu langsung dijadwalkan ke slot kosong besok.
8. Status run dilaporkan ke `api/worker-status.php`.

### Instalasi di PC

1. **LM Studio:** instal, unduh model `qwen3-8b` (atau `qwen3.5-9b` / `qwen3-4b`), lalu buka LM Studio sekali agar CLI `lms` terpasang. Worker menyalakan server dan memuat model sendiri di `127.0.0.1:1234`.
2. **Python environment:**
   ```powershell
   python -m venv "$env:LOCALAPPDATA\SeputarFranchiseNews\venv"
   & "$env:LOCALAPPDATA\SeputarFranchiseNews\venv\Scripts\pip.exe" install -r worker-berita\requirements.txt
   ```
3. **Konfigurasi:** salin `worker-berita\config.example.json` menjadi `worker-berita\config.local.json`.

   | Kunci | Keterangan |
   |---|---|
   | `intake_url` | `https://seputarfranchise.com/api/news-draft.php` (lokal: `http://localhost/seputarfranchise-com/api/news-draft.php`) |
   | `intake_token` | **Sama persis** dengan `news_token` di `config.local.php` server |
   | `model_url` | `http://127.0.0.1:1234/v1`, harus alamat lokal |
   | `model_key` | Model utama yang dicari di LM Studio, misalnya `qwen3-8b` |
   | `fallback_models` | Model cadangan jika model utama tidak ada |
   | `model_id` | Nama alias saat model dimuat (bebas, misalnya `sf-news-writer`) |

4. **Uji coba:**
   ```powershell
   cd worker-berita
   .\run.ps1 --probe        # cek sumber berita saja, tanpa AI dan tanpa kirim
   .\run.ps1 --test-draft   # buat 1 draf uji (tetap jadi draf, tidak dijadwalkan)
   .\run.ps1 --limit 1      # run normal, 1 draf
   ```
5. **Jadwal otomatis:**
   ```powershell
   powershell -ExecutionPolicy Bypass -File worker-berita\register-task.ps1
   ```
   Perintah ini memasang tugas *"SeputarFranchise - Draf Berita AI Lokal"* di Task Scheduler pada pukul 06.00, 12.00, dan 18.00, masing-masing 1 draf. Kalau PC mati di jam itu, tugas dijalankan saat PC menyala lagi.

### Log
`%LOCALAPPDATA%\SeputarFranchiseNews\worker-YYYY-MM-DD.log`. Buka dengan:
```powershell
notepad "$env:LOCALAPPDATA\SeputarFranchiseNews\worker-$(Get-Date -Format yyyy-MM-dd).log"
```

---

## SEO

| Elemen | Implementasi |
|---|---|
| URL rapi | `/berita/<slug>/`, `/rubrik/<rubrik>/`, `/tentang-redaksi/` |
| Sitemap | `/sitemap.xml`, berisi semua artikel tayang dengan `lastmod`. Artikel terjadwal baru masuk saat tayang |
| Robots | `/robots.txt` mengizinkan semua dan menunjuk ke sitemap. Mode pratinjau lokal memblokir semua |
| Meta | `<title>`, description dari ringkasan, canonical, Open Graph, Twitter Card |
| Noindex | Halaman pencarian, 404, dan pratinjau |
| Link brand | Nama brand pertama di artikel ditautkan ke halaman brand di direktori .id |
| Internal link | "Baca juga" setelah paragraf ke-2 (artikel ≥ 4 paragraf) dan 2 "Artikel terkait" di akhir. Rubrik yang sama didahulukan |
| Sumber | Link ke berita asli (`rel="noopener noreferrer"`) |
| CTA | Link ke direktori .id dengan `utm_source=seputarfranchise.com&utm_medium=berita&utm_campaign=<slug>` |

Link brand, "Baca juga", dan "Artikel terkait" ditambahkan saat artikel ditampilkan, bukan disimpan ke database. Karena itu semua artikel lama ikut mendapat link, dan daftar terkait selalu mengikuti artikel terbaru.

![Artikel dengan link brand, Baca juga, dan Artikel terkait](docs/screenshots/03-artikel-backlink.png)

Daftar brand untuk link dan CTA diambil dari `includes/directory-brands.json`. Perbarui file ini kalau ada brand baru di direktori .id.

---

## Referensi API

Semua respons berformat JSON UTF-8.

### `GET /api/news.php` (publik)

| Parameter | Keterangan |
|---|---|
| `slug` | Ambil satu artikel lengkap (isi, CTA) |
| `page` | Halaman daftar, 20 per halaman (default 1) |
| `category` | `waralaba`, `kemitraan`, `ekspansi`, `peluang-usaha`, `regulasi` |
| `q` | Cari di judul dan ringkasan |
| `sitemap` | Daftar `slug` + `lastmod` (maks. 5000) |

Respons daftar: `{ "ok": true, "page": 1, "has_more": false, "items": [ { "slug", "title", "summary", "category", "image", "published_at", ... } ] }`. Respons di-cache 60 detik.

### `GET /api/news-draft.php` (worker, header `X-SF-Token`)

Cek kuota dan duplikasi. Parameter opsional `source_url`.

```json
{ "ok": true, "remaining_today": 2, "source_exists": false,
  "recent_titles": ["..."], "source_window_days": 7, "test_draft_supported": true }
```

### `POST /api/news-draft.php` (worker, header `X-SF-Token`)

```json
{
  "title": "Judul artikel",
  "summary": "Ringkasan maks. 500 karakter",
  "content": "<p>Isi minimal 600 karakter...</p>",
  "category": "kemitraan",
  "source_url": "https://media.example/berita",
  "source_name": "Nama Media",
  "source_title": "Judul berita asli",
  "source_published_at": "2026-12-23T10:00:00+07:00",
  "model": "qwen3-8b",
  "review_note": "Fakta yang perlu dicek",
  "test_draft": false
}
```

| Kode | Arti |
|---|---|
| `201` | Tersimpan: `{ "ok": true, "id": 12, "scheduled_at": "2026-12-25 08:00:00", "remaining_today": 1 }` |
| `403` | Token salah |
| `409` | Sumber sudah pernah dipakai |
| `422` | Data tidak valid (isi terlalu pendek, URL salah, sumber lebih dari 7 hari) |
| `429` | Kuota harian penuh atau terlalu banyak percobaan token salah |
| `503` | Token belum dikonfigurasi atau database bermasalah |

`scheduled_at` bernilai `null` untuk draf uji atau jika `NEWS_AUTO_SCHEDULE = false`.

### `POST /api/worker-status.php` (worker, header `X-SF-Token`)

`{ "run_id": "<32 hex>", "status": "running|finished|failed", "message": "...", "drafts": 0 }`

---

## Database

Struktur lengkap ada di [`database/schema.sql`](database/schema.sql).

| Tabel | Isi |
|---|---|
| `admins` | Akun redaksi (`username`, `password` ter-hash bcrypt) |
| `news_articles` | Semua artikel |
| `rate_limits` | Penghitung percobaan login dan token |
| `worker_state` | Status run terakhir worker AI |

Kolom penting `news_articles`:

| Kolom | Keterangan |
|---|---|
| `status` | `draft`, `published`, atau `rejected` |
| `published_at` | Waktu tayang (WIB). Kalau di masa depan, artikel berstatus terjadwal |
| `origin` | `ai` atau `manual` |
| `slug` | URL artikel, dibuat saat pertama dijadwalkan atau diterbitkan |
| `source_hash` | SHA-256 dari URL sumber, mencegah duplikasi |
| `cta_brand_slug` | Brand untuk CTA dan link brand |
| `review_note` | Catatan AI untuk editor |

Semua waktu disimpan dalam WIB (`Asia/Jakarta`) dan dibandingkan dengan jam PHP, bukan jam MySQL.

---

## Keamanan

- **Rahasia tidak pernah di-commit:** `config.local.php`, `worker-berita/config.local*.json`, dan foto upload ada di `.gitignore`. Zip hosting juga tidak memuatnya.
- `.htaccess` memblokir akses langsung ke `config*.php`, `layout.php`, `preview.php`, `includes/`, `database/`, `tools/`, `worker-berita/`, dan file tersembunyi.
- Folder `assets/uploads/` tidak bisa menjalankan skrip. Nama file foto diacak dan tipe file dicek dari isinya.
- Isi artikel disaring dengan whitelist tag HTML. Hanya link `http(s)` yang diizinkan.
- Admin: password bcrypt, cookie sesi `HttpOnly` + `SameSite=Lax` (+ `Secure` di HTTPS), token CSRF di setiap form, `noindex`, dan tanpa cache.
- API intake: token dibandingkan dengan `hash_equals`, percobaan token salah dibatasi 10 kali per jam, dan worker hanya mau memakai model AI di `localhost`.
- Ganti `news_token` kalau pernah bocor, lalu perbarui di server dan di `config.local.json` PC.

---

## Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| `Access denied for user ''@'localhost'` di `error_log` | `config.local.php` belum ada atau kosong | Buat atau isi `config.local.php` di server |
| `Access denied for user 'root'@'localhost'` | Masih memakai konfigurasi lokal | Isi user dan password database cPanel |
| `1044 Access denied ... to database` | User belum diberi hak ke database | cPanel → MySQL Databases → *Add User To Database* → ALL PRIVILEGES |
| `Undefined constant "NEWS_SOURCE_DAYS"` | File `includes/` dan `api/` beda versi | Upload ulang seluruh isi zip terbaru |
| Halaman putih atau 500 | Versi PHP < 8 atau ekstensi kurang | MultiPHP Manager → PHP 8.1+, aktifkan `pdo_mysql`, `dom`, `mbstring`, `fileinfo` |
| URL `/berita/...` 404 dari Apache | `mod_rewrite` mati atau `.htaccess` tidak ter-upload | Pastikan `.htaccess` ada (aktifkan *Show Hidden Files* di File Manager) |
| Artikel terjadwal tidak muncul | Waktunya belum tiba, atau cache | Cek jam di tab Terjadwal. Tunggu ±1 menit (cache API 60 detik) |
| Status AI "Terkendala: Model penulis belum selesai diunduh" | Model belum ada di LM Studio | Unduh `qwen3-8b` / `qwen3-4b` di LM Studio |
| Status AI "Menunggu laporan pertama" | Worker belum pernah terhubung | Cek `intake_url` dan `intake_token`, lalu jalankan `.\run.ps1 --limit 1` |
| Worker: `Token tidak valid` (403) | Token PC ≠ token server | Samakan `intake_token` dengan `news_token` |
| Worker: `Kuota draf AI hari ini sudah penuh` | Sudah 3 draf hari ini | Normal. Buang draf yang tidak dipakai agar kuota kembali |
| Worker sering "Draf kurang panjang" | Model terlalu kecil | Pakai `qwen3-8b`/`qwen3.5-9b`, atau turunkan batas di `generate()` pada `worker.py` |
| Upload foto gagal | Lebih dari 5 MB atau format salah | Pakai JPG/PNG/WebP ≤ 5 MB. Cek izin tulis `assets/uploads/` (755) |

Log error PHP di cPanel ada di file `error_log` di document root, atau di *Metrics → Errors*.

---

## Alur update dan rilis

```powershell
# 1. Ubah kode dan tes di lokal (http://localhost/seputarfranchise-com/)
# 2. Simpan ke GitHub
git add -A
git commit -m "Deskripsi perubahan"
git push
# 3. Buat zip hosting
C:\xampp\php\php.exe tools\build_zip.php
# 4. Upload & extract zip di cPanel (timpa file lama)
# 5. Kalau worker.py berubah: tidak perlu upload, cukup dipakai di PC
```

---

## Kredit

Dikelola oleh redaksi SeputarFranchise. Data brand berasal dari direktori [SeputarFranchise.id](https://seputarfranchise.id).
