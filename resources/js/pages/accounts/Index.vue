<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowUpRight,
    Building2,
    CalendarClock,
    ReceiptText,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import DailyBars from '@/components/accounts/DailyBars.vue';
import PageHeader from '@/components/clinic/PageHeader.vue';
import SubscriptionBadge from '@/components/clinic/SubscriptionBadge.vue';
import { planLabel } from '@/components/clinics/types';
import {
    formatDate,
    formatDay,
    formatMoney,
    formatNumber,
    percentChange,
} from '@/lib/clinicFormat';
import { fieldClass } from '@/lib/fieldStyles';
import { index } from '@/routes/accounts';
import type { SubscriptionSummary } from '@/types/clinic';

type Daily = { date: string; revenue: number; count: number }[];
type Payment = {
    id: number;
    clinic: string;
    amount: number;
    months: number;
    startsOn: string;
    endsOn: string;
    paidAt: string;
    note: string | null;
};

const props = defineProps<{
    scope: 'platform' | 'clinic' | 'doctor';
    month: string;
    months: string[];
    revenue?: {
        total: number;
        previous: number;
        visits: number;
        average: number;
        daily: Daily;
        byType: { label: string; visits: number; revenue: number }[];
    };
    byDoctor?: {
        doctor: string;
        specialty: string;
        visits: number;
        revenue: number;
    }[];
    subscription?: { summary: SubscriptionSummary; payments: Payment[] };
    platform?: {
        income: number;
        previous: number;
        paymentsCount: number;
        daily: Daily;
        clinics: {
            total: number;
            active: number;
            inactive: number;
            pending: number;
            doctors: number;
        };
        expiring: {
            id: number;
            name: string;
            doctors: number;
            endsAt: string | null;
            daysLeft: number | null;
        }[];
        payments: Payment[];
    };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'الحسابات', href: index() }] },
});

const selected = ref(props.month);
watch(selected, (m) =>
    router.get(
        index.url({ query: { month: m } }),
        {},
        { preserveScroll: true, replace: true },
    ),
);

const monthName = (m: string) =>
    formatDate(new Date(`${m}-01T12:00:00`), {
        month: 'long',
        year: 'numeric',
    });

const headline = computed(() =>
    props.scope === 'platform'
        ? { value: props.platform!.income, previous: props.platform!.previous }
        : { value: props.revenue!.total, previous: props.revenue!.previous },
);
const change = computed(() =>
    percentChange(headline.value.value, headline.value.previous),
);
const typeMax = computed(() =>
    Math.max(1, ...(props.revenue?.byType.map((t) => t.revenue) ?? [1])),
);
const doctorMax = computed(() =>
    Math.max(1, ...(props.byDoctor?.map((d) => d.revenue) ?? [1])),
);
</script>

