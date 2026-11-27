<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PixelforgeService
{
    private function client()
    {
        return Http::baseUrl(config('services.pixelforge.base_url'))
            ->withToken(config('services.pixelforge.api_key'))
            ->acceptJson()
            ->timeout(15);
    }

    public function createGeneration(string $uuid, array $data): Response
    {
        return $this->client()
            ->withHeaders([
                'Idempotency-Key' => $uuid,
            ])
            ->post('/generations', [
                'prompt' => $data['prompt'],
                'size' => $data['size'],
                'quality' => $data['quality'],
                'reference_images' => $data['reference_images'] ?? [],
                'metadata' => [
                    'local_generation_uuid' => $uuid,
                ],
            ]);
    }

    // public function getPricing(): array
    // {
    //     return Http::baseUrl(config('services.pixelforge.base_url'))
    //         ->acceptJson()
    //         ->timeout(10)
    //         ->get('/pricing')
    //         ->throw()
    //         ->json();
    // }
    public function getPricing(): array
    {
        return Cache::remember('pixelforge.pricing', now()->addMinutes(10), fn () => Http::baseUrl(config('services.pixelforge.base_url'))
            ->acceptJson()
            ->timeout(10)
            ->get('/pricing')
            ->throw()
            ->json()
        );
    }

    public function getGeneration(string $id): array
    {
        return $this->client()
            ->get("/generations/{$id}")
            ->throw()
            ->json();
    }
}
