<?php

namespace App\Http\Controllers;

use App\Models\Generation;
use App\Models\WebhookEvent;
use App\Services\PricingCalculator;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PixelforgeWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $payload = $request->getContent();

        // 1. Verify signature before decoding the payload.
        if (! $this->isValidSignature($request, $payload)) {
            abort(400, 'Invalid Pixelforge signature.');
        }

        $event = json_decode($payload, true);

        if (
            ! is_array($event) ||
            empty($event['id']) ||
            empty($event['type'])
        ) {
            abort(400, 'Invalid event payload.');
        }

        // 2. Persist and process atomically.
        try {
            DB::transaction(function () use ($event) {
                // Lock-free duplicate check is backed by a unique DB index.
                if (WebhookEvent::where('id', $event['id'])->exists()) {
                    return;
                }

                $webhookEvent = WebhookEvent::create([
                    'id' => $event['id'],
                    'type' => $event['type'],
                    'payload' => $event,
                ]);

                $this->processEvent($event);

                $webhookEvent->update([
                    'processed_at' => now(),
                ]);
            });
        } catch (QueryException $e) {
            // Concurrent duplicate delivery: the unique constraint
            // guarantees that the event cannot be processed twice.
            if (WebhookEvent::where('id', $event['id'])->exists()) {
                return response()->noContent();
            }

            throw $e;
        }

        return response()->noContent();
    }

    private function isValidSignature(
        Request $request,
        string $payload
    ): bool {
        $parts = [];

        foreach (
            explode(',', (string) $request->header('Pixelforge-Signature')) as $part
        ) {
            [$key, $value] = array_pad(
                explode('=', $part, 2),
                2,
                ''
            );

            $parts[$key] = $value;
        }

        $timestamp = filter_var(
            $parts['t'] ?? null,
            FILTER_VALIDATE_INT
        );

        $signature = $parts['v1'] ?? '';

        if (
            $timestamp === false ||
            ! preg_match('/^[a-f0-9]{64}$/', $signature) ||
            abs(time() - $timestamp) > 300
        ) {
            return false;
        }

        $expected = hash_hmac(
            'sha256',
            "{$timestamp}.{$payload}",
            config('services.pixelforge.webhook_secret')
        );

        return hash_equals($expected, $signature);
    }

    private function processEvent(array $event): void
    {
        if ($event['type'] === 'ping') {
            return;
        }

        $data = $event['data']['object'] ?? null;

        if (! is_array($data) || empty($data['id'])) {
            Log::warning('Invalid Pixelforge generation event', [
                'event_id' => $event['id'],
            ]);

            return;
        }

        $generation = Generation::query()
            ->where(function ($q) use ($data) {
                $q->where('pixelforge_id', $data['id']);

                if (! empty($data['metadata']['local_generation_uuid'])) {
                    $q->orWhere('uuid', $data['metadata']['local_generation_uuid']);
                }
            })
            ->lockForUpdate()
            ->first();

        if (! $generation) {
            Log::warning('Generation not found for Pixelforge webhook', [
                'event_id' => $event['id'],
                'pixelforge_id' => $data['id'],
            ]);

            // Roll back so Pixelforge can retry after the generation is visible.
            throw new \RuntimeException('Generation not found yet');
        }

        // Never allow a late event to overwrite a terminal status.
        if (in_array($generation->status, [
            'succeeded',
            'failed',
            'rejected',
        ], true)) {
            return;
        }

        $updates = [
            'pixelforge_id' => $data['id'],
            'status' => $data['status'],
            'rates' => $data['rates'] ?? null,
            'usage' => $data['usage'] ?? null,
            'image' => $data['image_url'] ?? $generation->image,
            'image_url_expires_at' => $data['image_url_expires_at'] ?? null,
            'error' => $data['error'] ?? null,
        ];

        if ($data['status'] === 'succeeded') {
            $updates['completed_at'] = isset($data['completed_at'])
                ? Carbon::parse($data['completed_at'])->utc()
                : now()->utc();

            $rates = $data['rates'] ?? null;
            $usage = $data['usage'] ?? null;

            if (! is_array($rates) || ! is_array($usage)) {
                // Transaction canceled : pixelforge will try again, but can't
                // set generation s priceless
                throw new \RuntimeException('Missing rates/usage on succeeded generation');
            }

            $actual = app(PricingCalculator::class)->actual($rates, $usage);

            $updates['supplier_cost_nanodollars'] = $actual['provider_nano'];
            $updates['billed_amount_nanodollars'] = $actual['charged_nano'];

            // @todo update user's credit
        }

        if ($data['status'] === 'failed') {
            $updates['completed_at'] = isset($data['completed_at'])
                ? Carbon::parse($data['completed_at'])->utc()
                : now()->utc();

            $updates['supplier_cost_nanodollars'] = 0;
            $updates['billed_amount_nanodollars'] = 0;
        }

        $generation->update($updates);
    }
}
