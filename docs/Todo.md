# TODO.md — Daftar Tugas Pengembangan EduFlow LMS

## Fase 1: Fondasi & Database
- [x] Inisialisasi proyek Laravel & konfigurasi koneksi database (MySQL/PostgreSQL/Supabase) serta `storage:link`. *(Menggunakan SQLite lokal di `.env` dan mendukung PostgreSQL/Supabase via konfigurasi `.env`)*
- [x] Pasang Tailwind CSS, konfigurasi warna kustom (`#F8FAFC`, `#4F46E5`, `#10B981`, `#F59E0B`), font *Plus Jakarta Sans* & *Inter*, serta Lucide Icons.
- [x] Buat migrasi untuk `users`, `classes`, `class_members`, `topics`, `materials`, `material_progress`, `assignments`, `submissions`, dan `comments`. *(Ditambah kolom `bio` & `avatar_path` pada `users`)*
- [x] Definisikan relasi Eloquent antar-model dan buat `DatabaseSeeder` dengan 2 akun contoh, 3 kelas aktif, materi, tugas, dan diskusi. *(Menyertakan `budi@eduflow.test`, `sari@eduflow.test`, dan `andi@eduflow.test` beserta berkas sampel PDF)*

## Fase 2: Autentikasi & Layout Utama
- [x] Buat halaman Login & Register *split-screen* serta halaman Profil (ubah nama, bio, avatar).
- [x] Bangun layout utama responsif dengan *Floating Left Sidebar* (collapsible) di desktop dan *Bottom Navigation Bar* di mobile.

## Fase 3: Manajemen Kelas & Dashboard Bento-Grid
- [x] Bangun Dashboard Bento-Grid: ringkasan *Upcoming Deadlines*, progres kelas, dan grid kartu kelas.
- [x] Implementasikan modal & aksi **Buat Kelas** (generate kode unik 6–8 karakter) dan **Gabung Kelas** (validasi kode & anti-duplikasi).
- [x] Buat filter kelas (*Kelas yang Diajar* dan *Kelas yang Diikuti*).

## Fase 4: Materi, Tugas, Penilaian & Diskusi
- [x] Bangun halaman detail kelas 2 kolom (kolom utama *Stream* & modul materi; *sticky sidebar* kode kelas + *1-click copy*, anggota, dan kalender mini tenggat).
- [x] Implementasikan tambah/edit materi per topik, *embed* YouTube/tautan, multi-file upload, pratinjau file, dan tombol *"Sudah Dipelajari"*.
- [x] Implementasikan pembuatan tugas, *drag-and-drop* pengumpulan file siswa, tombol *Serahkan Tugas* / *Batalkan Pengiriman*, dan deteksi *Tepat Waktu* / *Terlambat*.
- [x] Bangun halaman penilaian *split-view* untuk pengajar (input nilai & *feedback*).
- [x] Tambahkan forum diskusi di aliran kelas serta komentar pada materi dan tugas.

## Fase 5: Uji Coba & Penyempurnaan
- [x] Uji seluruh alur peran ganda (pengajar & peserta) serta tampilan mobile, tablet, dan desktop. *(Seluruh 8 feature & unit tests lulus, 68 assertions, aset Vite terkompilasi)*
