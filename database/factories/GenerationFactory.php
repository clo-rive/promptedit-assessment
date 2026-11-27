<?php

namespace Database\Factories;

use App\Models\Generation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Generation>
 */
class GenerationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'uuid' => Str::uuid(),
            'prompt' => fake()->sentence(),
            'size' => fake()->randomElement(['1024x1024', '1792x1024', '1024x1792']),
            'quality' => fake()->randomElement(['standard', 'hd']),
            'urls' => [fake()->imageUrl()],
            'status' => Generation::STATUS_PENDING,
            'pixelforge_id' => null,
            'estimation_min' => fake()->randomFloat(2, 100, 1000),
            'estimation_max' => fake()->randomFloat(2, 1000, 5000),
            'rates' => [],
            'usage' => [],
            'supplier_cost_nanodollars' => null,
            'billed_amount_nanodollars' => null,
            'error' => null,
            'image' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Indicate that the generation was submitted to Pixelforge.
     */
    public function queued(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Generation::STATUS_QUEUED,
            'pixelforge_id' => (string) Str::uuid(),
        ]);
    }

    /**
     * Indicate that the generation succeeded.
     */
    public function succeeded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Generation::STATUS_SUCCEEDED,
            'image' => fake()->imageUrl(),
            'completed_at' => now(),
        ]);
    }

    /**
     * Indicate that the generation failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Generation::STATUS_FAILED,
            'error' => fake()->sentence(),
        ]);
    }
}
