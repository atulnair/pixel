<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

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
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Credits', href: '/credits' },
        ],
    },
});

const form = useForm({ dollars: 5 });

function buy(dollars: number) {
    form.dollars = dollars;
    form.post('/credits/purchase');
}
</script>

<template>
    <Head title="Credits" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Heading
            title="Credits"
            description="Fake purchases — no real payment. Credits are USD stored exactly as nanodollars."
        />

        <div class="rounded-lg border border-sidebar-border/70 px-5 py-4 dark:border-sidebar-border">
            <div class="text-muted-foreground text-sm">Current balance</div>
            <div class="text-3xl font-semibold">{{ credit_balance_display }}</div>
        </div>

        <div>
            <h3 class="mb-3 text-sm font-medium">Buy credits</h3>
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
            <h3 class="mb-3 text-sm font-medium">Recent transactions</h3>
            <div v-if="transactions.length === 0" class="text-muted-foreground text-sm">
                No transactions yet.
            </div>
            <div class="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                <div
                    v-for="tx in transactions"
                    :key="tx.id"
                    class="grid gap-1 py-3 text-sm sm:grid-cols-[1fr_auto_auto]"
                >
                    <div>
                        <div class="font-medium">{{ tx.description || tx.type }}</div>
                        <div class="text-muted-foreground text-xs">{{ tx.created_at }}</div>
                    </div>
                    <div class="font-medium">{{ tx.amount_display }}</div>
                    <div class="text-muted-foreground">bal {{ tx.balance_after_display }}</div>
                </div>
            </div>
        </div>
    </div>
</template>
