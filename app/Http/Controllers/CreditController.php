<?php

namespace App\Http\Controllers;

use App\Services\Credits\CreditService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CreditController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $transactions = $user->creditTransactions()
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn ($tx) => [
                'id' => $tx->id,
                'amount' => $tx->amount,
                'amount_display' => Money::formatDisplay($tx->amount),
                'type' => $tx->type->value,
                'balance_after' => $tx->balance_after,
                'balance_after_display' => Money::formatBalance($tx->balance_after),
                'description' => $tx->description,
                'generation_id' => $tx->generation_id,
                'created_at' => $tx->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Credits/Index', [
            'credit_balance' => $user->credit_balance,
            'credit_balance_display' => Money::formatBalance($user->credit_balance),
            'packs' => collect(CreditService::PACKS)->map(fn ($nano, $dollars) => [
                'dollars' => (int) $dollars,
                'amount' => $nano,
                'display' => Money::formatDisplay($nano, 0),
            ])->values(),
            'transactions' => $transactions,
        ]);
    }

    public function purchase(Request $request, CreditService $credits): RedirectResponse
    {
        $validated = $request->validate([
            'dollars' => ['required', 'integer', 'in:5,10,25'],
        ]);

        $credits->purchase($request->user(), (int) $validated['dollars']);

        return back()->with('success', 'Credits added to your balance.');
    }
}
