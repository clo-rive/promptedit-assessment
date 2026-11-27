<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessGenerationJob;
use App\Models\Generation;
use App\Models\User;
use App\Services\PixelforgeService;
use App\Services\PricingCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class GenerationController extends Controller
{
    public function __construct(
        private PixelforgeService $pixelforge
    ) {}

    public function index()
    {
        $pricing = $this->pixelforge->getPricing();

        return Inertia::render('Generations/Create', [
            'pricing' => $pricing,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:4000'],
            'size' => ['required', 'in:1024x1024,1536x1024,1024x1536'],
            'quality' => ['required', 'in:low,medium,high'],
            'reference_images' => ['nullable', 'array', 'max:4'],
            'reference_images.*' => ['required', 'url:http,https'],
        ]);

        // $generation = Generation::create([
        //     'uuid' => (string) Str::uuid(),
        //     'user_id' => $request->user()->id,
        //     'prompt' => $validated['prompt'],
        //     'size' => $validated['size'],
        //     'quality' => $validated['quality'],
        //     'urls' => $validated['reference_images'] ?? [],
        //     'status' => 'pending',
        // ]);

        $calculator = app(PricingCalculator::class);
        $pricing = $this->pixelforge->getPricing();

        $generation = DB::transaction(function () use ($request, $validated, $calculator, $pricing) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->first();

            $estimate = $calculator->estimate(
                $pricing,
                mb_strlen($validated['prompt']),
                $validated['size'],
                $validated['quality'],
                count($validated['reference_images'] ?? []),
            );

            // $reserved = $user->generations()
            //     ->whereIn('status', ['pending', 'queued', 'processing'])
            //     ->sum('estimated_max_nanodollars');

            // if ($user->credit_nanodollars - $reserved < $estimate['max_nano']) {
            //     throw ValidationException::withMessages([
            //         'credit' => 'Crédit insuffisant pour cette génération.',
            //     ]);
            // }

            return $user->generations()->create([
                'uuid' => (string) Str::uuid(),
                'prompt' => $validated['prompt'],
                'size' => $validated['size'],
                'quality' => $validated['quality'],
                'status' => 'pending',
                'estimated_min_nanodollars' => $estimate['min_nano'],
                'estimated_max_nanodollars' => $estimate['max_nano'],
            ]);
        });

        ProcessGenerationJob::dispatch($generation->uuid)->afterCommit();

        return response()->json([
            'uuid' => $generation->uuid,
            'status' => $generation->status,
        ], 202);
    }

    public function status(Request $request, string $uuid)
    {
        // @todo faire un filtre sur le status ??
        $generation = Generation::query()
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return response()->json([
            'uuid' => $generation->uuid,
            'status' => $generation->status,
            'image_url' => $generation->image,
            'error' => $generation->error,
            'completed_at' => $generation->completed_at,
            'billed_amount_nanodollars' => $generation->billed_amount_nanodollars,
        ]);
    }

    public function duplicate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:4000'],
            'size' => ['required', 'in:1024x1024,1536x1024,1024x1536'],
            'quality' => ['required', 'in:low,medium,high'],
            'reference_images' => ['nullable', 'array', 'max:4'],
            'reference_images.*' => ['required', 'url:http,https'],
        ]);

        $referenceImages = array_values($validated['reference_images'] ?? []);
        $generation = Generation::query()
            ->where('user_id', $request->user()->id)
            ->where('prompt', $validated['prompt'])
            ->where('size', $validated['size'])
            ->where('quality', $validated['quality'])
            ->where('status', '!=', Generation::STATUS_FAILED)
            ->where('created_at', '>=', now()->subDay())
            ->latest('created_at')
            ->get()
            ->first(function (Generation $generation) use ($referenceImages): bool {
                return array_values($generation->urls ?? []) === $referenceImages;
            });

        return response()->json([
            'exists' => $generation !== null,
            'generation' => $generation === null ? null : [
                'uuid' => $generation->uuid,
                'status' => $generation->status,
                'created_at' => $generation->created_at,
            ],
        ]);
    }

    public function estimate(Request $request, PricingCalculator $calculator): JsonResponse
    {
        $data = $request->validate([
            'prompt_length' => ['required', 'integer', 'min:0', 'max:4000'],
            'size' => ['required', 'in:1024x1024,1536x1024,1024x1536'],
            'quality' => ['required', 'in:low,medium,high'],
            'references' => ['required', 'integer', 'min:0', 'max:4'],
        ]);

        return response()->json($calculator->estimate(
            $this->pixelforge->getPricing(),
            $data['prompt_length'], $data['size'], $data['quality'], $data['references'],
        ));
    }
}
