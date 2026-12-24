# Worker berita lokal

Worker hanya mengirim draf. Admin memeriksa dan menerbitkan lewat menu Draf berita. Sumber yang diambil adalah berita aktual dalam tujuh hari terakhir berdasarkan zona waktu Asia/Jakarta, dengan maksimal tiga draf per hari di server. Tanggal sumber asli dipertahankan dan sumber yang sudah diproses dilewati. Jika tidak ada sumber layak, worker tidak membuat berita.

Niche editorial adalah waralaba usaha dan kemitraan bisnis. Pencarian, artikel sumber, hasil AI, dan pengiriman draf menyaring franchise film, game, serial, anime, komik, dan hiburan.

## PC Windows

- LM Studio dengan model Qwen3 8B GGUF Q4_K_M, Qwen3.5 9B, atau Qwen3 4B sebagai cadangan yang lebih ringan. Model dijalankan via server lokal `127.0.0.1:1234`.
- Python 3 dengan virtual environment di `%LOCALAPPDATA%\SeputarFranchiseNews\venv` dan dependensi dari `requirements.txt`.
- Isi `config.local.json` mengikuti contoh. Untuk hosting, ganti `intake_url` ke `https://seputarfranchise.com/api/news-draft.php` dan gunakan token yang sama dengan `news_token` di konfigurasi portal .com. Jangan unggah konfigurasi lokal ke hosting.
- Jalankan `run.ps1` untuk membuat draf. Tambahkan `--probe` untuk memeriksa sumber tanpa menulis atau mengirim draf.
- `register-task.ps1` memasang tugas Windows pada pukul 06.00, 12.00, dan 18.00, maksimal satu draf per jadwal. Kuota maksimal tiga draf AI yang masih aktif atau terbit per hari; draf yang dibuang dapat diganti. PC harus menyala dan sesi pengguna tersedia. Log berada di `%LOCALAPPDATA%\SeputarFranchiseNews\worker-YYYY-MM-DD.log`.

Draf AI memiliki batas review tiga hari sejak draf dibuat. Artikel yang sudah terbit tetap tersedia sebagai arsip.
