<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Comment;
use App\Models\Material;
use App\Models\MaterialProgress;
use App\Models\Submission;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $budi = User::query()->create([
            'name' => 'Budi Santoso, S.Kom.',
            'email' => 'budi@eduflow.test',
            'password' => Hash::make('password'),
            'bio' => 'Pengajar Rekayasa Perangkat Lunak & Desain UI/UX. Fokus pada pembelajaran berbasis proyek.',
        ]);

        $sari = User::query()->create([
            'name' => 'Sari Wulandari',
            'email' => 'sari@eduflow.test',
            'password' => Hash::make('password'),
            'bio' => 'Siswa aktif & asisten praktikum Basis Data. Antusias belajar pengembangan web modern.',
        ]);

        $andi = User::query()->create([
            'name' => 'Andi Pratama',
            'email' => 'andi@eduflow.test',
            'password' => Hash::make('password'),
            'bio' => 'Peserta didik kelas XII RPL yang sedang mendalami Laravel dan Tailwind CSS.',
        ]);

        $samplePdfPath = $this->ensureSamplePdf('seed-samples/modul-laravel-dasar.pdf', 'EduFlow LMS - Modul Laravel Dasar');
        $sampleTaskPdfPath = $this->ensureSamplePdf('seed-samples/lembar-kerja-erd.pdf', 'Lembar Kerja Perancangan ERD & Normalisasi');
        $sampleSubmissionPdfPath = $this->ensureSamplePdf('seed-samples/tugas-sari-erd.pdf', 'Jawaban Tugas ERD - Sari Wulandari');

        // Kelas 1: Diajar oleh Budi, diikuti Sari & Andi
        $class1 = Classroom::query()->create([
            'owner_id' => $budi->id,
            'name' => 'Pemrograman Web Modern (Laravel)',
            'subject' => 'Rekayasa Perangkat Lunak',
            'description' => 'Kelas blended learning membahas arsitektur MVC, Eloquent ORM, Blade Components, dan desain antarmuka Tailwind CSS.',
            'code' => 'WEB2026',
            'theme_color' => 'indigo',
        ]);

        $this->attachMember($class1, $budi, 'teacher', now()->subDays(20));
        $this->attachMember($class1, $sari, 'student', now()->subDays(18));
        $this->attachMember($class1, $andi, 'student', now()->subDays(17));

        $topic1 = Topic::query()->create([
            'class_id' => $class1->id,
            'title' => 'Modul 1: Fondasi MVC & Routing',
            'description' => 'Memahami alur Request -> Controller -> View dan penataan rute bersih di Laravel.',
            'sort_order' => 1,
        ]);

        $topic2 = Topic::query()->create([
            'class_id' => $class1->id,
            'title' => 'Modul 2: Eloquent ORM & Relasi Database',
            'description' => 'Merancang skema relasional dan mengoptimalkan query dengan Eloquent.',
            'sort_order' => 2,
        ]);

        $mat1 = Material::query()->create([
            'class_id' => $class1->id,
            'topic_id' => $topic1->id,
            'author_id' => $budi->id,
            'title' => 'Pengenalan Arsitektur MVC di Laravel',
            'content' => "Selamat datang di Modul 1!\n\nPada materi ini kita mempelajari pemisahan tanggung jawab antara Model, View, dan Controller.\n\nPoin penting:\n1. Route menerima HTTP request dan meneruskan ke Controller.\n2. Controller memvalidasi input via FormRequest dan memanggil Model/Service.\n3. Blade View bertugas menyajikan tampilan secara bersih tanpa query berat.",
            'external_url' => 'https://laravel.com/docs',
            'youtube_url' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE',
            'attachments' => [
                [
                    'name' => 'modul-laravel-dasar.pdf',
                    'path' => $samplePdfPath,
                    'size' => Storage::disk('public')->size($samplePdfPath),
                    'mime_type' => 'application/pdf',
                ],
            ],
        ]);

        $mat2 = Material::query()->create([
            'class_id' => $class1->id,
            'topic_id' => $topic2->id,
            'author_id' => $budi->id,
            'title' => 'Relasi HasMany, BelongsTo & Polymorphic Comments',
            'content' => "Gunakan eager loading `with()` untuk mencegah N+1 query saat menampilkan daftar kelas beserta topik dan komentarnya.\n\nSilakan pelajari dokumentasi terlampir dan tandai sudah dipelajari jika selesai membaca.",
            'external_url' => 'https://laravel.com/docs/eloquent-relationships',
            'youtube_url' => null,
            'attachments' => [],
        ]);

        MaterialProgress::query()->create([
            'material_id' => $mat1->id,
            'user_id' => $sari->id,
            'completed_at' => now()->subDays(3),
        ]);

        $assign1 = Assignment::query()->create([
            'class_id' => $class1->id,
            'topic_id' => $topic2->id,
            'author_id' => $budi->id,
            'title' => 'Tugas 1: Perancangan ERD & Skema Database LMS',
            'instructions' => "Buatlah rancangan Entity Relationship Diagram (ERD) untuk sistem perpustakaan atau LMS dalam format PDF atau gambar PNG/JPG.\n\nPastikan mencantumkan:\n- Primary key dan Foreign key\n- Kardinalitas relasi (1:N, N:M)\n- Penjelasan singkat tiap tabel.",
            'due_at' => now()->addDays(2)->setTime(23, 59),
            'max_points' => 100,
            'attachments' => [
                [
                    'name' => 'lembar-kerja-erd.pdf',
                    'path' => $sampleTaskPdfPath,
                    'size' => Storage::disk('public')->size($sampleTaskPdfPath),
                    'mime_type' => 'application/pdf',
                ],
            ],
        ]);

        $assign2 = Assignment::query()->create([
            'class_id' => $class1->id,
            'topic_id' => $topic1->id,
            'author_id' => $budi->id,
            'title' => 'Tugas 2: Implementasi Blade Component Bento-Grid',
            'instructions' => 'Kumpulkan hasil tangkapan layar dan arsip ZIP kode Blade component untuk kartu kelas yang responsif di desktop & mobile.',
            'due_at' => now()->subDays(1)->setTime(23, 59),
            'max_points' => 100,
            'attachments' => [],
        ]);

        Submission::query()->create([
            'assignment_id' => $assign1->id,
            'user_id' => $sari->id,
            'files' => [
                [
                    'name' => 'tugas-sari-erd.pdf',
                    'path' => $sampleSubmissionPdfPath,
                    'size' => Storage::disk('public')->size($sampleSubmissionPdfPath),
                    'mime_type' => 'application/pdf',
                ],
            ],
            'private_note' => 'Pak, saya sudah melengkapi relasi polymorphic untuk komentar di halaman terakhir.',
            'status' => 'turned_in',
            'submitted_at' => now()->subHours(5),
            'is_late' => false,
        ]);

        Submission::query()->create([
            'assignment_id' => $assign2->id,
            'user_id' => $sari->id,
            'files' => [
                [
                    'name' => 'tugas-sari-erd.pdf',
                    'path' => $sampleSubmissionPdfPath,
                    'size' => Storage::disk('public')->size($sampleSubmissionPdfPath),
                    'mime_type' => 'application/pdf',
                ],
            ],
            'private_note' => 'Berikut rancangan Bento-Grid versi final.',
            'status' => 'graded',
            'submitted_at' => now()->subDays(2),
            'is_late' => false,
            'score' => 94,
            'feedback' => 'Struktur komponen sangat rapi, responsivitas mobile dan konsistensi spasi sudah sangat baik!',
            'graded_at' => now()->subDay(),
            'graded_by' => $budi->id,
        ]);

        Submission::query()->create([
            'assignment_id' => $assign2->id,
            'user_id' => $andi->id,
            'files' => [
                [
                    'name' => 'tugas-sari-erd.pdf',
                    'path' => $sampleSubmissionPdfPath,
                    'size' => Storage::disk('public')->size($sampleSubmissionPdfPath),
                    'mime_type' => 'application/pdf',
                ],
            ],
            'private_note' => 'Maaf Pak terlambat mengumpulkan karena sempat kendala Vite build.',
            'status' => 'turned_in',
            'submitted_at' => now()->subHours(3),
            'is_late' => true,
        ]);

        $streamComment = Comment::query()->create([
            'class_id' => $class1->id,
            'user_id' => $budi->id,
            'commentable_type' => Classroom::class,
            'commentable_id' => $class1->id,
            'body' => 'Selamat datang di semester baru! Silakan pelajari Modul 1 terlebih dahulu dan ajukan pertanyaan di kolom diskusi ini jika ada kendala instalasi.',
        ]);

        Comment::query()->create([
            'class_id' => $class1->id,
            'user_id' => $sari->id,
            'commentable_type' => Classroom::class,
            'commentable_id' => $class1->id,
            'parent_id' => $streamComment->id,
            'body' => 'Siap Pak! Modul 1 sudah saya baca dan tombol "Sudah Dipelajari" berfungsi lancar.',
        ]);

        Comment::query()->create([
            'class_id' => $class1->id,
            'user_id' => $andi->id,
            'commentable_type' => Material::class,
            'commentable_id' => $mat1->id,
            'body' => 'Penjelasan diagram alur Request ke Controller di video sangat membantu pemahaman.',
        ]);

        Comment::query()->create([
            'class_id' => $class1->id,
            'user_id' => $sari->id,
            'commentable_type' => Assignment::class,
            'commentable_id' => $assign1->id,
            'body' => 'Apakah format PDF boleh digabung dengan deskripsi tabel dalam satu file?',
        ]);

        // Kelas 2: Diajar oleh Sari (Fleksibel Role: Sari = teacher, Budi & Andi = student)
        $class2 = Classroom::query()->create([
            'owner_id' => $sari->id,
            'name' => 'Praktikum Basis Data & PostgreSQL',
            'subject' => 'Basis Data',
            'description' => 'Kelompok belajar dan praktikum query SQL, indexing, dan pengelolaan database Supabase PostgreSQL.',
            'code' => 'DBSQL99',
            'theme_color' => 'emerald',
        ]);

        $this->attachMember($class2, $sari, 'teacher', now()->subDays(12));
        $this->attachMember($class2, $budi, 'student', now()->subDays(10));
        $this->attachMember($class2, $andi, 'student', now()->subDays(9));

        $c2Topic = Topic::query()->create([
            'class_id' => $class2->id,
            'title' => 'Pertemuan 1: Normalisasi & Indexing',
            'description' => 'Penerapan 1NF hingga BCNF serta strategi indeks pada tabel berelasi.',
            'sort_order' => 1,
        ]);

        Material::query()->create([
            'class_id' => $class2->id,
            'topic_id' => $c2Topic->id,
            'author_id' => $sari->id,
            'title' => 'Panduan Praktikum PostgreSQL & Connection Pooling',
            'content' => "Pada praktikum ini kita membahas perbedaan Direct Connection dan PgBouncer Transaction Pooler untuk aplikasi web modern.",
            'external_url' => 'https://www.postgresql.org/docs/',
            'attachments' => [],
        ]);

        Assignment::query()->create([
            'class_id' => $class2->id,
            'topic_id' => $c2Topic->id,
            'author_id' => $sari->id,
            'title' => 'Latihan Query Join & Agregasi',
            'instructions' => 'Tulis 5 query SQL menggunakan INNER JOIN, LEFT JOIN, dan GROUP BY untuk menghitung progres belajar siswa.',
            'due_at' => now()->addDays(4)->setTime(17, 0),
            'max_points' => 100,
            'attachments' => [],
        ]);

        // Kelas 3: Diajar oleh Budi, diikuti Sari
        $class3 = Classroom::query()->create([
            'owner_id' => $budi->id,
            'name' => 'Desain UI/UX & Prototyping Produk Digital',
            'subject' => 'Desain Produk',
            'description' => 'Eksplorasi Bento-Grid, tipografi modern, dan aksesibilitas antarmuka aplikasi EdTech.',
            'code' => 'UIUX77A',
            'theme_color' => 'amber',
        ]);

        $this->attachMember($class3, $budi, 'teacher', now()->subDays(8));
        $this->attachMember($class3, $sari, 'student', now()->subDays(6));

        $c3Topic = Topic::query()->create([
            'class_id' => $class3->id,
            'title' => 'Sistem Desain & Hierarki Visual',
            'description' => 'Menerapkan warna fungsional, kontras, dan grid responsif.',
            'sort_order' => 1,
        ]);

        Material::query()->create([
            'class_id' => $class3->id,
            'topic_id' => $c3Topic->id,
            'author_id' => $budi->id,
            'title' => 'Prinsip Bento-Grid & Soft Glassmorphism',
            'content' => "Gunakan ruang napas (whitespace) yang cukup, sudut membulat konsisten (`rounded-2xl`), dan kode warna status yang intuitif bagi siswa.",
            'attachments' => [],
        ]);

        Assignment::query()->create([
            'class_id' => $class3->id,
            'topic_id' => $c3Topic->id,
            'author_id' => $budi->id,
            'title' => 'Audit Aksesibilitas & Responsivitas Mobile',
            'instructions' => 'Lakukan evaluasi tampilan mobile (375px) dan tablet (768px) lalu unggah laporan PDF.',
            'due_at' => now()->addHours(18),
            'max_points' => 100,
            'attachments' => [],
        ]);
    }

    private function attachMember(Classroom $classroom, User $user, string $role, mixed $joinedAt): void
    {
        ClassMember::query()->create([
            'class_id' => $classroom->id,
            'user_id' => $user->id,
            'role' => $role,
            'joined_at' => $joinedAt,
        ]);
    }

    private function ensureSamplePdf(string $relativePath, string $title): string
    {
        if (! Storage::disk('public')->exists($relativePath)) {
            $escapedTitle = str_replace(['(', ')', '\\'], ['\\(', '\\)', '\\\\'], $title);
            $stream = "BT /F1 16 Tf 50 750 Td ({$escapedTitle}) Tj 0 -28 Td /F1 11 Tf (Dokumen sampel otomatis untuk pengujian pratinjau & unduh EduFlow LMS.) Tj ET";
            $length = strlen($stream);

            $pdf = "%PDF-1.4\n"
                . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
                . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
                . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
                . "4 0 obj << /Length {$length} >> stream\n{$stream}\nendstream endobj\n"
                . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
                . "xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n"
                . "trailer << /Size 6 /Root 1 0 R >>\nstartxref\n" . (241 + $length + 45) . "\n%%EOF";

            Storage::disk('public')->put($relativePath, $pdf);
        }

        return $relativePath;
    }
}
