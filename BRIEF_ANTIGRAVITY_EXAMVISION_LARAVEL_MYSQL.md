# BRIEF PROYEK ANTIGRAVITY — EXAMVISION (LARAVEL EDITION)

Dokumen ini adalah spesifikasi utama untuk membangun aplikasi ujian online dengan dashboard monitoring guru. Nama **ExamVision** hanya nama kerja dan boleh diganti.

## 1. Tujuan aplikasi

Bangun aplikasi ujian online berbasis web untuk satu kelas hingga sekitar 50 komputer siswa, dengan dua peran utama:

- **Siswa:** login, mengikuti ujian, menjawab soal, melihat timer dan progres, mengaktifkan kamera, serta membagikan layar melalui tindakan yang jelas dan persetujuan browser.
- **Guru:** membuat ujian, melihat daftar siswa, memantau status ujian, melihat thumbnail kamera siswa, memilih satu siswa untuk tampilan kamera dan screen share lebih besar, serta melihat nomor soal/progres pengerjaan.

Aplikasi harus dikembangkan bertahap. Jangan mengklaim sistem siap menangani 50 siswa sebelum dilakukan uji beban dengan perangkat, jaringan, server, dan konfigurasi LiveKit yang nyata.

## 2. Stack teknologi yang digunakan

### A. Aplikasi web utama — Laravel
- **Laravel 13** sebagai framework full-stack utama (gunakan versi stabil yang kompatibel dengan lingkungan pengembangan).
- **PHP 8.3 atau lebih baru**, sesuai persyaratan Laravel 13.
- **Blade + Livewire 4** untuk halaman dan interaksi dinamis siswa/guru. Jangan gunakan Next.js atau membuat frontend terpisah.
- **Tailwind CSS** untuk styling dan komponen UI Blade yang reusable.
- **Vite** untuk bundling asset CSS/JavaScript.
- **JavaScript ES modules** di `resources/js` untuk integrasi browser seperti LiveKit Client SDK, kamera, screen share, serta komponen visualisasi yang memerlukan interaksi browser.
- Gunakan Laravel starter kit Livewire untuk fondasi autentikasi apabila sesuai; sesuaikan role guru dan siswa.
- Gunakan Laravel Policies/Gates dan middleware untuk membatasi akses berdasarkan peran, kelas, dan ujian.

