# ExamVision (Laravel 13 Edition)

Sistem ujian online berbasis web dengan dashboard pemantauan guru untuk satu ruang kelas hingga sekitar 50 komputer siswa.

> **Status Pengembangan:** **Tahap 0 & Tahap 1 (MVP UI + Fondasi MySQL DEMO)** selesai.
> Integrasi video WebRTC (**LiveKit**, Tahap 3) dan layanan inferensi AI (**Python FastAPI + VGG-Face RAF-DB**, Tahap 4) sengaja **belum diaktifkan** dan ditampilkan secara eksplisit sebagai placeholder **DEMO**.

## Stack Teknologi

- **Backend & Full-Stack Framework:** Laravel 13 (`^13.0`), PHP 8.3+
- **UI & Interaktivitas:** Blade + Livewire 4 (`^4.4`) + Tailwind CSS v4 + Vite
- **Database Utama:** MySQL 8.0+ (`utf8mb4_unicode_ci`, InnoDB)
- **JavaScript Browser Modules:** `resources/js/` (countdown berbasis waktu server, deteksi koneksi browser, placeholder LiveKit)
- **Tahap Mendatang:** Laravel Reverb + Echo (Tahap 2/3), LiveKit SFU (Tahap 3), Python FastAPI AI Service (Tahap 4)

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

## Menjalankan Pengujian & Pemeriksaan Kualitas

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```
