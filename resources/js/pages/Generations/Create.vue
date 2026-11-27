<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type Pricing = {
    rates: Record<string, string>;
    tokens: {
        characters_per_text_token: number;
        text_token_variance: number;
        per_reference_image: number;
        output: Record<string, Record<string, number>>;
        reasoning: Record<string, { min: number; max: number }>;
    };
    markup: number;
};

const props = defineProps<{
    credit_balance: number;
    credit_balance_display: string;
    sizes: string[];
    qualities: string[];
    pricing: Pricing;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Generate', href: '/generations/create' },
        ],
    },
});

const form = useForm({
    prompt: '',
    size: '1024x1024',
    quality: 'medium',
    reference_images: [''] as string[],
});

const estimateDisplay = ref<string | null>(null);
const providerDisplay = ref<string | null>(null);
const canAfford = ref(true);
const estimating = ref(false);
let estimateTimer: ReturnType<typeof setTimeout> | null = null;

function formatNanodollars(nano: number): string {
    const dollars = nano / 1_000_000_000;
    return `$${dollars.toFixed(6)}`;
}

function localEstimate(): { user: number; provider: number } {
    const chars = [...form.prompt].length;
    const textEst = Math.ceil(chars / props.pricing.tokens.characters_per_text_token);
    const maxText = Math.ceil(textEst * (1 + props.pricing.tokens.text_token_variance));
    const refs = form.reference_images.filter((u) => u.trim() !== '');
    const imageTokens = refs.length * props.pricing.tokens.per_reference_image;
    const outputTokens = props.pricing.tokens.output[form.quality]?.[form.size] ?? 0;
    const reasoningMax = props.pricing.tokens.reasoning[form.quality]?.max ?? 0;

    const rate = (key: string) => BigInt(Math.round(parseFloat(props.pricing.rates[key] || '0') * 1_000_000_000));
    const cost = (tokens: number, rateNano: bigint) => Number((BigInt(tokens) * rateNano) / 1_000_000n);

    const provider =
        cost(maxText, rate('input_text_tokens')) +
        cost(imageTokens, rate('input_image_tokens')) +
        cost(outputTokens, rate('output_tokens')) +
        cost(reasoningMax, rate('reasoning_tokens'));

    const user = Math.floor((provider * 5) / 4);

    return { user, provider };
}

async function refreshEstimate() {
    if (!form.prompt.trim()) {
        estimateDisplay.value = null;
        providerDisplay.value = null;
        canAfford.value = true;
        return;
    }

    const local = localEstimate();
    estimateDisplay.value = formatNanodollars(local.user);
    providerDisplay.value = formatNanodollars(local.provider);
    canAfford.value = props.credit_balance >= local.user;

    estimating.value = true;
    try {
        const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content;
        const res = await fetch('/generations/estimate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf || '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                prompt: form.prompt,
                size: form.size,
                quality: form.quality,
                reference_images: form.reference_images.filter((u) => u.trim() !== ''),
            }),
        });
        if (res.ok) {
            const data = await res.json();
            estimateDisplay.value = data.user_cost_display;
            providerDisplay.value = data.provider_cost_display;
            canAfford.value = data.can_afford;
        }
    } finally {
        estimating.value = false;
    }
}

function scheduleEstimate() {
    if (estimateTimer) {
        clearTimeout(estimateTimer);
    }
    estimateTimer = setTimeout(() => {
        void refreshEstimate();
    }, 300);
}

watch(
    () => [form.prompt, form.size, form.quality, ...form.reference_images],
    () => scheduleEstimate(),
);

function addReference() {
    if (form.reference_images.length < 4) {
        form.reference_images.push('');
    }
}

function removeReference(index: number) {
    form.reference_images.splice(index, 1);
    if (form.reference_images.length === 0) {
        form.reference_images.push('');
    }
}

const submitDisabled = computed(
    () => form.processing || !form.prompt.trim() || !canAfford.value,
);

function submit() {
    form
        .transform((data) => ({
            ...data,
            reference_images: data.reference_images.filter((u) => u.trim() !== ''),
        }))
        .post('/generations');
}
</script>

<template>
    <Head title="Generate image" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Generate an image"
                description="Write a prompt, pick size and quality. We show a worst-case estimate (Pixelforge cost + 25%) before you submit."
            />
            <div class="rounded-lg border border-sidebar-border/70 px-4 py-3 text-sm dark:border-sidebar-border">
                <div class="text-muted-foreground">Balance</div>
                <div class="text-lg font-medium">{{ credit_balance_display }}</div>
            </div>
        </div>

        <form class="mx-auto flex w-full max-w-2xl flex-col gap-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="prompt">Prompt</Label>
                <textarea
                    id="prompt"
                    v-model="form.prompt"
                    rows="5"
                    maxlength="4000"
                    placeholder="A lighthouse on a cliff at dawn, oil painting"
                    required
                    class="border-input bg-background placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 w-full rounded-md border px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px]"
                />
                <InputError :message="form.errors.prompt" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="size">Size</Label>
                    <select
                        id="size"
                        v-model="form.size"
                        class="border-input bg-background h-9 rounded-md border px-3 text-sm"
                    >
                        <option v-for="s in sizes" :key="s" :value="s">{{ s }}</option>
                    </select>
                </div>
                <div class="grid gap-2">
                    <Label for="quality">Quality</Label>
                    <select
                        id="quality"
                        v-model="form.quality"
                        class="border-input bg-background h-9 rounded-md border px-3 text-sm"
                    >
                        <option v-for="q in qualities" :key="q" :value="q">{{ q }}</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-3">
                <div class="flex items-center justify-between">
                    <Label>Reference image URLs (optional, max 4)</Label>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="form.reference_images.length >= 4"
                        @click="addReference"
                    >
                        Add URL
                    </Button>
                </div>
                <div
                    v-for="(_, index) in form.reference_images"
                    :key="index"
                    class="flex gap-2"
                >
                    <Input
                        v-model="form.reference_images[index]"
                        type="url"
                        placeholder="https://example.com/style.png"
                    />
                    <Button type="button" variant="ghost" size="sm" @click="removeReference(index)">
                        Remove
                    </Button>
                </div>
            </div>

            <div class="rounded-lg border border-sidebar-border/70 bg-muted/30 p-4 dark:border-sidebar-border">
                <div class="text-sm text-muted-foreground">Estimated cost (max)</div>
                <div class="mt-1 text-2xl font-semibold tracking-tight">
                    {{ estimateDisplay ?? '—' }}
                </div>
                <p class="mt-2 text-sm text-muted-foreground">
                    Provider estimate
                    <span class="font-medium text-foreground">{{ providerDisplay ?? '—' }}</span>
                    + 25% markup. Actual cost is set when the generation succeeds; failures are free.
                </p>
                <p v-if="!canAfford && form.prompt.trim()" class="mt-2 text-sm text-destructive">
                    Not enough credits. Buy more before generating.
                </p>
            </div>

            <div class="flex gap-3">
                <Button type="submit" :disabled="submitDisabled">
                    {{ form.processing ? 'Submitting…' : 'Generate' }}
                </Button>
                <Button type="button" variant="outline" as-child>
                    <a href="/credits">Buy credits</a>
                </Button>
            </div>
        </form>
    </div>
</template>
