<script setup lang="ts">
import { initials } from '@/lib/clinicFormat';

withDefaults(
    defineProps<{
        name: string;
        tone?: 'default' | 'accent' | 'ink';
        size?: 'sm' | 'md' | 'lg';
    }>(),
    {
        tone: 'default',
        size: 'md',
    },
);
</script>

<template>
    <span
        class="grid shrink-0 place-items-center rounded-full font-semibold"
        :class="[
            {
                'size-8 text-[11px]': size === 'sm',
                'size-10 text-xs': size === 'md',
                'size-14 text-base': size === 'lg',
            },
            {
                'bg-secondary text-secondary-foreground': tone === 'default',
                'bg-accent text-accent-foreground': tone === 'accent',
                'bg-ink text-ink-foreground': tone === 'ink',
            },
        ]"
        aria-hidden="true"
        >{{ initials(name) }}</span
    >
</template>
