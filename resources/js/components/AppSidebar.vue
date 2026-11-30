<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Coins, History, ImagePlus, Shield } from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

const page = usePage();

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Generate',
            href: '/generations/create',
            icon: ImagePlus,
        },
        {
            title: 'History',
            href: '/generations',
            icon: History,
        },
        {
            title: 'Credits',
            href: '/credits',
            icon: Coins,
        },
    ];

    if ((page.props.auth as { user?: { is_admin?: boolean } })?.user?.is_admin) {
        items.push({
            title: 'Admin',
            href: '/admin',
            icon: Shield,
        });
    }

    return items;
});

const footerNavItems: NavItem[] = [];

const balanceDisplay = computed(() => {
    const user = page.props.auth?.user as
        | { credit_balance_display?: string }
        | null
        | undefined;

    return user?.credit_balance_display ?? null;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/generations/create">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <p
                v-if="balanceDisplay"
                class="text-muted-foreground group-data-[collapsible=icon]:hidden px-2 pb-1 text-xs"
            >
                Balance
                <span class="text-foreground font-medium tabular-nums">{{ balanceDisplay }}</span>
            </p>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter v-if="footerNavItems.length" :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
