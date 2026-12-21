<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        values: number[];
        width?: number;
        height?: number;
    }>(),
    { width: 120, height: 36 },
);

// The most recent point is the accent; the rest recede.
const points = computed(() => {
    const max = Math.max(...props.values, 1);
    const step =
        props.values.length > 1 ? props.width / (props.values.length - 1) : 0;

    return props.values.map((v, i) => ({
        // RTL: time flows from the start (right) edge toward the end (left).
        x: props.width - i * step,
        y: props.height - 3 - (v / max) * (props.height - 6),
    }));
});

const line = computed(() =>
    points.value
        .map((p, i) => `${i ? 'L' : 'M'}${p.x.toFixed(1)} ${p.y.toFixed(1)}`)
        .join(' '),
);

const area = computed(
    () => `${line.value} L0 ${props.height} L${props.width} ${props.height} Z`,
);

const last = computed(() => points.value[points.value.length - 1]);
</script>

<template>
    <svg
        :viewBox="`-4 -4 ${width + 8} ${height + 8}`"
        :width="width"
        :height="height"
        class="overflow-visible"
        aria-hidden="true"
    >
        <path :d="area" class="fill-viz/10" />
        <path
            :d="line"
            fill="none"
            class="stroke-muted-foreground/45"
            stroke-width="1.5"
            stroke-linejoin="round"
            stroke-linecap="round"
        />
        <circle
            v-if="last"
            :cx="last.x"
            :cy="last.y"
            r="4"
            class="fill-viz stroke-card"
            stroke-width="2"
        />
    </svg>
</template>
