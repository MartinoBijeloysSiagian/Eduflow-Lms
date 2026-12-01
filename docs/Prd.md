# Product Requirements Document (PRD): EduFlow LMS

## 1. Ringkasan Produk
**EduFlow LMS** adalah aplikasi web sistem manajemen pembelajaran (*Learning Management System*) dengan fungsionalitas inti seperti Google Classroom—membuat dan mengikuti kelas, memposting serta mengakses materi, membuat dan mengumpulkan tugas beserta lampiran file, serta berdiskusi—tetapi dirancang dengan antarmuka **Bento-Grid & Soft Glassmorphism** yang modern, ringkas, dan interaktif.

## 2. Target Pengguna & Peran (Flexible Role)
- **Pengguna Terautentikasi (`User`):** Setiap akun memiliki peran fleksibel per kelas:
  - **Pengajar (`teacher` / pembuat kelas):** Membuat kelas, menyusun topik & materi, membuat tugas, menilai pekerjaan, dan memantau progres.
  - **Peserta (`student` / anggota kelas):** Bergabung ke kelas via kode unik, membaca/menandai materi selesai, mengunggah file tugas, dan berdiskusi.

## 3. Tujuan & Metrik Keberhasilan
- **Kemudahan Navigasi:** Pengguna dapat membuat/bergabung kelas dan mengakses tugas aktif dalam maksimal 2–3 klik dari dashboard.
- **Keandalan Unggah File:** File materi dan tugas (`PDF`, `DOCX`, `ZIP`, `JPG`, `PNG`) terunggah dengan validasi ukuran/tipe yang jelas serta status pengumpulan yang akurat (*Tepat Waktu*, *Terlambat*, *Belum Dikumpulkan*).
- **Responsivitas:** Tampilan berfungsi penuh di desktop maupun layar sempit tanpa pemotongan elemen kritis.

## 4. Fitur Utama (MVP)
1. **Autentikasi & Profil:** Registrasi, login, logout, serta pembaruan nama, bio, dan foto avatar.
2. **Manajemen Kelas:**
   - Buat kelas (nama kelas, kategori/mapel, deskripsi, tema warna/banner) dengan generate kode kelas unik 6–8 karakter alfanumerik.
   - Gabung kelas menggunakan kode kelas dengan validasi duplikasi dan kode tidak valid.
   - Filter tampilan kelas (*Semua*, *Kelas yang Diajar*, *Kelas yang Diikuti*).
3. **Materi Pembelajaran:**
   - Kelompokkan materi per topik/modul.
   - Dukung teks terformat, tautan eksternal / embed YouTube, dan multi-file attachment dengan pratinjau langsung di browser untuk format yang didukung.
   - Tombol *"Tandai Sudah Dipelajari"* untuk menghitung persentase progres peserta di kelas tersebut.
4. **Tugas & Pengumpulan File:**
   - Pengajar membuat tugas dengan judul, instruksi, tenggat waktu (*date & time*), poin maksimal, dan file lampiran.
   - Peserta mengunggah file via *drag-and-drop*, menulis komentar privat ke pengajar, menekan *Serahkan Tugas* (*Turn In*), atau *Batalkan Pengiriman* (*Unsubmit*) sebelum tenggat.
   - Pengajar melihat daftar pengumpulan (*split-view*), memeriksa/mengunduh file, memberi nilai, dan menulis *feedback*.
5. **Forum Diskusi & Komentar:**
   - Diskusi umum di aliran kelas (*stream*) dan komentar spesifik di bawah setiap materi atau tugas.

## 5. Batasan Cakupan (Out of Scope untuk MVP)
- Penilaian otomatis berbasis AI / grading esai otomatis.
- Kelas tatap muka video konferensi bawaan (*WebRTC* internal).
- Notifikasi push native mobile app (hanya notifikasi/indikator dalam aplikasi web).