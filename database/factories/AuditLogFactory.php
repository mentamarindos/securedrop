<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Secret;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'secret_id' => Secret::factory(),
            'user_id' => User::factory(),
            'event' => fake()->randomElement([
                'created', 'viewed', 'downloaded', 'deleted', 'expired', 'failed_password',
            ]),
            'metadata' => ['ip_hash' => hash('sha256', '127.0.0.1'), 'ua' => fake()->userAgent()],
            'created_at' => now(),
        ];
    }
}
