# WORKFLOW.md — Alur Kerja Pengembangan & Penggunaan

## 1. Alur Kerja Pengembangan (Developer Workflow)
1. **Review Rencana:** Agen mengajukan rencana perubahan dan daftar file yang akan disentuh; tunggu persetujuan sebelum menulis kode.
2. **Bangun per Modul:** Kerjakan berurutan mulai dari skema & *seeder* -> autentikasi & layout -> manajemen kelas -> materi & progres -> tugas & penilaian -> diskusi.
3. **Verifikasi Fungsional & Visual:** Setelah setiap fitur selesai, cek responsivitas layar (desktop & mobile), validasi input/error, serta konsistensi status di database.
4. **Pembaruan Status:** Tandai item selesai di `TODO.md` dan catat jika ada penyesuaian skema atau konfigurasi.

## 2. Alur Penggunaan Aplikasi (End-User Workflow)
1. **Masuk & Atur Profil:** Pengguna login/register, lalu melengkapi nama, bio, dan foto avatar.
2. **Membuat atau Bergabung Kelas:**
   - *Sebagai Pengajar:* Klik **Buat Kelas**, isi detail & tema banner, lalu bagikan **Kode Kelas** yang dihasilkan.
   - *Sebagai Peserta:* Klik **Gabung Kelas**, masukkan kode kelas, dan masuk ke ruang kelas.
3. **Belajar & Berdiskusi:** Peserta membuka materi per topik, meninjau lampiran/video, berdiskusi di kolom komentar, lalu menekan **Tandai Sudah Dipelajari** untuk menaikkan progres kelas.
4. **Mengerjakan & Menilai Tugas:**
   - Peserta mengunggah file lewat *drag-and-drop*, menambahkan catatan privat, dan klik **Serahkan Tugas** sebelum tenggat (atau **Batalkan Pengiriman** jika ingin merevisi sebelum batas waktu).
   - Pengajar membuka tampilan penilaian *split-view*, memeriksa berkas peserta, mengisi nilai dan *feedback*, lalu menyimpannya.