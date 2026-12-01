# Architecture Specification: EduFlow LMS

## 1. Gambaran Arsitektur
EduFlow LMS menggunakan arsitektur **Monolith MVC berbasis Laravel** di sisi server, **Tailwind CSS + Vanilla JS / Alpine.js (opsional)** di sisi antarmuka, serta **Supabase** sebagai database PostgreSQL terkelola dan/atau penyimpanan objek/cadangan data CSV sesuai kebutuhan lingkungan.

```text
[Browser: Desktop / Mobile]
   │  Tailwind CSS + Plus Jakarta Sans / Inter + Lucide Icons
   ▼
[Laravel MVC Application]
   ├── Routes (web.php) & Middleware (auth, class.member, class.teacher)
   ├── Controllers (Auth, Dashboard, ClassRoom, TopicMaterial, Assignment, Submission, Comment)
   ├── FormRequests & Policies (Authorization per class role)
   ├── Models (Eloquent ORM)
   └── Views (Blade: Bento-Grid Dashboard, 2-Column Class Stream, Split-View Grading)
   │
   ├──▶ [Supabase PostgreSQL / Relational DB]
   └──▶ [File Storage: Laravel Public Storage / Supabase Storage Bucket]