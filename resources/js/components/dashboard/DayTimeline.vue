<script setup lang="ts">
import { ChevronDown, Eye, EyeOff } from '@lucide/vue';
import { computed, ref } from 'vue';
import { legendOrder, statusMeta } from '@/components/dashboard/statusMeta';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatClock, formatHour, initials } from '@/lib/clinicFormat';
import type {
    ClinicInfo,
    TimelineAppointment,
    TimelineDoctor,
} from '@/types/clinic';

const props = defineProps<{
    doctors: TimelineDoctor[];
    clinic: ClinicInfo;
    minuteOfDay: number;
}>();

const startMinute = computed(() => props.clinic.openHour * 60);
const endMinute = computed(() => props.clinic.closeHour * 60);
const span = computed(() => endMinute.value - startMinute.value);

const hours = computed(() =>
    Array.from(
        { length: props.clinic.closeHour - props.clinic.openHour + 1 },
        (_, i) => props.clinic.openHour + i,
    ),
);

const pct = (minute: number) =>
    ((minute - startMinute.value) / span.value) * 100;

const nowPct = computed(() => {
    const p = pct(props.minuteOfDay);

    return p >= 0 && p <= 100 ? p : null;
});

const elapsedPct = computed(() => {
    const p = pct(props.minuteOfDay);

    return Math.min(Math.max(p, 0), 100);
});

const doctorsWithAppointments = computed(() =>
    props.doctors.filter((d) => d.appointments.length > 0),
);

// ---- Mobile agenda -------------------------------------------------------
const selectedDoctor = ref<number | null>(null);
const showFinished = ref(false);
const expanded = ref(false);

type AgendaItem = TimelineAppointment & {
    doctor: string;
    specialty: string;
};

const agenda = computed<AgendaItem[]>(() =>
    props.doctors
        .filter(
            (d) =>
                selectedDoctor.value === null || d.id === selectedDoctor.value,
        )
        .flatMap((d) =>
            d.appointments.map((a) => ({
                ...a,
                doctor: d.name,
                specialty: d.specialty,
            })),
        )
        .filter(
            (a) =>
                showFinished.value ||
                !['completed', 'cancelled', 'no_show'].includes(a.status),
        )
        .sort((a, b) => a.minute - b.minute),
);

const finishedCount = computed(
    () =>
        props.doctors
            .filter(
                (d) =>
                    selectedDoctor.value === null ||
                    d.id === selectedDoctor.value,
            )
            .flatMap((d) => d.appointments)
            .filter((a) =>
                ['completed', 'cancelled', 'no_show'].includes(a.status),
            ).length,
);

const AGENDA_LIMIT = 6;
const visibleAgenda = computed(() =>
    expanded.value ? agenda.value : agenda.value.slice(0, AGENDA_LIMIT),
);
</script>

