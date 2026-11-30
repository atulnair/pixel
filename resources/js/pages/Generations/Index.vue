<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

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
        breadcrumbs: [{ title: 'History', href: '/generations' }],
    },
});

const openStatuses = ['pending_submit', 'queued', 'processing'];

const hasOpen = computed(() =>
    props.generations.some((g) => openStatuses.includes(g.status)),
);

let timer: ReturnType<typeof setInterval> | null = null;

function stopPolling() {
    if (timer) {
        clearInterval(timer);
        timer = null;
    }
}

function startPolling() {
    stopPolling();
    timer = setInterval(() => {
        router.reload({
            only: ['generations', 'credit_balance', 'credit_balance_display'],
        });
    }, 3000);
}

onMounted(() => {
    if (hasOpen.value) {
        startPolling();
    }
});

watch(hasOpen, (open) => {
    if (open) {
        startPolling();
    } else {
        stopPolling();
    }
});

onUnmounted(() => {
    stopPolling();
});

function statusLabel(status: string): string {
    switch (status) {
        case 'pending_submit':
            return 'Submitting';
        case 'queued':
            return 'Queued';
        case 'processing':
            return 'Processing';
        case 'succeeded':
            return 'Succeeded';
        case 'failed':
            return 'Failed';
        default:
            return status;
    }
}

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

function actualDisplay(generation: Generation): string {
    if (generation.actual_cost_display !== null) {
        return generation.actual_cost_display;
    }
    if (generation.status === 'failed') {
        return '$0.000000';
    }
    return '—';
}
</script>

<template>
    <Head title="History" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Your generations"
                description="Live status, estimated vs actual cost, and images when ready."
            />
            <Button as-child>
                <Link href="/generations/create">New generation</Link>
            </Button>
        </div>

        <div
            v-if="generations.length === 0"
            class="text-muted-foreground flex flex-col items-start gap-3 text-sm"
        >
            <p>No generations yet.</p>
            <Button as-child>
                <Link href="/generations/create">Generate your first image</Link>
            </Button>
        </div>

        <div v-else class="grid gap-0">
            <article
                v-for="generation in generations"
                :key="generation.id"
                class="border-sidebar-border/70 grid gap-4 border-b py-5 last:border-0 md:grid-cols-[140px_1fr] dark:border-sidebar-border"
            >
                <div
                    class="bg-muted flex aspect-square items-center justify-center overflow-hidden rounded-md"
                >
                    <img
                        v-if="generation.image_url && generation.status === 'succeeded'"
                        :src="generation.image_url"
                        :alt="generation.prompt"
                        class="h-full w-full object-cover"
                    />
                    <span v-else class="text-muted-foreground px-2 text-center text-xs">
                        {{ statusLabel(generation.status) }}
                    </span>
                </div>
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge :variant="statusVariant(generation.status)">
                            {{ statusLabel(generation.status) }}
                        </Badge>
                        <span class="text-muted-foreground text-xs">
                            {{ generation.size }} · {{ generation.quality }}
                        </span>
                    </div>
                    <p class="line-clamp-2 text-sm">{{ generation.prompt }}</p>
                    <div class="text-muted-foreground flex flex-wrap gap-x-4 gap-y-1 text-sm">
                        <span>
                            Est.
                            <span class="text-foreground tabular-nums">{{
                                generation.estimated_cost_display
                            }}</span>
                        </span>
                        <span>
                            Actual
                            <span class="text-foreground tabular-nums">{{
                                actualDisplay(generation)
                            }}</span>
                        </span>
                    </div>
                    <p v-if="generation.error_message" class="text-destructive text-sm">
                        {{ generation.error_message }}
                    </p>
                    <div>
                        <Link
                            :href="`/generations/${generation.id}`"
                            class="text-sm underline underline-offset-2"
                        >
                            Details
                        </Link>
                    </div>
                </div>
            </article>
        </div>
    </div>
</template>
