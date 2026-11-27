<?php

namespace Database\Factories;

use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WebhookEvent>
 */
class WebhookEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => Str::uuid(),
            'type' => fake()->randomElement([
                'generation.created',
                'generation.queued',
                'generation.processing',
                'generation.succeeded',
                'generation.failed',
                'generation.rejected',
            ]),
            'payload' => [
                'id' => (string) Str::uuid(),
                'status' => 'succeeded',
            ],
            'processed_at' => null,
        ];
    }

    /**
     * Indicate that the webhook event has been processed.
     */
    public function processed(): static
    {
        return $this->state(fn (array $attributes) => [
            'processed_at' => now(),
        ]);
    }
}
