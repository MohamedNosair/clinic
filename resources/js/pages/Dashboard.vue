<script setup lang="ts">
import { Head, usePage, usePoll } from '@inertiajs/vue3';
import {
    Banknote,
    CalendarHeart,
    Hourglass,
    TriangleAlert,
    UserRoundCheck,
} from '@lucide/vue';
import { computed, toRef } from 'vue';
import DayHero from '@/components/dashboard/DayHero.vue';
import DayTimeline from '@/components/dashboard/DayTimeline.vue';
import DoctorsBoard from '@/components/dashboard/DoctorsBoard.vue';
import KpiTile from '@/components/dashboard/KpiTile.vue';
import NewPatients from '@/components/dashboard/NewPatients.vue';
import UpcomingList from '@/components/dashboard/UpcomingList.vue';
import { useClinicClock } from '@/components/dashboard/useClinicClock';
import VisitMix from '@/components/dashboard/VisitMix.vue';
import WaitingRoom from '@/components/dashboard/WaitingRoom.vue';
import WeeklyChart from '@/components/dashboard/WeeklyChart.vue';
import {
    formatCompact,
    formatMinutes,
    formatNumber,
    percentChange,
} from '@/lib/clinicFormat';
import { dashboard } from '@/routes';
import type {
    ClinicInfo,
    DoctorLoad,
    Kpis,
    Queue,
    RecentPatients,
    SubscriptionSummary,
    TimelineDoctor,
    TodaySummary,
    UpcomingAppointment,
    VisitType,
    WeeklyPoint,
} from '@/types/clinic';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'لوحة اليوم',
                href: dashboard(),
            },
        ],
    },
});

const props = defineProps<{
    clinic: ClinicInfo;
    today: TodaySummary;
    kpis: Kpis;
    timeline: TimelineDoctor[];
    queue: Queue;
    upcoming: UpcomingAppointment[];
    weekly: WeeklyPoint[];
    visitTypes: VisitType[];
    doctors: DoctorLoad[];
    recentPatients: RecentPatients;
    role: 'manager' | 'doctor';
    subscription: SubscriptionSummary | null;
}>();

const page = usePage();
const userName = computed(() => page.props.auth.user?.name ?? '');

const { minuteOfDay, date } = useClinicClock(toRef(() => props.clinic.now));

// Keep the front desk view fresh without a manual reload.
usePoll(60_000, {}, { keepAlive: false });

const attendanceDelta = computed(() => {
    const { value, compare } = props.kpis.attendance;

    return value !== null && compare !== null
        ? Math.round((value - compare) * 10) / 10
        : null;
});

const sections = computed(() => [
    { id: 'waiting', label: 'الانتظار' },
    { id: 'timeline', label: 'جدول اليوم' },
    { id: 'upcoming', label: 'القادمة' },
    ...(props.role === 'manager' ? [{ id: 'doctors', label: 'الأطباء' }] : []),
    { id: 'insights', label: 'الإحصاءات' },
]);

const clinicName = computed(() => page.props.auth.clinic?.name ?? '');
// The manager is warned ahead of the clinic's subscription running out.
const expiringSoon = computed(
    () =>
        props.role === 'manager' &&
        props.subscription?.daysLeft !== null &&
        props.subscription?.daysLeft !== undefined &&
        props.subscription.daysLeft <= 14,
);
</script>

