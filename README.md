# Chord Generator

Membuat progres chord otomatis dengan algoritma Tree dan Queue, lalu merendernya menjadi MP3.

- **Laravel** menampilkan halaman, menyimpan riwayat di SQLite, dan mengirim file audio ke browser.
- **Python (FastAPI)** di folder `python-api` menyusun chord (Tree untuk memilih chord, Queue untuk urutan main) dan merender MP3 dengan FluidSynth.
- Keduanya berbagi folder `python-api/kumpulan_lagu`: Python menulis MP3, Laravel membaca dan menghapusnya.

## Kebutuhan

- PHP 8.3+ dengan ekstensi `pdo_sqlite`, dan Composer
- Docker Desktop (Python, FluidSynth, ffmpeg, dan soundfont sudah termasuk di dalam image)
- Koneksi internet hanya untuk font (Fontshare dan Google Fonts); tanpa internet halaman tetap jalan dengan font bawaan sistem

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Jawab "yes" bila `migrate` menawarkan membuat `database.sqlite`.

## Menjalankan

API Python (build pertama perlu beberapa menit untuk mengunduh paket):

```bash
cd python-api
docker compose up -d --build
```

Laravel:

```bash
php artisan serve --port=8080
```

Lalu buka http://localhost:8080/music. Port 8000 sudah dipakai API Python.

Dengan Laragon atau Apache, arahkan document root ke folder `public`. File `.htaccess` di root projek hanya pengaman agar `.env` dan database tidak bisa diunduh.

## Pengaturan `.env`

| Nama | Arti |
|------|------|
| `MUSIC_API_URL` | Alamat API Python, bawaan `http://127.0.0.1:8000` |
| `SESSION_LIFETIME` | Lama riwayat lagu tersimpan untuk satu browser, dalam menit |

Riwayat terikat ke sesi browser. Browser lain tidak bisa melihat atau menghapusnya, dan riwayat tidak tampil lagi bila cookie dihapus.

## Test

```bash
php artisan test
```

## Masalah umum

- **Status "API Offline"**: jalankan `docker compose up -d` di `python-api`, lalu cek `docker compose logs`.
- **`WinError 4551` saat menjalankan Python langsung di Windows**: Smart App Control memblokir DLL FluidSynth. Gunakan Docker.
