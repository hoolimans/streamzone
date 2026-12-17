<script setup lang="ts">
// Shared wrapper for auth pages: logo, title, description, a card with the form (default slot) and an optional footer link (footer slot).

import StreamZoneMark from '@/components/brand/StreamZoneMark.vue';
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex flex-1 items-center justify-center px-4 py-12">
        <div class="w-full max-w-md space-y-6">
            <div class="flex flex-col items-center gap-3 text-center">
                <StreamZoneMark class="size-10" />
                <div class="space-y-1">
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ title }}
                    </h1>
                    <p v-if="description" class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
            </div>

            <Card class="border-border/70 shadow-sm">
                <CardContent class="p-6">
                    <slot />
                </CardContent>
            </Card>

            <div
                v-if="$slots.footer"
                class="text-center text-sm text-muted-foreground"
            >
                <slot name="footer" />
            </div>
        </div>
    </div>
</template>
