# Deployment CasaOS melalui Portainer dan GHCR

Deployment ini hanya menyiapkan image; workflow **tidak** mengubah server atau melakukan deploy otomatis. Setelah tes GitHub Actions lulus, pilih tag commit `sha-...` dan deploy secara manual dari Portainer.

## Sebelum mulai

- Pastikan backup konfigurasi dan database server CasaOS sudah tersedia. Jangan jalankan `docker system prune` atau menghentikan stack lain.
- Server yang sebelumnya diperiksa memiliki sumber daya terbatas dan sudah menjalankan container lain. Ukur ruang disk, RAM, dan CPU sebelum memulai; TensorFlow dapat memakai RAM yang cukup besar.
- Panduan ini mengasumsikan Tailscale berjalan pada host CasaOS. Catat MagicDNS hostname dan IPv4 Tailscale server; klien yang mengakses harus berada di tailnet yang diizinkan.
- Siapkan model di luar Git dan di luar `public/`, dengan struktur:

  ```text
  /DATA/AppData/examvision/models/
  ├── fer2013/best_vggface_fer2013_notta.onnx
  ├── face_detector/face_detection_yunet_2023mar.onnx
  ├── face_detector/blaze_face_short_range.tflite
  └── rafdb/best_vggface_balanced_rafdb.keras
  ```

  The BlazeFace file is shared with the local AI service; do not keep a second copy in the repository. The RAF-DB weight is intentionally excluded from Git and image builds, so copy it to the server's model volume before selecting RAF-DB in the teacher dashboard.

- AI dan MySQL tidak mempublikasikan port ke host. Web hanya bind ke loopback; LiveKit API juga hanya bind ke loopback. Port ICE LiveKit hanya bind ke IPv4 Tailscale.
- Model, `.env`, konfigurasi LiveKit lokal, dan secret tidak dimasukkan ke image atau repository.

## 1. CI dan GHCR

`publish-images.yml` menjalankan tes Laravel, build Vite, dan tes AI. Jika tes lulus pada push branch `main` atau `workflow_dispatch` dari `main`, workflow menerbitkan tiga image ke GHCR: `app`, `web`, dan `ai-service`. Pull request hanya menjalankan tes, tidak menerbitkan image. Tidak ada job deployment.

Tunggu workflow berstatus berhasil. Catat tag `sha-...` dari output image dan masukkan ke `IMAGE_TAG` di Portainer; gunakan tag commit, bukan `latest`, agar versi yang diuji jelas. Jika package GHCR private, atur kredensial registry read-only di Portainer.

## 2. Siapkan file pada server

Salin model ke direktori di atas. Salin `deploy/livekit.yaml.example` ke `/DATA/AppData/examvision/livekit.yaml`, lalu ganti kedua placeholder key dan `node_ip` dengan nilai Tailscale server. Gunakan key dan secret yang sama pada konfigurasi LiveKit dan environment Portainer.

Di Portainer, buat stack dari repository ini dengan file `docker-compose.production.yml`. Isikan environment dari `deploy/portainer.env.example`, ganti **semua** nilai `replace`/`generate`, dan periksa path absolut pada server. Buat nilai unik untuk `APP_KEY`, password database/root, secret Reverb, key LiveKit, dan secret AI; jangan salin file environment ini ke Git.

Set `LIVEKIT_IMAGE` ke release LiveKit yang telah dipilih dan dipin. Port `50000-50100/udp` pada konfigurasi LiveKit harus tetap cocok dengan port mapping Compose. Untuk tes dua perangkat, rentang awal tersebut disiapkan terbatas; sesuaikan hanya setelah mengukur kebutuhan.

## 3. Tailscale Serve dan WebRTC

Setelah stack berjalan dan healthcheck web siap, aktifkan dua endpoint HTTPS pada mesin server:

```bash
sudo tailscale serve --bg --https=443 http://127.0.0.1:8088
sudo tailscale serve --bg --https=8443 http://127.0.0.1:7880
sudo tailscale serve status
```

Port 443 menyajikan aplikasi dan Reverb melalui Nginx. Port 8443 menyediakan signaling LiveKit; Compose menggunakan `wss://<MagicDNS-hostname>:8443`. Media WebRTC **tidak** melewati Serve: klien mengirim media melalui UDP ICE ke IPv4 Tailscale server pada port `50000-50100`, dengan TCP `7881` sebagai fallback. Pastikan ACL Tailscale dan firewall host mengizinkan koneksi perangkat uji ke endpoint tersebut. Funnel tidak menggantikan jalur media ini.

Pastikan hostname, IP Tailscale, key LiveKit, URL browser, dan port yang dipublikasikan sama persis antara environment Portainer, file LiveKit, serta konfigurasi Serve. Semua peserta harus dapat mencapai server melalui tailnet agar video berfungsi.

## 4. Deploy dan verifikasi

1. Pastikan image tag yang diuji tersedia di GHCR, model dan file konfigurasi sudah berada pada path server, lalu deploy stack secara manual.
2. Pastikan service `mysql` healthy dan service `migrate` selesai dengan exit code 0. Periksa log `app`, `web`, `reverb`, `queue`, `scheduler`, `ai-service`, dan `livekit`.
3. Buka `https://<MagicDNS-hostname>/up` dari perangkat di tailnet. Periksa `/health` AI hanya dari jaringan Docker, bukan melalui port publik.
4. Uji login, input jawaban, persistensi setelah refresh, status Reverb, dan model AI. Kemudian uji izin kamera dan screen sharing dengan persetujuan pengguna pada dua perangkat; pastikan preview dan video LiveKit benar-benar terhubung, bukan hanya halaman web.
5. Verifikasi pemulihan database dari backup sebelum ujian sungguhan. Contoh ekspor:

   ```bash
   docker compose -f docker-compose.production.yml exec -T mysql sh -c 'exec mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > examvision-backup.sql
   ```

Hasil prediksi ekspresi hanya informasi pendukung, bukan penilaian psikologis atau bukti kecurangan. Jangan menyimpan setiap frame kamera ke MySQL. Belum ada hasil load test; konfigurasi ini **bukan** klaim siap untuk 50 komputer. Tingkatkan kapasitas hanya setelah uji bertahap dan pemantauan resource server.

## Catatan operasional

- Jangan jalankan seed demo di produksi. Mode demo diset nonaktif.
- Jangan publikasikan port MySQL, FastAPI, atau Reverb secara langsung.
- Container migrasi menerapkan migration Laravel ketika stack dimulai. Periksa hasilnya sebelum memperbarui aplikasi.
- Volume `mysql_data` dan `app_storage` harus tetap dipertahankan saat update. Backup database dan file upload secara terpisah.
- Setelah tiap deployment, gunakan tag image baru dari commit yang lulus CI, lalu uji login dan alur ujian sebelum membuka akses pengguna.