<template>
    <Head title="الحسابات" />

    <div
        class="mx-auto flex w-full max-w-[1200px] flex-col gap-4 p-3 sm:gap-5 sm:p-5 lg:p-6"
    >
        <PageHeader
            :title="scope === 'platform' ? 'دخل الاشتراكات' : 'الحسابات'"
            :description="
                scope === 'platform'
                    ? 'ما دفعته العيادات للمنصة'
                    : scope === 'clinic'
                      ? 'إيراد كشوف العيادة واشتراكها'
                      : 'إيراد كشوفك'
            "
        >
            <template #actions>
                <select
                    v-model="selected"
                    :class="[fieldClass, 'w-auto min-w-44']"
                    aria-label="الشهر"
                >
                    <option v-for="m in months" :key="m" :value="m">
                        {{ monthName(m) }}
                    </option>
                </select>
            </template>
        </PageHeader>

        <!-- Headline -->
        <section class="grid gap-3 sm:grid-cols-[1.4fr_1fr_1fr] sm:gap-4">
            <div class="rounded-3xl bg-ink p-5 text-ink-foreground">
                <div class="text-sm opacity-75">
                    {{ scope === 'platform' ? 'دخل' : 'إيراد' }}
                    {{ monthName(month) }}
                </div>
                <div class="tabular mt-1 text-3xl font-semibold">
                    {{ formatMoney(headline.value) }}
                </div>
                <div
                    v-if="change !== null"
                    class="mt-2 inline-flex items-center gap-1 rounded-full bg-white/10 px-2 py-0.5 text-xs"
                >
                    <component
                        :is="change >= 0 ? ArrowUpRight : ArrowDownRight"
                        class="size-3.5"
                    />
                    <span class="tabular">{{ Math.abs(change) }}٪</span> عن
                    الشهر السابق ({{ formatMoney(headline.previous) }})
                </div>
            </div>
            <template v-if="scope === 'platform' && platform">
                <div class="rounded-3xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">
                        عيادات مفعّلة
                    </div>
                    <div class="tabular mt-1 text-2xl font-semibold">
                        {{ formatNumber(platform.clinics.active) }}
                        <span class="text-sm font-normal text-muted-foreground"
                            >من {{ platform.clinics.total }}</span
                        >
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">
                        {{ formatNumber(platform.clinics.doctors) }} طبيب يعمل
                        على المنصة
                    </div>
                </div>
                <div class="rounded-3xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">دفعات الشهر</div>
                    <div class="tabular mt-1 text-2xl font-semibold">
                        {{ formatNumber(platform.paymentsCount) }}
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">
                        {{ platform.clinics.pending }} بانتظار التفعيل ·
                        {{ platform.clinics.inactive }} موقوفة أو منتهية
                    </div>
                </div>
            </template>
            <template v-else-if="revenue">
                <div class="rounded-3xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">كشوف تمت</div>
                    <div class="tabular mt-1 text-2xl font-semibold">
                        {{ formatNumber(revenue.visits) }}
                    </div>
                </div>
                <div class="rounded-3xl border bg-card p-4">
                    <div class="text-xs text-muted-foreground">متوسط الكشف</div>
                    <div class="tabular mt-1 text-2xl font-semibold">
                        {{ formatMoney(revenue.average) }}
                    </div>
                </div>
            </template>
        </section>

        <!-- Daily chart -->
        <section class="rounded-3xl border bg-card p-4 sm:p-5">
            <h2 class="mb-4 font-semibold">
                {{ scope === 'platform' ? 'الدخل اليومي' : 'الإيراد اليومي' }}
            </h2>
            <DailyBars
                :points="
                    scope === 'platform' ? platform!.daily : revenue!.daily
                "
                :count-label="scope === 'platform' ? 'دفعة' : 'كشف'"
                :label="`${scope === 'platform' ? 'دخل الاشتراكات' : 'الإيراد'} اليومي في ${monthName(month)}`"
            />
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <!-- By doctor (manager) -->
            <section
                v-if="byDoctor"
                class="rounded-3xl border bg-card p-4 sm:p-5"
            >
                <h2 class="mb-3 font-semibold">حسب الطبيب</h2>
                <ul class="grid gap-3">
                    <li v-for="d in byDoctor" :key="d.doctor">
                        <div
                            class="flex items-baseline justify-between gap-2 text-sm"
                        >
                            <span class="min-w-0 truncate font-medium"
                                >{{ d.doctor }}
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                    >· {{ d.specialty }}</span
                                ></span
                            >
                            <span class="tabular shrink-0 font-semibold">{{
                                formatMoney(d.revenue)
                            }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-viz"
                                :style="{
                                    width: `${(d.revenue / doctorMax) * 100}%`,
                                }"
                            />
                        </div>
                        <div class="tabular mt-1 text-xs text-muted-foreground">
                            {{ formatNumber(d.visits) }} كشف
                        </div>
                    </li>
                    <li
                        v-if="!byDoctor.length"
                        class="text-sm text-muted-foreground"
                    >
                        لا توجد كشوف في هذا الشهر.
                    </li>
                </ul>
            </section>

            <!-- By visit type -->
            <section
                v-if="revenue"
                class="rounded-3xl border bg-card p-4 sm:p-5"
            >
                <h2 class="mb-3 font-semibold">حسب نوع الزيارة</h2>
                <ul class="grid gap-3">
                    <li v-for="t in revenue.byType" :key="t.label">
                        <div
                            class="flex items-baseline justify-between gap-2 text-sm"
                        >
                            <span class="font-medium"
                                >{{ t.label }}
                                <span
                                    class="tabular text-xs font-normal text-muted-foreground"
                                    >· {{ formatNumber(t.visits) }}</span
                                ></span
                            >
                            <span class="tabular font-semibold">{{
                                formatMoney(t.revenue)
                            }}</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-viz"
                                :style="{
                                    width: `${(t.revenue / typeMax) * 100}%`,
                                }"
                            />
                        </div>
                    </li>
                </ul>
            </section>

            <!-- Clinic subscription (manager) -->
            <section
                v-if="subscription"
                class="rounded-3xl border bg-card p-4 sm:p-5"
            >
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="font-semibold">اشتراك العيادة</h2>
                    <SubscriptionBadge :subscription="subscription.summary" />
                </div>
                <p
                    v-if="subscription.summary.endsAt"
                    class="mb-3 rounded-2xl bg-muted p-3 text-sm"
                >
                    ساري حتى
                    <span class="font-semibold">{{
                        formatDay(subscription.summary.endsAt)
                    }}</span>
                    <template v-if="subscription.summary.daysLeft !== null">
                        · باقي
                        <span class="tabular">{{
                            subscription.summary.daysLeft
                        }}</span>
                        يوم</template
                    >
                </p>
                <ul class="divide-y">
                    <li
                        v-for="p in subscription.payments"
                        :key="p.id"
                        class="flex items-center justify-between gap-3 py-2.5 text-sm"
                    >
                        <div>
                            <div class="font-medium">
                                {{ planLabel(p.months) }}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ formatDay(p.startsOn) }} ←
                                {{ formatDay(p.endsOn) }}
                            </div>
                        </div>
                        <span class="tabular font-semibold">{{
                            formatMoney(p.amount)
                        }}</span>
                    </li>
                </ul>
            </section>

            <!-- Platform: expiring and payments -->
            <template v-if="platform">
                <section class="rounded-3xl border bg-card p-4 sm:p-5">
                    <h2
                        class="mb-3 inline-flex items-center gap-2 font-semibold"
                    >
                        <CalendarClock class="size-4" /> اشتراكات تنتهي قريباً
                    </h2>
                    <ul class="divide-y">
                        <li
                            v-for="c in platform.expiring"
                            :key="c.id"
                            class="flex items-center justify-between gap-3 py-2.5 text-sm"
                        >
                            <div class="min-w-0">
                                <div class="truncate font-medium">
                                    {{ c.name }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ c.doctors }}
                                    {{ c.doctors === 1 ? 'طبيب' : 'أطباء' }} ·
                                    حتى
                                    {{ c.endsAt ? formatDay(c.endsAt) : '—' }}
                                </div>
                            </div>
                            <span
                                class="tabular shrink-0 rounded-full bg-[#fbb315]/20 px-2 py-0.5 text-xs font-semibold text-[#7a5200] dark:text-[#fcd06b]"
                                >باقي {{ c.daysLeft }} يوم</span
                            >
                        </li>
                        <li
                            v-if="!platform.expiring.length"
                            class="py-2 text-sm text-muted-foreground"
                        >
                            لا توجد اشتراكات تنتهي قريباً.
                        </li>
                    </ul>
                </section>
                <section class="rounded-3xl border bg-card p-4 sm:p-5">
                    <h2
                        class="mb-3 inline-flex items-center gap-2 font-semibold"
                    >
                        <ReceiptText class="size-4" /> دفعات
                        {{ monthName(month) }}
                    </h2>
                    <ul class="divide-y">
                        <li
                            v-for="p in platform.payments"
                            :key="p.id"
                            class="flex items-center justify-between gap-3 py-2.5 text-sm"
                        >
                            <div class="min-w-0">
                                <div
                                    class="flex items-center gap-1.5 truncate font-medium"
                                >
                                    <Building2 class="size-3.5 shrink-0" />
                                    {{ p.clinic }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ planLabel(p.months) }} ·
                                    {{ formatDay(p.paidAt.slice(0, 10))
                                    }}<template v-if="p.note">
                                        · {{ p.note }}</template
                                    >
                                </div>
                            </div>
                            <span class="tabular shrink-0 font-semibold">{{
                                formatMoney(p.amount)
                            }}</span>
                        </li>
                        <li
                            v-if="!platform.payments.length"
                            class="py-2 text-sm text-muted-foreground"
                        >
                            لا توجد دفعات في هذا الشهر.
                        </li>
                    </ul>
                </section>
            </template>
        </div>
    </div>
</template>
