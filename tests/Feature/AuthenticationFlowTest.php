<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/home')->assertRedirect(route('login'));
        $this->get('/pengaduan/student')->assertRedirect(route('login'));
        $this->get('/pengaduan/student/create')->assertRedirect(route('login'));
        $this->get('/pengaduan/officer')->assertRedirect(route('login'));
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $student = User::factory()->create([
            'email'     => 'mahasiswa@student.telkomuniversity.ac.id',
            'password'  => Hash::make('rahasia123'),
            'role'      => 'user',
            'is_active' => true,
        ]);

        $loginResponse = $this->post('/login', [
            'email'    => $student->email,
            'password' => 'rahasia123',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactiveUser = User::factory()->create([
            'email'     => 'nonaktif@student.telkomuniversity.ac.id',
            'password'  => Hash::make('rahasia123'),
            'role'      => 'user',
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email'    => $inactiveUser->email,
            'password' => 'rahasia123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
