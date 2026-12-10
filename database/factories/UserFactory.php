<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name'              => fake()->firstName(),
            'last_name'         => fake()->lastName(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => static::$password ??= Hash::make('password'),
            'remember_token'    => Str::random(10),
            'user_type'         => 1,
            'status'            => 1,
            'is_delete'         => 0,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => 0]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => ['user_type' => 0, 'school_id' => null]);
    }

    public function admin(): static   { return $this->state(fn () => ['user_type' => 1]); }
    public function teacher(): static { return $this->state(fn () => ['user_type' => 2]); }
    public function student(): static { return $this->state(fn () => ['user_type' => 3]); }
    public function parent(): static  { return $this->state(fn () => ['user_type' => 4]); }
}
