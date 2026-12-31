<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama'           => fake()->name(),
            'email'          => fake()->unique()->userName() . '@student.telkomuniversity.ac.id',
            'password'       => static::$password ??= Hash::make('password123'),
            'nim_nip'        => fake()->unique()->numerify('130121####'),
            'no_hp'          => fake()->numerify('0812########'),
            'role'           => 'user',
            'category_id'    => null,
            'is_active'      => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function staff(int $categoryId): static
    {
        return $this->state(fn (array $attributes) => [
            'email'       => fake()->unique()->userName() . '@telkomuniversity.ac.id',
            'role'        => 'petugas',
            'category_id' => $categoryId,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'email'       => fake()->unique()->userName() . '@telkomuniversity.ac.id',
            'role'        => 'superadmin',
            'category_id' => null,
        ]);
    }
}
