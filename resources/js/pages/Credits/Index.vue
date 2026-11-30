<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';

type Pack = { dollars: number; amount: number; display: string };
type Tx = {
    id: number;
    amount_display: string;
    type: string;
    balance_after_display: string;
    description: string | null;
    created_at: string | null;
};

defineProps<{
    credit_balance: number;
    credit_balance_display: string;
    packs: Pack[];
    transactions: Tx[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Credits', href: '/credits' }],
    },
});

const form = useForm({ dollars: 5 });

function buy(dollars: number) {
    form.dollars = dollars;
    form.post('/credits/purchase');
}

function typeLabel(type: string): string {
    switch (type) {
        case 'purchase':
            return 'Purchase';
        case 'generation_hold':
            return 'Hold';
        case 'generation_charge':
            return 'Charge';
        case 'generation_refund':
            return 'Refund';
        default:
            return type;
    }
}
</script>

<template>
    <Head title="Credits" />

    <div class="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
        <Heading
            title="Credits"
            description="Credits are USD. Purchases here are fake — no real payment is taken."
        />

        <div>
            <div class="text-muted-foreground text-sm">Current balance</div>
            <div class="mt-1 text-4xl font-semibold tracking-tight tabular-nums">
                {{ credit_balance_display }}
            </div>
        </div>

        <div>
            <h3 class="mb-1 text-sm font-medium">Buy credits</h3>
            <p class="text-muted-foreground mb-4 text-sm">
                Add credits instantly. Generating holds the estimated max, then settles the actual
                charge when Pixelforge finishes.
            </p>
            <div class="flex flex-wrap gap-3">
                <Button
                    v-for="pack in packs"
                    :key="pack.dollars"
                    type="button"
                    variant="outline"
                    :disabled="form.processing"
                    @click="buy(pack.dollars)"
                >
                    Buy {{ pack.display }}
                </Button>
            </div>
        </div>

        <div>
            <div class="mb-3 flex items-center justify-between gap-3">
                <h3 class="text-sm font-medium">Ledger</h3>
                <Button variant="ghost" size="sm" as-child>
                    <Link href="/generations/create">Generate</Link>
                </Button>
            </div>
            <div v-if="transactions.length === 0" class="text-muted-foreground text-sm">
                No transactions yet.
            </div>
            <div
                v-else
                class="divide-sidebar-border/70 dark:divide-sidebar-border divide-y"
            >
                <div
                    v-for="tx in transactions"
                    :key="tx.id"
                    class="grid gap-1 py-3 text-sm sm:grid-cols-[7rem_1fr_auto_auto] sm:items-center sm:gap-4"
                >
                    <div class="font-medium">{{ typeLabel(tx.type) }}</div>
                    <div>
                        <div>{{ tx.description || typeLabel(tx.type) }}</div>
                        <div class="text-muted-foreground text-xs">{{ tx.created_at }}</div>
                    </div>
                    <div class="font-medium tabular-nums">{{ tx.amount_display }}</div>
                    <div class="text-muted-foreground tabular-nums">
                        bal {{ tx.balance_after_display }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
