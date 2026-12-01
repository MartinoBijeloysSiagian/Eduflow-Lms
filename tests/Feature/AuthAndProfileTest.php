<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_login_and_logout(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Nadia Kusuma',
            'email' => 'nadia@eduflow.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $registerResponse->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'nadia@eduflow.test']);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $loginResponse = $this->post('/login', [
            'email' => 'nadia@eduflow.test',
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_user_can_update_profile_name_bio_and_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Nama Awal',
            'bio' => null,
        ]);

        $avatar = UploadedFile::fake()->image('avatar.png', 200, 200);

        $response = $this->actingAs($user)->put('/profile', [
            'name' => 'Nama Baru',
            'bio' => 'Pengajar dan pembelajar aktif.',
            'avatar' => $avatar,
        ]);

        $response->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('Pengajar dan pembelajar aktif.', $user->bio);
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
    }
}
