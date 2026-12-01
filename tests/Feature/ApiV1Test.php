<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private function asToken(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_health_and_auth_endpoints_work_with_sanctum_tokens(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->getJson('/api/v1/auth/me')->assertUnauthorized();

        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'API User',
            'email' => 'api@eduflow.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $register->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email']]);

        $token = $register->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'api@eduflow.test');

        $this->withToken($token)
            ->putJson('/api/v1/profile', [
                'name' => 'API User Updated',
                'bio' => 'Bio via REST API',
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'API User Updated');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        // Login again
        $this->postJson('/api/v1/auth/login', [
            'email' => 'api@eduflow.test',
            'password' => 'password123',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_end_to_end_lms_workflow_via_api(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->create([
            'password' => Hash::make('password'),
        ]);
        $student = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $teacherToken = $teacher->createToken('teacher')->plainTextToken;
        $studentToken = $student->createToken('student')->plainTextToken;

        // 1. Teacher creates class
        $createClass = $this->asToken($teacherToken)->postJson('/api/v1/classes', [
            'name' => 'API Engineering Class',
            'subject' => 'Backend',
            'description' => 'Belajar REST API Laravel.',
            'theme_color' => 'indigo',
        ]);

        $createClass->assertCreated()->assertJsonPath('data.user_role', 'teacher');
        $classId = $createClass->json('data.id');
        $code = $createClass->json('data.code');

        // 2. Student joins class
        $this->asToken($studentToken)->postJson('/api/v1/classes/join', [
            'code' => $code,
        ])->assertOk()->assertJsonPath('data.user_role', 'student');

        // 3. Student forbidden from creating topic
        $this->asToken($studentToken)->postJson("/api/v1/classes/{$classId}/topics", [
            'title' => 'Topik Ilegal',
        ])->assertForbidden();

        // 4. Teacher creates topic & material
        $topicRes = $this->asToken($teacherToken)->postJson("/api/v1/classes/{$classId}/topics", [
            'title' => 'Modul API 1',
            'description' => 'Dasar REST',
        ])->assertCreated();

        $topicId = $topicRes->json('data.id');

        $pdf = UploadedFile::fake()->create('panduan-api.pdf', 100, 'application/pdf');
        $materialRes = $this->asToken($teacherToken)->post("/api/v1/classes/{$classId}/materials", [
            'title' => 'Pengenalan Sanctum',
            'topic_id' => $topicId,
            'content' => 'Penjelasan token bearer.',
            'attachments' => [$pdf],
        ], ['Accept' => 'application/json'])->assertCreated();

        $materialId = $materialRes->json('data.id');

        // 5. Student toggles material progress -> 100%
        $this->asToken($studentToken)
            ->postJson("/api/v1/classes/{$classId}/materials/{$materialId}/toggle-progress")
            ->assertOk()
            ->assertJsonPath('is_completed', true)
            ->assertJsonPath('progress_percent', 100);

        // 6. Teacher creates assignment
        $assignmentRes = $this->asToken($teacherToken)->postJson("/api/v1/classes/{$classId}/assignments", [
            'title' => 'Tugas API 1',
            'topic_id' => $topicId,
            'instructions' => 'Kirim berkas PDF.',
            'due_at' => now()->addDays(2)->toIso8601String(),
            'max_points' => 100,
        ])->assertCreated();

        $assignmentId = $assignmentRes->json('data.id');

        // 7. Student submits, unsubmits, and re-submits
        $answerFile = UploadedFile::fake()->create('jawaban.pdf', 80, 'application/pdf');
        $submitRes = $this->asToken($studentToken)->post("/api/v1/classes/{$classId}/assignments/{$assignmentId}/submit", [
            'files' => [$answerFile],
            'private_note' => 'Pengumpulan pertama',
        ], ['Accept' => 'application/json']);

        $submitRes->assertOk()
            ->assertJsonPath('data.status', 'turned_in')
            ->assertJsonPath('data.is_late', false);

        $submissionId = $submitRes->json('data.id');

        $this->asToken($studentToken)
            ->postJson("/api/v1/classes/{$classId}/assignments/{$assignmentId}/unsubmit")
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');

        $this->asToken($studentToken)
            ->postJson("/api/v1/classes/{$classId}/assignments/{$assignmentId}/submit", [
                'private_note' => 'Revisi final',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'turned_in');

        // 8. Teacher views submissions list and grades submission
        $this->asToken($teacherToken)
            ->getJson("/api/v1/classes/{$classId}/assignments/{$assignmentId}/submissions")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->asToken($teacherToken)
            ->postJson("/api/v1/classes/{$classId}/assignments/{$assignmentId}/submissions/{$submissionId}/grade", [
                'score' => 95,
                'feedback' => 'Sangat rapi!',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'graded')
            ->assertJsonPath('data.score', 95);

        // 9. Student checks dashboard & posts comment
        $this->asToken($studentToken)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('summary.avg_progress_percent', 100);

        $commentRes = $this->asToken($studentToken)->postJson("/api/v1/classes/{$classId}/comments", [
            'target_type' => 'classroom',
            'target_id' => $classId,
            'body' => 'Terima kasih atas nilainya!',
        ])->assertCreated();

        $commentId = $commentRes->json('data.id');

        $this->asToken($studentToken)
            ->deleteJson("/api/v1/classes/{$classId}/comments/{$commentId}")
            ->assertOk();
    }
}
