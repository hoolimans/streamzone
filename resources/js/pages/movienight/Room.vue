<script setup lang="ts">
// The watch room page:
// - HTML5 video player streaming from Laravel (host controls, guests follow)
// - Live playback sync over Reverb (PlaybackChanged / RoomEnded events)
// - Live chat sidebar (history from props + RoomMessagePosted events)
// - Presence: who's watching updates as people join/leave
// - Members list, copyable invite link, host-only end button

import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Copy, Play, Send, Square } from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import { toast } from 'vue-sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import InputError from '@/components/InputError.vue';
import { echo } from '@/lib/echo';
import type {
    MovieSummary,
    RoomMemberSummary,
    RoomMessage,
    RoomStatus,
    RoomSummary,
} from '@/types';

const props = defineProps<{
    room: RoomSummary;
    movie: MovieSummary;
    members: RoomMemberSummary[];
    isHost: boolean;
    shareUrl: string | null;
    streamUrl: string | null;
    messages: RoomMessage[];
}>();

const page = usePage();
const currentUserId = computed(() => page.props.auth.user.id);

const videoEl = ref<HTMLVideoElement | null>(null);
const chatBox = ref<HTMLDivElement | null>(null);

// ---------------------------------------------------------------------------
// Chat
// ---------------------------------------------------------------------------
const liveMessages = ref<RoomMessage[]>([...props.messages]);
const messageForm = useForm({ body: '' });

watch(
    () => props.messages,
    (incoming) => {
        liveMessages.value = [...incoming];
        void scrollChatToBottom();
    },
);

function appendMessage(message: RoomMessage): void {
    // The Inertia reload after posting and the broadcast event can both carry
    // the same message, so skip any id we already have.
    if (liveMessages.value.some((existing) => existing.id === message.id)) {
        return;
    }

    liveMessages.value = [...liveMessages.value, message];
    void scrollChatToBottom();
}

async function scrollChatToBottom(): Promise<void> {
    await nextTick();
    if (chatBox.value) {
        chatBox.value.scrollTop = chatBox.value.scrollHeight;
    }
}

function sendMessage(): void {
    const body = messageForm.body.trim();

    if (!body) {
        return;
    }

    messageForm.post(`/rooms/${props.room.code}/messages`, {
        preserveScroll: true,
        onSuccess: () => messageForm.reset('body'),
    });
}

function formatTime(iso: string | null): string {
    if (!iso) {
        return '';
    }

    return new Date(iso).toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit',
    });
}

// ---------------------------------------------------------------------------
// Members / presence
// ---------------------------------------------------------------------------
const liveMembers = ref<RoomMemberSummary[]>(sortMembers(props.members));

function sortMembers(list: RoomMemberSummary[]): RoomMemberSummary[] {
    return [...list].sort((a, b) => {
        if (a.role !== b.role) {
            return a.role === 'host' ? -1 : 1;
        }

        return a.name.localeCompare(b.name);
    });
}

// ---------------------------------------------------------------------------
// Playback state & host controls
// ---------------------------------------------------------------------------
const ended = ref(props.room.status === 'ended');
const playbackForm = useForm({
    action: 'play',
    position: props.room.position_seconds,
});
const endForm = useForm({});

type SyncedState = {
    isPlaying: boolean;
    position: number;
    stateUpdatedAt: number | null;
};

const syncedState = ref<SyncedState>({
    isPlaying: props.room.is_playing,
    position: props.room.position_seconds,
    stateUpdatedAt: props.room.state_updated_at
        ? Date.parse(props.room.state_updated_at)
        : null,
});

// Difference between the server clock and this browser's clock (ms). Events
// include `server_time` so guests can compute the right position even if
// their device clock is a few seconds off.
const serverOffsetMs = ref(0);

// Prevents the host's video events from firing while we set up the player.
const suppressVideoEvents = ref(false);

// True when the guest's browser blocked autoplay and we need a click first.
const needsUserPlay = ref(false);

watch(
    () => [
        props.room.is_playing,
        props.room.position_seconds,
        props.room.state_updated_at,
    ],
    () => {
        if (props.isHost) {
            syncedState.value = {
                isPlaying: props.room.is_playing,
                position: props.room.position_seconds,
                stateUpdatedAt: props.room.state_updated_at
                    ? Date.parse(props.room.state_updated_at)
                    : null,
            };
        }
    },
);

watch(
    () => props.room.status,
    (status) => {
        if (status === 'ended') {
            markEnded();
        }
    },
);

function expectedPosition(): number {
    const state = syncedState.value;

    if (!state.isPlaying || state.stateUpdatedAt === null) {
        return state.position;
    }

    const nowOnServer = Date.now() + serverOffsetMs.value;

    return (
        state.position +
        Math.max(0, (nowOnServer - state.stateUpdatedAt) / 1000)
    );
}

