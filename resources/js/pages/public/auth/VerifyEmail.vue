<script setup lang="ts">
// The "check your inbox" page. Can resend the verification email or log out.

import { Head, useForm } from '@inertiajs/vue3';
import { MailCheck } from '@lucide/vue';
import AuthShell from '@/components/public/AuthShell.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    status?: string;
}>();

const resend = useForm({});
const logout = useForm({});

function resendEmail(): void {
    resend.post('/email/verification-notification');
}

function signOut(): void {
    logout.post('/logout');
}
</script>

<template>
    <Head title="Verify your email" />

    <AuthShell
        title="Check your inbox"
        description="We sent a verification link to your email address. Click it to activate your account."
    >
        <div class="flex flex-col items-center gap-5 text-center">
            <span
                class="flex size-14 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
            >
                <MailCheck class="size-7" />
            </span>

            <p
                v-if="status === 'verification-link-sent'"
                class="w-full rounded-md bg-emerald-500/10 px-3 py-2 text-sm font-medium text-emerald-700 dark:text-emerald-400"
            >
                A fresh verification link has been sent to your email address.
            </p>

            <p class="text-sm text-muted-foreground">
                Didn't get it? Check your spam folder or request another link.
            </p>

            <div class="flex w-full flex-col gap-2">
                <Button
                    class="w-full"
                    :disabled="resend.processing"
                    @click="resendEmail"
                >
                    Resend verification email
                </Button>
                <Button
                    variant="ghost"
                    class="w-full"
                    :disabled="logout.processing"
                    @click="signOut"
                >
                    Log out
                </Button>
            </div>
        </div>
    </AuthShell>
</template>
