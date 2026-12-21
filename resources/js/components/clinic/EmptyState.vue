<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{ icon: Component; title: string; description?: string }>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center"
    >
        <span
            class="grid size-12 place-items-center rounded-2xl bg-muted text-muted-foreground"
        >
            <component :is="icon" class="size-6" />
        </span>
        <p class="text-sm font-medium">{{ title }}</p>
        <p v-if="description" class="max-w-72 text-xs text-muted-foreground">
            {{ description }}
        </p>
        <div v-if="$slots.default" class="mt-2"><slot /></div>
    </div>
</template>
