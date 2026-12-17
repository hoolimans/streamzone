<script setup lang="ts">
// Shows a red validation message under a form field. It stays hidden when the message is empty/undefined.

defineProps<{
    message?: string;
}>();
</script>

<template>
    <div v-show="message">
        <p class="text-sm text-red-600 dark:text-red-500">
            {{ message }}
        </p>
    </div>
</template>
