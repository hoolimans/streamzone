<script setup lang="ts">
// The second login step when 2FA is enabled: enter an authenticator code or a recovery code.

import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AuthShell from '@/components/public/AuthShell.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const recovering = ref(false);

const form = useForm({
    code: '',
    recovery_code: '',
});

function submit(): void {
    if (recovering.value) {
        form.post('/two-factor-challenge', {
            onFinish: () => form.reset('recovery_code'),
        });
    } else {
        form.post('/two-factor-challenge', {
            onFinish: () => form.reset('code'),
        });
    }
}

function toggleRecovery(): void {
    recovering.value = !recovering.value;
    form.clearErrors();
}
</script>

<template>
    <Head title="Two-factor authentication" />

    <AuthShell
        title="Two-factor authentication"
        :description="
            recovering
                ? 'Enter one of your emergency recovery codes.'
                : 'Enter the authentication code from your authenticator app.'
        "
    >
        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div v-if="!recovering" class="grid gap-2">
                <Label for="code">Authentication code</Label>
                <Input
                    id="code"
                    v-model="form.code"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    autofocus
                    placeholder="123456"
                />
                <InputError :message="form.errors.code" />
            </div>

            <div v-else class="grid gap-2">
                <Label for="recovery_code">Recovery code</Label>
                <Input
                    id="recovery_code"
                    v-model="form.recovery_code"
                    autocomplete="one-time-code"
                    autofocus
                    placeholder="ABCD-EFGH"
                />
                <InputError :message="form.errors.recovery_code" />
            </div>

            <Button type="submit" class="w-full" :disabled="form.processing">
                Verify
            </Button>

            <button
                type="button"
                class="text-center text-sm font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                @click="toggleRecovery"
            >
                {{
                    recovering
                        ? 'Use an authentication code instead'
                        : 'Use a recovery code instead'
                }}
            </button>
        </form>
    </AuthShell>
</template>
