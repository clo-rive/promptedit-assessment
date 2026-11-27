<?php

use App\Models\Generation;
use App\Models\User;
use Illuminate\Support\Carbon;

function duplicatePayload(array $overrides = []): array
{
    return array_merge([
        'prompt' => 'A cinematic mountain landscape at sunrise',
        'size' => '1024x1024',
        'quality' => 'medium',
        'reference_images' => ['https://example.com/reference.png'],
    ], $overrides);
}

test('duplicate check finds a matching recent generation for the authenticated user', function () {
    $user = User::factory()->create();

    $generation = Generation::factory()->for($user)->create([
        'prompt' => 'A cinematic mountain landscape at sunrise',
        'size' => '1024x1024',
        'quality' => 'medium',
        'urls' => ['https://example.com/reference.png'],
        'status' => Generation::STATUS_PROCESSING,
        'created_at' => now()->subHours(2),
    ]);

    $response = $this->actingAs($user)->postJson(route('generations.duplicate'), duplicatePayload());

    $response
        ->assertOk()
        ->assertJson([
            'exists' => true,
            'generation' => [
                'uuid' => $generation->uuid,
                'status' => Generation::STATUS_PROCESSING,
            ],
        ]);
});

test('duplicate check excludes failed, expired, different, and other users generations', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $payload = duplicatePayload();

    Generation::factory()->for($user)->create([
        'prompt' => $payload['prompt'],
        'size' => $payload['size'],
        'quality' => $payload['quality'],
        'urls' => $payload['reference_images'],
        'status' => Generation::STATUS_FAILED,
        'created_at' => now()->subHours(2),
    ]);

    Generation::factory()->for($user)->create([
        'prompt' => $payload['prompt'],
        'size' => $payload['size'],
        'quality' => $payload['quality'],
        'urls' => $payload['reference_images'],
        'status' => Generation::STATUS_SUCCEEDED,
        'created_at' => now()->subDay()->subMinute(),
    ]);

    Generation::factory()->for($user)->create([
        'prompt' => $payload['prompt'],
        'size' => $payload['size'],
        'quality' => $payload['quality'],
        'urls' => ['https://example.com/other-reference.png'],
        'status' => Generation::STATUS_SUCCEEDED,
        'created_at' => now()->subHours(2),
    ]);

    Generation::factory()->for($otherUser)->create([
        'prompt' => $payload['prompt'],
        'size' => $payload['size'],
        'quality' => $payload['quality'],
        'urls' => $payload['reference_images'],
        'status' => Generation::STATUS_SUCCEEDED,
        'created_at' => now()->subHours(2),
    ]);

    $response = $this->actingAs($user)->postJson(route('generations.duplicate'), $payload);

    $response
        ->assertOk()
        ->assertJson(['exists' => false, 'generation' => null]);
});

test('duplicate check accepts a generation created exactly within the 24 hour window', function () {
    $user = User::factory()->create();

    $generation = Generation::factory()->for($user)->create([
        'prompt' => 'A cinematic mountain landscape at sunrise',
        'size' => '1024x1024',
        'quality' => 'medium',
        'urls' => ['https://example.com/reference.png'],
        'status' => Generation::STATUS_REJECTED,
        'created_at' => Carbon::now()->subDay()->addSecond(),
    ]);

    $response = $this->actingAs($user)->postJson(route('generations.duplicate'), duplicatePayload());

    $response
        ->assertOk()
        ->assertJsonPath('generation.uuid', (string) $generation->uuid);
});
