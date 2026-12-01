# AGENTS.md — Panduan Kerja Agen AI untuk EduFlow LMS

## 1. Aturan Persetujuan & Eksekusi
- **Selalu minta persetujuan rencana sebelum mengubah atau membuat file** (patuhi kebijakan *Always Ask for Plan Review* dan *Request Review for Browser Javascript Execution*).
- Jangan melakukan perubahan acak di luar cakupan tugas yang diminta pada iterasi berjalan.
- Prioritaskan kejelasan, struktur modular, dan kode yang mudah dipelihara.

## 2. Konvensi Penulisan Kode
- Gunakan konvensi standar Laravel (PSR-12 untuk PHP, *snake_case* untuk kolom database & nama relasi/field konsisten, *PascalCase* untuk Model/Controller/Request).
- Hindari logika bisnis berat di dalam file Blade; letakkan query dan aturan status di Controller, Model, Service/Helper, atau Policy.
- Pisahkan komponen UI yang berulang ke dalam Blade components (`x-ui.*`) agar tampilan Bento-Grid dan kartu tetap konsisten.

## 3. Standar UI/UX Wajib
- Palet utama: latar `#F8FAFC`, kartu putih bersih dengan border halus & *soft shadow*, aksen *Deep Indigo* (`#4F46E5`), *Emerald Mint* (`#10B981`) untuk status selesai/tepat waktu, dan *Amber* (`#F59E0B`) untuk tenggat dekat/terlambat.
- Font: *Plus Jakarta Sans* (heading) dan *Inter* (body), ikon dari Lucide Icons.
- Navigasi: *Floating Left Sidebar* yang bisa di-*collapse* di desktop, *Bottom Navigation Bar* di mobile, serta *2-column layout* pada halaman detail kelas.
- Seluruh halaman harus responsif penuh untuk desktop, tablet, dan mobile.

## 4. Verifikasi Sebelum Selesai
- Pastikan migrasi, relasi model, rute, dan *seeder* saling sinkron.
- Periksa alur utama: login -> buat/gabung kelas -> tambah/baca materi & tandai selesai -> upload tugas & serahkan -> nilai tugas oleh pengajar.