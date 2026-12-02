# ExamVision (Laravel 13 Edition)

Sistem ujian online berbasis web dengan dashboard pemantauan guru. Pengujian streaming dimulai dari dua komputer; kapasitas lebih besar hanya dapat dinyatakan setelah uji beban terukur.

> **Status Pengembangan:** Laravel 13 + MySQL, Reverb, LiveKit, serta jalur inferensi FastAPI telah disiapkan. Koneksi eksternal tetap opt-in melalui `.env`; streaming dan AI harus diuji pada dua komputer terlebih dahulu. Belum ada hasil load test untuk kapasitas lebih besar.

## Stack Teknologi

- **Backend & Full-Stack Framework:** Laravel 13 (`^13.0`), PHP 8.3+
- **UI & Interaktivitas:** Blade + Livewire 4 (`^4.4`) + Tailwind CSS v4 + Vite
- **Database Utama:** MySQL 8.0+ (`utf8mb4_unicode_ci`, InnoDB)
- **JavaScript Browser Modules:** `resources/js/` (countdown, LiveKit, Laravel Echo, dan sampling AI berkala dengan izin kamera)
- **Media:** LiveKit SFU + WebRTC; Laravel Reverb + Echo untuk metadata status saja
- **AI:** layanan FastAPI terpisah dengan VGG-Face FER2013 dan MediaPipe Face Detector

## Persyaratan Lokal

- PHP `>= 8.3` dengan ekstensi `pdo_mysql`, `mysqli`, `openssl`, `mbstring`
- Composer `>= 2.x`
- Node.js & NPM
- MySQL `8.0+` (lokal via Laragon atau melalui `docker compose up -d`)

## Cara Menjalankan Aplikasi

1. **Siapkan database MySQL `examvision`:**
   - Pastikan service MySQL 8.0+ aktif (misalnya klik **Start All** di Laragon atau jalankan `docker compose up -d`).
   - Buat database jika belum ada:
     ```sql
     CREATE DATABASE IF NOT EXISTS examvision CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     ```

2. **Konfigurasi environment:**
   - Salin `.env.example` menjadi `.env` (jika belum ada), lalu sesuaikan kredensial MySQL lokal Anda:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=examvision
     DB_USERNAME=root
     DB_PASSWORD=
     ```
   - Jika baru menyalin `.env.example`, jalankan:
     ```bash
     php artisan key:generate
     ```

3. **Instal dependensi, migrasi, seed data DEMO, dan build asset:**
   ```bash
   composer install
   npm install
   php artisan migrate --seed
   npm run build
   ```

4. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```
   Lalu buka `http://127.0.0.1:8000` (atau gunakan virtual host Laragon seperti `http://examvision.test` jika diaktifkan).

## Reverb, LiveKit, dan AI

- Atur kredensial lokal Reverb di `.env`, lalu jalankan `php artisan reverb:start` bersama Laravel. Reverb hanya membawa metadata status, bukan media.
- Aktifkan LiveKit setelah `LIVEKIT_URL`, API key/secret, dan persetujuan media siswa dikonfigurasi.
- Lihat [docs/AI_SERVICE.md](docs/AI_SERVICE.md) untuk menjalankan FastAPI. Model `.keras` dan detector berada di `ai-service/models/`, tidak di `public/`; binary model diabaikan Git.
- Mulai pengujian dengan dua komputer. Jangan menganggap konfigurasi `EXAMVISION_MAX_STUDENTS_PER_ROOM` sebagai kapasitas yang telah diuji.

## Akun DEMO (Data Uji Lokal)

Semua akun dan data awal diberi tanda **DEMO** oleh `Database\Seeders\DemoExamSeeder`:

| Peran | Kredensial | Catatan |
| :--- | :--- | :--- |
| **Guru DEMO 1** | Email: `guru@demo.examvision.local` (atau NIP `GURU-DEMO-01`)<br>Password: `password` | Pemilik kelas `XII IPA 1 (DEMO)` & ujian `DEMO-MAT-10` |
| **Guru DEMO 2** | Email: `guru2@demo.examvision.local` (atau NIP `GURU-DEMO-02`)<br>Password: `password` | Untuk verifikasi isolasi akses antar guru |
| **Siswa DEMO (Siap Mulai)** | Kode Ujian: `DEMO-MAT-10`<br>NIS: `2026001` atau `2026002`<br>PIN: `demo1234` | Belum memulai ujian, siap menguji Lobby -> Mulai -> Autosave -> Kumpul |
| **Siswa DEMO (Variasi Monitoring)** | NIS `2026003` s.d. `2026008` (PIN `demo1234`) | Menampilkan variasi status online, screen-share DEMO, reconnecting, terputus, kamera bermasalah, dan selesai |

## Dokumentasi Proyek

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — Arsitektur, tahapan, struktur folder, skema database, dan risiko teknis.
- [docs/API.md](docs/API.md) — Daftar route web, API autosave, endpoint LiveKit/AI, dan channel Reverb.
- [docs/PRIVACY.md](docs/PRIVACY.md) — Prinsip privasi, kerahasiaan kunci jawaban, dan batasan etika AI.
- [docs/TEST_PLAN.md](docs/TEST_PLAN.md) — Rencana pengujian otomatis dan uji beban bertahap.
- [docs/DEPLOYMENT_CASAOS.md](docs/DEPLOYMENT_CASAOS.md) — Build GHCR dan deployment manual CasaOS/Portainer melalui Tailscale.

## Menjalankan Pengujian & Pemeriksaan Kualitas

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```
