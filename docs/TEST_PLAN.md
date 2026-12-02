# Rencana Pengujian ExamVision

## 1. Pengujian Otomatis Tahap 1 (PHPUnit / Laravel Feature & Unit Tests)

- **Autentikasi & Otorisasi Peran:**
  - Siswa dapat login menggunakan kode ujian valid + NIS + PIN/password.
  - Siswa ditolak bila kode ujian tidak ditemukan/draft atau tidak ditugaskan ke ujian tersebut.
  - Guru dapat login dan mengakses `/teacher/dashboard` serta `/teacher/monitoring`.
  - Siswa yang mencoba mengakses `/teacher/*` mendapat respons `403 Forbidden`.
  - Guru tidak dapat mengakses/mengelola ujian milik guru lain (`ExamPolicy`).
- **Alur Ujian & Persistensi Jawaban MySQL/SQLite:**
  - Siswa membuka lobby dan memulai attempt (`POST /student/exams/{exam}/start`).
  - Memilih jawaban soal menyimpan baris pada `attempt_answers`, memperbarui `current_question_number` dan `answered_count`, serta mencatat `exam_events`.
  - Refresh / mount ulang komponen ujian mempertahankan jawaban tersimpan dan sisa waktu berdasarkan `expires_at` server.
  - Submit ujian mengubah status menjadi `submitted`, menghitung skor sementara (tersembunyi dari siswa kecuali dikonfigurasi), dan mencegah perubahan jawaban lebih lanjut.
- **Dashboard Guru, Manajemen Soal, & Audit Log:**
  - Guru dapat membuat ujian baru, mempublikasikannya, dan menambah soal pilihan ganda.
  - Memilih peserta pada monitoring grid mencatat entri di `teacher_access_logs` dan tidak membocorkan kunci jawaban jika `allow_teacher_answer_key = false`.

## 2. Pengujian Manual UI & Responsivitas (1366×768+)

- Verifikasi sidebar guru (`Dashboard`, `Ujian`, `Peserta`, `Monitoring`, `Riwayat`) pada viewport `1366×768` dan `1920×1080`.
- Verifikasi label **DEMO** tampil konsisten pada seluruh data seed, placeholder kamera, dan placeholder screen share.
- Verifikasi tampilan ujian siswa tetap nyaman untuk membaca soal tanpa gangguan visual.
- Simulasi offline/putus koneksi di DevTools browser memastikan banner status `Terputus` / `Kembali Online` tampil tanpa menghapus jawaban tersimpan.

## 3. Pengujian Bertahap untuk Tahap 3 & Tahap 4 (Belum Dieksekusi di Tahap 1)

- **Uji Beban Video (Tahap 3):** 2 -> 5 -> 10 -> 25 -> 50 peserta menggunakan instance LiveKit nyata dan pengukuran CPU/RAM browser guru serta bandwidth LAN/Wi-Fi.
- **Uji Beban AI Inference (Tahap 4):** 1 -> 2 -> 5 -> 10 stream kamera dengan pengukuran latency per frame, throughput worker, dan suhu/penggunaan CPU/GPU.
- *Catatan:* Sistem **tidak boleh** diklaim siap untuk 50 peserta penuh sebelum pengujian bertahap Tahap 3 dan Tahap 4 di atas dilaksanakan.
