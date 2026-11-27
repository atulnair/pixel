<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

type Generation = {
    id: number;
    pixelforge_id: string | null;
    prompt: string;
    size: string;
    quality: string;
    reference_images: string[];
    status: string;
    image_url: string | null;
    estimated_cost_display: string;
    actual_cost_display: string | null;
    provider_cost_display: string | null;
    error_code: string | null;
    error_message: string | null;
    created_at: string | null;
    completed_at: string | null;
};

const props = defineProps<{
    generation: Generation;
    credit_balance_display: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'History', href: '/generations' },
            { title: 'Details', href: '/generations' },
        ],
    },
});

let timer: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    if (['pending_submit', 'queued', 'processing'].includes(props.generation.status)) {
        timer = setInterval(() => {
            router.reload({ only: ['generation', 'credit_balance_display'] });
        }, 3000);
    }
});

onUnmounted(() => {
    if (timer) {
        clearInterval(timer);
    }
});
</script>

<template>
    <Head :title="`Generation #${generation.id}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading :title="`Generation #${generation.id}`" :description="generation.pixelforge_id ?? 'Awaiting provider id'" />
            <Button variant="outline" as-child>
                <Link href="/generations">Back to history</Link>
            </Button>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="bg-muted flex min-h-64 items-center justify-center overflow-hidden rounded-lg">
                <img
                    v-if="generation.image_url && generation.status === 'succeeded'"
                    :src="generation.image_url"
                    :alt="generation.prompt"
                    class="max-h-[512px] w-full object-contain"
                />
                <span v-else class="text-muted-foreground text-sm">{{ generation.status }}</span>
            </div>

            <div class="space-y-4 text-sm">
                <div class="flex items-center gap-2">
                    <Badge>{{ generation.status }}</Badge>
                    <span class="text-muted-foreground">{{ generation.size }} · {{ generation.quality }}</span>
                </div>
                <p class="whitespace-pre-wrap">{{ generation.prompt }}</p>
                <dl class="grid grid-cols-2 gap-3">
                    <div>
                        <dt class="text-muted-foreground">Estimated</dt>
                        <dd class="font-medium">{{ generation.estimated_cost_display }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Actual (you)</dt>
                        <dd class="font-medium">
                            {{
                                generation.actual_cost_display ??
                                (generation.status === 'failed' ? '$0.000000' : '—')
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Provider cost</dt>
                        <dd class="font-medium">{{ generation.provider_cost_display ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Your balance</dt>
                        <dd class="font-medium">{{ credit_balance_display }}</dd>
                    </div>
                </dl>
                <p v-if="generation.error_message" class="text-destructive">
                    <span v-if="generation.error_code">[{{ generation.error_code }}] </span>
                    {{ generation.error_message }}
                </p>
                <div v-if="generation.reference_images?.length">
                    <div class="text-muted-foreground mb-1">Reference images</div>
                    <ul class="list-inside list-disc break-all">
                        <li v-for="url in generation.reference_images" :key="url">{{ url }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
