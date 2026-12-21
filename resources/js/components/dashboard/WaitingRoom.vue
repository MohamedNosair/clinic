<script setup lang="ts">
import {
    Armchair,
    CheckCheck,
    DoorOpen,
    LoaderCircle,
    TriangleAlert,
} from '@lucide/vue';
import { computed } from 'vue';
import { useAppointmentActions } from '@/components/dashboard/useAppointmentActions';
import { formatClock, formatMinutes, formatNumber } from '@/lib/clinicFormat';
import type { ClinicInfo, Queue } from '@/types/clinic';

const props = defineProps<{
    queue: Queue;
    clinic: ClinicInfo;
    avgWait: number | null;
}>();

const { busyId, setStatus } = useAppointmentActions();

const warn = computed(() => props.clinic.waitWarningMinutes);

// Meter scale: the warning threshold sits at 2/3 of the bar.
const meter = (minutes: number | null) =>
    Math.min(((minutes ?? 0) / (warn.value * 1.5)) * 100, 100);
</script>

<template>
    <section
        id="waiting"
        class="animate-rise flex scroll-mt-20 flex-col rounded-3xl border bg-card"
        style="animation-delay: 160ms"
        aria-labelledby="waiting-title"
    >
        <header
            class="flex items-end justify-between gap-3 px-4 pt-4 sm:px-5 sm:pt-5"
        >
            <div>
                <h2 id="waiting-title" class="text-base font-semibold">
                    قاعة الانتظار
                </h2>
                <p class="text-[13px] text-muted-foreground">
                    <template v-if="queue.waiting.length">
                        {{ formatNumber(queue.waiting.length) }} في الانتظار
                        <template v-if="avgWait !== null"
                            >· متوسط {{ formatMinutes(avgWait) }}</template
                        >
                    </template>
                    <template v-else>حسب ترتيب الوصول</template>
                </p>
            </div>
            <span
                class="tabular grid size-11 place-items-center rounded-2xl bg-secondary text-lg font-semibold text-secondary-foreground"
                aria-hidden="true"
                >{{ queue.waiting.length }}</span
            >
        </header>

        <!-- Inside the clinic rooms right now -->
        <div v-if="queue.inSession.length" class="px-4 pt-4 sm:px-5">
            <h3 class="mb-2 text-xs font-medium text-muted-foreground">
                داخل العيادات الآن
            </h3>
            <ul
                class="no-scrollbar -mx-4 flex snap-x gap-2.5 overflow-x-auto [mask-image:linear-gradient(to_right,transparent,black_2.5rem)] px-4 sm:-mx-5 sm:px-5"
            >
                <li
                    v-for="c in queue.inSession"
                    :key="c.id"
                    class="relative w-56 shrink-0 snap-start overflow-hidden rounded-2xl bg-ink p-3 text-ink-foreground"
                >
                    <div class="flex items-center justify-between text-[11px]">
                        <span
                            class="inline-flex items-center gap-1.5 text-ink-foreground/70"
                        >
                            <span
                                class="animate-pulse-ring size-1.5 rounded-full bg-[#5ee0cc]"
                            />
                            غرفة {{ c.room }} · {{ c.specialty }}
                        </span>
                        <span class="tabular text-ink-foreground/60">{{
                            formatMinutes(c.inSessionMinutes ?? 0)
                        }}</span>
                    </div>
                    <div class="mt-2 truncate text-sm font-semibold">
                        {{ c.patient }}
                    </div>
                    <div class="truncate text-xs text-ink-foreground/60">
                        {{ c.doctor }} · {{ c.type }}
                    </div>
                    <button
                        v-if="c.next.includes('completed')"
                        type="button"
                        class="mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-white/10 py-1.5 text-xs font-medium ring-1 ring-white/15 transition hover:bg-white/20 disabled:opacity-60"
                        :disabled="busyId !== null"
                        @click="setStatus(c.id, 'completed')"
                    >
                        <LoaderCircle
                            v-if="busyId === c.id"
                            class="size-3.5 animate-spin"
                        />
                        <CheckCheck v-else class="size-3.5" />
                        إنهاء الكشف
                    </button>
                </li>
            </ul>
        </div>

        <!-- Waiting tickets -->
        <ol
            v-if="queue.waiting.length"
            class="flex-1 space-y-2.5 px-4 pt-4 pb-4 sm:px-5 sm:pb-5"
        >
            <li
                v-for="(c, i) in queue.waiting"
                :key="c.id"
                class="group relative flex items-stretch overflow-hidden rounded-2xl border bg-background/60 transition hover:border-foreground/20"
            >
                <!-- Ticket stub -->
                <div
                    class="relative flex w-16 shrink-0 flex-col items-center justify-center border-e border-dashed bg-paper py-3 sm:w-[4.5rem]"
                >
                    <span class="text-[10px] text-muted-foreground">دور</span>
                    <span
                        class="tabular text-lg leading-none font-semibold"
                        dir="ltr"
                        >{{ c.ticket }}</span
                    >
                    <span
                        v-if="i === 0"
                        class="mt-1 rounded-full bg-foreground px-1.5 text-[9px] font-semibold text-background"
                        >التالي</span
                    >
                    <!-- perforation notches -->
                    <span
                        class="absolute -end-1.5 -top-1.5 size-3 rounded-full border bg-card"
                    />
                    <span
                        class="absolute -end-1.5 -bottom-1.5 size-3 rounded-full border bg-card"
                    />
                </div>

                <div class="min-w-0 flex-1 p-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium">
                                {{ c.patient }}
                            </div>
                            <div class="truncate text-xs text-muted-foreground">
                                {{ c.doctor }} · {{ c.type }}
                            </div>
                        </div>
                        <button
                            v-if="c.next.includes('in_progress')"
                            type="button"
                            class="inline-flex shrink-0 items-center gap-1 rounded-xl bg-primary px-2.5 py-1.5 text-xs font-medium text-primary-foreground shadow-sm transition hover:opacity-90 disabled:opacity-60"
                            :disabled="busyId !== null"
                            :aria-label="`إدخال ${c.patient} للكشف`"
                            @click="setStatus(c.id, 'in_progress')"
                        >
                            <LoaderCircle
                                v-if="busyId === c.id"
                                class="size-3.5 animate-spin"
                            />
                            <DoorOpen v-else class="size-3.5" />
                            دخول
                        </button>
                    </div>

                    <div class="mt-2.5 flex items-center gap-2">
                        <div
                            class="h-1.5 flex-1 overflow-hidden rounded-full bg-viz-soft/60"
                            role="meter"
                            :aria-valuenow="c.waitedMinutes ?? 0"
                            aria-valuemin="0"
                            :aria-valuemax="warn * 1.5"
                            :aria-label="`مدة الانتظار ${c.waitedMinutes ?? 0} دقيقة`"
                        >
                            <div
                                class="h-full rounded-full transition-[width] duration-700"
                                :class="
                                    (c.waitedMinutes ?? 0) >= warn
                                        ? 'bg-status-warning'
                                        : 'bg-viz'
                                "
                                :style="{ width: `${meter(c.waitedMinutes)}%` }"
                            />
                        </div>
                        <span
                            class="tabular inline-flex shrink-0 items-center gap-1 text-[11px]"
                            :class="
                                (c.waitedMinutes ?? 0) >= warn
                                    ? 'font-semibold text-foreground'
                                    : 'text-muted-foreground'
                            "
                        >
                            <TriangleAlert
                                v-if="(c.waitedMinutes ?? 0) >= warn"
                                class="size-3.5 text-[#b37a00] dark:text-status-warning"
                            />
                            {{
                                (c.waitedMinutes ?? 0) >= warn
                                    ? 'انتظار طويل · '
                                    : ''
                            }}{{ formatMinutes(c.waitedMinutes ?? 0) }}
                        </span>
                    </div>
                    <div class="mt-1 text-[11px] text-muted-foreground">
                        موعده {{ formatClock(c.scheduledAt) }} · ملف
                        <span class="tabular" dir="ltr">{{
                            c.fileNumber
                        }}</span>
                    </div>
                </div>
            </li>
        </ol>

        <div
            v-else
            class="flex flex-1 flex-col items-center justify-center gap-2 px-6 py-10 text-center"
        >
            <span
                class="grid size-12 place-items-center rounded-2xl bg-muted text-muted-foreground"
            >
                <Armchair class="size-6" />
            </span>
            <p class="text-sm font-medium">القاعة فارغة</p>
            <p class="max-w-56 text-xs text-muted-foreground">
                عند تسجيل وصول مريض سيظهر هنا بترتيب دوره.
            </p>
        </div>
    </section>
</template>
