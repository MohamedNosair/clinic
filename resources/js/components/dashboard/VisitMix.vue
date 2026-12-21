<script setup lang="ts">
import { computed } from 'vue';
import { formatNumber } from '@/lib/clinicFormat';
import type { VisitType } from '@/types/clinic';

const props = defineProps<{ types: VisitType[] }>();

const total = computed(() => props.types.reduce((s, t) => s + t.count, 0));
const sorted = computed(() =>
    [...props.types].sort((a, b) => b.count - a.count),
);
const max = computed(() => Math.max(...props.types.map((t) => t.count), 1));
</script>

<template>
    <section
        class="animate-rise rounded-3xl border bg-card p-4 sm:p-5"
        style="animation-delay: 280ms"
        aria-labelledby="mix-title"
    >
        <header class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 id="mix-title" class="text-base font-semibold">
                    نوع الزيارة
                </h2>
                <p class="text-[13px] text-muted-foreground">آخر 30 يوماً</p>
            </div>
            <div class="text-end">
                <div class="tabular text-xl font-semibold">
                    {{ formatNumber(total) }}
                </div>
                <div class="text-[11px] text-muted-foreground">
                    زيارة مكتملة
                </div>
            </div>
        </header>

        <ul class="space-y-3.5">
            <li v-for="t in sorted" :key="t.key">
                <div class="mb-1.5 flex items-baseline justify-between text-sm">
                    <span>{{ t.label }}</span>
                    <span class="tabular text-xs text-muted-foreground">
                        <span class="font-semibold text-foreground">{{
                            formatNumber(t.count)
                        }}</span>
                        · {{ total ? Math.round((t.count / total) * 100) : 0 }}%
                    </span>
                </div>
                <div class="h-2 rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-viz transition-[width] duration-700"
                        :style="{ width: `${(t.count / max) * 100}%` }"
                    />
                </div>
            </li>
        </ul>
    </section>
</template>
