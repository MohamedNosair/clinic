<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    ChevronLeft,
    Phone,
    Plus,
    ShieldAlert,
    UserRoundSearch,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import EmptyState from '@/components/clinic/EmptyState.vue';
import InitialsAvatar from '@/components/clinic/InitialsAvatar.vue';
import PageHeader from '@/components/clinic/PageHeader.vue';
import Paginator from '@/components/clinic/Paginator.vue';
import SearchField from '@/components/clinic/SearchField.vue';
import PatientForm from '@/components/patients/PatientForm.vue';
import { formatDate, formatDay, formatNumber } from '@/lib/clinicFormat';
import { fieldClass } from '@/lib/fieldStyles';
import { index, show } from '@/routes/patients';
import type { DoctorOption, Paginated } from '@/types/clinic';

type PatientRow = {
    id: number;
    name: string;
    fileNumber: string;
    phone: string | null;
    gender: 'male' | 'female';
    age: number | null;
    bloodType: string | null;
    hasAllergies: boolean;
    doctor: string;
    visits: number;
    lastVisit: string | null;
    nextAppointment: string | null;
};

const props = defineProps<{
    patients: Paginated<PatientRow>;
    filters: { q: string; doctor: number | null };
    stats: { total: number; newThisMonth: number; withAllergies: number };
    doctors: DoctorOption[];
    nextFileNumber: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'المرضى', href: index() }] },
});

const isManager = computed(() => usePage().props.auth.role === 'manager');
const q = ref(props.filters.q);
const doctor = ref<number | null>(props.filters.doctor);
const creating = ref(false);

watch([q, doctor], () => {
    router.get(
        index.url({
            query: {
                q: q.value || undefined,
                doctor: doctor.value ?? undefined,
            },
        }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['patients', 'filters'],
        },
    );
});
</script>

