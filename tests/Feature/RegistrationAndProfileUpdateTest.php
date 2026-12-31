<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class RegistrationAndProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_access_register_endpoint_and_authenticated_user_is_redirected(): void
    {
        // Kontrak JSON tetap tersedia saat klien meminta JSON; permintaan browser kini menerima view login.register.
        $this->getJson(route('register'))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.required_domain', '@student.telkomuniversity.ac.id');

        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('login.register');

        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('register'))
            ->assertRedirect();
    }

    public function test_student_can_register_with_valid_telkom_student_email_and_is_logged_in(): void
    {
        $response = $this->post(route('register.process'), [
            'nama'                  => 'Nadia Putri Lestari',
            'email'                 => 'NadiaPutri@student.telkomuniversity.ac.id',
            'nim_nip'               => '1301220199',
            'no_hp'                 => '081234567890',
            'password'              => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'role'                  => 'superadmin',
            'is_active'             => false,
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'nadiaputri@student.telkomuniversity.ac.id')->firstOrFail();

        $this->assertSame('Nadia Putri Lestari', $user->nama);
        $this->assertSame('1301220199', $user->nim_nip);
        $this->assertSame('081234567890', $user->no_hp);
        $this->assertSame('user', $user->role);
        $this->assertNull($user->category_id);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Rahasia123', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_registration_json_uses_user_resource_without_sensitive_fields(): void
    {
        $response = $this->postJson(route('register.process'), [
            'nama'                  => 'Rizky Pratama',
            'email'                 => 'rizkypratama@student.telkomuniversity.ac.id',
            'nim_nip'               => '1301220200',
            'no_hp'                 => '081355556666',
            'password'              => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.email', 'rizkypratama@student.telkomuniversity.ac.id')
            ->assertJsonPath('data.role', 'user')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_registration_rejects_non_student_domains_duplicates_and_invalid_passwords(): void
    {
        User::factory()->create([
            'email'   => 'terdaftar@student.telkomuniversity.ac.id',
            'nim_nip' => '1301220001',
        ]);

        foreach ([
            'mahasiswa@gmail.com',
            'pegawai@telkomuniversity.ac.id',
            'spoof@fake-student.telkomuniversity.ac.id',
        ] as $invalidEmail) {
            $this->post(route('register.process'), [
                'nama'                  => 'Uji Domain',
                'email'                 => $invalidEmail,
                'nim_nip'               => '1301229991',
                'password'              => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
            ])->assertSessionHasErrors('email');
        }

        // Duplicate email and nim_nip
        $this->post(route('register.process'), [
            'nama'                  => 'Uji Duplikat',
            'email'                 => 'terdaftar@student.telkomuniversity.ac.id',
            'nim_nip'               => '1301220001',
            'password'              => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertSessionHasErrors(['email', 'nim_nip']);

        // Short password and mismatched confirmation
        $this->post(route('register.process'), [
            'nama'                  => 'Uji Password',
            'email'                 => 'validbaru@student.telkomuniversity.ac.id',
            'nim_nip'               => '1301229992',
            'password'              => 'pendek',
            'password_confirmation' => 'bedalagi',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', [
            'email' => 'validbaru@student.telkomuniversity.ac.id',
        ]);
    }

    public function test_registration_endpoint_is_rate_limited(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson(route('register.process'), [
                'nama'                  => "Mahasiswa Uji {$i}",
                'email'                 => "uji{$i}@gmail.com",
                'nim_nip'               => "130122880{$i}",
                'password'              => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
            ])->assertStatus(422);
        }

        $this->postJson(route('register.process'), [
            'nama'                  => 'Mahasiswa Uji 6',
            'email'                 => 'uji6@student.telkomuniversity.ac.id',
            'nim_nip'               => '1301228806',
            'password'              => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ])->assertStatus(429);
    }

    public function test_guests_cannot_update_profile_or_password(): void
    {
        $this->put(route('profil.update'), ['nama' => 'Tamu'])->assertRedirect(route('login'));
        $this->put(route('profil.password.update'), [])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_json_profile_and_update_only_allowed_fields(): void
    {
        $this->seed([CategorySeeder::class]);

        $staff = User::factory()->staff(2)->create([
            'nama'    => 'Petugas Awal',
            'email'   => 'petugas.awal@telkomuniversity.ac.id',
            'nim_nip' => 'NIP-2001',
            'no_hp'   => '081111111111',
        ]);

        $this->actingAs($staff)
            ->getJson(route('profil.show'))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama', 'Petugas Awal')
            ->assertJsonPath('data.category.id', 2)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');

        $this->actingAs($staff)
            ->put(route('profil.update'), [
                'nama'        => 'Petugas Diperbarui',
                'no_hp'       => '082233445566',
                'email'       => 'hacker@student.telkomuniversity.ac.id',
                'nim_nip'     => 'NIP-PALSU',
                'role'        => 'superadmin',
                'category_id' => 1,
                'is_active'   => false,
            ])
            ->assertRedirect(route('profil.show'));

        $staff->refresh();

        $this->assertSame('Petugas Diperbarui', $staff->nama);
        $this->assertSame('082233445566', $staff->no_hp);
        $this->assertSame('petugas.awal@telkomuniversity.ac.id', $staff->email);
        $this->assertSame('NIP-2001', $staff->nim_nip);
        $this->assertSame('petugas', $staff->role);
        $this->assertSame(2, $staff->category_id);
        $this->assertTrue($staff->is_active);
    }

    public function test_authenticated_user_can_update_profile_via_json(): void
    {
        $student = User::factory()->create([
            'nama'  => 'Nama Lama',
            'no_hp' => '081200001111',
        ]);

        $this->actingAs($student)
            ->putJson(route('profil.update'), [
                'nama'  => 'Nama Baru Mahasiswa',
                'no_hp' => '',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama', 'Nama Baru Mahasiswa')
            ->assertJsonPath('data.no_hp', null)
            ->assertJsonMissingPath('data.password');
    }

    public function test_authenticated_user_can_change_password_with_valid_current_password(): void
    {
        $student = User::factory()->create([
            'email'    => 'gantipass@student.telkomuniversity.ac.id',
            'password' => Hash::make('PasswordLama1'),
        ]);

        $this->actingAs($student)
            ->put(route('profil.password.update'), [
                'current_password'      => 'PasswordLama1',
                'password'              => 'PasswordBaru2',
                'password_confirmation' => 'PasswordBaru2',
            ])
            ->assertRedirect(route('profil.show'));

        $student->refresh();
        $this->assertTrue(Hash::check('PasswordBaru2', $student->password));
        $this->assertFalse(Hash::check('PasswordLama1', $student->password));

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.process'), [
            'email'    => $student->email,
            'password' => 'PasswordLama1',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.process'), [
            'email'    => $student->email,
            'password' => 'PasswordBaru2',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_password_update_rejects_wrong_current_password_same_password_and_short_password(): void
    {
        $student = User::factory()->create([
            'password' => Hash::make('PasswordLama1'),
        ]);

        $this->actingAs($student)
            ->put(route('profil.password.update'), [
                'current_password'      => 'SalahTotal99',
                'password'              => 'PasswordBaru2',
                'password_confirmation' => 'PasswordBaru2',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($student)
            ->put(route('profil.password.update'), [
                'current_password'      => 'PasswordLama1',
                'password'              => 'PasswordLama1',
                'password_confirmation' => 'PasswordLama1',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($student)
            ->put(route('profil.password.update'), [
                'current_password'      => 'PasswordLama1',
                'password'              => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('PasswordLama1', $student->fresh()->password));
    }
}
