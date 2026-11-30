<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();

const balanceDisplay = computed(() => {
    const user = page.props.auth?.user as
        | { credit_balance_display?: string }
        | null
        | undefined;

    return user?.credit_balance_display ?? null;
});
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <Link
            v-if="balanceDisplay"
            href="/credits"
            class="text-muted-foreground hover:text-foreground shrink-0 text-sm transition-colors"
        >
            Balance
            <span class="text-foreground ml-1.5 font-medium tabular-nums">{{
                balanceDisplay
            }}</span>
        </Link>
    </header>
</template>
