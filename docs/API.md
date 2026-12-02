# Spesifikasi Route & API ExamVision

## 1. Route Web Terautentikasi

### Autentikasi
- `GET /` & `GET /login` — Halaman masuk untuk Siswa (Kode Ujian + NIS + PIN/Password) dan Guru (Email/NIP + Password).
- `POST /login/student` — Proses autentikasi siswa berbasis kode ujian & kredensial.
- `POST /login/teacher` — Proses autentikasi guru.
- `POST /logout` — Keluar dan invalidasi sesi.

### Area Siswa (`middleware: auth, role:student`)
- `GET /student/exams` — Daftar ujian yang ditugaskan kepada siswa.
- `GET /student/exams/{exam}/lobby` — Informasi ujian, instruksi, pemberitahuan privasi, dan checklist kesiapan (placeholder DEMO di Tahap 1).
- `POST /student/exams/{exam}/start` — Memulai atau melanjutkan `ExamAttempt` sesuai durasi ujian.
- `GET /student/attempts/{attempt}` — Halaman pengerjaan ujian (Livewire `Student\ExamRunner`) dengan timer, navigasi soal, autosave, dan placeholder indikator kamera/screen share.
- `PUT /student/attempts/{attempt}/answers/{question}` — Endpoint JSON autosave jawaban (kompatibel dengan klien JS maupun sinkronisasi ulang).
- `POST /student/attempts/{attempt}/heartbeat` — Pembaruan status koneksi (`online`/`reconnecting`), nomor soal aktif, dan status kesiapan perangkat.
- `POST /student/attempts/{attempt}/submit` — Mengumpulkan jawaban dan menutup sesi ujian.

### Area Guru (`middleware: auth, role:teacher`)
- `GET /teacher/dashboard` — Ringkasan metrik ujian, daftar ujian, dan akses cepat.
- `GET /teacher/exams` — Manajemen ujian dan daftar soal.
- `POST /teacher/exams` — Membuat ujian baru.
- `POST /teacher/exams/{exam}/publish` — Mengubah status ujian menjadi aktif (`published`).
- `GET /teacher/exams/{exam}/questions` — Manajemen/CRUD soal pilihan ganda (Livewire `Teacher\ExamQuestionsManager`).
- `GET /teacher/exams/{exam}/participants` — Daftar peserta yang ditugaskan ke ujian beserta status attempt.
- `GET /teacher/monitoring` — Dashboard grid monitoring hingga 50 peserta + panel detail peserta terpilih (Livewire `Teacher\MonitoringDashboard`).
- `GET /teacher/history` — Riwayat sesi ujian selesai dan audit log akses guru (`teacher_access_logs`).

## 2. Route API & Integrasi Tahap Berikutnya (`routes/api.php`)

- `POST /api/livekit/token` *(Tahap 3 — Terproteksi `auth:web` / session)*:
  Mengembalikan status `501` terstruktur saat `LIVEKIT_ENABLED=false` (Tahap 1). Pada Tahap 3 akan menerbitkan JWT token LiveKit terbatas berdasarkan `user_id`, `role`, dan `exam_id`.
- `POST /api/internal/ai/predictions` *(Tahap 4 — Terproteksi header `X-ExamVision-Service-Secret`)*:
  Menerima payload metadata hasil inferensi ekspresi wajah (`exam_attempt_id`, `predicted_label`, `confidence`, `face_detected`, `captured_at`) saat `AI_SERVICE_ENABLED=true`. Tidak pernah menerima file video mentah.

## 3. Channel Reverb (`routes/channels.php`)

- `private-exam.{examId}.monitoring` — Hanya dapat di-subscribe oleh guru pemilik/pengawas ujian (`$user->isTeacher()` dan berhak atas `$examId`).
- `private-attempt.{attemptId}` — Hanya dapat di-subscribe oleh siswa pemilik attempt atau guru pengawas ujian tersebut.
