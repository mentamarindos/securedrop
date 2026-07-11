<?php

namespace Database\Factories;

use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ApiKeyFactory extends Factory
{
    protected $model = ApiKey::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->word(),
            'key_hash' => hash('sha256', Str::random(40)),
            'scopes' => ['secrets:create'],
            'last_used_at' => null,
        ];
    }

    public function withScopes(array $scopes): static
    {
        return $this->state(fn () => ['scopes' => $scopes]);
    }
}
