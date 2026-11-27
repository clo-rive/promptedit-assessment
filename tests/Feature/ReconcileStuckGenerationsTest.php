<?php

use App\Models\Generation;
use Illuminate\Support\Facades\Http;

test('stale pending generations are failed without billing', function () {
    $generation = Generation::factory()->create([
        'status' => Generation::STATUS_PENDING,
        'created_at' => now()->subMinutes(11),
    ]);

    $this->artisan('app:reconcile-stuck-generations')
        ->assertSuccessful();

    $generation->refresh();

    expect($generation->status)->toBe(Generation::STATUS_FAILED)
        ->and($generation->error['code'])->toBe('generation_start_timeout')
        ->and($generation->supplier_cost_nanodollars)->toBeNull()
        ->and($generation->billed_amount_nanodollars)->toBeNull()
        ->and($generation->completed_at)->not->toBeNull();
});

test('stale active generations are refreshed from Pixelforge', function () {
    $generation = Generation::factory()->queued()->create([
        'updated_at' => now()->subMinutes(61),
    ]);

    Http::fake([
        '*/generations/'.$generation->pixelforge_id => Http::response([
            'id' => $generation->pixelforge_id,
            'status' => 'succeeded',
            'image_url' => 'https://example.com/generated.png',
        ]),
    ]);

    $this->artisan('app:reconcile-stuck-generations')
        ->assertSuccessful();

    expect($generation->refresh()->status)->toBe(Generation::STATUS_SUCCEEDED)
        ->and($generation->image)->toBe('https://example.com/generated.png')
        ->and($generation->completed_at)->not->toBeNull();
});

test('active generations that remain stuck are failed without billing', function () {
    $generation = Generation::factory()->queued()->create([
        'created_at' => now()->subMinutes(121),
        'updated_at' => now()->subMinutes(61),
    ]);

    Http::fake([
        '*/generations/'.$generation->pixelforge_id => Http::response([
            'id' => $generation->pixelforge_id,
            'status' => 'processing',
        ]),
    ]);

    $this->artisan('app:reconcile-stuck-generations')
        ->assertSuccessful();

    $generation->refresh();

    expect($generation->status)->toBe(Generation::STATUS_FAILED)
        ->and($generation->error['code'])->toBe('generation_processing_timeout')
        ->and($generation->supplier_cost_nanodollars)->toBe(0)
        ->and($generation->billed_amount_nanodollars)->toBe(0);
});
