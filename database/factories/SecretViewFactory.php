<?php

namespace Database\Factories;

use App\Models\Secret;
use App\Models\SecretView;
use Illuminate\Database\Eloquent\Factories\Factory;

class SecretViewFactory extends Factory
{
    protected $model = SecretView::class;

    public function definition(): array
    {
        return [
            'secret_id' => Secret::factory(),
            'viewed_at' => now(),
            'ip_hash' => hash('sha256', '127.0.0.1'.config('app.key')),
            'user_agent' => fake()->userAgent(),
        ];
    }
}
