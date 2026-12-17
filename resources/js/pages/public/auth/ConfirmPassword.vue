<script setup lang="ts">
// Re-enter your password before a sensitive action (e.g. opening security settings). Posts to /user/confirm-password.

import { Head, useForm } from '@inertiajs/vue3';
import AuthShell from '@/components/public/AuthShell.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const form = useForm({ password: '' });

function submit(): void {
    form.post('/user/confirm-password', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Confirm password" />

    <AuthShell
        title="Confirm your password"
        description="This is a secure area. Please confirm your password before continuing."
    >
        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="password">Password</Label>
                <Input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    autofocus
                    autocomplete="current-password"
                />
                <InputError :message="form.errors.password" />
            </div>

            <Button type="submit" class="w-full" :disabled="form.processing">
                Confirm
            </Button>
        </form>
    </AuthShell>
</template>
