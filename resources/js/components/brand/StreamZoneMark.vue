<script setup lang="ts">
// The StreamZone logo mark — a green rounded square with a white play triangle and a small mint dot. Pure SVG, uses currentColor-free fixed brand colors.

import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <svg
        viewBox="0 0 40 40"
        fill="none"
        :class="cn('size-8 shrink-0', props.class)"
        aria-hidden="true"
    >
        <rect width="40" height="40" rx="11" fill="#059669" />
        <path d="M15.5 11.5 28.5 20 15.5 28.5V11.5Z" fill="#ffffff" />
        <circle
            cx="31"
            cy="10"
            r="4"
            fill="#6ee7b7"
            stroke="#059669"
            stroke-width="2"
        />
    </svg>
</template>
