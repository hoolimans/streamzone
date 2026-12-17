<script setup lang="ts">
// Asks for your email and posts it to /forgot-password so Fortify can send a reset link.

import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthShell from '@/components/public/AuthShell.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    status?: string;
}>();

const form = useForm({ email: '' });

function submit(): void {
    form.post('/forgot-password');
}
</script>

<template>
    <Head title="Forgot password" />

    <AuthShell
        title="Forgot your password?"
        description="Enter your email and we'll send you a link to reset it."
    >
        <div
            v-if="status"
            class="mb-4 rounded-md bg-emerald-500/10 px-3 py-2 text-center text-sm font-medium text-emerald-700 dark:text-emerald-400"
        >
            {{ status }}
        </div>

        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="you@example.com"
                />
                <InputError :message="form.errors.email" />
            </div>

            <Button type="submit" class="w-full" :disabled="form.processing">
                Email password reset link
            </Button>
        </form>

        <template #footer>
            Remembered it?
            <Link
                href="/login"
                class="font-medium text-emerald-700 hover:underline dark:text-emerald-400"
            >
                Back to log in
            </Link>
        </template>
    </AuthShell>
</template>
