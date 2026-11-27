<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

type Generation = {
    id: number;
    prompt: string;
    size: string;
    quality: string;
    status: string;
    image_url: string | null;
    estimated_cost_display: string;
    actual_cost_display: string | null;
    error_message: string | null;
    created_at: string | null;
};

const props = defineProps<{
    generations: Generation[];
    credit_balance: number;
    credit_balance_display: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'History', href: '/generations' },
        ],
    },
});

let timer: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    const hasOpen = props.generations.some((g) =>
        ['pending_submit', 'queued', 'processing'].includes(g.status),
    );
    if (hasOpen) {
        timer = setInterval(() => {
            router.reload({ only: ['generations', 'credit_balance', 'credit_balance_display'] });
        }, 3000);
    }
});

onUnmounted(() => {
    if (timer) {
        clearInterval(timer);
    }
});

function statusVariant(status: string) {
    switch (status) {
        case 'succeeded':
            return 'default';
        case 'failed':
            return 'destructive';
        case 'processing':
            return 'secondary';
        default:
            return 'outline';
    }
}
</script>

<template>
    <Head title="Generation history" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Your generations"
                description="Live status, estimated vs actual cost, and images when ready."
            />
            <div class="flex items-center gap-3">
                <div class="rounded-lg border border-sidebar-border/70 px-4 py-3 text-sm dark:border-sidebar-border">
                    <div class="text-muted-foreground">Balance</div>
                    <div class="font-medium">{{ credit_balance_display }}</div>
                </div>
                <Button as-child>
                    <Link href="/generations/create">New generation</Link>
                </Button>
            </div>
        </div>

        <div v-if="generations.length === 0" class="text-muted-foreground text-sm">
            No generations yet.
            <Link href="/generations/create" class="underline">Create one</Link>.
        </div>

        <div class="grid gap-4">
            <article
                v-for="generation in generations"
                :key="generation.id"
                class="grid gap-4 border-b border-sidebar-border/70 py-4 last:border-0 md:grid-cols-[160px_1fr] dark:border-sidebar-border"
            >
                <div class="bg-muted flex aspect-square items-center justify-center overflow-hidden rounded-md">
                    <img
                        v-if="generation.image_url && generation.status === 'succeeded'"
                        :src="generation.image_url"
                        :alt="generation.prompt"
                        class="h-full w-full object-cover"
                    />
                    <span v-else class="text-muted-foreground px-2 text-center text-xs">
                        {{ generation.status }}
                    </span>
                </div>
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge :variant="statusVariant(generation.status)">
                            {{ generation.status }}
                        </Badge>
                        <span class="text-muted-foreground text-xs">
                            {{ generation.size }} · {{ generation.quality }}
                        </span>
                    </div>
                    <p class="line-clamp-2 text-sm">{{ generation.prompt }}</p>
                    <div class="text-muted-foreground flex flex-wrap gap-4 text-sm">
                        <span>Est. {{ generation.estimated_cost_display }}</span>
                        <span>
                            Actual
                            {{
                                generation.actual_cost_display ??
                                (generation.status === 'failed' ? '$0.000000' : '—')
                            }}
                        </span>
                    </div>
                    <p v-if="generation.error_message" class="text-destructive text-sm">
                        {{ generation.error_message }}
                    </p>
                    <div>
                        <Link
                            :href="`/generations/${generation.id}`"
                            class="text-sm underline"
                        >
                            Details
                        </Link>
                    </div>
                </div>
            </article>
        </div>
    </div>
</template>
