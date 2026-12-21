<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarPlus,
    CalendarX2,
    ChevronLeft,
    ChevronRight,
    CircleSlash,
    Ellipsis,
    LoaderCircle,
    Pencil,
    UserX,
} from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuTrigger,
} from 'reka-ui';
import { computed, ref, watch } from 'vue';
import AppointmentForm from '@/components/appointments/AppointmentForm.vue';
import type { AppointmentFormValue } from '@/components/appointments/AppointmentForm.vue';
import EmptyState from '@/components/clinic/EmptyState.vue';
import PageHeader from '@/components/clinic/PageHeader.vue';
import SearchField from '@/components/clinic/SearchField.vue';
import StatusPill from '@/components/clinic/StatusPill.vue';
import { statusMeta } from '@/components/dashboard/statusMeta';
import { useAppointmentActions } from '@/components/dashboard/useAppointmentActions';
import {
    formatClock,
    formatDate,
    formatMoney,
    formatNumber,
    isoDate,
} from '@/lib/clinicFormat';
import { fieldClass } from '@/lib/fieldStyles';
import { index } from '@/routes/appointments';
import { show as patientShow } from '@/routes/patients';
import type { AppointmentStatus, DoctorOption } from '@/types/clinic';

type Row = {
    id: number;
    date: string;
    time: string;
    duration: number;
    status: AppointmentStatus;
    statusLabel: string;
    type: string;
    typeLabel: string;
    fee: number;
    patient: {
        id: number;
        name: string;
        fileNumber: string;
        phone: string | null;
    };
    doctor: { id: number; name: string; specialty: string };
    next: AppointmentStatus[];
    editable: boolean;
    hasRecord: boolean;
};

const props = defineProps<{
    date: string;
    today: string;
    week: { date: string; count: number; isFriday: boolean }[];
    appointments: Row[];
    statusCounts: Partial<Record<AppointmentStatus, number>>;
    filters: {
        status: AppointmentStatus | null;
        doctor: number | null;
        q: string;
    };
    types: { value: string; label: string }[];
    doctors: DoctorOption[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'المواعيد', href: index() }] },
});

const isManager = computed(() => usePage().props.auth.role === 'manager');
const { busyId, setStatus } = useAppointmentActions();

const q = ref(props.filters.q);
const doctor = ref<number | null>(props.filters.doctor);
const booking = ref(false);
const editing = ref<AppointmentFormValue | null>(null);
const editOpen = computed({
    get: () => editing.value !== null,
    set: (v) => {
        if (!v) {
            editing.value = null;
        }
    },
});

