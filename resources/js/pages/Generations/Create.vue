<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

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
        breadcrumbs: [{ title: 'Generate', href: '/generations/create' }],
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

const charCount = computed(() => [...form.prompt].length);

function formatNanodollars(nano: number): string {
    return `$${(nano / 1_000_000_000).toFixed(6)}`;
}

function localEstimate(): { user: number; provider: number } {
    const chars = charCount.value;
    const textEst = Math.ceil(chars / props.pricing.tokens.characters_per_text_token);
    const maxText = Math.ceil(textEst * (1 + props.pricing.tokens.text_token_variance));
    const refs = form.reference_images.filter((u) => u.trim() !== '');
    const imageTokens = refs.length * props.pricing.tokens.per_reference_image;
    const outputTokens = props.pricing.tokens.output[form.quality]?.[form.size] ?? 0;
    const reasoningMax = props.pricing.tokens.reasoning[form.quality]?.max ?? 0;

    const rate = (key: string) =>
        BigInt(Math.round(parseFloat(props.pricing.rates[key] || '0') * 1_000_000_000));
    const cost = (tokens: number, rateNano: bigint) =>
        Number((BigInt(tokens) * rateNano) / 1_000_000n);

    const provider =
        cost(maxText, rate('input_text_tokens')) +
        cost(imageTokens, rate('input_image_tokens')) +
        cost(outputTokens, rate('output_tokens')) +
        cost(reasoningMax, rate('reasoning_tokens'));

    return { user: Math.floor((provider * 5) / 4), provider };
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
        const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)
            ?.content;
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
        .post('/generations', {
            onError: (errors) => {
                const message = errors.prompt || Object.values(errors)[0];
                if (message) {
                    toast.error(String(message));
                }
            },
        });
}
</script>

<template>
    <Head title="Generate" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Heading
            title="Generate an image"
            description="Write a prompt, choose size and quality. The estimate is a worst-case max (provider + 25%). Failures cost nothing."
        />

        <form class="mx-auto flex w-full max-w-2xl flex-col gap-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <div class="flex items-center justify-between gap-3">
                    <Label for="prompt">Prompt</Label>
                    <span class="text-muted-foreground text-xs tabular-nums">
                        {{ charCount }} / 4000
                    </span>
                </div>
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

            <div class="border-sidebar-border/70 bg-muted/30 space-y-3 rounded-lg border p-4 dark:border-sidebar-border">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <div class="text-muted-foreground text-xs uppercase tracking-wide">
                            You pay (max)
                        </div>
                        <div class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">
                            {{ estimateDisplay ?? '—' }}
                        </div>
                    </div>
                    <div>
                        <div class="text-muted-foreground text-xs uppercase tracking-wide">
                            Provider estimate
                        </div>
                        <div class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">
                            {{ providerDisplay ?? '—' }}
                        </div>
                    </div>
                </div>
                <p class="text-muted-foreground text-sm">
                    Provider + 25% markup. Final charge is set when the generation succeeds. Failed
                    generations are free and refund any hold.
                </p>
                <p v-if="!canAfford && form.prompt.trim()" class="text-destructive text-sm">
                    Not enough credits for this estimate.
                    <Link href="/credits" class="underline">Buy credits</Link>
                    before generating.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <Button type="submit" :disabled="submitDisabled">
                    {{ form.processing ? 'Submitting…' : 'Generate' }}
                </Button>
                <Button type="button" variant="outline" as-child>
                    <Link href="/credits">Buy credits</Link>
                </Button>
                <Button type="button" variant="ghost" as-child>
                    <Link href="/generations">History</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
