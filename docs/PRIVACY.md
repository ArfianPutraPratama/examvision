# Prinsip Privasi, Keselamatan, dan Etika ExamVision

Dokumen ini mengikat seluruh pengembangan dan operasional **ExamVision**:

1. **Transparansi Kamera & Screen Share:**
   - Kamera dan screen share wajib menampilkan indikator aktif yang jelas kepada siswa.
   - Tidak diperbolehkan mengambil tangkapan kamera atau layar secara diam-diam.
   - Screen share hanya dimulai setelah siswa menekan tombol secara eksplisit dan menyetujui dialog izin browser.
2. **Tidak Ada Penyimpanan Video/Layar Default:**
   - Streaming media melalui LiveKit diproses secara langsung dan tidak disimpan sebagai rekaman video atau rekaman layar secara default.
   - Jika layanan AI diaktifkan, sampel frame kamera hanya dikirim setelah siswa menyalakan kamera dengan izin browser; frame diproses sementara dan tidak ditulis ke MySQL atau penyimpanan file. Laravel hanya menyimpan metadata prediksi terbaru per attempt.
   - `exam_events` hanya menyimpan metadata teknis (misalnya waktu join, status izin kamera, start/stop screen share, atau reconnect), **bukan** gambar atau video.
3. **Batasan Ketat Penggunaan AI:**
   - Hasil model AI selalu dilabeli **perkiraan ekspresi wajah**, bukan emosi atau kondisi psikologis yang pasti.
   - Aplikasi dilarang menyimpulkan siswa menyontek, berbohong, bingung, atau tidak memahami soal hanya berdasarkan ekspresi wajah, arah mata, atau pose kepala.
   - Ekspresi wajah **tidak boleh** dipakai untuk memotong nilai, memberi hukuman, atau membuat keputusan otomatis. Guru hanya dapat melihatnya sebagai konteks tambahan dengan keputusan akhir di tangan manusia.
4. **Kerahasiaan Kunci Jawaban Selama Ujian:**
   - Saat ujian berlangsung, guru di dashboard monitoring dapat melihat soal yang sedang dibuka siswa dan status terjawab/belum terjawab, namun kunci jawaban benar disembunyikan kecuali konfigurasi ujian (`allow_teacher_answer_key`) secara eksplisit mengizinkannya.
5. **Kontrol Akses & Audit Log:**
   - Guru hanya dapat mengakses kelas dan ujian miliknya sendiri (diterapkan melalui Laravel Policies & Middleware).
   - Setiap akses guru ke dashboard monitoring, daftar peserta, atau detail siswa dicatat di `teacher_access_logs`.
6. **Keamanan Kredensial:**
   - API secret LiveKit, shared secret AI Service, dan kredensial MySQL hanya disimpan di environment server (`.env`) dan tidak pernah diekspos ke bundle frontend.