<template>
    <section
        id="timeline"
        class="animate-rise scroll-mt-20 rounded-3xl border bg-card"
        style="animation-delay: 120ms"
        aria-labelledby="timeline-title"
    >
        <header
            class="flex flex-col gap-3 border-b px-4 pt-4 pb-3 sm:flex-row sm:items-end sm:justify-between sm:px-6 sm:pt-5"
        >
            <div>
                <h2 id="timeline-title" class="text-base font-semibold">
                    خط اليوم
                </h2>
                <p class="text-[13px] text-muted-foreground">
                    مواعيد كل طبيب من {{ formatHour(clinic.openHour) }} حتى
                    {{ formatHour(clinic.closeHour) }}
                </p>
            </div>
            <ul
                class="hidden flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-muted-foreground md:flex"
                aria-label="دليل الألوان"
            >
                <li
                    v-for="key in legendOrder"
                    :key="key"
                    class="inline-flex items-center gap-1.5"
                >
                    <span
                        class="inline-block h-3 w-5 rounded-[4px]"
                        :class="statusMeta[key].block"
                    />
                    {{ statusMeta[key].label }}
                </li>
            </ul>
        </header>

        <!-- Desktop / tablet: per-doctor lanes -->
        <TooltipProvider :delay-duration="80">
            <div class="hidden px-6 pt-3 pb-5 md:block">
                <div
                    v-if="doctorsWithAppointments.length"
                    class="grid grid-cols-[11.5rem_1fr] gap-x-4"
                >
                    <!-- Hour scale -->
                    <div />
                    <div class="relative h-7">
                        <span
                            v-for="(h, i) in hours"
                            :key="h"
                            class="tabular absolute top-1 -translate-x-1/2 text-[11px] whitespace-nowrap text-muted-foreground rtl:translate-x-1/2"
                            :class="{
                                'opacity-0': i % 2 === 1,
                                'lg:opacity-100': i % 2 === 1,
                            }"
                            :style="{
                                insetInlineStart: `${(i / (hours.length - 1)) * 100}%`,
                            }"
                            >{{ formatHour(h) }}</span
                        >
                        <span
                            v-if="nowPct !== null"
                            class="tabular absolute -top-0.5 z-10 rounded-full bg-foreground px-2 py-0.5 text-[10px] font-semibold text-background ltr:-translate-x-1/2 rtl:translate-x-1/2"
                            :style="{ insetInlineStart: `${nowPct}%` }"
                            >الآن</span
                        >
                    </div>

                    <template
                        v-for="doctor in doctorsWithAppointments"
                        :key="doctor.id"
                    >
                        <div
                            class="flex min-w-0 items-center gap-2.5 border-t border-dashed py-2.5"
                        >
                            <span
                                class="grid size-8 shrink-0 place-items-center rounded-full bg-secondary text-[11px] font-semibold text-secondary-foreground"
                                >{{ initials(doctor.name) }}</span
                            >
                            <div class="min-w-0 leading-tight">
                                <div class="truncate text-[13px] font-medium">
                                    {{ doctor.name }}
                                </div>
                                <div
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    {{ doctor.specialty }}
                                    <template v-if="doctor.room"
                                        >· غرفة {{ doctor.room }}</template
                                    >
                                </div>
                            </div>
                        </div>
                        <div
                            class="relative border-t border-dashed py-2.5"
                            role="list"
                            :aria-label="`مواعيد ${doctor.name}`"
                        >
                            <!-- Hour grid + elapsed tint -->
                            <div class="absolute inset-0" aria-hidden="true">
                                <span
                                    class="absolute inset-y-1 rounded-s-md bg-muted/70"
                                    :style="{
                                        insetInlineStart: 0,
                                        width: `${elapsedPct}%`,
                                    }"
                                />
                                <span
                                    v-for="(h, i) in hours"
                                    :key="h"
                                    class="absolute inset-y-0 w-px bg-border/70"
                                    :style="{
                                        insetInlineStart: `${(i / (hours.length - 1)) * 100}%`,
                                    }"
                                />
                            </div>
                            <div class="relative h-8">
                                <Tooltip
                                    v-for="a in doctor.appointments"
                                    :key="a.id"
                                >
                                    <TooltipTrigger as-child>
                                        <button
                                            type="button"
                                            role="listitem"
                                            class="absolute inset-y-0 rounded-[6px] transition-transform outline-none hover:z-10 hover:scale-y-110 focus-visible:z-10 focus-visible:ring-2 focus-visible:ring-ring"
                                            :class="[
                                                statusMeta[a.status].block,
                                                a.status === 'in_progress'
                                                    ? 'animate-pulse-ring'
                                                    : '',
                                            ]"
                                            :style="{
                                                insetInlineStart: `calc(${pct(a.minute)}% + 1px)`,
                                                width: `calc(${(a.duration / span) * 100}% - 2px)`,
                                            }"
                                            :aria-label="`${formatClock(a.start)} — ${a.patient}، ${a.type}، ${a.statusLabel}`"
                                        />
                                    </TooltipTrigger>
                                    <TooltipContent
                                        side="top"
                                        class="max-w-60 text-start"
                                    >
                                        <div class="font-semibold">
                                            {{ a.patient }}
                                        </div>
                                        <div class="tabular opacity-80">
                                            {{ formatClock(a.start) }} ·
                                            {{ a.type }}
                                        </div>
                                        <div
                                            class="mt-1 inline-flex items-center gap-1 opacity-90"
                                        >
                                            <component
                                                :is="statusMeta[a.status].icon"
                                                class="size-3.5"
                                            />
                                            {{ a.statusLabel }}
                                        </div>
                                    </TooltipContent>
                                </Tooltip>
                            </div>
                            <!-- Now line -->
                            <span
                                v-if="nowPct !== null"
                                class="pointer-events-none absolute -inset-y-px z-20 w-0.5 rounded-full bg-foreground"
                                :style="{ insetInlineStart: `${nowPct}%` }"
                                aria-hidden="true"
                            />
                        </div>
                    </template>
                </div>
                <p
                    v-else
                    class="py-10 text-center text-sm text-muted-foreground"
                >
                    لا توجد مواعيد اليوم.
                </p>
            </div>
        </TooltipProvider>

        <!-- Mobile: agenda list -->
        <div class="md:hidden">
            <div
                class="no-scrollbar flex gap-2 overflow-x-auto px-4 pt-3 pb-1"
                role="tablist"
                aria-label="تصفية حسب الطبيب"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="selectedDoctor === null"
                    class="shrink-0 rounded-full px-3.5 py-1.5 text-[13px] font-medium transition-colors"
                    :class="
                        selectedDoctor === null
                            ? 'bg-foreground text-background'
                            : 'bg-muted text-muted-foreground'
                    "
                    @click="selectedDoctor = null"
                >
                    كل الأطباء
                </button>
                <button
                    v-for="d in doctorsWithAppointments"
                    :key="d.id"
                    type="button"
                    role="tab"
                    :aria-selected="selectedDoctor === d.id"
                    class="shrink-0 rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition-colors"
                    :class="
                        selectedDoctor === d.id
                            ? 'bg-foreground text-background'
                            : 'bg-muted text-muted-foreground'
                    "
                    @click="selectedDoctor = d.id"
                >
                    {{ d.specialty }}
                </button>
            </div>

            <ol class="px-4 pt-2 pb-1">
                <li
                    v-for="(a, i) in visibleAgenda"
                    :key="a.id"
                    class="grid grid-cols-[3.75rem_1rem_1fr] gap-x-2"
                >
                    <div
                        class="tabular pt-3 text-[13px] font-medium"
                        :class="
                            a.status === 'in_progress'
                                ? 'text-foreground'
                                : 'text-muted-foreground'
                        "
                    >
                        {{ formatClock(a.start) }}
                    </div>
                    <div class="relative flex justify-center">
                        <span
                            class="absolute inset-y-0 w-px bg-border"
                            :class="{
                                'top-4': i === 0,
                                'bottom-[calc(100%-1rem)]':
                                    i === visibleAgenda.length - 1,
                            }"
                        />
                        <span
                            class="relative mt-4 size-2.5 rounded-full ring-4 ring-card"
                            :class="{
                                'animate-pulse-ring bg-viz':
                                    a.status === 'in_progress',
                                'bg-viz/60': a.status === 'checked_in',
                                'border-2 border-foreground/30 bg-card':
                                    a.status === 'scheduled',
                                'bg-foreground/25': [
                                    'completed',
                                    'no_show',
                                    'cancelled',
                                ].includes(a.status),
                            }"
                        />
                    </div>
                    <div
                        class="my-1.5 min-w-0 rounded-2xl px-3 py-2.5"
                        :class="
                            a.status === 'in_progress'
                                ? 'bg-viz/10 ring-1 ring-viz/40'
                                : 'bg-muted/60'
                        "
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div
                                    class="truncate text-sm font-medium"
                                    :class="{
                                        'text-muted-foreground line-through': [
                                            'no_show',
                                            'cancelled',
                                        ].includes(a.status),
                                    }"
                                >
                                    {{ a.patient }}
                                </div>
                                <div
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ a.doctor }} · {{ a.type }}
                                </div>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center gap-1 rounded-full bg-card px-2 py-0.5 text-[11px] font-medium text-muted-foreground ring-1 ring-border"
                            >
                                <component
                                    :is="statusMeta[a.status].icon"
                                    class="size-3"
                                />
                                {{ a.statusLabel }}
                            </span>
                        </div>
                    </div>
                </li>
            </ol>

            <p
                v-if="!agenda.length"
                class="px-4 py-8 text-center text-sm text-muted-foreground"
            >
                لا توجد مواعيد متبقية لهذا الاختيار.
            </p>

            <div
                class="flex items-center justify-between gap-2 border-t px-4 py-2.5"
            >
                <button
                    v-if="finishedCount"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-[13px] text-muted-foreground hover:bg-muted"
                    @click="showFinished = !showFinished"
                >
                    <component
                        :is="showFinished ? EyeOff : Eye"
                        class="size-4"
                    />
                    {{
                        showFinished
                            ? 'إخفاء المنتهية'
                            : `عرض المنتهية (${finishedCount})`
                    }}
                </button>
                <span v-else />
                <button
                    v-if="agenda.length > AGENDA_LIMIT"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg px-2 py-1.5 text-[13px] font-medium text-primary hover:bg-muted"
                    @click="expanded = !expanded"
                >
                    {{ expanded ? 'عرض أقل' : `عرض الكل (${agenda.length})` }}
                    <ChevronDown
                        class="size-4 transition-transform"
                        :class="{ 'rotate-180': expanded }"
                    />
                </button>
            </div>
        </div>
    </section>
</template>
