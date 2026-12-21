<script setup lang="ts">
import { computed, inject } from 'vue';
import { formStepKey } from './formSteps';

/**
 * One step of a stepped form. On phones only the current step shows;
 * from the sm breakpoint up the wrapper disappears (display: contents)
 * so every field sits in the form's normal grid.
 */
const props = defineProps<{ index: number }>();
const step = inject(formStepKey, null);
const current = computed(() => !step || step.value === props.index);
</script>

<template>
    <div
        :data-step="index"
        class="sm:contents"
        :class="current ? 'grid gap-4' : 'max-sm:hidden'"
    >
        <slot />
    </div>
</template>
