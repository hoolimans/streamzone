<script setup lang="ts">
// The MovieNight catalog: official public movies as cards with a hover-to-play muted preview video, duration badge, title, meta and an Open button.

import { Head, Link } from '@inertiajs/vue3';
import { Film, Play, Upload } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { MovieSummary, Paginated } from '@/types';

defineProps<{
    movies: Paginated<MovieSummary>;
}>();

function formatDuration(seconds: number | null): string {
    if (!seconds) {
        return '';
    }

    if (seconds < 60) {
        return `${seconds}s`;
    }

    const minutes = Math.floor(seconds / 60);
    const rest = seconds % 60;

    return rest > 0 ? `${minutes}m ${rest}s` : `${minutes}m`;
}

// Catalog card previews: at rest the browser shows the video's first frame
// (preload="metadata"). When the mouse enters the card we play it muted on a
// loop; when the mouse leaves we pause and rewind so it starts fresh next time.
function playPreview(event: MouseEvent): void {
    const video = event.currentTarget;

    if (video instanceof HTMLVideoElement) {
        void video.play().catch(() => undefined);
    }
}

function resetPreview(event: MouseEvent): void {
    const video = event.currentTarget;

    if (video instanceof HTMLVideoElement) {
        video.pause();
        video.currentTime = 0;
    }
}
</script>

<template>
    <Head title="MovieNight" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                title="MovieNight"
                description="Watch movies together, in sync, from anywhere."
            />
            <Button as-child>
                <Link href="/movies/upload">
                    <Upload class="size-4" /> Upload &amp; start a night
                </Link>
            </Button>
        </div>

        <p
            v-if="movies.data.length === 0"
            class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground"
        >
            The library is empty. Official movies uploaded by admins will show
            up here.
        </p>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card
                v-for="movie in movies.data"
                :key="movie.id"
                class="gap-0 overflow-hidden pt-0"
            >
                <!-- Media area: clicking anywhere here opens the movie detail page.
                     `group` lets the play icon react to hovering the whole card. -->
                <Link
                    :href="`/movies/${movie.slug}`"
                    class="group relative block aspect-video overflow-hidden bg-zinc-900"
                >
                    <video
                        v-if="movie.preview_url"
                        :src="movie.preview_url"
                        muted
                        loop
                        playsinline
                        preload="metadata"
                        class="h-full w-full object-cover"
                        @mouseenter="playPreview"
                        @mouseleave="resetPreview"
                    />
                    <img
                        v-else-if="movie.poster_path"
                        :src="`/storage/${movie.poster_path}`"
                        :alt="movie.title"
                        class="h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center bg-gradient-to-br from-emerald-500/20 via-zinc-900/5 to-sky-500/20"
                    >
                        <Film class="size-10 text-muted-foreground/50" />
                    </div>

                    <span
                        v-if="movie.duration_seconds"
                        class="absolute right-2 bottom-2 rounded bg-black/75 px-1.5 py-0.5 text-[11px] font-medium text-white"
                    >
                        {{ formatDuration(movie.duration_seconds) }}
                    </span>

                    <span
                        class="pointer-events-none absolute inset-0 flex items-center justify-center opacity-0 transition-opacity group-hover:opacity-100"
                    >
                        <span
                            class="flex size-11 items-center justify-center rounded-full bg-black/60 text-white"
                        >
                            <Play class="size-5 translate-x-0.5" />
                        </span>
                    </span>
                </Link>

                <CardHeader class="px-6 pt-4">
                    <CardTitle class="text-base">{{ movie.title }}</CardTitle>
                </CardHeader>
                <CardContent class="mt-3 space-y-3 px-6">
                    <p class="text-xs text-muted-foreground">
                        {{
                            [movie.year, movie.genre]
                                .filter(Boolean)
                                .join(' · ')
                        }}
                    </p>
                    <p
                        v-if="movie.synopsis"
                        class="line-clamp-2 text-sm text-muted-foreground"
                    >
                        {{ movie.synopsis }}
                    </p>
                    <Button as-child size="sm" variant="secondary">
                        <Link :href="`/movies/${movie.slug}`">Open</Link>
                    </Button>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
