<x-filament-panels::page>
    <div class="space-y-8">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="text-sm text-gray-500">Credit spend (users charged)</div>
                <div class="mt-1 text-2xl font-semibold">{{ $this->totalCreditSpend }}</div>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="text-sm text-gray-500">Provider cost (Pixelforge)</div>
                <div class="mt-1 text-2xl font-semibold">{{ $this->totalProviderCost }}</div>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="text-sm text-gray-500">Profit</div>
                <div class="mt-1 text-2xl font-semibold">{{ $this->totalProfit }}</div>
            </div>
        </div>

        <div>
            <h2 class="mb-3 text-lg font-semibold">By UTC day</h2>
            <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 dark:border-white/10">
                        <tr>
                            <th class="px-4 py-2">Day (UTC)</th>
                            <th class="px-4 py-2">Gens</th>
                            <th class="px-4 py-2">Credit spend</th>
                            <th class="px-4 py-2">Provider</th>
                            <th class="px-4 py-2">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byDay as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="px-4 py-2">{{ $row['day'] }}</td>
                                <td class="px-4 py-2">{{ $row['generations'] }}</td>
                                <td class="px-4 py-2">{{ $row['credit_spend'] }}</td>
                                <td class="px-4 py-2">{{ $row['provider_cost'] }}</td>
                                <td class="px-4 py-2">{{ $row['profit'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-gray-500">No succeeded generations yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <h2 class="mb-3 text-lg font-semibold">By user</h2>
            <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 dark:border-white/10">
                        <tr>
                            <th class="px-4 py-2">User</th>
                            <th class="px-4 py-2">Gens</th>
                            <th class="px-4 py-2">Credit spend</th>
                            <th class="px-4 py-2">Provider</th>
                            <th class="px-4 py-2">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->byUser as $row)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="px-4 py-2">
                                    <div>{{ $row['name'] }}</div>
                                    <div class="text-xs text-gray-500">{{ $row['email'] }}</div>
                                </td>
                                <td class="px-4 py-2">{{ $row['generations'] }}</td>
                                <td class="px-4 py-2">{{ $row['credit_spend'] }}</td>
                                <td class="px-4 py-2">{{ $row['provider_cost'] }}</td>
                                <td class="px-4 py-2">{{ $row['profit'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-gray-500">No user spend yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <h2 class="mb-3 text-lg font-semibold">Pixelforge GET /v1/usage reconcile</h2>
            @if ($this->providerError)
                <p class="text-sm text-danger-600">{{ $this->providerError }}</p>
            @elseif ($this->providerUsage)
                <div class="mb-3 text-sm">
                    Range {{ $this->providerUsage['start_date'] }} → {{ $this->providerUsage['end_date'] }}:
                    provider total {{ $this->providerUsage['total_cost_display'] }}
                    ({{ $this->providerUsage['total_generations'] }} generations).
                    @if ($this->providerUsage['matches_local'])
                        <span class="font-medium text-success-600">Matches local provider_cost total.</span>
                    @else
                        <span class="font-medium text-warning-600">
                            Differs from local provider total {{ $this->totalProviderCost }} — check in-flight or failed webhook settlement.
                        </span>
                    @endif
                </div>
                <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 dark:border-white/10">
                            <tr>
                                <th class="px-4 py-2">Date</th>
                                <th class="px-4 py-2">Gens</th>
                                <th class="px-4 py-2">cost_usd</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->providerUsage['days'] as $day)
                                <tr class="border-b border-gray-100 dark:border-white/5">
                                    <td class="px-4 py-2">{{ $day['date'] }}</td>
                                    <td class="px-4 py-2">{{ $day['generations'] }}</td>
                                    <td class="px-4 py-2">{{ $day['cost_display'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
