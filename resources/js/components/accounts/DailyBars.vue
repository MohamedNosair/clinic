<script setup lang="ts">
import { computed, ref } from 'vue';
import { formatDay, formatMoney, formatNumber } from '@/lib/clinicFormat';

/**
 * One month, one bar per day (single series, so no legend). Days run
 * right-to-left like the page. Hover, focus or tap a bar for its value;
 * the same numbers are available as a table below.
 */
const props = defineProps<{
    points: { date: string; revenue: number; count: number }[];
    countLabel: string;
    label: string;
}>();

const max = computed(() => Math.max(1, ...props.points.map((p) => p.revenue)));
const active = ref<number | null>(null);
const shown = computed(() =>
    active.value === null ? null : props.points[active.value],
);
const ticks = computed(() => [max.value, Math.round(max.value / 2)]);
const withValues = computed(() => props.points.filter((p) => p.revenue > 0));
</script>

<template>
    <figure class="grid gap-2">
        <figcaption class="sr-only">{{ label }}</figcaption>
        <div class="relative h-44 sm:h-52" @mouseleave="active = null">
            <!-- Recessive grid -->
            <div
                v-for="(t, i) in ticks"
                :key="i"
                class="absolute inset-x-0 border-t border-dashed border-border"
                :style="{ top: `${(1 - t / max) * 100}%` }"
            >
                <span
                    class="tabular absolute end-0 -top-2.5 bg-card ps-1 text-[10px] text-muted-foreground"
                    >{{ formatMoney(t) }}</span
                >
            </div>
            <div class="absolute inset-x-0 bottom-0 border-t border-border" />

            <ol
                class="absolute inset-0 flex items-end gap-[2px] pe-12"
                role="list"
            >
                <li
                    v-for="(p, i) in points"
                    :key="p.date"
                    class="flex h-full flex-1 items-end"
                >
                    <button
                        type="button"
                        class="relative flex h-full w-full items-end justify-center outline-none"
                        :aria-label="`${formatDay(p.date)}: ${formatMoney(p.revenue)}، ${formatNumber(p.count)} ${countLabel}`"
                        @mouseenter="active = i"
                        @focus="active = i"
                        @click="active = active === i ? null : i"
                    >
                        <span
                            class="block w-full max-w-5 rounded-t-[4px] transition-opacity"
                            :class="[
                                p.revenue ? 'bg-viz' : 'bg-transparent',
                                active !== null && active !== i
                                    ? 'opacity-45'
                                    : '',
                            ]"
                            :style="{
                                height: p.revenue
                                    ? `max(3px, ${(p.revenue / max) * 100}%)`
                                    : '0',
                            }"
                        />
                    </button>
                </li>
            </ol>

            <div
                v-if="shown"
                class="pointer-events-none absolute start-1/2 top-0 z-10 -translate-x-1/2 rounded-xl border bg-popover px-3 py-2 text-center text-xs shadow-lg rtl:translate-x-1/2"
                role="status"
            >
                <div class="text-muted-foreground">
                    {{ formatDay(shown.date, true) }}
                </div>
                <div class="tabular text-sm font-semibold">
                    {{ formatMoney(shown.revenue) }}
                </div>
                <div class="tabular text-muted-foreground">
                    {{ formatNumber(shown.count) }} {{ countLabel }}
                </div>
            </div>
        </div>
        <div
            class="tabular flex justify-between pe-12 text-[10px] text-muted-foreground"
        >
            <span>{{ formatDay(points[0].date) }}</span>
            <span>{{
                formatDay(points[Math.floor(points.length / 2)].date)
            }}</span>
            <span>{{ formatDay(points[points.length - 1].date) }}</span>
        </div>

        <details class="group mt-1 rounded-2xl border">
            <summary
                class="flex h-11 cursor-pointer list-none items-center px-4 text-sm font-medium"
            >
                عرض الأرقام كجدول
            </summary>
            <table class="w-full text-sm">
                <thead class="text-xs text-muted-foreground">
                    <tr class="border-t">
                        <th class="px-4 py-2 text-start font-medium">اليوم</th>
                        <th class="px-4 py-2 text-start font-medium">
                            {{ countLabel }}
                        </th>
                        <th class="px-4 py-2 text-end font-medium">المبلغ</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in withValues" :key="p.date" class="border-t">
                        <td class="px-4 py-2">{{ formatDay(p.date, true) }}</td>
                        <td class="tabular px-4 py-2">
                            {{ formatNumber(p.count) }}
                        </td>
                        <td class="tabular px-4 py-2 text-end">
                            {{ formatMoney(p.revenue) }}
                        </td>
                    </tr>
                    <tr v-if="!withValues.length" class="border-t">
                        <td
                            colspan="3"
                            class="px-4 py-3 text-center text-muted-foreground"
                        >
                            لا توجد مبالغ في هذا الشهر
                        </td>
                    </tr>
                </tbody>
            </table>
        </details>
    </figure>
</template>