function visit(params: { date?: string; status?: AppointmentStatus | null }) {
    router.get(
        index.url({
            query: {
                date: params.date ?? props.date,
                status:
                    ('status' in params
                        ? params.status
                        : props.filters.status) ?? undefined,
                doctor: doctor.value ?? undefined,
                q: q.value || undefined,
            },
        }),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch([q, doctor], () => visit({}));

function shiftWeek(days: number) {
    const d = new Date(`${props.date}T12:00:00`);
    d.setDate(d.getDate() + days);
    visit({ date: isoDate(d) });
}

const total = computed(() =>
    Object.values(props.statusCounts).reduce((a, b) => a + (b ?? 0), 0),
);
const chips: { key: AppointmentStatus | null; label: string }[] = [
    { key: null, label: 'الكل' },
    { key: 'scheduled', label: 'محجوز' },
    { key: 'checked_in', label: 'في الانتظار' },
    { key: 'in_progress', label: 'في الكشف' },
    { key: 'completed', label: 'تم الكشف' },
    { key: 'no_show', label: 'لم يحضر' },
    { key: 'cancelled', label: 'ملغي' },
];

const primaryLabel: Partial<Record<AppointmentStatus, string>> = {
    checked_in: 'وصل',
    in_progress: 'دخول للكشف',
    completed: 'إنهاء الكشف',
};

const primaryOf = (a: Row) => a.next.find((s) => s in primaryLabel) ?? null;

function edit(a: Row) {
    editing.value = {
        id: a.id,
        date: a.date,
        time: a.time,
        duration: a.duration,
        type: a.type,
        fee: a.fee,
        patient: {
            id: a.patient.id,
            name: a.patient.name,
            fileNumber: a.patient.fileNumber,
            phone: a.patient.phone,
        },
    };
}

const heading = computed(() =>
    formatDate(new Date(`${props.date}T12:00:00`), {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    }),
);
</script>

<template>
    <Head title="المواعيد" />

    <div
        class="mx-auto flex w-full max-w-[1200px] flex-col gap-4 p-3 sm:gap-5 sm:p-5 lg:p-6"
    >
        <PageHeader
            title="المواعيد"
            :description="
                isManager
                    ? 'جدول كل دكاترة العيادة'
                    : 'جدولك وتسجيل حضور المرضى'
            "
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-medium text-primary-foreground shadow-sm transition hover:opacity-90 sm:h-10"
                    @click="booking = true"
                >
                    <CalendarPlus class="size-4" /> حجز موعد
                </button>
            </template>
        </PageHeader>

        <!-- Week strip -->
        <section
            class="rounded-3xl border bg-card p-2 sm:p-3"
            aria-label="اختيار اليوم"
        >
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    class="grid size-11 shrink-0 place-items-center rounded-xl hover:bg-muted"
                    aria-label="الأسبوع السابق"
                    @click="shiftWeek(-7)"
                >
                    <ChevronRight class="size-5" />
                </button>
                <ol class="grid flex-1 grid-cols-7 gap-1">
                    <li v-for="d in week" :key="d.date">
                        <button
                            type="button"
                            class="flex w-full flex-col items-center rounded-2xl py-2 transition"
                            :class="[
                                d.date === date
                                    ? 'bg-primary text-primary-foreground shadow-sm'
                                    : 'hover:bg-muted',
                                d.isFriday && d.date !== date
                                    ? 'text-muted-foreground/60'
                                    : '',
                            ]"
                            :aria-current="d.date === date ? 'date' : undefined"
                            @click="visit({ date: d.date })"
                        >
                            <span class="text-[10px] sm:text-xs">{{
                                formatDate(new Date(`${d.date}T12:00:00`), {
                                    weekday: 'short',
                                })
                            }}</span>
                            <span
                                class="tabular text-base leading-tight font-semibold sm:text-lg"
                                >{{
                                    new Date(`${d.date}T12:00:00`).getDate()
                                }}</span
                            >
                            <span
                                class="tabular mt-0.5 min-w-5 rounded-full px-1 text-[10px] leading-4"
                                :class="
                                    d.date === date
                                        ? 'bg-primary-foreground/20'
                                        : d.count
                                          ? 'bg-secondary text-secondary-foreground'
                                          : 'text-transparent'
                                "
                                >{{ d.count || '·' }}</span
                            >
                            <span v-if="d.date === today" class="sr-only"
                                >(اليوم)</span
                            >
                        </button>
                    </li>
                </ol>
                <button
                    type="button"
                    class="grid size-11 shrink-0 place-items-center rounded-xl hover:bg-muted"
                    aria-label="الأسبوع التالي"
                    @click="shiftWeek(7)"
                >
                    <ChevronLeft class="size-5" />
                </button>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">
                {{ heading }}
                <span class="tabular text-sm font-normal text-muted-foreground"
                    >· {{ formatNumber(total) }} موعد</span
                >
            </h2>
            <button
                v-if="date !== today"
                type="button"
                class="h-10 rounded-xl border px-4 text-sm font-medium hover:bg-muted"
                @click="visit({ date: today })"
            >
                اليوم
            </button>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <SearchField
                v-model="q"
                placeholder="ابحث باسم المريض أو الهاتف"
                class="sm:max-w-xs sm:flex-1"
            />
            <select
                v-if="isManager"
                v-model="doctor"
                :class="[fieldClass, 'sm:w-56']"
                aria-label="تصفية حسب الطبيب"
            >
                <option :value="null">كل الأطباء</option>
                <option v-for="d in doctors" :key="d.id" :value="d.id">
                    {{ d.name }}
                </option>
            </select>
        </div>
        <div
            class="-mx-3 flex [scrollbar-width:none] gap-2 overflow-x-auto px-3 pb-1 sm:mx-0 sm:flex-wrap sm:px-0"
            role="tablist"
            aria-label="تصفية حسب الحالة"
        >
            <button
                v-for="c in chips"
                :key="c.key ?? 'all'"
                type="button"
                role="tab"
                :aria-selected="filters.status === c.key"
                class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-full border px-4 text-sm font-medium transition"
                :class="
                    filters.status === c.key
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'bg-card hover:bg-muted'
                "
                @click="visit({ status: c.key })"
            >
                {{ c.label }}
                <span class="tabular text-xs opacity-75">{{
                    c.key ? (statusCounts[c.key] ?? 0) : total
                }}</span>
            </button>
        </div>

        <!-- List: cards on phones, aligned rows on wide screens -->
        <section class="rounded-3xl border bg-card">
            <ul v-if="appointments.length" class="divide-y">
                <li
                    v-for="a in appointments"
                    :key="a.id"
                    class="grid grid-cols-[4.5rem_1fr_auto] items-start gap-x-3 gap-y-3 p-3 sm:p-4 lg:grid-cols-[4.5rem_minmax(0,2fr)_minmax(0,1.2fr)_auto_auto] lg:items-center"
                    :class="a.status === 'in_progress' ? 'bg-viz-soft/40' : ''"
                >
                    <div class="text-center">
                        <div
                            class="tabular text-[15px] font-semibold whitespace-nowrap sm:text-base"
                        >
                            {{ formatClock(a.time) }}
                        </div>
                        <div class="tabular text-[11px] text-muted-foreground">
                            {{ a.duration }} د
                        </div>
                    </div>

                    <div class="min-w-0">
                        <Link
                            :href="patientShow(a.patient.id)"
                            class="block truncate text-[15px] font-semibold hover:underline sm:text-sm"
                        >
                            {{ a.patient.name }}
                        </Link>
                        <div class="truncate text-xs text-muted-foreground">
                            {{ a.typeLabel }} ·
                            <span class="tabular">{{
                                formatMoney(a.fee)
                            }}</span>
                            <template v-if="isManager"
                                ><span class="lg:hidden">
                                    · {{ a.doctor.name }}</span
                                ></template
                            >
                        </div>
                    </div>

                    <div
                        v-if="isManager"
                        class="hidden min-w-0 text-sm lg:block"
                    >
                        <div class="truncate">{{ a.doctor.name }}</div>
                        <div class="truncate text-xs text-muted-foreground">
                            {{ a.doctor.specialty }}
                        </div>
                    </div>
                    <div v-else class="hidden lg:block" />

                    <div class="justify-self-end lg:justify-self-start">
                        <StatusPill :status="a.status" :label="a.statusLabel" />
                    </div>

                    <!-- Actions: one big primary button, the rest in a menu -->
                    <div
                        class="col-span-3 flex items-center gap-2 lg:col-span-1 lg:justify-end"
                    >
                        <button
                            v-if="primaryOf(a)"
                            type="button"
                            class="inline-flex h-11 flex-1 items-center justify-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-medium text-primary-foreground shadow-sm transition hover:opacity-90 disabled:opacity-60 lg:h-9 lg:flex-none"
                            :disabled="busyId !== null"
                            @click="setStatus(a.id, primaryOf(a)!)"
                        >
                            <LoaderCircle
                                v-if="busyId === a.id"
                                class="size-4 animate-spin"
                            />
                            <component
                                :is="statusMeta[primaryOf(a)!].icon"
                                v-else
                                class="size-4"
                            />
                            {{ primaryLabel[primaryOf(a)!] }}
                        </button>
                        <DropdownMenuRoot
                            v-if="
                                a.editable ||
                                a.next.some(
                                    (s) => s === 'cancelled' || s === 'no_show',
                                )
                            "
                        >
                            <DropdownMenuTrigger
                                class="grid size-11 shrink-0 place-items-center rounded-xl border hover:bg-muted lg:size-9"
                                :aria-label="`إجراءات موعد ${a.patient.name}`"
                            >
                                <Ellipsis class="size-4.5" />
                            </DropdownMenuTrigger>
                            <DropdownMenuPortal>
                                <DropdownMenuContent
                                    align="end"
                                    :side-offset="6"
                                    class="z-50 min-w-48 rounded-2xl border bg-popover p-1.5 text-popover-foreground shadow-xl"
                                >
                                    <DropdownMenuItem
                                        v-if="a.editable"
                                        class="flex h-11 cursor-pointer items-center gap-2 rounded-xl px-3 text-sm outline-none data-highlighted:bg-muted"
                                        @select="edit(a)"
                                    >
                                        <Pencil class="size-4" /> تعديل الموعد
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-if="a.next.includes('no_show')"
                                        class="flex h-11 cursor-pointer items-center gap-2 rounded-xl px-3 text-sm outline-none data-highlighted:bg-muted"
                                        @select="setStatus(a.id, 'no_show')"
                                    >
                                        <UserX class="size-4" /> لم يحضر
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        v-if="a.next.includes('cancelled')"
                                        class="flex h-11 cursor-pointer items-center gap-2 rounded-xl px-3 text-sm text-destructive outline-none data-highlighted:bg-destructive/10"
                                        @select="setStatus(a.id, 'cancelled')"
                                    >
                                        <CircleSlash class="size-4" /> إلغاء
                                        الموعد
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenuPortal>
                        </DropdownMenuRoot>
                    </div>
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="CalendarX2"
                :title="
                    filters.status || filters.q
                        ? 'لا توجد مواعيد بهذا البحث'
                        : 'لا توجد مواعيد في هذا اليوم'
                "
                description="احجز موعداً جديداً أو اختر يوماً آخر."
            />
        </section>
    </div>

    <AppointmentForm v-model:open="booking" :types="types" :date="date" />
    <AppointmentForm
        v-model:open="editOpen"
        :types="types"
        :appointment="editing"
    />
</template>
