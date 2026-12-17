<script setup lang="ts">
// The "Start a personal MovieNight" page: title + video file + rights checkbox. Posts multipart form data to /movies and Laravel redirects to the new private room.

import { Head, Link, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

// `form` holds everything we'll send to POST /movies. Keys must match what
// MovieController@store validates: title, video (a File), rights (checked).
const form = useForm<{ title: string; video: File | null; rights: boolean }>({
    title: '',
    video: null,
    rights: false,
});

// A file input can't use v-model, so we grab the chosen file on @change and
// store it in form.video. Laravel receives it as an uploaded file.
function onVideoChange(event: Event): void {
    form.video = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submit(): void {
    // forceFormData sends multipart/form-data, which is required for files.
    // On success Laravel redirects to the new personal room; on failure
    // form.errors.title / .video / .rights fill in automatically.
    form.post('/movies', { forceFormData: true });
}
</script>

<template>
    <Head title="Upload a video" />

    <div class="mx-auto flex w-full max-w-xl flex-1 flex-col gap-6 p-4">
        <Heading
            title="Start a personal MovieNight"
            description="Upload a video and we'll open a private room for you. The upload is deleted when the session ends."
        />

        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="title">Title</Label>
                <Input
                    id="title"
                    v-model="form.title"
                    required
                    maxlength="120"
                />
                <InputError :message="form.errors.title" />
            </div>

            <div class="grid gap-2">
                <Label for="video">Video file (MP4)</Label>
                <Input
                    id="video"
                    type="file"
                    accept="video/mp4,video/quicktime"
                    required
                    @change="onVideoChange"
                />
                <InputError :message="form.errors.video" />
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.rights" type="checkbox" class="size-4" />
                I own this video or have permission to share it.
            </label>
            <InputError :message="form.errors.rights" />

            <div class="flex gap-2">
                <Button type="submit" :disabled="form.processing">
                    Upload &amp; open room
                </Button>
                <Button as-child variant="ghost">
                    <Link href="/movies">Cancel</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