### B. Backend aplikasi dan database
- **Laravel** menjadi backend utama: autentikasi, role, manajemen kelas, ujian, soal, jawaban, attempt, dashboard, API, token LiveKit, dan audit log.
- **MySQL 8.0+** sebagai database utama.
- **Laravel Eloquent + migrations** untuk model dan skema database.
- Konfigurasi Laravel `.env` untuk MySQL (sesuaikan kredensial dengan instalasi lokal; jangan commit password):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=examvision
DB_USERNAME=root
DB_PASSWORD=
```

- Gunakan charset/collation `utf8mb4` (misalnya `utf8mb4_unicode_ci`) dan InnoDB. Buat database `examvision` sebelum menjalankan `php artisan migrate`.
- **Laravel Reverb + Laravel Echo** untuk event status aplikasi secara real-time, misalnya siswa online/offline, progres jawaban, nomor soal aktif, dan status koneksi.
- **Laravel Queue** dapat digunakan untuk pekerjaan latar belakang yang tidak harus selesai dalam request web. Redis dapat ditambahkan bila memang dibutuhkan untuk queue, cache, atau koordinasi multi-proses.
- Jangan membuat FastAPI menjadi backend kedua untuk login, ujian, soal, dan jawaban. Tanggung jawab tersebut berada di Laravel.

### C. Video dan screen sharing
- **LiveKit SFU + WebRTC** untuk mengirim kamera dan screen share siswa ke dashboard guru.
- Browser siswa menggunakan LiveKit JavaScript Client SDK untuk publish kamera dan, setelah tindakan eksplisit siswa, publish screen share.
- Browser guru menggunakan LiveKit JavaScript Client SDK untuk subscribe video siswa.
- Laravel membuat access token LiveKit yang terbatas berdasarkan identitas, room ujian, dan hak publish/subscribe. Simpan LiveKit API secret hanya di environment server.
- Untuk integrasi PHP, evaluasi SDK server LiveKit untuk PHP (misalnya `agence104/livekit-server-sdk`) sebelum digunakan. Jika package tidak kompatibel atau tidak terawat, implementasikan pembuatan token sesuai dokumentasi protokol resmi dengan library JWT yang aman.
- Setiap siswa masuk ke room ujian yang sesuai.
- Dashboard guru menampilkan thumbnail kamera dengan kualitas rendah/adaptif; guru memilih satu siswa untuk fokus kamera dan screen share.
- Jangan subscribe dan render 50 screen-share resolusi penuh sekaligus.
- LiveKit menangani media audio/video. Laravel Reverb menangani event/status aplikasi; jangan mengirim video melalui Reverb/WebSocket aplikasi.

### D. Layanan AI terpisah
- **Python + FastAPI** hanya untuk layanan inferensi AI, bukan backend utama aplikasi.
- **TensorFlow** untuk memuat model VGG-Face RAF-DB `.keras`.
- **MediaPipe Face Detector** untuk lokasi wajah dan bounding box.
- Pipeline: frame kamera terpilih/sampel -> deteksi wajah -> crop wajah -> preprocessing RGB dan ukuran input model -> VGG-Face -> prediksi tujuh kelas.
- Kelas: Angry, Disgust, Fear, Happy, Sad, Surprise, Neutral.
- Tambahkan temporal smoothing untuk mengurangi perubahan label yang terlalu cepat.
- Tampilkan confidence dan status "wajah tidak terdeteksi" bila sesuai.
- Untuk target banyak siswa, rancang AI worker yang dapat menerima frame dari stream LiveKit dengan interval terkontrol. Mulai dari satu stream, lalu uji skalabilitas bertahap. Jangan mengirim semua frame mentah ke AI service melalui request HTTP tanpa pembatasan.
- Hasil AI diberi nama **perkiraan ekspresi wajah**, bukan emosi atau kondisi psikologis yang pasti.

## 3. Prinsip penting produk, privasi, dan keselamatan

1. Kamera dan screen share harus memiliki indikator aktif yang terlihat oleh siswa.
2. Tidak boleh ada pengambilan kamera atau layar secara diam-diam.
3. Screen share dimulai melalui tindakan siswa dan izin browser. Siswa memilih layar, jendela, atau tab melalui dialog browser.
4. Jangan menyimpan rekaman video atau layar secara default. Streaming diproses langsung; penyimpanan hanya jika institusi menetapkan tujuan, dasar pemrosesan, pemberitahuan, akses, dan masa retensi yang jelas.
5. Aplikasi tidak boleh menyimpulkan siswa menyontek, berbohong, bingung, atau tidak memahami soal hanya dari ekspresi, arah mata, atau pose kepala.
6. Ekspresi wajah tidak boleh digunakan untuk nilai ujian, hukuman, atau keputusan otomatis terhadap siswa. Guru dapat melihat indikator sebagai konteks terbatas dan melakukan pemeriksaan manusia.
7. Sediakan pemberitahuan yang jelas tentang kamera, screen share, dan pemrosesan AI; batasi akses guru hanya pada kelas/ujian yang ditugaskan.
8. Jangan menaruh secret, password, LiveKit API secret, atau database credentials di frontend. Gunakan environment variables di backend.
9. Gunakan HTTPS di deployment. Terapkan autentikasi, role-based access control, validasi input, rate limiting yang wajar, dan audit log untuk tindakan penting.

## 4. Ruang lingkup MVP — bangun ini terlebih dahulu

### A. Halaman login
- Login siswa menggunakan kode ujian + identitas/NIS dan PIN/password yang ditetapkan.
- Login guru menggunakan akun guru.
- Role siswa dan guru dibedakan.
- Untuk demo lokal, buat akun seed/demo dan tandai jelas sebagai data demo.

### B. Area siswa
- Halaman lobby sebelum ujian.
- Informasi ujian, instruksi, durasi, jumlah soal.
- Checklist kesiapan: kamera tersedia, izin kamera diberikan, koneksi video tersambung, dan screen-share belum/sudah dimulai.
- Tombol "Mulai Ujian".
- Tampilan pilihan ganda satu soal per tampilan atau panel navigasi nomor soal.
- Timer ujian.
- Navigasi sebelumnya/berikutnya dan penanda soal sudah/belum dijawab.
- Autosave jawaban ke Laravel backend.
- Konfirmasi sebelum mengakhiri ujian.
- Kamera tampil kecil dengan indikator aktif.
- Tombol "Bagikan layar" yang memunculkan izin browser; tombol "Hentikan berbagi" yang jelas.
- Jika koneksi putus, tampilkan status dan coba sambung kembali tanpa menghilangkan jawaban yang tersimpan.

### C. Area guru
- Dashboard ringkasan: ujian aktif, jumlah siswa terdaftar, online, sedang ujian, terputus.
- Daftar/kartu peserta dengan nama, nomor peserta, status kamera, status koneksi, nomor soal, jumlah terjawab, dan sisa waktu.
- Grid kamera untuk sampai 50 peserta dengan thumbnail rendah/adaptif.
- Klik peserta untuk membuka panel detail: kamera lebih besar, screen share jika tersedia, nomor soal aktif, progres, jawaban belum/sudah tersimpan, dan status koneksi.
- Guru dapat melihat soal yang sedang dibuka siswa, tetapi tidak boleh melihat jawaban benar saat ujian sedang berlangsung kecuali konfigurasi ujian mengizinkan.
- Indikator perkiraan ekspresi bersifat informatif, tidak menjadi skor atau keputusan otomatis.
- Filter peserta: semua, online, terputus, kamera bermasalah, screen share aktif.

### D. Manajemen ujian
- Guru dapat membuat ujian, memberi judul, instruksi, durasi, jadwal, dan kelas/peserta.
- CRUD soal pilihan ganda.
- Simpan urutan soal dan pilihan jawaban.
- Simpan attempt, jawaban, waktu mulai/selesai, dan status.
- Sediakan seed data demo (misalnya 10 siswa dan 10 soal) agar alur dapat diuji tanpa data asli.

## 5. Tahapan pengembangan

### Tahap 0 — perencanaan dan kerangka Laravel
- Periksa workspace sebelum mengubah apa pun.
- Jika belum ada aplikasi, buat project Laravel 13 dengan starter kit Livewire sesuai dokumentasi resmi.
- Pastikan PHP >= 8.3, Composer, Node.js dan NPM tersedia.
- Buat `README.md`, `.env.example`, struktur folder, dan dokumentasi arsitektur.
- Konfigurasikan MySQL 8.0+ lokal atau melalui Docker Compose. Gunakan database bernama `examvision` dan pastikan service database siap sebelum menjalankan migration.
- Jangan implementasikan LiveKit atau model AI dahulu.

### Tahap 1 — UI dan alur ujian dengan data demo
- Implementasikan login demo, dashboard guru, area siswa, halaman ujian, timer, navigasi soal, autosave simulasi, dan detail peserta menggunakan Blade + Livewire.
- Gunakan Tailwind CSS dan Vite.
- Kamera boleh memakai placeholder status untuk sementara; jangan membuat video palsu seolah-olah kamera benar-benar aktif.
- Gunakan seed data yang secara eksplisit berlabel DEMO.

### Tahap 2 — database dan backend Laravel
- Implementasikan migrations, Eloquent models, controllers, Form Requests, Policies, autentikasi dan role.
- Pindahkan semua data mock ke MySQL melalui Laravel.
- Uji penyimpanan jawaban dan pemulihan sesi.
- Siapkan API Laravel untuk AI service dan LiveKit token.
- Aktifkan Laravel Reverb + Echo untuk pembaruan status/progres bila dibutuhkan.

### Tahap 3 — LiveKit
- Integrasikan LiveKit JavaScript Client SDK di `resources/js`.
- Buat endpoint Laravel untuk membuat token LiveKit terbatas berdasarkan identitas dan room ujian.
- Tambahkan publish kamera siswa dan subscribe thumbnail oleh guru.
- Tambahkan screen share melalui tombol eksplisit pada halaman siswa.
- Implementasikan tampilan fokus satu peserta.
- Uji dengan 2 peserta terlebih dahulu, kemudian bertahap 5, 10, 25, dan 50.

### Tahap 4 — AI inference
- Buat layanan AI terpisah dalam folder `ai-service/` menggunakan FastAPI.
- Muat model `.keras` sekali saat worker/service startup.
- Tambahkan MediaPipe Face Detector, crop, preprocessing, klasifikasi tujuh kelas, confidence, dan smoothing.
- Proses frame sampel dengan interval yang dapat dikonfigurasi, bukan setiap frame video.
- Rancang jalur pengambilan frame dari stream LiveKit ke AI worker; jangan mengirim video penuh melalui Laravel Reverb.
- Kirim hanya metadata hasil prediksi (label, confidence, timestamp, status deteksi) ke Laravel untuk ditampilkan di dashboard.
- Mulai pengujian satu kamera; lanjutkan 2, 5, dan seterusnya sambil mengukur latency, throughput, penggunaan CPU/GPU, dan bandwidth.
- Jangan mengasumsikan satu GPU atau satu laptop guru mampu menangani 50 stream/inference tanpa uji beban.

### Tahap 5 — hardening dan deployment
- HTTPS, secrets, backup database, monitoring log, rate limit, audit akses, dan retensi data.
- Uji koneksi putus, kamera ditolak, screen share dihentikan, siswa refresh browser, dan jawaban tersimpan.
- Uji beban video terpisah dari uji beban API/database.
- Dokumentasikan batas kapasitas yang benar-benar terukur.

## 6. Struktur repo yang diinginkan

```text
examvision/
  app/
    Http/Controllers/
    Http/Requests/
    Livewire/
    Models/
    Policies/
    Services/
    Events/
    Jobs/
  bootstrap/
  config/
  database/
    migrations/
    seeders/
  resources/
    views/
      layouts/
      components/
      livewire/
        auth/
        student/
        teacher/
        exams/
        monitoring/
    js/
      app.js
      livekit/
      monitoring/
    css/
      app.css
  routes/
    web.php
    api.php
    channels.php
  tests/
  ai-service/
    app/
      main.py
      detector.py
      emotion_model.py
      pipeline.py
      livekit_worker.py
    requirements.txt
    README.md
  docs/
    ARCHITECTURE.md
    API.md
    PRIVACY.md
    TEST_PLAN.md
  .env.example
  docker-compose.yml  # service MySQL 8.0+ untuk development lokal (jika memakai Docker)
  README.md
