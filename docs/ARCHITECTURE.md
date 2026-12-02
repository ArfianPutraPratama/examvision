# Arsitektur ExamVision (Laravel 13 Edition)

## 1. Ringkasan Sistem

**ExamVision** adalah aplikasi ujian online berbasis web dengan dashboard pemantauan guru. Validasi streaming dimulai pada dua komputer; kapasitas yang lebih besar belum diklaim tanpa load test.

Arsitektur mengikuti pemisahan tanggung jawab berikut:

- **Laravel 13 + PHP 8.3+ (Full-Stack Core):**
  Menangani autentikasi, manajemen peran (`teacher` dan `student`), manajemen kelas, ujian, soal pilihan ganda, attempt, autosave jawaban, timer ujian berbasis timestamp server, audit log guru, event teknis ujian, token LiveKit terbatas (Tahap 3), dan endpoint internal untuk metadata AI (Tahap 4).
- **Blade + Livewire 4 + Tailwind CSS + Vite:**
  Seluruh antarmuka guru dan siswa dibangun terpadu di Laravel menggunakan Blade, komponen Livewire 4, Tailwind CSS v4, dan Vite. Modul JavaScript ES di `resources/js/` hanya digunakan untuk fitur browser seperti monitoring status jaringan (`online`/`offline`), sinkronisasi timer client-server, dan integrasi LiveKit SDK pada tahap berikutnya.
- **MySQL 8.0+ (`utf8mb4_unicode_ci`, InnoDB):**
  Basis data relasional utama untuk seluruh data master, ujian, jawaban tersimpan, log peristiwa teknis, dan log akses guru.
- **Laravel Reverb + Laravel Echo (Tahap 2/3 Real-Time App Events):**
  Menyalurkan pembaruan status aplikasi (online/offline, nomor soal aktif, progres jawaban) melalui channel privat yang terotorisasi. Video/layar **tidak pernah** dikirim melalui Reverb.
- **LiveKit SFU + WebRTC:**
  Menangani stream kamera dan screen share siswa ke dashboard guru. Screen share hanya dipublikasikan setelah tindakan eksplisit di browser.
- **Python FastAPI AI Service:**
  Layanan terpisah di `ai-service/` untuk deteksi wajah MediaPipe dan inferensi VGG-Face FER2013 (7 kelas). Hanya metadata perkiraan ekspresi terbaru yang disimpan ke Laravel.

## 2. Rencana Implementasi Bertahap

| Tahap | Fokus | Status Saat Ini |
| :--- | :--- | :--- |
| **Tahap 0** | Pemeriksaan workspace, instalasi Laravel 13 + Livewire 4, konfigurasi MySQL `examvision`, dokumentasi arsitektur, `.env.example`, dan Docker Compose | **Selesai** |
| **Tahap 1** | UI dan alur ujian dengan data DEMO serta placeholder perangkat | **Selesai** |
| **Tahap 2** | MySQL, Policies, audit log, Laravel Reverb + Echo | **Aktif; konfigurasi Reverb opt-in** |
| **Tahap 3** | LiveKit kamera, screen share atas izin, fokus satu peserta | **Integrasi tersedia; perlu uji dua komputer** |
| **Tahap 4** | FastAPI, MediaPipe VIDEO mode, model VGG-Face FER2013, metadata sampel | **Layanan dan integrasi tersedia; perlu validasi runtime/model** |
| **Tahap 5** | Hardening dan load test bertahap | **Belum dilakukan** |

## 3. Struktur Folder Aplikasi

```text
examvision/
  app/
    Events/
    Http/
      Controllers/
        Api/
        Auth/
        Student/
        Teacher/
      Middleware/
      Requests/
    Livewire/
      Student/
      Teacher/
    Models/
    Policies/
    Services/
  config/
    examvision.php
  database/
    factories/
    migrations/
    seeders/
  docs/
    ARCHITECTURE.md
    API.md
    PRIVACY.md
    TEST_PLAN.md
  resources/
    css/app.css
    js/
      app.js
      livekit/
      monitoring/
    views/
      components/
      layouts/
      livewire/
        student/
        teacher/
      auth/
      student/
      teacher/
  routes/
    web.php
    api.php
    channels.php
  tests/
    Feature/
    Unit/
```

## 4. Skema Database Awal

1. `users`: akun `teacher` / `student`, `identity_number` (NIS/NIP unik), `email`, `password` (PIN/password ter-hash), penanda `is_demo`.
2. `classes`: daftar kelas (`name`, `code`, `academic_year`, `teacher_id`).
3. `class_members`: relasi siswa ke kelas (`class_id`, `user_id`, `seat_number`).
4. `exams`: ujian (`teacher_id`, `title`, `code`, `instructions`, `duration_minutes`, `starts_at`, `ends_at`, `status`, `allow_teacher_answer_key`).
5. `exam_questions`: butir soal (`exam_id`, `sort_order`, `type`, `prompt`, `points`).
6. `question_options`: opsi pilihan ganda (`exam_question_id`, `label`, `option_text`, `is_correct`, `sort_order`).
7. `exam_assignments`: penugasan ujian ke `class_id` atau `user_id`.
8. `exam_attempts`: sesi pengerjaan siswa (`exam_id`, `user_id`, `status`, `started_at`, `expires_at`, `submitted_at`, `current_question_number`, `answered_count`, `connection_status`, `camera_status`, `screen_share_status`, `last_seen_at`, `score`).
9. `attempt_answers`: jawaban tersimpan per soal (`exam_attempt_id`, `exam_question_id`, `question_option_id`, `question_number`, `answered_at`).
10. `exam_events`: jejak peristiwa teknis (`join`, `start`, `answer_saved`, `reconnect`, `camera_permission`, `screen_share_start`, `screen_share_stop`, `submit`) tanpa isi video/layar.
11. `teacher_access_logs`: audit log akses guru terhadap dashboard, daftar peserta, atau detail sesi peserta tertentu.

## 5. Daftar Risiko Teknis & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| **Bandwidth & CPU browser guru saat menambah peserta** | Browser guru macet / frame drop | Validasi dua komputer dahulu; gunakan thumbnail adaptif dan subscribe screen share hanya untuk siswa yang difokuskan. |
| **Paket PHP LiveKit tidak terawat / tidak kompatibel PHP 8.3+** | Gagal generate JWT room token | Evaluasi `agence104/livekit-server-sdk` sebelum dipasang; fallback menggunakan pembentuk JWT HS256 sesuai spesifikasi protokol LiveKit resmi. |
| **Koneksi Wi-Fi kelas putus sementara saat ujian** | Siswa panik atau jawaban hilang | Autosave langsung ke MySQL tiap memilih opsi, timer dihitung dari `expires_at` server, detektor koneksi JS memberi status jelas dan memulihkan sesi saat refresh. |
| **Inferensi AI beberapa stream bersamaan pada satu GPU/CPU** | Antrean menumpuk dan latency tinggi | Batasi sampling frame (default 5 detik), uji mulai satu lalu dua stream, ukur latency/throughput sebelum menaikkan batas. |
| **Salah tafsir indikator ekspresi wajah AI** | Keputusan tidak adil terhadap siswa | Label UI dikunci sebagai "Perkiraan ekspresi wajah", bukan skor atau deteksi kecurangan; tidak ada penalti otomatis. |
