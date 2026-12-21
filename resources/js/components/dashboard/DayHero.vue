<script setup lang="ts">
import { CalendarClock, DoorClosed, DoorOpen } from '@lucide/vue';
import { computed } from 'vue';
import {
    countLabel,
    formatClock,
    formatDate,
    formatHijri,
    formatHour,
    formatNumber,
    shortName,
} from '@/lib/clinicFormat';
import type {
    ClinicInfo,
    TodaySummary,
    UpcomingAppointment,
} from '@/types/clinic';

const props = defineProps<{
    userName: string;
    clinic: ClinicInfo;
    today: TodaySummary;
    upcoming: UpcomingAppointment[];
    minuteOfDay: number;
    date: Date;
}>();

const hour = computed(() => Math.floor(props.minuteOfDay / 60) % 24);

const greeting = computed(() => {
    if (hour.value >= 5 && hour.value < 12) {
        return 'صباح الخير';
    }

    return 'مساء الخير';
});

const firstName = computed(() => shortName(props.userName));

const appointments = (n: number) =>
    countLabel(n, {
        one: 'موعد واحد',
        two: 'موعدان',
        few: 'مواعيد',
        many: 'موعداً',
    });

const clockParts = computed(() => {
    const totalMinutes = Math.floor(props.minuteOfDay) % (24 * 60);
    const h = Math.floor(totalMinutes / 60);
    const m = totalMinutes % 60;

    return {
        time: `${h % 12 === 0 ? 12 : h % 12}:${String(m).padStart(2, '0')}`,
        suffix: h < 12 ? 'صباحاً' : 'مساءً',
    };
});

const gregorian = computed(() =>
    formatDate(props.date, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }),
);

const hijri = computed(() => formatHijri(props.date));

const beforeOpening = computed(() => hour.value < props.clinic.openHour);

const statusLine = computed(() => {
    if (props.clinic.isOpen) {
        return `مفتوحة الآن · حتى ${formatHour(props.clinic.closeHour)}`;
    }

    return beforeOpening.value
        ? `مغلقة الآن · تفتح ${formatHour(props.clinic.openHour)}`
        : 'مغلقة الآن · انتهى يوم العمل';
});

const remaining = computed(
    () => props.today.scheduled + props.today.waiting + props.today.inProgress,
);

const nextUp = computed(() => props.upcoming[0]);

const headline = computed(() => {
    const t = props.today;

    if (t.total === 0) {
        return 'لا توجد مواعيد مسجلة اليوم.';
    }

    if (props.clinic.isOpen) {
        return `متبقٍ ${formatNumber(remaining.value)} من ${appointments(t.total)} اليوم، و${formatNumber(t.waiting)} في قاعة الانتظار.`;
    }

    if (beforeOpening.value || t.completed === 0) {
        return `جدول اليوم فيه ${appointments(t.total)}.`;
    }

    return `انتهى اليوم بـ ${formatNumber(t.completed)} من أصل ${appointments(t.total)}.`;
});

// Progress ring: share of today's appointments that are done.
const RADIUS = 52;
const CIRCUMFERENCE = 2 * Math.PI * RADIUS;
const doneShare = computed(() =>
    props.today.total ? props.today.completed / props.today.total : 0,
);
const activeShare = computed(() =>
    props.today.total ? props.today.inProgress / props.today.total : 0,
);
</script>

