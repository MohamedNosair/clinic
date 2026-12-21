<script setup lang="ts">
import { ArrowDownRight, ArrowUpRight, Minus } from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import Sparkline from '@/components/dashboard/Sparkline.vue';

const props = withDefaults(
    defineProps<{
        label: string;
        value: string;
        unit?: string;
        icon: Component;
        /** Signed % change; null hides the delta. */
        delta?: number | null;
        deltaLabel?: string;
        /** '%' for relative change, '' for percentage points. */
        deltaSuffix?: string;
        /** Whether a rise is good news (revenue) or bad (waiting time). */
        upIsGood?: boolean;
        trend?: number[];
        hint?: string;
        tone?: 'default' | 'warning';
        delay?: number;
    }>(),
    {
        unit: undefined,
        delta: null,
        deltaLabel: 'عن الأسبوع الماضي',
        deltaSuffix: '%',
        upIsGood: true,
        trend: undefined,
        hint: undefined,
        tone: 'default',
        delay: 0,
    },
);

const deltaState = computed(() => {
    if (props.delta === null || props.delta === undefined) {
        return null;
    }

    if (props.delta === 0) {
        return { icon: Minus, text: `0${props.deltaSuffix}`, good: null };
    }

    const up = props.delta > 0;

    return {
        icon: up ? ArrowUpRight : ArrowDownRight,
        text: `${up ? '+' : '−'}${Math.abs(props.delta)}${props.deltaSuffix}`,
        good: up === props.upIsGood,
    };
});
</script>

<template>
    <article
        class="animate-rise group relative flex min-w-0 flex-col justify-between gap-3 overflow-hidden rounded-2xl border bg-card p-4 transition-shadow hover:shadow-[0_8px_24px_-16px_rgb(10_40_45/0.35)] sm:p-5"
        :style="{ animationDelay: `${delay}ms` }"
    >
        <div class="flex items-start justify-between gap-2">
            <h3
                class="text-[13px] leading-snug font-medium text-muted-foreground"
            >
                {{ label }}
            </h3>
            <span
                class="grid size-8 shrink-0 place-items-center rounded-xl"
                :class="
                    tone === 'warning'
                        ? 'bg-status-warning/20 text-foreground'
                        : 'bg-secondary text-secondary-foreground'
                "
            >
                <component :is="icon" class="size-4" />
            </span>
        </div>

        <div class="flex items-end justify-between gap-3">
            <div class="min-w-0">
                <div
                    class="tabular truncate text-[1.65rem] leading-none font-semibold tracking-tight sm:text-3xl"
                >
                    {{ value
                    }}<span
                        v-if="unit"
                        class="ms-1 text-sm font-medium text-muted-foreground"
                        >{{ unit }}</span
                    >
                </div>
                <div
                    v-if="deltaState || hint"
                    class="mt-2 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-xs"
                >
                    <span
                        v-if="deltaState"
                        class="tabular inline-flex items-center gap-0.5 rounded-md px-1.5 py-0.5 font-semibold"
                        :class="{
                            'bg-[#0aac23]/12 text-[#0a7a1d] dark:text-[#4fd068]':
                                deltaState.good === true,
                            'bg-[#dc3c3d]/12 text-[#b42d2e] dark:text-[#f08788]':
                                deltaState.good === false,
                            'bg-muted text-muted-foreground':
                                deltaState.good === null,
                        }"
                    >
                        <component :is="deltaState.icon" class="size-3.5" />
                        <span dir="ltr">{{ deltaState.text }}</span>
                    </span>
                    <span v-if="deltaState" class="text-muted-foreground">{{
                        deltaLabel
                    }}</span>
                    <span v-if="hint" class="text-muted-foreground">{{
                        hint
                    }}</span>
                </div>
            </div>
            <Sparkline
                v-if="trend && trend.length > 1"
                :values="trend"
                :width="84"
                :height="34"
                class="hidden shrink-0 sm:block"
            />
        </div>
    </article>
</template>