// Host actions (real video events — native controls and our buttons both
// trigger these, so everything the host does is saved + broadcast).
function onHostPlay(): void {
    if (props.isHost) {
        reportPlayback('play');
    }
}

function onHostPause(): void {
    if (props.isHost) {
        reportPlayback('pause');
    }
}

function onHostSeeked(): void {
    if (props.isHost) {
        reportPlayback('seek');
    }
}

function reportPlayback(action: 'play' | 'pause' | 'seek'): void {
    if (suppressVideoEvents.value || ended.value) {
        return;
    }

    const video = videoEl.value;
    playbackForm.action = action;
    playbackForm.position = video
        ? Math.max(0, video.currentTime)
        : syncedState.value.position;
    playbackForm.patch(`/rooms/${props.room.code}/playback`, {
        preserveScroll: true,
        preserveState: true,
    });
}

function hostButton(action: 'play' | 'pause'): void {
    const video = videoEl.value;

    if (!video) {
        return;
    }

    if (action === 'play') {
        void video.play().catch(() => undefined);
    } else {
        video.pause();
    }
}

// Guest actions: apply whatever the host's latest state says.
async function applyRemoteState(): Promise<void> {
    const video = videoEl.value;

    if (!video) {
        return;
    }

    const target = expectedPosition();

    if (Math.abs(video.currentTime - target) > 0.3) {
        try {
            video.currentTime = target;
        } catch {
            // The video metadata may not be loaded yet; loadedmetadata will retry.
            return;
        }
    }

    video.playbackRate = 1;

    if (syncedState.value.isPlaying) {
        try {
            await video.play();
            needsUserPlay.value = false;
        } catch {
            // Browser blocked autoplay with sound — wait for a click.
            needsUserPlay.value = true;
        }
    } else {
        video.pause();
    }
}

function joinPlayback(): void {
    needsUserPlay.value = false;
    void applyRemoteState();
}

type PlaybackEvent = {
    action: 'play' | 'pause' | 'seek';
    is_playing: boolean;
    position_seconds: number;
    status: RoomStatus;
    state_updated_at: string | null;
    server_time: string;
};

function handlePlaybackChanged(event: PlaybackEvent): void {
    const serverNow = Date.parse(event.server_time);

    if (!Number.isNaN(serverNow)) {
        serverOffsetMs.value = serverNow - Date.now();
    }

    syncedState.value = {
        isPlaying: event.is_playing,
        position: event.position_seconds,
        stateUpdatedAt: event.state_updated_at
            ? Date.parse(event.state_updated_at)
            : null,
    };

    if (!props.isHost) {
        void applyRemoteState();
    }
}

function onVideoReady(): void {
    const video = videoEl.value;

    if (!video) {
        return;
    }

    if (props.isHost) {
        // Host starts wherever the saved room state is (e.g. after a refresh).
        if (syncedState.value.position > 0) {
            suppressVideoEvents.value = true;
            video.currentTime = syncedState.value.position;
            window.setTimeout(() => {
                suppressVideoEvents.value = false;
            }, 200);
        }

        return;
    }

    // Guest joining a room that's already playing.
    void applyRemoteState();
}

// Periodic drift correction for guests: if we're way off (e.g. our video
// buffered late) jump straight to the host's spot; for tiny gaps nudge the
// playback speed so the catch-up is invisible.
let driftTimer: number | undefined;

function correctDrift(): void {
    const video = videoEl.value;

    if (props.isHost || !video || ended.value) {
        return;
    }

    if (!syncedState.value.isPlaying || video.paused) {
        return;
    }

    const drift = video.currentTime - expectedPosition();

    if (Math.abs(drift) > 0.75) {
        video.currentTime = expectedPosition();
        video.playbackRate = 1;
    } else if (drift > 0.25) {
        video.playbackRate = 0.92; // ahead of the host — slow down a touch
    } else if (drift < -0.25) {
        video.playbackRate = 1.08; // behind the host — catch up
    } else {
        video.playbackRate = 1;
    }
}

function markEnded(): void {
    ended.value = true;
    syncedState.value.isPlaying = false;
    videoEl.value?.pause();
}

function endRoom(): void {
    endForm.post(`/rooms/${props.room.code}/end`);
}

// ---------------------------------------------------------------------------
// Reverb subscription (presence channel "presence-room.{code}")
// ---------------------------------------------------------------------------
type RoomChannel = ReturnType<NonNullable<typeof echo>['join']>;

let roomChannel: RoomChannel | null = null;

