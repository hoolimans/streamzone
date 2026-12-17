<script setup lang="ts">
// The full StreamZone wordmark: the mark plus the name with "Zone" highlighted in emerald.

import StreamZoneMark from '@/components/brand/StreamZoneMark.vue';
</script>

<template>
    <span class="inline-flex items-center gap-2 font-semibold tracking-tight">
        <StreamZoneMark class="size-8" />
        <span class="text-lg leading-none">
            Stream<span class="text-emerald-600 dark:text-emerald-400"
                >Zone</span
            >
        </span>
    </span>
</template>
