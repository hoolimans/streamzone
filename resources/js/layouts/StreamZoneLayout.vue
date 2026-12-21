<script setup lang="ts">
// The frame for every logged-in user page (hub, account, MovieNight). The header is the single navigation for the whole user side: logo/Home → /dashboard, Catalog → /movies, Start a night → /movies/upload, Account and Log out.

import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Clapperboard,
    House,
    LogOut,
    Settings,
    Upload,
    Users,
} from '@lucide/vue';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { computed } from 'vue';
import StreamZoneLogo from '@/components/brand/StreamZoneLogo.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const page = usePage();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const user = computed(() => page.props.auth.user);

type NavItem = {
    title: string;
    href: string;
    icon: typeof House;
    isActive: () => boolean;
};

// The single navigation for every logged-in user page. Each item knows how to
// decide whether it's the "active" tab (so it gets highlighted).
// The logo (and "Home") always lead back to /dashboard — the StreamZone hub.
const navItems: NavItem[] = [
    {
        title: 'Home',
        href: '/dashboard',
        icon: House,
        isActive: () => isCurrentUrl('/dashboard'),
    },
    {
        title: 'Catalog',
        href: '/movies',
        icon: Clapperboard,
        isActive: () =>
            (isCurrentOrParentUrl('/movies') &&
                !isCurrentOrParentUrl('/movies/upload')) ||
            isCurrentOrParentUrl('/rooms'),
    },
    {
        title: 'Start a night',
        href: '/movies/upload',
        icon: Upload,
        isActive: () => isCurrentOrParentUrl('/movies/upload'),
    },
    {
        title: 'Friends',
        href: '/friends',
        icon: Users,
        isActive: () => isCurrentOrParentUrl('/friends'),
    },
];

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <div class="flex min-h-svh flex-col bg-background text-foreground">
        <header
            class="sticky top-0 z-10 border-b border-border/60 bg-background/90 backdrop-blur"
        >
            <div
                class="mx-auto flex min-h-16 w-full max-w-6xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-2"
            >
                <Link
                    href="/dashboard"
                    aria-label="StreamZone home"
                    class="shrink-0"
                >
                    <StreamZoneLogo />
                </Link>

                <nav class="flex items-center gap-1 text-sm">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-medium transition-colors"
                        :class="
                            item.isActive()
                                ? 'bg-muted text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-current="item.isActive() ? 'page' : undefined"
                    >
                        <component :is="item.icon" class="size-4" />
                        {{ item.title }}
                    </Link>
                </nav>

                <div class="ml-auto flex items-center gap-1 text-sm">
                    <span class="mr-2 hidden text-muted-foreground lg:inline">
                        {{ user?.name }}
                    </span>
                    <Button
                        as-child
                        variant="ghost"
                        size="sm"
                        :class="
                            isCurrentOrParentUrl('/settings') ? 'bg-muted' : ''
                        "
                    >
                        <Link href="/settings/profile">
                            <Settings class="size-4" />
                            <span class="hidden sm:inline">Account</span>
                        </Link>
                    </Button>
                    <Button variant="ghost" size="sm" @click="logout">
                        <LogOut class="size-4" />
                        <span class="hidden sm:inline">Log out</span>
                    </Button>
                </div>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col">
            <slot />
        </main>

        <Toaster />
    </div>
</template>
