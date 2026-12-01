<?php

namespace Tests\Feature;

use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassroomFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_and_another_user_can_join_class_with_flexible_roles(): void
    {
        $teacher = User::factory()->create();
        $student = User::factory()->create();

        $createResponse = $this->actingAs($teacher)->post('/classes', [
            'name' => 'Algoritma & Struktur Data',
            'subject' => 'Informatika',
            'description' => 'Pembelajaran struktur data dasar.',
            'theme_color' => 'indigo',
        ]);

        $classroom = Classroom::query()->where('name', 'Algoritma & Struktur Data')->firstOrFail();
        $createResponse->assertRedirect(route('classes.show', $classroom));

        $this->assertGreaterThanOrEqual(6, strlen($classroom->code));
        $this->assertTrue($teacher->isTeacherOf($classroom));

        // Invalid code returns validation error
        $this->actingAs($student)
            ->post('/classes/join', ['code' => 'INVALID99'])
            ->assertSessionHasErrors('code');

        // Valid join as student
        $this->actingAs($student)
            ->post('/classes/join', ['code' => strtolower($classroom->code)])
            ->assertRedirect(route('classes.show', $classroom));

        $this->assertTrue($student->isMemberOf($classroom));
        $this->assertFalse($student->isTeacherOf($classroom));

        // Duplicate join prevented
        $this->actingAs($student)
            ->post('/classes/join', ['code' => $classroom->code])
            ->assertSessionHasErrors('code');
    }

    public function test_dashboard_filters_and_role_authorization_are_enforced(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $outsider = User::factory()->create();

        $classTaught = Classroom::query()->create([
            'owner_id' => $userA->id,
            'name' => 'Kelas Diajar A',
            'subject' => 'RPL',
            'code' => 'TEACH12',
            'theme_color' => 'indigo',
        ]);
        ClassMember::query()->create([
            'class_id' => $classTaught->id,
            'user_id' => $userA->id,
            'role' => 'teacher',
            'joined_at' => now(),
        ]);

        $classEnrolled = Classroom::query()->create([
            'owner_id' => $userB->id,
            'name' => 'Kelas Diikuti A',
            'subject' => 'Basis Data',
            'code' => 'STUDY12',
            'theme_color' => 'emerald',
        ]);
        ClassMember::query()->create([
            'class_id' => $classEnrolled->id,
            'user_id' => $userB->id,
            'role' => 'teacher',
            'joined_at' => now(),
        ]);
        ClassMember::query()->create([
            'class_id' => $classEnrolled->id,
            'user_id' => $userA->id,
            'role' => 'student',
            'joined_at' => now(),
        ]);

        $this->actingAs($userA)->get('/dashboard?filter=teaching')
            ->assertOk()
            ->assertSee('Kelas Diajar A');

        $this->actingAs($userA)->get('/classes?filter=teaching')
            ->assertOk()
            ->assertSee('Kelas Diajar A')
            ->assertDontSee('Kelas Diikuti A');

        $this->actingAs($userA)->get('/classes?filter=enrolled')
            ->assertOk()
            ->assertSee('Kelas Diikuti A')
            ->assertDontSee('Kelas Diajar A');

        // Outsider blocked from class
        $this->actingAs($outsider)->get(route('classes.show', $classTaught))->assertForbidden();

        // Student cannot create topic or material in enrolled class
        $this->actingAs($userA)->post(route('topics.store', $classEnrolled), [
            'title' => 'Topik Ilegal',
        ])->assertForbidden();
    }
}
