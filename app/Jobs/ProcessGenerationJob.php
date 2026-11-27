<?php

namespace App\Jobs;

use App\Models\Generation;
use App\Services\PixelforgeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessGenerationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120];

    public function __construct(public string $generationUuid) {}

    public function handle(PixelforgeService $pixelforge): void
    {
        $generation = Generation::where('uuid', $this->generationUuid)
            ->firstOrFail();

        // Already processed by a webhook or another job.
        if ($generation->status !== 'pending') {
            return;
        }

        $response = $pixelforge->createGeneration(
            $generation->uuid,
            [
                'prompt' => $generation->prompt,
                'size' => $generation->size,
                'quality' => $generation->quality,
                'reference_images' => $generation->urls ?? [],
            ]
        );

        if ($response->status() === 429 || $response->serverError()) {
            $response->throw();
        }

        if (! $response->successful()) {
            $this->markRejected($response->json());

            return;
        }

        $data = $response->json();

        DB::transaction(function () use ($data) {
            $generation = Generation::where('uuid', $this->generationUuid)
                ->lockForUpdate()
                ->firstOrFail();

            // A webhook may have arrived before the API response.
            if ($generation->status !== 'pending') {
                return;
            }

            $generation->update([
                'pixelforge_id' => $data['id'],
                'status' => $data['status'],
                'rates' => $data['rates'] ?? null,
                'usage' => $data['usage'] ?? null,
            ]);
        });
    }

    private function markRejected(array $error): void
    {
        Generation::where('uuid', $this->generationUuid)
            ->where('status', 'pending')
            ->update([
                'status' => 'rejected',
                'error' => $error,
            ]);
    }

    public function failed(?\Throwable $exception): void
    {
        Log::error('Generation job exhausted retries', [
            'generation_uuid' => $this->generationUuid,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