<template>
    <section
        class="animate-rise relative isolate overflow-hidden rounded-[1.75rem] bg-ink text-ink-foreground shadow-[0_1px_0_0_rgb(255_255_255/0.06)_inset,0_20px_40px_-24px_rgb(10_40_45/0.55)]"
        aria-labelledby="hero-title"
    >
        <!-- Texture: graph paper + a heartbeat trace running across the band. -->
        <div
            class="grid-paper pointer-events-none absolute inset-0 -z-10 [mask-image:radial-gradient(120%_90%_at_0%_0%,black,transparent_70%)] text-ink-foreground"
        />
        <svg
            class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-16 w-full text-viz opacity-35 sm:h-28 sm:opacity-60"
            viewBox="0 0 1200 120"
            preserveAspectRatio="none"
            aria-hidden="true"
        >
            <path
                d="M0 80 H380 l14 -6 l10 6 h30 l10 -54 l16 92 l12 -50 l8 12 h40 l16 -10 l14 10 H1200"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                vector-effect="non-scaling-stroke"
                pathLength="1"
                stroke-dasharray="1"
                class="[animation:ecg-draw_2.4s_ease-out_both] motion-reduce:[animation:none]"
            />
        </svg>
        <div
            class="pointer-events-none absolute -top-24 -left-16 -z-10 size-72 rounded-full bg-viz/25 blur-3xl"
        />

        <div
            class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[1fr_auto] lg:items-center lg:gap-10 lg:p-8"
        >
            <div class="min-w-0 space-y-4">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-medium"
                        :class="
                            clinic.isOpen
                                ? 'bg-viz/25 text-ink-foreground ring-1 ring-viz/50'
                                : 'bg-white/10 text-ink-foreground/80 ring-1 ring-white/15'
                        "
                    >
                        <span
                            v-if="clinic.isOpen"
                            class="animate-pulse-ring size-1.5 rounded-full bg-[#5ee0cc]"
                        />
                        <component
                            :is="clinic.isOpen ? DoorOpen : DoorClosed"
                            v-else
                            class="size-3.5"
                        />
                        {{ statusLine }}
                    </span>
                    <span class="text-ink-foreground/60">{{ gregorian }}</span>
                    <span class="hidden text-ink-foreground/35 sm:inline"
                        >•</span
                    >
                    <span class="hidden text-ink-foreground/60 sm:inline">{{
                        hijri
                    }}</span>
                </div>

                <div>
                    <h1
                        id="hero-title"
                        class="text-2xl font-semibold tracking-tight text-balance sm:text-3xl lg:text-[2.1rem]"
                    >
                        {{ greeting }}، {{ firstName }}
                    </h1>
                    <p
                        class="mt-2 max-w-xl text-sm leading-relaxed text-pretty text-ink-foreground/75 sm:text-base"
                    >
                        {{ headline }}
                    </p>
                </div>

                <div
                    v-if="nextUp"
                    class="inline-flex max-w-full items-center gap-3 rounded-2xl bg-white/[0.07] py-2 ps-2 pe-4 ring-1 ring-white/10 backdrop-blur-sm"
                >
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-xl bg-viz/30 text-[#9ef0e2]"
                    >
                        <CalendarClock class="size-4.5" />
                    </span>
                    <span class="min-w-0 text-sm leading-tight">
                        <span class="block text-[11px] text-ink-foreground/55">
                            {{
                                nextUp.isToday
                                    ? 'الموعد التالي'
                                    : 'أول موعد قادم'
                            }}
                        </span>
                        <span class="block truncate font-medium">
                            <span class="tabular">{{
                                formatClock(nextUp.time)
                            }}</span>
                            · {{ nextUp.patient }}
                            <span class="text-ink-foreground/55"
                                >مع {{ nextUp.doctor }}</span
                            >
                        </span>
                    </span>
                </div>
            </div>

            <!-- Clock + day progress -->
            <div
                class="flex items-center justify-between gap-5 rounded-2xl bg-white/[0.05] p-4 ring-1 ring-white/10 lg:flex-col lg:justify-center lg:bg-transparent lg:p-0 lg:ring-0"
            >
                <div class="lg:hidden">
                    <div class="tabular text-3xl font-semibold tracking-tight">
                        {{ clockParts.time }}
                        <span
                            class="text-sm font-normal text-ink-foreground/60"
                            >{{ clockParts.suffix }}</span
                        >
                    </div>
                    <div class="mt-0.5 text-xs text-ink-foreground/55">
                        {{ hijri }}
                    </div>
                </div>

                <div
                    class="relative size-28 shrink-0 sm:size-32 lg:size-40"
                    role="img"
                    :aria-label="`تم ${today.completed} كشف من ${today.total}`"
                >
                    <svg viewBox="0 0 120 120" class="size-full -rotate-90">
                        <circle
                            cx="60"
                            cy="60"
                            :r="RADIUS"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="8"
                            class="text-white/10"
                        />
                        <circle
                            cx="60"
                            cy="60"
                            :r="RADIUS"
                            fill="none"
                            stroke="#5ee0cc"
                            stroke-opacity="0.45"
                            stroke-width="8"
                            stroke-linecap="round"
                            :stroke-dasharray="`${CIRCUMFERENCE * (doneShare + activeShare)} ${CIRCUMFERENCE}`"
                            class="transition-[stroke-dasharray] duration-700"
                        />
                        <circle
                            cx="60"
                            cy="60"
                            :r="RADIUS"
                            fill="none"
                            stroke="#5ee0cc"
                            stroke-width="8"
                            stroke-linecap="round"
                            :stroke-dasharray="`${CIRCUMFERENCE * doneShare} ${CIRCUMFERENCE}`"
                            class="transition-[stroke-dasharray] duration-700"
                        />
                    </svg>
                    <div
                        class="absolute inset-0 grid place-content-center text-center"
                    >
                        <div class="tabular text-2xl font-semibold lg:text-3xl">
                            {{ formatNumber(today.completed)
                            }}<span class="text-base text-ink-foreground/50"
                                >/{{ formatNumber(today.total) }}</span
                            >
                        </div>
                        <div class="text-[11px] text-ink-foreground/60">
                            كشف تم اليوم
                        </div>
                    </div>
                </div>

                <div
                    class="tabular hidden text-center text-sm text-ink-foreground/70 lg:block"
                >
                    <span class="text-xl font-semibold text-ink-foreground">{{
                        clockParts.time
                    }}</span>
                    {{ clockParts.suffix }}
                </div>
            </div>
        </div>
    </section>
</template>
