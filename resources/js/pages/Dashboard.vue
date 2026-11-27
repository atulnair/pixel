<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage();
const balance = computed(
    () => (page.props.auth as { user?: { credit_balance_display?: string } })?.user?.credit_balance_display ?? '—',
);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Pixel</h1>
            <p class="text-muted-foreground mt-1 text-sm">
                Generate images via Pixelforge. You pay provider cost + 25%. Failed generations are free.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-lg border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                <div class="text-muted-foreground text-sm">Credit balance</div>
                <div class="mt-1 text-2xl font-semibold">{{ balance }}</div>
            </div>
            <div class="rounded-lg border border-sidebar-border/70 p-4 dark:border-sidebar-border sm:col-span-2">
                <div class="text-sm font-medium">Quick actions</div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <Button as-child>
                        <Link href="/generations/create">Generate image</Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link href="/generations">History</Link>
                    </Button>
                    <Button variant="outline" as-child>
                        <Link href="/credits">Buy credits</Link>
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