onMounted(() => {
    void scrollChatToBottom();

    driftTimer = window.setInterval(correctDrift, 1500);

    if (!echo) {
        return;
    }

    roomChannel = echo
        .join(`room.${props.room.code}`)
        .here((members: RoomMemberSummary[]) => {
            liveMembers.value = sortMembers(members);
        })
        .joining((member: RoomMemberSummary) => {
            liveMembers.value = sortMembers([
                ...liveMembers.value.filter((m) => m.id !== member.id),
                member,
            ]);
        })
        .leaving((member: RoomMemberSummary) => {
            liveMembers.value = liveMembers.value.filter(
                (m) => m.id !== member.id,
            );
        })
        // The leading dot tells Echo to match the custom event name from
        // broadcastAs() exactly (otherwise Echo looks for App\Events\...).
        .listen('.RoomMessagePosted', (event: RoomMessage) => {
            appendMessage(event);
        })
        .listen('.PlaybackChanged', (event: PlaybackEvent) => {
            handlePlaybackChanged(event);
        })
        .listen('.RoomEnded', () => {
            markEnded();
        });
});

onBeforeUnmount(() => {
    window.clearInterval(driftTimer);

    if (echo && roomChannel) {
        echo.leave(`room.${props.room.code}`);
    }
});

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
            <Badge>{{ ended ? 'ended' : room.status }}</Badge>
        </div>

        <p v-if="ended" class="rounded-lg border bg-muted p-4 text-sm">
            This session has ended.
        </p>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="flex flex-col gap-4 lg:col-span-2">
                <div
                    class="relative overflow-hidden rounded-xl border bg-black"
                >
                    <video
                        v-if="streamUrl"
                        ref="videoEl"
                        :src="streamUrl"
                        :controls="isHost && !ended"
                        playsinline
                        preload="metadata"
                        class="aspect-video w-full bg-black"
                        @loadedmetadata="onVideoReady"
                        @play="onHostPlay"
                        @pause="onHostPause"
                        @seeked="onHostSeeked"
                    />

                    <div
                        v-else
                        class="flex aspect-video items-center justify-center text-sm text-muted-foreground"
                    >
                        Video is still processing…
                    </div>

                    <!-- Guests: if the browser blocked autoplay, one click joins the host's playback. -->
                    <button
                        v-if="needsUserPlay && !isHost && !ended"
                        type="button"
                        class="absolute inset-0 flex items-center justify-center bg-black/60 text-white"
                        @click="joinPlayback"
                    >
                        <span
                            class="flex items-center gap-2 text-sm font-medium"
                        >
                            <Play class="size-5" /> Click to join the playback
                        </span>
                    </button>
                </div>

                <div v-if="isHost && !ended" class="flex flex-wrap gap-2">
                    <Button
                        :disabled="playbackForm.processing"
                        @click="hostButton('play')"
                    >
                        <Play class="size-4" /> Play
                    </Button>
                    <Button
                        variant="secondary"
                        :disabled="playbackForm.processing"
                        @click="hostButton('pause')"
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
                <p v-else-if="!ended" class="text-sm text-muted-foreground">
                    Only the host controls playback — your player follows them
                    automatically.
                </p>
            </div>

            <div class="flex flex-col gap-4">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">
                            Watching ({{ liveMembers.length }})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ul class="space-y-1 text-sm">
                            <li
                                v-for="member in liveMembers"
                                :key="member.id"
                                class="flex items-center justify-between gap-2"
                            >
                                <span>
                                    {{ member.name }}
                                    <span
                                        v-if="member.id === currentUserId"
                                        class="text-xs text-muted-foreground"
                                        >(you)</span
                                    >
                                </span>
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

                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Chat</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            ref="chatBox"
                            class="max-h-72 space-y-2.5 overflow-y-auto pr-1 text-sm"
                        >
                            <p
                                v-if="liveMessages.length === 0"
                                class="text-muted-foreground"
                            >
                                No messages yet — say hi!
                            </p>
                            <div
                                v-for="message in liveMessages"
                                :key="message.id"
                                class="space-y-0.5"
                            >
                                <div
                                    class="flex items-baseline justify-between gap-2"
                                >
                                    <span
                                        class="font-medium"
                                        :class="
                                            message.user.id === currentUserId
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : ''
                                        "
                                    >
                                        {{ message.user.name }}
                                    </span>
                                    <span
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ formatTime(message.created_at) }}
                                    </span>
                                </div>
                                <p class="break-words text-muted-foreground">
                                    {{ message.body }}
                                </p>
                            </div>
                        </div>

                        <form
                            v-if="!ended"
                            class="flex gap-2"
                            @submit.prevent="sendMessage"
                        >
                            <Input
                                v-model="messageForm.body"
                                placeholder="Say something…"
                                maxlength="500"
                                aria-label="Chat message"
                                class="flex-1"
                            />
                            <Button
                                type="submit"
                                size="icon"
                                aria-label="Send message"
                                :disabled="
                                    messageForm.processing ||
                                    messageForm.body.trim() === ''
                                "
                            >
                                <Send class="size-4" />
                            </Button>
                        </form>
                        <p v-else class="text-xs text-muted-foreground">
                            Chat is closed because the session has ended.
                        </p>
                        <InputError :message="messageForm.errors.body" />
                    </CardContent>
                </Card>

                <Card v-if="shareUrl && !ended">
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
