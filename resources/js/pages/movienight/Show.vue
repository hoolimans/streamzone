<script setup lang="ts">
// The movie detail page: shows the movie info, a preview player (same stream as the card), and the "Start a MovieNight" button for official movies.

import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Film, Play } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { MovieDetail } from '@/types';

const props = defineProps<{
    movie: MovieDetail;
    can: { startRoom: boolean; update: boolean; delete: boolean };
}>();

const form = useForm({});

function startRoom(): void {
    form.post(`/movies/${props.movie.slug}/rooms`);
}
</script>

<template>
    <Head :title="movie.title" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4">
        <Button as-child variant="ghost" size="sm" class="w-fit">
            <Link href="/movies">
                <ArrowLeft class="size-4" /> Back to library
            </Link>
        </Button>

        <div class="flex flex-wrap items-center gap-3">
            <Heading :title="movie.title" />
            <Badge v-if="movie.visibility === 'private'" variant="secondary">
                Private upload
            </Badge>
            <Badge v-if="movie.status !== 'ready'" variant="outline">
                {{ movie.status }}
            </Badge>
        </div>

        <p class="text-sm text-muted-foreground">
            {{ [movie.year, movie.genre].filter(Boolean).join(' · ') }}
        </p>

        <p v-if="movie.synopsis" class="max-w-prose text-sm">
            {{ movie.synopsis }}
        </p>

        <div class="overflow-hidden rounded-xl border bg-black">
            <video
                v-if="movie.preview_url"
                :src="movie.preview_url"
                controls
                playsinline
                preload="metadata"
                class="aspect-video w-full bg-black"
            />
            <div
                v-else
                class="flex aspect-video flex-col items-center justify-center gap-2 bg-gradient-to-br from-emerald-500/15 via-background to-sky-500/15 text-sm text-muted-foreground"
            >
                <Film class="size-8 opacity-50" />
                Preview coming soon
            </div>
        </div>

        <div>
            <Button
                v-if="can.startRoom"
                :disabled="form.processing"
                @click="startRoom"
            >
                <Play class="size-4" /> Start a MovieNight
            </Button>
            <p
                v-else-if="movie.visibility === 'private'"
                class="text-sm text-muted-foreground"
            >
                Private uploads can only be watched in the owner's personal room
                via invite.
            </p>
        </div>
    </div>
</template>