<template>
    <Head :title="isManager ? 'المرضى' : 'مرضاي'" />

    <div
        class="mx-auto flex w-full max-w-[1300px] flex-col gap-5 p-3 sm:p-5 lg:p-6"
    >
        <PageHeader
            :title="isManager ? 'المرضى' : 'مرضاي'"
            :description="
                isManager
                    ? 'ملفات كل مرضى العيادة عند كل الأطباء'
                    : 'ملفاتك الطبية وهيستوري كل مريض'
            "
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-medium text-primary-foreground shadow-sm transition hover:opacity-90 sm:h-10"
                    @click="creating = true"
                >
                    <Plus class="size-4" /> ملف جديد
                </button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-3 gap-2.5 sm:gap-4">
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-[11px] text-muted-foreground sm:text-[13px]">
                    إجمالي الملفات
                </div>
                <div class="tabular mt-1 text-xl font-semibold sm:text-2xl">
                    {{ formatNumber(stats.total) }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-[11px] text-muted-foreground sm:text-[13px]">
                    جدد هذا الشهر
                </div>
                <div class="tabular mt-1 text-xl font-semibold sm:text-2xl">
                    {{ formatNumber(stats.newThisMonth) }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div
                    class="flex items-center gap-1 text-[11px] text-muted-foreground sm:text-[13px]"
                >
                    <ShieldAlert class="size-3.5" /> لديهم حساسية
                </div>
                <div class="tabular mt-1 text-xl font-semibold sm:text-2xl">
                    {{ formatNumber(stats.withAllergies) }}
                </div>
            </div>
        </div>

        <section class="rounded-3xl border bg-card">
            <div
                class="flex flex-col gap-2.5 border-b p-3 sm:flex-row sm:items-center sm:p-4"
            >
                <SearchField
                    v-model="q"
                    placeholder="ابحث بالاسم أو الهاتف أو رقم الملف"
                    class="sm:max-w-sm sm:flex-1"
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

            <!-- Column heads (desktop) -->
            <div
                v-if="patients.data.length"
                class="hidden grid-cols-[minmax(0,2.2fr)_minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1.2fr)_1.5rem] gap-4 border-b px-5 py-2.5 text-xs font-medium text-muted-foreground lg:grid"
            >
                <span>المريض</span>
                <span>الهاتف</span>
                <span>آخر زيارة</span>
                <span>الموعد القادم</span>
                <span />
            </div>

            <ul v-if="patients.data.length" class="divide-y">
                <li v-for="p in patients.data" :key="p.id">
                    <Link
                        :href="show(p.id)"
                        class="group grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-2 px-3 py-3 transition-colors hover:bg-muted/50 sm:px-5 lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1.2fr)_1.5rem] lg:gap-4"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <InitialsAvatar
                                :name="p.name"
                                :tone="
                                    p.gender === 'female' ? 'accent' : 'default'
                                "
                            />
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span
                                        class="truncate text-sm font-medium"
                                        >{{ p.name }}</span
                                    >
                                    <span
                                        v-if="p.hasAllergies"
                                        class="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-[#dc3c3d]/12 px-1.5 py-0.5 text-[10px] font-semibold text-[#b42d2e] dark:text-[#f08788]"
                                        title="لديه حساسية"
                                    >
                                        <ShieldAlert class="size-3" /> حساسية
                                    </span>
                                </div>
                                <div
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    <span class="tabular" dir="ltr">{{
                                        p.fileNumber
                                    }}</span>
                                    ·
                                    {{ p.gender === 'female' ? 'أنثى' : 'ذكر' }}
                                    <template v-if="p.age !== null">
                                        · {{ p.age }} سنة</template
                                    >
                                    <template v-if="isManager">
                                        · {{ p.doctor }}</template
                                    >
                                </div>
                            </div>
                        </div>

                        <ChevronLeft
                            class="size-4 text-muted-foreground transition-transform group-hover:-translate-x-0.5 lg:order-last"
                        />

                        <div
                            class="tabular col-span-2 hidden text-sm text-muted-foreground lg:col-span-1 lg:block"
                            dir="ltr"
                        >
                            <span class="block text-end">{{
                                p.phone ?? '—'
                            }}</span>
                        </div>

                        <!-- Mobile meta row -->
                        <div
                            class="col-span-2 flex flex-wrap items-center gap-x-4 gap-y-1 ps-[3.25rem] text-xs text-muted-foreground lg:hidden"
                        >
                            <span
                                v-if="p.phone"
                                class="tabular inline-flex items-center gap-1"
                                dir="ltr"
                                ><Phone class="size-3" /> {{ p.phone }}</span
                            >
                            <span>{{ formatNumber(p.visits) }} زيارة</span>
                            <span
                                v-if="p.nextAppointment"
                                class="inline-flex items-center gap-1 font-medium text-foreground"
                            >
                                <CalendarClock class="size-3" />
                                {{
                                    formatDate(p.nextAppointment, {
                                        day: 'numeric',
                                        month: 'short',
                                    })
                                }}
                            </span>
                        </div>

                        <div class="hidden text-sm lg:block">
                            <template v-if="p.lastVisit">{{
                                formatDay(p.lastVisit)
                            }}</template>
                            <span v-else class="text-muted-foreground"
                                >لا توجد زيارات</span
                            >
                            <div class="text-xs text-muted-foreground">
                                {{ formatNumber(p.visits) }} زيارة
                            </div>
                        </div>
                        <div class="hidden text-sm lg:block">
                            <span
                                v-if="p.nextAppointment"
                                class="inline-flex items-center gap-1.5 rounded-full bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground"
                            >
                                <CalendarClock class="size-3.5" />
                                {{
                                    formatDate(p.nextAppointment, {
                                        weekday: 'short',
                                        day: 'numeric',
                                        month: 'short',
                                    })
                                }}
                            </span>
                            <span v-else class="text-muted-foreground">—</span>
                        </div>
                    </Link>
                </li>
            </ul>

            <EmptyState
                v-else
                :icon="UserRoundSearch"
                :title="
                    filters.q ? 'لا يوجد مريض بهذا البحث' : 'لا توجد ملفات بعد'
                "
                :description="
                    filters.q
                        ? 'جرّب الاسم أو رقم الهاتف أو رقم الملف.'
                        : 'ابدأ بفتح ملف لأول مريض.'
                "
            />

            <div class="border-t p-3 sm:px-5" v-if="patients.last_page > 1">
                <Paginator :page="patients" />
            </div>
        </section>
    </div>

    <PatientForm
        v-model:open="creating"
        :doctors="doctors"
        :next-file-number="nextFileNumber"
    />
</template>