```

## 7. Entitas database minimum

- `users`: akun siswa/guru, role, nama, identitas internal.
- `classes`: kelas dan metadata kelas.
- `class_members`: relasi siswa dengan kelas.
- `exams`: judul, instruksi, durasi, jadwal, status.
- `exam_questions`: pertanyaan, tipe, urutan, poin.
- `question_options`: pilihan jawaban.
- `exam_assignments`: ujian yang diberikan ke kelas/peserta.
- `exam_attempts`: siswa, ujian, waktu mulai/selesai, status.
- `attempt_answers`: jawaban tersimpan, nomor soal, waktu update.
- `exam_events`: event teknis seperti join, reconnect, camera permission state, screen share start/stop; jangan merekam isi video/layar ke tabel ini.
- `teacher_access_logs`: audit akses guru ke sesi/peserta.

## 8. Route dan API minimum yang direncanakan

Gunakan route web Laravel untuk halaman Blade/Livewire. Gunakan route API Laravel untuk operasi yang perlu dipanggil dari JavaScript atau layanan eksternal.

- `POST /login` dan `POST /logout` (atau route autentikasi dari starter kit).
- `GET /student/exams`
- `POST /student/exams/{exam}/start`
- `GET /student/attempts/{attempt}`
- `PUT /student/attempts/{attempt}/answers/{question}`
- `POST /student/attempts/{attempt}/submit`
- `GET /teacher/dashboard`
- `POST /teacher/exams`
- `POST /teacher/exams/{exam}/publish`
- `GET /teacher/exams/{exam}/participants`
- `POST /api/livekit/token` untuk token room yang dibatasi.
- Channel Reverb privat untuk event ujian/progres yang telah diotorisasi.
- Endpoint internal AI service, misalnya `POST /internal/ai/predictions`, untuk menerima metadata prediksi dari AI worker; lindungi dengan autentikasi service-to-service.
- AI service menyediakan health check dan interface inferensi internal; jangan membuka endpoint inferensi tanpa autentikasi ke publik.

## 9. Design direction

- Bahasa UI: Bahasa Indonesia.
- Gaya: dashboard akademik modern, rapi, tenang, profesional; bukan tampilan game.
- Warna dasar: navy/slate dan latar terang; gunakan warna status hanya untuk online, perlu perhatian, atau terputus.
- Sidebar guru: Dashboard, Ujian, Peserta, Monitoring, Riwayat.
- Area siswa: fokus membaca soal, tombol besar dan mudah dipahami, timer jelas.
- Dashboard monitoring: grid kamera responsif, nama siswa, nomor soal, progress bar, dan status koneksi.
- Pastikan layout tetap terbaca pada laptop 1366×768 dan layar lebih besar.
- Tambahkan loading, empty, error, permission-denied, reconnect, dan offline states.
- Semua data demo diberi badge "DEMO".

## 10. Kriteria penerimaan MVP

1. Guru dapat login dan membuka dashboard.
2. Siswa dapat login dan melihat ujian yang ditugaskan.
3. Siswa dapat mengerjakan soal dan jawaban tetap tersimpan setelah refresh.
4. Timer berakhir sesuai durasi dan submit dapat dilakukan.
5. Guru dapat melihat progres dan nomor soal aktif tiap siswa.
6. Status online/offline diperbarui.
7. Kamera hanya aktif setelah izin siswa; indikator kamera terlihat.
8. Screen share hanya mulai setelah siswa menekan tombol dan menyetujui dialog browser.
9. Guru dapat memilih satu peserta untuk melihat video lebih besar.
10. Semua tes dan data demo diberi label DEMO; tidak ada klaim monitoring real-time bila masih menggunakan mock.
11. Tidak ada keputusan otomatis tentang kecurangan, kondisi emosi, atau kemampuan siswa berdasarkan AI.

---

# PROMPT UTAMA UNTUK DITEMPEL KE GOOGLE ANTIGRAVITY

Saya ingin membangun aplikasi bernama sementara **ExamVision**, yaitu sistem ujian online dengan dashboard monitoring guru untuk kelas hingga sekitar 50 komputer siswa. Baca seluruh brief proyek ini terlebih dahulu dan gunakan sebagai spesifikasi utama.

**Stack wajib:** Laravel 13 + PHP 8.3+ sebagai aplikasi full-stack utama; Blade + Livewire 4 untuk UI; Tailwind CSS + Vite; MySQL 8.0+; Laravel Reverb + Echo untuk event aplikasi; LiveKit + WebRTC untuk media kamera dan screen share; Python FastAPI hanya sebagai layanan inferensi AI terpisah yang menjalankan MediaPipe + TensorFlow/VGG-Face.

**Jangan gunakan Next.js, React, atau frontend terpisah. Jangan gunakan FastAPI sebagai backend utama aplikasi.** Semua autentikasi, role, ujian, soal, jawaban, dashboard, database, dan token LiveKit dikelola Laravel.

Tugas pertama: jangan langsung membangun semua fitur.

1. Periksa workspace dan laporkan apakah sudah ada project atau file yang harus dipertahankan.
2. Periksa versi PHP, Composer, Node/NPM, dan ketersediaan database. Jika belum ada Laravel project, buat project Laravel 13 dengan starter kit Livewire mengikuti dokumentasi resmi Laravel 13.
3. Buat rencana implementasi bertahap, arsitektur, struktur folder, skema database awal, dan daftar risiko teknis.
4. Untuk tahap pertama, implementasikan hanya kerangka Laravel dan MVP UI dengan seed data DEMO: login, dashboard guru, area siswa, halaman ujian pilihan ganda, timer, navigasi soal, progres peserta, dan tampilan monitoring berbentuk grid.
5. Gunakan Blade + Livewire + Tailwind. Gunakan JavaScript ES modules di `resources/js` hanya untuk fungsi browser yang memerlukannya, seperti integrasi LiveKit nanti.
6. Jangan mengarang integrasi kamera. Sebelum LiveKit terpasang, tampilkan placeholder yang secara jelas bertanda DEMO, bukan video palsu yang diklaim live.
7. Jangan memasukkan atau mengubah file model RAF-DB pada tahap UI ini. Model `.keras` akan diintegrasikan ke `ai-service/` pada tahap terpisah.
8. Buat `.env.example`; jangan menulis API key, password, atau secret sungguhan.
9. Jalankan migrations, seeders, test, dan pemeriksaan yang sesuai. Jalankan lint/typecheck/build asset jika tersedia. Perbaiki error yang disebabkan oleh perubahanmu.
10. Setelah tahap pertama selesai, laporkan file penting yang dibuat, perintah menjalankan aplikasi, akun demo, dan fitur yang masih berupa placeholder.

## Referensi teknis
- Laravel 13: https://laravel.com/docs/13.x
- Laravel 13 starter kits / Livewire: https://laravel.com/docs/13.x/starter-kits
- Laravel Broadcasting / Reverb: https://laravel.com/docs/13.x/broadcasting
- Livewire 4: https://livewire.laravel.com/docs/4.x
- LiveKit: https://docs.livekit.io/
- LiveKit PHP Server SDK (evaluasi kompatibilitas sebelum dipasang): https://github.com/agence104/livekit-server-sdk-php
