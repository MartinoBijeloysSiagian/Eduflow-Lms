2# SKILL.md — Keterampilan Khusus Pengembangan EduFlow LMS

## Skill 1: Bento-Grid & Glassmorphism EdTech UI
- **Tujuan:** Membangun antarmuka kelas dan dashboard yang segar, visualnya berbeda dari daftar lurus Google Classroom.
- **Penerapan:**
  - Susun ringkasan tenggat tugas, progres belajar (grafik donat mini/progress bar), dan daftar kelas dalam grid asimetris/Bento yang rapi.
  - Gunakan banner gradien/ilustrasi lembut pada kartu kelas dan *sticky right panel* pada halaman kelas untuk kode kelas (dengan tombol *1-click copy*), daftar anggota, dan tenggat terdekat.

## Skill 2: Manajemen File & Status Pengumpulan Tugas
- **Tujuan:** Menangani unggah file materi dan pengumpulan tugas siswa secara akurat.
- **Penerapan:**
  - Sediakan zona *drag-and-drop* dan daftar file terpilih sebelum submit.
  - Hitung otomatis status waktu (`is_late` jika `submitted_at > due_at`) dan dukung aksi *Serahkan Tugas* serta *Batalkan Pengiriman* sebelum tenggat.
  - Tampilkan pratinjau langsung di browser untuk file gambar/PDF bila tersedia, serta tautan unduh aman.

## Skill 3: Penilaian Split-View Pengajar
- **Tujuan:** Mempercepat proses koreksi tugas pengajar.
- **Penerapan:**
  - Bagi layar menjadi panel daftar peserta (status mengumpulkan, waktu serah, nilai saat ini) di kiri dan panel detail berkas + form nilai & *feedback* di kanan.

## Skill 4: Seeding Data Realistis untuk Demo
- **Tujuan:** Menyiapkan data awal agar aplikasi siap diuji langsung setelah migrasi.
- **Penerapan:**
  - Buat *seeder* yang menghasilkan minimal 2 akun pengguna, 3 kelas aktif dengan kode unik, topik, materi, tugas dengan berbagai status pengumpulan, dan komentar diskusi.