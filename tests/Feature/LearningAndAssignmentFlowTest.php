<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearningAndAssignmentFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createClassWithTeacherAndStudent(): array
    {
        $teacher = User::factory()->create(['name' => 'Guru Demo']);
        $student = User::factory()->create(['name' => 'Siswa Demo']);

        $classroom = Classroom::query()->create([
            'owner_id' => $teacher->id,
            'name' => 'Kelas Uji Coba',
            'subject' => 'Web Development',
            'code' => 'UJI2026',
            'theme_color' => 'indigo',
        ]);

        ClassMember::query()->create([
            'class_id' => $classroom->id,
            'user_id' => $teacher->id,
            'role' => 'teacher',
            'joined_at' => now(),
        ]);
        ClassMember::query()->create([
            'class_id' => $classroom->id,
            'user_id' => $student->id,
            'role' => 'student',
            'joined_at' => now(),
        ]);

        return [$classroom, $teacher, $student];
    }

    public function test_material_creation_progress_toggle_and_comments_work(): void
    {
        config(['filesystems.uploads_disk' => 'public']);
        Storage::fake('public');
        [$classroom, $teacher, $student] = $this->createClassWithTeacherAndStudent();

        $this->actingAs($teacher)->post(route('topics.store', $classroom), [
            'title' => 'Topik 1',
            'description' => 'Pengenalan',
        ])->assertRedirect();

        $topicId = $classroom->topics()->firstOrFail()->id;
        $pdf = UploadedFile::fake()->create('modul.pdf', 120, 'application/pdf');

        $this->actingAs($teacher)->post(route('materials.store', $classroom), [
            'title' => 'Materi Pertama',
            'topic_id' => $topicId,
            'content' => 'Isi materi belajar.',
            'youtube_url' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE',
            'attachments' => [$pdf],
        ])->assertRedirect();

        $material = Material::query()->where('title', 'Materi Pertama')->firstOrFail();
        $this->assertCount(1, $material->attachments);
        Storage::disk('public')->assertExists($material->attachments[0]['path']);

        // Student marks material as completed
        $this->actingAs($student)
            ->post(route('materials.toggle-progress', [$classroom, $material]))
            ->assertRedirect();

        $this->assertSame(100, $classroom->progressPercentageFor($student));

        // Student downloads attachment
        $this->actingAs($student)
            ->get(route('materials.attachments.show', [$classroom, $material, 0]))
            ->assertOk();

        // Student posts comment on material
        $this->actingAs($student)->post(route('comments.store', $classroom), [
            'target_type' => 'material',
            'target_id' => $material->id,
            'body' => 'Materi sangat jelas!',
        ])->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'class_id' => $classroom->id,
            'commentable_type' => Material::class,
            'commentable_id' => $material->id,
            'body' => 'Materi sangat jelas!',
        ]);
    }

    public function test_assignment_submit_unsubmit_late_detection_and_split_view_grading(): void
    {
        config(['filesystems.uploads_disk' => 's3']);
        Storage::fake('s3');
        [$classroom, $teacher, $student] = $this->createClassWithTeacherAndStudent();
        $assignmentFile = UploadedFile::fake()->create('lembar-kerja.pdf', 150, 'application/pdf');

        // On-time assignment
        $this->actingAs($teacher)->post(route('assignments.store', $classroom), [
            'title' => 'Tugas Tepat Waktu',
            'instructions' => 'Kerjakan dengan teliti.',
            'due_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'max_points' => 100,
            'attachments' => [$assignmentFile],
        ])->assertRedirect();

        $assignment = Assignment::query()->where('title', 'Tugas Tepat Waktu')->firstOrFail();
        $this->assertCount(1, $assignment->attachments);
        Storage::disk('s3')->assertExists($assignment->attachments[0]['path']);

        $this->actingAs($student)
            ->get(route('assignments.attachments.show', [$classroom, $assignment, 0]))
            ->assertOk();
        $this->actingAs($teacher)
            ->get(route('assignments.attachments.show', [$classroom, $assignment, 0]))
            ->assertOk();

        $answerFile = UploadedFile::fake()->create('jawaban.pdf', 150, 'application/pdf');

        // Student turns in before deadline
        $this->actingAs($student)->post(route('submissions.submit', [$classroom, $assignment]), [
            'files' => [$answerFile],
            'private_note' => 'Sudah selesai pak.',
        ])->assertRedirect();

        $submission = Submission::query()
            ->where('assignment_id', $assignment->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertSame('turned_in', $submission->status);
        $this->assertFalse($submission->is_late);

        // Student unsubmits before deadline
        $this->actingAs($student)
            ->post(route('submissions.unsubmit', [$classroom, $assignment]))
            ->assertRedirect();

        $submission->refresh();
        $this->assertSame('draft', $submission->status);

        // Re-submit
        $this->actingAs($student)->post(route('submissions.submit', [$classroom, $assignment]), [
            'private_note' => 'Revisi final.',
        ])->assertRedirect();

        // Teacher opens split-view grading and saves score
        $this->actingAs($teacher)
            ->get(route('assignments.grade', [$classroom, $assignment]))
            ->assertOk()
            ->assertSee('Siswa Demo');

        $this->actingAs($teacher)->post(route('submissions.grade', [$classroom, $assignment, $submission]), [
            'score' => 92,
            'feedback' => 'Bagus sekali!',
        ])->assertRedirect();

        $submission->refresh();
        $this->assertSame('graded', $submission->status);
        $this->assertSame(92, $submission->score);
        $this->assertSame('Bagus sekali!', $submission->feedback);

        // Late assignment detection & unsubmit block
        $lateAssignment = Assignment::query()->create([
            'class_id' => $classroom->id,
            'author_id' => $teacher->id,
            'title' => 'Tugas Lewat Tenggat',
            'due_at' => now()->subHour(),
            'max_points' => 100,
        ]);

        $this->actingAs($student)->post(route('submissions.submit', [$classroom, $lateAssignment]), [
            'private_note' => 'Maaf terlambat.',
        ])->assertRedirect();

        $lateSub = Submission::query()
            ->where('assignment_id', $lateAssignment->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertTrue($lateSub->is_late);
        $this->assertFalse($lateSub->canUnsubmit());

        $this->actingAs($student)
            ->post(route('submissions.unsubmit', [$classroom, $lateAssignment]))
            ->assertSessionHasErrors('submission');
    }
}
