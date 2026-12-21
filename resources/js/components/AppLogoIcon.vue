<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <!-- Rounded medical cross with a heartbeat cut through it. -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 32 32"
        :class="className"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            d="M12.5 3h7a2 2 0 0 1 2 2v5.5H27a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2h-5.5V27a2 2 0 0 1-2 2h-7a2 2 0 0 1-2-2v-5.5H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h5.5V5a2 2 0 0 1 2-2Z"
        />
        <path
            fill="none"
            stroke="var(--logo-cut, #fff)"
            stroke-width="2.2"
            stroke-linecap="round"
            stroke-linejoin="round"
            d="M3.5 16h7l2-3.5 3 7.5 2.5-6 1.5 2H28.5"
        />
    </svg>
</template>
