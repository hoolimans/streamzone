<script setup lang="ts">
// Account profile page: update name/email, resend the verification email, or delete the account (asks for your password).

import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const profile = useForm({
    name: user.value.name,
    email: user.value.email,
});

const deletion = useForm({ password: '' });

function saveProfile(): void {
    profile.patch('/settings/profile', { preserveScroll: true });
}

function resendVerification(): void {
    profile.post('/email/verification-notification', {
        preserveScroll: true,
    });
}

function deleteAccount(): void {
    if (!window.confirm('Delete your account permanently?')) {
        return;
    }

    deletion.delete('/settings/profile');
}
</script>

<template>
    <Head title="Account" />

    <div class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6 p-4 py-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                title="Account"
                description="Manage your profile and account security."
            />
            <Button as-child variant="outline" size="sm">
                <Link href="/settings/security">Change password</Link>
            </Button>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Profile</CardTitle>
                <CardDescription>
                    Your name and email address used across StreamZone.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form class="flex flex-col gap-5" @submit.prevent="saveProfile">
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input id="name" v-model="profile.name" required />
                        <InputError :message="profile.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            v-model="profile.email"
                            type="email"
                            required
                        />
                        <InputError :message="profile.errors.email" />
                    </div>

                    <div
                        v-if="mustVerifyEmail && !user.email_verified_at"
                        class="rounded-md border border-amber-500/40 bg-amber-500/10 p-3 text-sm"
                    >
                        <p class="font-medium">Your email is not verified.</p>
                        <button
                            type="button"
                            class="mt-1 font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                            @click="resendVerification"
                        >
                            Resend verification email
                        </button>
                        <p
                            v-if="status === 'verification-link-sent'"
                            class="mt-1 text-emerald-700 dark:text-emerald-400"
                        >
                            A new verification link has been sent.
                        </p>
                    </div>

                    <div class="flex justify-end">
                        <Button type="submit" :disabled="profile.processing">
                            Save changes
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <Card class="border-destructive/40">
            <CardHeader>
                <CardTitle class="text-base text-destructive">
                    Delete account
                </CardTitle>
                <CardDescription>
                    Permanently delete your account and all of your data. This
                    cannot be undone.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    class="flex flex-col gap-4"
                    @submit.prevent="deleteAccount"
                >
                    <div class="grid gap-2">
                        <Label for="delete_password"
                            >Confirm your password</Label
                        >
                        <Input
                            id="delete_password"
                            v-model="deletion.password"
                            type="password"
                            autocomplete="current-password"
                        />
                        <InputError :message="deletion.errors.password" />
                    </div>
                    <div class="flex justify-end">
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="deletion.processing"
                        >
                            Delete my account
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
