<script setup lang="ts">
// The StreamZone hub — the logged-in home page. It showcases modules as cards: MovieNight is live; Live Matches and Friends & Community are "coming soon".

import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Clapperboard,
    Clock,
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
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

const page = usePage();
const user = computed(() => page.props.auth.user);
const firstName = computed(() => user.value?.name?.split(' ')[0] ?? 'there');
</script>

<template>
    <Head title="StreamZone" />

    <div class="flex h-full flex-1 flex-col gap-8 p-4 md:p-6">
        <div class="space-y-1">
            <p
                class="text-xs font-semibold tracking-widest text-emerald-600 uppercase dark:text-emerald-400"
            >
                StreamZone
            </p>
            <h1 class="text-2xl font-semibold tracking-tight">
                Hey {{ firstName }}, what are we watching?
            </h1>
            <p class="text-sm text-muted-foreground">
                Live sports and watch-together nights — all in one place. Pick a
                module to get started.
            </p>
        </div>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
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
                        room, invite friends and watch together in perfect sync.
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex-1" />
                <CardFooter class="flex gap-2">
                    <Button as-child class="flex-1">
                        <Link href="/movies">
                            Open catalog <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button as-child variant="outline" class="flex-1">
                        <Link href="/movies/upload">
                            <Upload class="size-4" /> Start a night
                        </Link>
                    </Button>
                </CardFooter>
            </Card>

            <Card class="flex flex-col opacity-75">
                <CardHeader>
                    <div class="mb-2 flex items-center justify-between">
                        <span
                            class="flex size-10 items-center justify-center rounded-lg bg-sky-500/10 text-sky-600 dark:text-sky-400"
                        >
                            <Radio class="size-5" />
                        </span>
                        <Badge variant="outline">Coming soon</Badge>
                    </div>
                    <CardTitle>Live Matches</CardTitle>
                    <CardDescription>
                        Follow live sports, see scores and where to watch
                        legally — with real-time match chat.
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex-1" />
                <CardFooter>
                    <Button variant="secondary" class="w-full" disabled>
                        <Clock class="size-4" /> In the works
                    </Button>
                </CardFooter>
            </Card>

            <Card class="flex flex-col">
                <CardHeader>
                    <div class="mb-2 flex items-center justify-between">
                        <span
                            class="flex size-10 items-center justify-center rounded-lg bg-violet-500/10 text-violet-600 dark:text-violet-400"
                        >
                            <Users class="size-5" />
                        </span>
                        <Badge>Available</Badge>
                    </div>
                    <CardTitle>Friends</CardTitle>
                    <CardDescription>
                        Find people, send friend requests and build your crew
                        for match days and movie nights.
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex-1" />
                <CardFooter>
                    <Button as-child variant="secondary" class="w-full">
                        <Link href="/friends">
                            Open Friends <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                </CardFooter>
            </Card>
        </section>
    </div>
</template>
