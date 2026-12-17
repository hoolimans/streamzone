<script setup lang="ts">
// The public landing page — explains what StreamZone is (hero), showcases modules, and explains how a MovieNight works in three steps.

import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Clapperboard,
    MessageCircle,
    Play,
    Radio,
    Upload,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="StreamZone — Watch together" />

    <section class="relative overflow-hidden border-b border-border/60">
        <div
            class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_60%_at_50%_0%,rgba(16,185,129,0.16),transparent_70%)]"
        />
        <div
            class="relative mx-auto flex w-full max-w-6xl flex-col items-center px-4 py-20 text-center md:py-28"
        >
            <Badge variant="secondary" class="mb-5">
                <Radio class="size-3" /> Sports × Social
            </Badge>
            <h1
                class="max-w-3xl text-4xl font-bold tracking-tight text-balance sm:text-5xl md:text-6xl"
            >
                Never watch a game
                <span class="text-emerald-600 dark:text-emerald-400"
                    >alone.</span
                >
            </h1>
            <p
                class="mt-5 max-w-xl text-base text-pretty text-muted-foreground sm:text-lg"
            >
                StreamZone brings live sports, watch-together movie nights, and
                your friends into one place. One host, one screen, everyone in
                sync.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <template v-if="user">
                    <Button as-child size="lg">
                        <Link href="/dashboard">
                            Open StreamZone <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button as-child size="lg" variant="outline">
                        <Link href="/movies">
                            <Clapperboard class="size-4" /> MovieNight
                        </Link>
                    </Button>
                </template>
                <template v-else>
                    <Button as-child size="lg">
                        <Link href="/register">
                            Create your account <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button as-child size="lg" variant="outline">
                        <Link href="/login">Log in</Link>
                    </Button>
                </template>
            </div>
        </div>
    </section>

    <section class="mx-auto w-full max-w-6xl px-4 py-16">
        <div class="mb-8 space-y-1">
            <p
                class="text-xs font-semibold tracking-widest text-emerald-600 uppercase dark:text-emerald-400"
            >
                What's inside
            </p>
            <h2 class="text-2xl font-semibold tracking-tight">
                One home for match days and movie nights
            </h2>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <Card class="flex flex-col">
                <CardHeader>
                    <div class="mb-2 flex items-center justify-between">
                        <span
                            class="flex size-10 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                        >
                            <Clapperboard class="size-5" />
                        </span>
                        <Badge>Available</Badge>
                    </div>
                    <CardTitle>MovieNight</CardTitle>
                    <CardDescription>
                        Pick an official movie or upload your own video, open a
                        private room, invite friends, and watch together in
                        perfect sync — you control playback.
                    </CardDescription>
                </CardHeader>
                <CardContent class="mt-auto flex gap-2">
                    <Button as-child class="flex-1" variant="secondary">
                        <Link href="/movies">Browse catalog</Link>
                    </Button>
                    <Button as-child class="flex-1" variant="outline">
                        <Link href="/movies/upload">
                            <Upload class="size-4" /> Start a night
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <Card class="flex flex-col opacity-80">
                <CardHeader>
                    <div class="mb-2 flex items-center justify-between">
                        <span
                            class="flex size-10 items-center justify-center rounded-lg bg-sky-500/10 text-sky-600 dark:text-sky-400"
                        >
                            <Play class="size-5" />
                        </span>
                        <Badge variant="outline">Coming soon</Badge>
                    </div>
                    <CardTitle>Live Matches</CardTitle>
                    <CardDescription>
                        Follow live sports, check scores and where to watch, and
                        cheer with everyone in real-time match chat.
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card class="flex flex-col opacity-80">
                <CardHeader>
                    <div class="mb-2 flex items-center justify-between">
                        <span
                            class="flex size-10 items-center justify-center rounded-lg bg-violet-500/10 text-violet-600 dark:text-violet-400"
                        >
                            <Users class="size-5" />
                        </span>
                        <Badge variant="outline">Coming soon</Badge>
                    </div>
                    <CardTitle>Friends &amp; Community</CardTitle>
                    <CardDescription>
                        Add friends, see who's watching what, and hang out with
                        your crew around every match and movie night.
                    </CardDescription>
                </CardHeader>
            </Card>
        </div>
    </section>

    <section class="border-t border-border/60 bg-muted/30">
        <div class="mx-auto w-full max-w-6xl px-4 py-16">
            <div class="mb-8 flex items-center gap-2">
                <MessageCircle
                    class="size-5 text-emerald-600 dark:text-emerald-400"
                />
                <h2 class="text-2xl font-semibold tracking-tight">
                    How a MovieNight works
                </h2>
            </div>
            <ol class="grid gap-6 sm:grid-cols-3">
                <li class="space-y-1.5">
                    <span
                        class="text-sm font-semibold text-emerald-600 dark:text-emerald-400"
                        >01</span
                    >
                    <h3 class="font-medium">Sign up free</h3>
                    <p class="text-sm text-muted-foreground">
                        Create an account to join rooms, chat, and upload your
                        own videos.
                    </p>
                </li>
                <li class="space-y-1.5">
                    <span
                        class="text-sm font-semibold text-emerald-600 dark:text-emerald-400"
                        >02</span
                    >
                    <h3 class="font-medium">Open a room</h3>
                    <p class="text-sm text-muted-foreground">
                        Pick an official movie or upload a private video — you
                        become the host with a shareable invite link.
                    </p>
                </li>
                <li class="space-y-1.5">
                    <span
                        class="text-sm font-semibold text-emerald-600 dark:text-emerald-400"
                        >03</span
                    >
                    <h3 class="font-medium">Press play together</h3>
                    <p class="text-sm text-muted-foreground">
                        Friends join from anywhere and watch in sync while you
                        control play, pause, and seek.
                    </p>
                </li>
            </ol>
        </div>
    </section>
</template>