<template>
    <Head title="لوحة اليوم" />

    <div
        class="mx-auto flex w-full max-w-[1500px] flex-1 flex-col gap-4 p-3 pb-[max(1.5rem,env(safe-area-inset-bottom))] sm:gap-5 sm:p-5 lg:p-6"
    >
        <p
            v-if="expiringSoon"
            class="flex items-start gap-2.5 rounded-2xl bg-[#fbb315]/15 p-3 text-sm text-[#7a5200] dark:text-[#fcd06b]"
            role="status"
        >
            <TriangleAlert class="mt-0.5 size-4.5 shrink-0" />
            <span>
                اشتراك {{ clinicName }} ينتهي خلال
                <span class="tabular font-semibold">{{
                    subscription?.daysLeft
                }}</span>
                يوم. تواصل مع إدارة المنصة للتجديد حتى لا يتوقف الدخول.
            </span>
        </p>

        <DayHero
            :user-name="userName"
            :clinic="clinic"
            :today="today"
            :upcoming="upcoming"
            :minute-of-day="minuteOfDay"
            :date="date"
        />

        <!-- KPI row: 2×2 on phones, 4 across on wide screens -->
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <KpiTile
                label="مرضى اليوم"
                :value="formatNumber(kpis.patients.value)"
                :icon="CalendarHeart"
                :delta="
                    percentChange(kpis.patients.value, kpis.patients.compare)
                "
                delta-label="عن نفس اليوم من الأسبوع الماضي"
                :trend="kpis.patients.trend"
                :delay="40"
            />
            <KpiTile
                label="إيراد اليوم"
                :value="formatCompact(kpis.revenue.value)"
                unit="ج.م"
                :icon="Banknote"
                :delta="percentChange(kpis.revenue.value, kpis.revenue.compare)"
                delta-label="عن نفس اليوم من الأسبوع الماضي"
                :trend="kpis.revenue.trend"
                :delay="80"
            />
            <KpiTile
                label="في الانتظار الآن"
                :value="formatNumber(kpis.waiting.value)"
                :icon="Hourglass"
                :hint="
                    kpis.waiting.avgMinutes !== null
                        ? `متوسط ${formatMinutes(kpis.waiting.avgMinutes)} · أطول ${formatMinutes(kpis.waiting.longestMinutes ?? 0)}`
                        : 'لا أحد ينتظر'
                "
                :tone="
                    (kpis.waiting.longestMinutes ?? 0) >=
                    clinic.waitWarningMinutes
                        ? 'warning'
                        : 'default'
                "
                :delay="120"
            />
            <KpiTile
                label="نسبة الحضور"
                :value="
                    kpis.attendance.value !== null
                        ? `${kpis.attendance.value}`
                        : '—'
                "
                unit="%"
                :icon="UserRoundCheck"
                :delta="attendanceDelta"
                delta-suffix=""
                delta-label="نقطة عن الشهر السابق"
                :delay="160"
            />
        </div>

        <!-- Phone-only section jumper -->
        <nav
            class="no-scrollbar sticky top-0 z-30 -mx-3 flex gap-1.5 overflow-x-auto bg-background/85 px-3 py-2 backdrop-blur-md md:hidden"
            aria-label="أقسام اللوحة"
        >
            <a
                v-for="s in sections"
                :key="s.id"
                :href="`#${s.id}`"
                class="shrink-0 rounded-full border bg-card px-3.5 py-1.5 text-[13px] font-medium text-muted-foreground active:bg-muted"
                >{{ s.label }}</a
            >
        </nav>

        <div
            class="grid grid-cols-[minmax(0,1fr)] gap-4 sm:gap-5 xl:grid-cols-12 xl:grid-rows-[auto_1fr] [&>*]:min-w-0"
        >
            <!-- Waiting room first on phones: it is what the desk acts on. -->
            <div class="order-1 xl:order-2 xl:col-span-4 xl:row-span-2">
                <WaitingRoom
                    :queue="queue"
                    :clinic="clinic"
                    :avg-wait="kpis.waiting.avgMinutes"
                    class="h-full"
                />
            </div>

            <div class="order-2 xl:order-1 xl:col-span-8">
                <DayTimeline
                    :doctors="timeline"
                    :clinic="clinic"
                    :minute-of-day="minuteOfDay"
                />
            </div>

            <div
                class="order-3 grid grid-cols-[minmax(0,1fr)] gap-4 sm:gap-5 md:grid-cols-2 xl:col-span-8 [&>*]:min-w-0"
            >
                <UpcomingList :items="upcoming" />
                <DoctorsBoard v-if="role === 'manager'" :doctors="doctors" />
                <NewPatients v-else :data="recentPatients" />
            </div>

            <div
                id="insights"
                class="order-4 grid scroll-mt-20 grid-cols-[minmax(0,1fr)] gap-4 sm:gap-5 md:grid-cols-2 xl:col-span-12 xl:grid-cols-3 [&>*]:min-w-0"
            >
                <WeeklyChart
                    :weeks="weekly"
                    class="md:col-span-2 xl:col-span-1"
                />
                <VisitMix :types="visitTypes" />
                <NewPatients v-if="role === 'manager'" :data="recentPatients" />
            </div>
        </div>
    </div>
</template>
