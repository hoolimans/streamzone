<script setup lang="ts">
// The login form. Posts email/password/remember to /login (Fortify); validation errors come back in form.errors.

import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthShell from '@/components/public/AuthShell.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    status?: string;
    canResetPassword?: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post('/login', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head title="Log in" />

    <AuthShell
        title="Welcome back"
        description="Log in to join your friends on StreamZone."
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

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Password</Label>
                    <Link
                        v-if="canResetPassword"
                        href="/forgot-password"
                        class="text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                    >
                        Forgot password?
                    </Link>
                </div>
                <Input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    autocomplete="current-password"
                />
                <InputError :message="form.errors.password" />
            </div>

            <label
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <input
                    v-model="form.remember"
                    type="checkbox"
                    class="size-4 accent-emerald-600"
                />
                Remember me
            </label>

            <Button type="submit" class="w-full" :disabled="form.processing">
                Log in
            </Button>
        </form>

        <template #footer>
            New to StreamZone?
            <Link
                href="/register"
                class="font-medium text-emerald-700 hover:underline dark:text-emerald-400"
            >
                Create an account
            </Link>
        </template>
    </AuthShell>
</template>
