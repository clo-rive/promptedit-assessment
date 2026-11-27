<?php

namespace App\Console\Commands;

use App\Models\Generation;
use App\Services\PixelforgeService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('app:reconcile-stuck-generations')]
#[Description('Reconcile generations that are stuck in the queue or at Pixelforge')]
class ReconcileStuckGenerations extends Command
{
    private const PENDING_TIMEOUT_MINUTES = 10;

    private const ACTIVE_TIMEOUT_MINUTES = 60;

    private const ACTIVE_MAXIMUM_MINUTES = 120;

    public function __construct(private PixelforgeService $pixelforge)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $pendingCount = $this->failStuckPendingGenerations();
        $activeCount = $this->reconcileActiveGenerations();

        $this->info("Reconciled {$pendingCount} pending and {$activeCount} active generations.");

        return self::SUCCESS;
    }

    private function failStuckPendingGenerations(): int
    {
        return Generation::query()
            ->where('status', Generation::STATUS_PENDING)
            ->where('created_at', '<', now()->subMinutes(self::PENDING_TIMEOUT_MINUTES))
            ->update([
                'status' => Generation::STATUS_FAILED,
                'error' => [
                    'code' => 'generation_start_timeout',
                    'message' => 'The generation could not be started in time.',
                ],
                'completed_at' => now()->utc(),
            ]);
    }

    private function reconcileActiveGenerations(): int
    {
        $reconciled = 0;

        Generation::query()
            ->whereIn('status', [Generation::STATUS_QUEUED, Generation::STATUS_PROCESSING])
            ->whereNotNull('pixelforge_id')
            ->where('updated_at', '<', now()->subMinutes(self::ACTIVE_TIMEOUT_MINUTES))
            ->each(function (Generation $generation) use (&$reconciled): void {
                if ($this->refreshFromPixelforge($generation)) {
                    $reconciled++;
                }
            });

        return $reconciled;
    }

    private function refreshFromPixelforge(Generation $generation): bool
    {
        try {
            $data = $this->pixelforge->getGeneration((string) $generation->pixelforge_id);
        } catch (\Throwable $exception) {
            $this->warn("Unable to reconcile generation {$generation->uuid}: {$exception->getMessage()}");

            return false;
        }

        if (! isset($data['status'])) {
            return false;
        }

        if (in_array($data['status'], [Generation::STATUS_QUEUED, Generation::STATUS_PROCESSING], true)) {
            if ($generation->created_at->lt(now()->subMinutes(self::ACTIVE_MAXIMUM_MINUTES))) {
                return $this->failStuckActiveGeneration($generation);
            }

            if ($data['status'] === $generation->status) {
                return false;
            }
        }

        $updates = [
            'status' => $data['status'],
            'rates' => $data['rates'] ?? null,
            'usage' => $data['usage'] ?? null,
            'image' => $data['image_url'] ?? $generation->image,
            'image_url_expires_at' => $data['image_url_expires_at'] ?? null,
            'error' => $data['error'] ?? null,
        ];

        if (in_array($data['status'], [Generation::STATUS_SUCCEEDED, Generation::STATUS_FAILED], true)) {
            $updates['completed_at'] = isset($data['completed_at'])
                ? Carbon::parse($data['completed_at'])->utc()
                : now()->utc();
        }

        if ($data['status'] === Generation::STATUS_FAILED) {
            $updates['supplier_cost_nanodollars'] = 0;
            $updates['billed_amount_nanodollars'] = 0;
        }

        $updated = Generation::query()
            ->whereKey($generation->getKey())
            ->whereIn('status', [Generation::STATUS_QUEUED, Generation::STATUS_PROCESSING])
            ->update($updates);

        return $updated > 0;
    }

    private function failStuckActiveGeneration(Generation $generation): bool
    {
        return Generation::query()
            ->whereKey($generation->getKey())
            ->whereIn('status', [Generation::STATUS_QUEUED, Generation::STATUS_PROCESSING])
            ->update([
                'status' => Generation::STATUS_FAILED,
                'error' => [
                    'code' => 'generation_processing_timeout',
                    'message' => 'The generation did not complete in the expected time.',
                ],
                'supplier_cost_nanodollars' => 0,
                'billed_amount_nanodollars' => 0,
                'completed_at' => now()->utc(),
            ]) > 0;
    }
}
