<?php

namespace App\Http\Controllers;

use App\Models\Generation;
use Inertia\Inertia;

class GenerationHistoryController extends Controller
{
    public function index()
    {
        $generations = Generation::query()
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Generations/Index', [
            'generations' => $generations,
        ]);
    }
}