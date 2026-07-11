<?php

namespace Database\Factories;

use App\Models\Secret;
use App\Models\SecretFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SecretFileFactory extends Factory
{
    protected $model = SecretFile::class;

    public function definition(): array
    {
        return [
            'secret_id' => Secret::factory(),
            'path' => 'secrets/'.Str::random(40),
            'size' => fake()->numberBetween(1024, 5 * 1024 * 1024),
            'mime' => 'application/octet-stream',
            'checksum' => hash('sha256', Str::random(32)),
        ];
    }
}
