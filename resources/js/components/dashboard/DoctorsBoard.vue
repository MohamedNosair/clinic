<script setup lang="ts">
import { Clock3, Users } from '@lucide/vue';
import {
    formatClock,
    formatMoney,
    formatNumber,
    initials,
} from '@/lib/clinicFormat';
import type { DoctorLoad } from '@/types/clinic';

defineProps<{ doctors: DoctorLoad[] }>();
</script>

<template>
    <section
        id="doctors"
        class="animate-rise scroll-mt-20 rounded-3xl border bg-card p-4 sm:p-5"
        style="animation-delay: 240ms"
        aria-labelledby="doctors-title"
    >
        <header class="mb-3">
            <h2 id="doctors-title" class="text-base font-semibold">
                الأطباء اليوم
            </h2>
            <p class="text-[13px] text-muted-foreground">
                نسبة الإنجاز من جدول كل طبيب
            </p>
        </header>

        <ul class="divide-y divide-dashed">
            <li
                v-for="d in doctors"
                :key="d.id"
                class="flex items-center gap-3 py-3 first:pt-1 last:pb-0"
            >
                <div class="relative shrink-0">
                    <span
                        class="grid size-10 place-items-center rounded-2xl bg-secondary text-xs font-semibold text-secondary-foreground"
                        >{{ initials(d.name) }}</span
                    >
                    <span
                        class="absolute -end-0.5 -bottom-0.5 size-3 rounded-full ring-2 ring-card"
                        :class="
                            d.busy
                                ? 'animate-pulse-ring bg-viz'
                                : 'bg-muted-foreground/40'
                        "
                        :title="d.busy ? 'في كشف الآن' : 'متاح'"
                    />
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-baseline justify-between gap-2">
                        <div class="min-w-0 truncate text-sm font-medium">
                            {{ d.name }}
                        </div>
                        <div
                            class="tabular shrink-0 text-xs text-muted-foreground"
                        >
                            <span class="font-semibold text-foreground">{{
                                formatNumber(d.done)
                            }}</span
                            >/{{ formatNumber(d.total) }}
                        </div>
                    </div>
                    <div
                        class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-viz-soft/60"
                        role="meter"
                        :aria-valuenow="d.done"
                        aria-valuemin="0"
                        :aria-valuemax="d.total"
                        :aria-label="`${d.name}: ${d.done} من ${d.total}`"
                    >
                        <div
                            class="h-full rounded-full bg-viz transition-[width] duration-700"
                            :style="{
                                width: d.total
                                    ? `${(d.done / d.total) * 100}%`
                                    : '0%',
                            }"
                        />
                    </div>
                    <div
                        class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-muted-foreground"
                    >
                        <span
                            >{{ d.specialty
                            }}<template v-if="d.room">
                                · غرفة {{ d.room }}</template
                            ></span
                        >
                        <span
                            v-if="d.waiting"
                            class="inline-flex items-center gap-1"
                        >
                            <Users class="size-3" />
                            {{ formatNumber(d.waiting) }} ينتظر
                        </span>
                        <span
                            v-if="d.nextAt"
                            class="tabular inline-flex items-center gap-1"
                        >
                            <Clock3 class="size-3" /> التالي
                            {{ formatClock(d.nextAt) }}
                        </span>
                        <span v-if="d.revenue" class="tabular ms-auto">{{
                            formatMoney(d.revenue)
                        }}</span>
                    </div>
                </div>
            </li>
        </ul>
    </section>
</template>
