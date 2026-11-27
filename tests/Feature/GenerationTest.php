<?php

use App\Models\Generation;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Support\Str;

test('a user can have many generations', function () {
    $user = User::factory()->create();
    $user->generations()->saveMany(Generation::factory()->count(3)->create());

    expect($user->generations)->toHaveCount(3);
    expect($user->generations->first()->user->is($user))->toBeTrue();
});

test('a generation belongs to a user', function () {
    $generation = Generation::factory()->for(User::factory())->create();

    expect($generation->user)->toBeInstanceOf(User::class);
    expect($generation->user_id)->toBe($generation->user->id);
});

test('generation statuses cover the full Pixelforge lifecycle', function () {
    $pending = Generation::factory()->create();
    expect($pending->status)->toBe(Generation::STATUS_PENDING);

    $queued = Generation::factory()->queued()->create();
    expect($queued->status)->toBe(Generation::STATUS_QUEUED);
    expect($queued->pixelforge_id)->not->toBeNull();

    $succeeded = Generation::factory()->succeeded()->create();
    expect($succeeded->status)->toBe(Generation::STATUS_SUCCEEDED);
    expect($succeeded->image)->not->toBeNull();
    expect($succeeded->completed_at)->not->toBeNull();
    expect($succeeded->completed_at->timezone->getName())->toBe('UTC');

    $failed = Generation::factory()->failed()->create();
    expect($failed->status)->toBe(Generation::STATUS_FAILED);
    expect($failed->error)->not->toBeNull();

    $rejected = Generation::factory()->create([
        'status' => Generation::STATUS_REJECTED,
    ]);
    expect($rejected->status)->toBe(Generation::STATUS_REJECTED);
});

test('generation status includes the final billed amount', function () {
    $user = User::factory()->create();
    $generation = Generation::factory()->for($user)->succeeded()->create([
        'billed_amount_nanodollars' => 123456789,
    ]);

    $response = $this->actingAs($user)->getJson(route('generations.status', $generation->uuid));

    $response
        ->assertOk()
        ->assertJson([
            'uuid' => (string) $generation->uuid,
            'status' => Generation::STATUS_SUCCEEDED,
            'billed_amount_nanodollars' => 123456789,
        ]);
});

test('urls, rates, usage, and costs are stored as structured data', function () {
    $generation = Generation::factory()->create([
        'urls' => ['https://example.com/image.png'],
        'rates' => ['input_tokens' => 100],
        'usage' => ['output_tokens' => 50],
        'supplier_cost_nanodollars' => 5000000,
        'billed_amount_nanodollars' => 7500000,
    ]);

    expect($generation->urls)->toEqual(['https://example.com/image.png']);
    expect($generation->rates)->toEqual(['input_tokens' => 100]);
    expect($generation->usage)->toEqual(['output_tokens' => 50]);
    expect($generation->supplier_cost_nanodollars)->toBe(5000000);
    expect($generation->billed_amount_nanodollars)->toBe(7500000);
});

test('reference images are exposed through the model while stored in urls', function () {
    $referenceImages = [
        'https://example.com/reference-one.png',
        'https://example.com/reference-two.png',
    ];

    $generation = Generation::factory()->create([
        'urls' => $referenceImages,
    ]);

    expect($generation->urls)->toEqual($referenceImages);
    expect($generation->reference_images)->toEqual($referenceImages);
    expect($generation->toArray()['reference_images'])->toEqual($referenceImages);
});

test('webhook events store a unique id, type, payload and processing timestamp', function () {
    $event = WebhookEvent::factory()->create([
        'type' => 'generation.succeeded',
        'payload' => ['id' => (string) Str::uuid(), 'status' => 'succeeded'],
    ]);

    expect($event->id)->not->toBeNull();
    expect($event->type)->toBe('generation.succeeded');
    expect($event->payload)->toBeArray();
    expect($event->processed_at)->toBeNull();

    $event->update(['processed_at' => now()]);

    expect($event->refresh()->processed_at)->not->toBeNull();

    $processed = WebhookEvent::factory()->processed()->create();
    expect($processed->processed_at)->not->toBeNull();
});
