<?php

namespace App\Http\Controllers;

use App\Billing\PixelforgePricing;
use App\Enums\GenerationStatus;
use App\Http\Requests\StoreGenerationRequest;
use App\Models\Generation;
use App\Services\Credits\InsufficientCreditsException;
use App\Services\Generations\GenerationService;
use App\Services\Pixelforge\PixelforgeException;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GenerationController extends Controller
{
    public function index(Request $request, GenerationService $generationService): Response
    {
        $user = $request->user();

        $generations = Generation::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(50)
            ->get();

        $open = $generations->filter(
            fn (Generation $g) => ! $g->status->isTerminal() && $g->pixelforge_id
        );

        foreach ($open->take(5) as $generation) {
            $generationService->refreshFromProvider($generation);
        }

        $generations = Generation::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(50)
            ->get()
            ->map->toInertiaArray();

        return Inertia::render('Generations/Index', [
            'generations' => $generations,
            'credit_balance' => $user->credit_balance,
            'credit_balance_display' => Money::formatDisplay($user->credit_balance),
        ]);
    }

    public function create(Request $request, PixelforgePricing $pricing): Response
    {
        $user = $request->user();
        $pricingData = $pricing->pricing();

        return Inertia::render('Generations/Create', [
            'credit_balance' => $user->credit_balance,
            'credit_balance_display' => Money::formatDisplay($user->credit_balance),
            'sizes' => ['1024x1024', '1536x1024', '1024x1536'],
            'qualities' => ['low', 'medium', 'high'],
            'pricing' => [
                'rates' => $pricingData['rates'],
                'tokens' => $pricingData['tokens'],
                'markup' => 1.25,
            ],
        ]);
    }

    public function estimate(Request $request, PixelforgePricing $pricing)
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:4000'],
            'size' => ['required', 'in:1024x1024,1536x1024,1024x1536'],
            'quality' => ['required', 'in:low,medium,high'],
            'reference_images' => ['nullable', 'array', 'max:4'],
            'reference_images.*' => ['nullable', 'url', 'max:2048'],
        ]);

        $refs = array_values(array_filter($validated['reference_images'] ?? []));
        $estimate = $pricing->estimate(
            $validated['prompt'],
            $validated['size'],
            $validated['quality'],
            $refs,
        );

        return response()->json([
            'provider_cost' => $estimate['provider_cost'],
            'provider_cost_display' => Money::formatDisplay($estimate['provider_cost']),
            'user_cost' => $estimate['user_cost'],
            'user_cost_display' => Money::formatDisplay($estimate['user_cost']),
            'can_afford' => $request->user()->credit_balance >= $estimate['user_cost'],
        ]);
    }

    public function store(StoreGenerationRequest $request, GenerationService $generations): RedirectResponse
    {
        try {
            $generation = $generations->create($request->user(), $request->validatedPayload());
        } catch (InsufficientCreditsException $e) {
            return back()->withErrors(['prompt' => $e->getMessage()]);
        } catch (PixelforgeException $e) {
            return back()->withErrors(['prompt' => $e->userMessage()]);
        }

        return redirect()
            ->route('generations.index')
            ->with('success', 'Generation queued. Status will update as Pixelforge processes it.');
    }

    public function show(Request $request, Generation $generation, GenerationService $generationService): Response
    {
        abort_unless($generation->user_id === $request->user()->id, 404);

        if (! $generation->status->isTerminal() && $generation->pixelforge_id) {
            $generationService->refreshFromProvider($generation);
            $generation->refresh();
        }

        return Inertia::render('Generations/Show', [
            'generation' => $generation->toInertiaArray(),
            'credit_balance' => $request->user()->credit_balance,
            'credit_balance_display' => Money::formatDisplay($request->user()->credit_balance),
        ]);
    }
}
