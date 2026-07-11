<?php

namespace Database\Factories;

use App\Models\Secret;
use App\Models\User;
use App\Services\SecretIdGenerator;
use Illuminate\Database\Eloquent\Factories\Factory;

class SecretFactory extends Factory
{
    protected $model = Secret::class;

    public function definition(): array
    {
        return [
            // >=112-bit CSPRNG id (matches the creating-event wiring). The
            // model's `creating` listener also regenerates this if unset.
            'id' => SecretIdGenerator::generate(),
            'owner_id' => User::factory(),
            'title' => fake()->sentence(3),
            'encrypted_payload' => fake()->sha256(), // placeholder ciphertext
            'iv' => base64_encode(random_bytes(12)),
            'expires_at' => null,
            'max_views' => null,
            'current_views' => 0,
            'password_hash' => null,
            'wrapped_key' => null,
            'wrap_iv' => null,
            'salt' => null,
            'burn_after_read' => false,
            'burn_after_download' => false,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subHour()]);
    }

    public function withPassword(): static
    {
        return $this->state(fn () => [
            'password_hash' => bcrypt(Str::random(16)),
            'wrapped_key' => fake()->sha256(),
            'wrap_iv' => base64_encode(random_bytes(12)),
            'salt' => base64_encode(random_bytes(16)),
        ]);
    }
}
