<script setup lang="ts">
// The watch room page: the HTML5 video player streaming from Laravel, the members list, the copyable invite link, and host-only playback/end buttons.

import { Head, useForm } from '@inertiajs/vue3';
import { Copy, Play, Square } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type {
    MovieSummary,
    RoomMemberSummary,
    RoomMessage,
    RoomSummary,
} from '@/types';

const props = defineProps<{
    room: RoomSummary;
    movie: MovieSummary;
    members: RoomMemberSummary[];
    isHost: boolean;
    shareUrl: string | null;
    streamUrl: string | null;
    // Chat history from the backend (RoomMessageController stores new ones).
    // The chat sidebar UI is the next frontend ticket (#11).
    messages: RoomMessage[];
}>();

// A ref pointing at the <video> element in the template below (ref="videoEl").
// We need it so the host's buttons can actually start/stop the real video.
const videoEl = ref<HTMLVideoElement | null>(null);

// useForm gives us { data, errors, processing, patch(), post() }.
// This one sends the host's playback choice to Laravel (PATCH /rooms/{code}/playback).
const playbackForm = useForm({
    action: 'play',
    position: props.room.position_seconds,
});
const endForm = useForm({});

function sendPlayback(action: 'play' | 'pause'): void {
    const video = videoEl.value;

    if (video) {
        if (action === 'play') {
            // .play() returns a Promise which can reject (e.g. autoplay rules),
            // so we catch and ignore that to avoid console noise.
            void video.play().catch(() => undefined);
        } else {
            video.pause();
        }
    }

    // Save the real current time so the database reflects where the video is.
    // (Broadcasting this to every member in real time is the next phase.)
    playbackForm.action = action;
    playbackForm.position = video
        ? Math.floor(video.currentTime)
        : props.room.position_seconds;
    playbackForm.patch(`/rooms/${props.room.code}/playback`, {
        preserveScroll: true,
    });
}

function endRoom(): void {
    endForm.post(`/rooms/${props.room.code}/end`);
}

async function copyInvite(): Promise<void> {
    if (!props.shareUrl) {
        return;
    }

    await navigator.clipboard.writeText(props.shareUrl);
    toast.success('Invite link copied');
}
</script>

<template>
    <Head :title="room.name ?? movie.title" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-semibold tracking-tight">
                {{ room.name ?? movie.title }}
            </h1>
            <Badge variant="secondary">{{ room.code }}</Badge>
            <Badge variant="outline">{{ room.kind }}</Badge>
            <Badge>{{ room.status }}</Badge>
        </div>

        <p
            v-if="room.status === 'ended'"
            class="rounded-lg border bg-muted p-4 text-sm"
        >
            This session has ended.
        </p>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="flex flex-col gap-4 lg:col-span-2">
                <div class="overflow-hidden rounded-xl border bg-black">
                    <video
                        v-if="streamUrl"
                        ref="videoEl"
                        :src="streamUrl"
                        controls
                        playsinline
                        preload="metadata"
                        class="aspect-video w-full bg-black"
                    />
                    <div
                        v-else
                        class="flex aspect-video items-center justify-center text-sm text-muted-foreground"
                    >
                        Video is still processing…
                    </div>
                </div>

                <div
                    v-if="isHost && room.status !== 'ended'"
                    class="flex flex-wrap gap-2"
                >
                    <Button
                        :disabled="playbackForm.processing"
                        @click="sendPlayback('play')"
                    >
                        <Play class="size-4" /> Play
                    </Button>
                    <Button
                        variant="secondary"
                        :disabled="playbackForm.processing"
                        @click="sendPlayback('pause')"
                    >
                        Pause
                    </Button>
                    <Button
                        variant="destructive"
                        :disabled="endForm.processing"
                        @click="endRoom"
                    >
                        <Square class="size-4" /> End session
                    </Button>
                </div>
                <p
                    v-else-if="room.status !== 'ended'"
                    class="text-sm text-muted-foreground"
                >
                    Only the host controls playback — sync between members is
                    coming next.
                </p>
            </div>

            <div class="flex flex-col gap-4">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">
                            Watching ({{ members.length }})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ul class="space-y-1 text-sm">
                            <li
                                v-for="member in members"
                                :key="member.id"
                                class="flex items-center justify-between gap-2"
                            >
                                <span>{{ member.name }}</span>
                                <Badge
                                    v-if="member.role === 'host'"
                                    variant="outline"
                                >
                                    Host
                                </Badge>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <Card v-if="shareUrl">
                    <CardHeader>
                        <CardTitle class="text-base">Invite friends</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p
                            class="font-mono text-xs break-all text-muted-foreground"
                        >
                            {{ shareUrl }}
                        </p>
                        <Button
                            variant="secondary"
                            size="sm"
                            @click="copyInvite"
                        >
                            <Copy class="size-4" /> Copy invite link
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
