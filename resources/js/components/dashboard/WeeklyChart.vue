<script setup lang="ts">
import { computed, ref } from 'vue';
import { formatDay, formatNumber, percentChange } from '@/lib/clinicFormat';
import type { WeeklyPoint } from '@/types/clinic';

const props = defineProps<{ weeks: WeeklyPoint[] }>();

const max = computed(() => Math.max(...props.weeks.map((w) => w.visits), 1));

// Three recessive gridlines on round numbers.
const ticks = computed(() => {
    const raw = max.value / 3;
    const mag = 10 ** Math.floor(Math.log10(raw));
    const step = Math.ceil(raw / mag) * mag;

    return [step, step * 2, step * 3];
});
const top = computed(() => ticks.value[2]);

const fullWeeks = computed(() => props.weeks.filter((w) => !w.isCurrent));
const last4 = computed(() =>
    fullWeeks.value.slice(-4).reduce((s, w) => s + w.visits, 0),
);
const prev4 = computed(() =>
    fullWeeks.value.slice(-8, -4).reduce((s, w) => s + w.visits, 0),
);
const change = computed(() => percentChange(last4.value, prev4.value));

const peakIndex = computed(() =>
    props.weeks.reduce(
        (best, w, i, all) => (w.visits > all[best].visits ? i : best),
        0,
    ),
);

const hovered = ref<number | null>(null);
const showTable = ref(false);
</script>

<template>
    <section
        class="animate-rise rounded-3xl border bg-card p-4 sm:p-5"
        style="animation-delay: 200ms"
        aria-labelledby="weekly-title"
    >
        <header class="flex items-start justify-between gap-3">
            <div>
                <h2 id="weekly-title" class="text-base font-semibold">
                    الزيارات الأسبوعية
                </h2>
                <p class="text-[13px] text-muted-foreground">
                    كشوفات مكتملة · آخر 12 أسبوعاً
                </p>
            </div>
            <div class="text-end">
                <div class="tabular text-xl font-semibold">
                    {{ formatNumber(last4) }}
                </div>
                <div class="text-[11px] text-muted-foreground">
                    آخر 4 أسابيع
                    <span
                        v-if="change !== null"
                        class="tabular font-semibold"
                        :class="
                            change >= 0
                                ? 'text-[#0a7a1d] dark:text-[#4fd068]'
                                : 'text-[#b42d2e] dark:text-[#f08788]'
                        "
                        dir="ltr"
                        >{{ change >= 0 ? '+' : '−'
                        }}{{ Math.abs(change) }}%</span
                    >
                </div>
            </div>
        </header>

        <div v-show="!showTable" class="mt-5">
            <div class="relative h-44 sm:h-48">
                <!-- gridlines -->
                <div
                    class="pointer-events-none absolute inset-0"
                    aria-hidden="true"
                >
                    <div
                        v-for="t in ticks"
                        :key="t"
                        class="absolute inset-x-0 border-t border-dashed border-border"
                        :style="{ bottom: `${(t / top) * 100}%` }"
                    >
                        <span
                            class="tabular absolute end-0 -top-2 bg-card ps-1 text-[10px] text-muted-foreground"
                            >{{ formatNumber(t) }}</span
                        >
                    </div>
                    <div
                        class="absolute inset-x-0 bottom-0 border-t border-foreground/15"
                    />
                </div>

                <!-- bars: oldest at the start (right) edge -->
                <ul
                    class="absolute inset-0 flex items-end gap-[2px] pe-7"
                    role="list"
                >
                    <li
                        v-for="(w, i) in weeks"
                        :key="w.start"
                        class="relative flex h-full flex-1 cursor-default items-end justify-center"
                        @mouseenter="hovered = i"
                        @mouseleave="hovered = null"
                        @focus="hovered = i"
                        @blur="hovered = null"
                        tabindex="0"
                        :aria-label="`أسبوع ${formatDay(w.start)}: ${w.visits} زيارة${w.isCurrent ? ' (أسبوع جارٍ)' : ''}`"
                    >
                        <div
                            class="relative w-full max-w-7 rounded-t-[4px] transition-[height,opacity] duration-500"
                            :class="[
                                w.isCurrent
                                    ? 'hatch bg-viz/35 text-viz'
                                    : 'bg-viz',
                                hovered !== null && hovered !== i
                                    ? 'opacity-45'
                                    : '',
                            ]"
                            :style="{
                                height: `${Math.max((w.visits / top) * 100, 1.5)}%`,
                            }"
                        >
                            <span
                                v-if="
                                    (i === peakIndex || w.isCurrent) &&
                                    hovered === null
                                "
                                class="tabular absolute -top-5 left-1/2 -translate-x-1/2 text-[11px] font-semibold whitespace-nowrap text-foreground"
                                >{{ formatNumber(w.visits) }}</span
                            >
                        </div>

                        <div
                            v-if="hovered === i"
                            class="absolute z-10 mb-2 w-max rounded-xl bg-foreground px-2.5 py-1.5 text-xs text-background shadow-lg"
                            :style="{ bottom: `${(w.visits / top) * 100}%` }"
                            role="tooltip"
                        >
                            <div class="font-semibold">
                                <span class="tabular">{{
                                    formatNumber(w.visits)
                                }}</span>
                                زيارة
                            </div>
                            <div class="opacity-75">
                                {{ formatDay(w.start) }} –
                                {{ formatDay(w.end) }}
                                <template v-if="w.isCurrent"> · جارٍ</template>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
            <div
                class="mt-2 flex justify-between pe-7 text-[10px] text-muted-foreground"
            >
                <span>{{ formatDay(weeks[0]?.start ?? '') }}</span>
                <span>هذا الأسبوع</span>
            </div>
        </div>

        <table v-show="showTable" class="mt-4 w-full text-sm">
            <caption class="sr-only">
                الزيارات المكتملة لكل أسبوع
            </caption>
            <thead>
                <tr class="text-xs text-muted-foreground">
                    <th class="py-1.5 text-start font-medium">الأسبوع</th>
                    <th class="py-1.5 text-end font-medium">الزيارات</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="w in [...weeks].reverse()"
                    :key="w.start"
                    class="border-t"
                >
                    <td class="py-1.5">
                        {{ formatDay(w.start) }} – {{ formatDay(w.end) }}
                        <span
                            v-if="w.isCurrent"
                            class="text-xs text-muted-foreground"
                            >(جارٍ)</span
                        >
                    </td>
                    <td class="tabular py-1.5 text-end font-medium">
                        {{ formatNumber(w.visits) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <button
            type="button"
            class="mt-3 text-xs font-medium text-primary hover:underline"
            @click="showTable = !showTable"
        >
            {{ showTable ? 'عرض الرسم' : 'عرض كجدول' }}
        </button>
    </section>
</template>
