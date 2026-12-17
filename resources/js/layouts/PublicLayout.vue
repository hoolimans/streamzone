<script setup lang="ts">
// The frame for the public site: landing page and all auth screens. Has the StreamZone logo on the left and Log in / Get started (or Open StreamZone) on the right.

import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import StreamZoneLogo from '@/components/brand/StreamZoneLogo.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';

const page = usePage();
const user = computed(() => page.props.auth.user);
const year = new Date().getFullYear();
</script>

<template>
    <div class="flex min-h-svh flex-col bg-background text-foreground">
        <header
            class="sticky top-0 z-10 border-b border-border/60 bg-background/90 backdrop-blur"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-4"
            >
                <Link href="/" aria-label="StreamZone home">
                    <StreamZoneLogo />
                </Link>

                <nav class="flex items-center gap-2 text-sm">
                    <template v-if="user">
                        <Button as-child size="sm">
                            <Link href="/dashboard">Open StreamZone</Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button as-child variant="ghost" size="sm">
                            <Link href="/login">Log in</Link>
                        </Button>
                        <Button as-child size="sm">
                            <Link href="/register">Get started</Link>
                        </Button>
                    </template>
                </nav>
            </div>
        </header>

        <main class="flex flex-1 flex-col">
            <slot />
        </main>

        <footer class="border-t border-border/60">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-xs text-muted-foreground sm:flex-row"
            >
                <span>© {{ year }} StreamZone</span>
                <span>Live sports. Movie nights. Your crew.</span>
            </div>
        </footer>

        <Toaster />
    </div>
</template>
