<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarPlus,
    ClipboardPlus,
    Droplet,
    FilePenLine,
    FileText,
    HeartPulse,
    Pencil,
    Phone,
    Pill,
    Printer,
    Scale,
    ShieldAlert,
    Stethoscope,
    Thermometer,
    Trash2,
    TriangleAlert,
} from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import AppointmentForm from '@/components/appointments/AppointmentForm.vue';
import EmptyState from '@/components/clinic/EmptyState.vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import InitialsAvatar from '@/components/clinic/InitialsAvatar.vue';
import StatusPill from '@/components/clinic/StatusPill.vue';
import PatientForm from '@/components/patients/PatientForm.vue';
import RecordForm from '@/components/patients/RecordForm.vue';
import PrescriptionForm from '@/components/prescriptions/PrescriptionForm.vue';
import {
    formatClock,
    formatDate,
    formatDay,
    formatMoney,
    formatNumber,
} from '@/lib/clinicFormat';
import { index } from '@/routes/patients';
import { show as showPrescription } from '@/routes/prescriptions';
import { destroy } from '@/routes/records';
import type {
    AppointmentStatus,
    DoctorOption,
    MedicalRecordRow,
} from '@/types/clinic';

type AppointmentRow = {
    id: number;
    scheduledAt: string;
    date: string;
    time: string;
    status: AppointmentStatus;
    statusLabel: string;
    type: string;
    fee: number;
    isUpcoming: boolean;
};

const props = defineProps<{
    patient: {
        id: number;
        doctorId: number;
        name: string;
        fileNumber: string;
        phone: string | null;
        gender: 'male' | 'female';
        birthDate: string | null;
        age: number | null;
        bloodType: string | null;
        allergies: string | null;
        chronicConditions: string | null;
        notes: string | null;
        doctor: { name: string; specialty: string };
        createdAt: string;
    };
    records: MedicalRecordRow[];
    appointments: AppointmentRow[];
    stats: {
        visits: number;
        lastVisit: string | null;
        firstVisit: string | null;
        nextAppointment: AppointmentRow | null;
        missed: number;
    };
    doctors: DoctorOption[];
    types: { value: string; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'المرضى', href: index() }] },
});

const isManager = computed(() => usePage().props.auth.role === 'manager');
const tab = ref<'history' | 'appointments'>('history');

const editingPatient = ref(false);
const recordOpen = ref(false);
const editingRecord = ref<MedicalRecordRow | null>(null);
const bookingOpen = ref(false);
const rxOpen = ref(false);
const rxRecord = ref<MedicalRecordRow | null>(null);
const deleting = ref<MedicalRecordRow | null>(null);
const deleteOpen = computed({
    get: () => deleting.value !== null,
    set: (v) => {
        if (!v) {
            deleting.value = null;
        }
    },
});

const patientForm = computed(() => ({ ...props.patient }));
const bookingPatient = computed(() => ({
    id: props.patient.id,
    name: props.patient.name,
    fileNumber: props.patient.fileNumber,
    phone: props.patient.phone,
}));

function newRecord() {
    editingRecord.value = null;
    recordOpen.value = true;
}

function editRecord(r: MedicalRecordRow) {
    editingRecord.value = r;
    recordOpen.value = true;
}

function writeRx(r: MedicalRecordRow) {
    rxRecord.value = r;
    rxOpen.value = true;
}

function confirmDelete() {
    if (!deleting.value) {
        return;
    }

    router.delete(destroy.url(deleting.value.id), {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
    });
}

// "?rx=<recordId>" (from the prescription page's edit button) opens that visit's prescription.
onMounted(() => {
    const id = Number(new URLSearchParams(window.location.search).get('rx'));
    const record = props.records.find((r) => r.id === id);

    if (record) {
        writeRx(record);
    }
});

const tel = computed(() =>
    props.patient.phone
        ? `tel:${props.patient.phone.replace(/\s+/g, '')}`
        : null,
);
</script>

<template>
    <Head :title="patient.name" />

    <div
        class="mx-auto flex w-full max-w-[1100px] flex-col gap-4 p-3 sm:gap-5 sm:p-5 lg:p-6"
    >
        <!-- Identity -->
        <section
            class="animate-rise overflow-hidden rounded-3xl border bg-card"
        >
            <div class="grid-paper flex items-start gap-3 p-4 sm:gap-4 sm:p-6">
                <InitialsAvatar
                    :name="patient.name"
                    size="lg"
                    :tone="patient.gender === 'female' ? 'accent' : 'ink'"
                />
                <div class="min-w-0 flex-1">
                    <h1
                        class="text-xl leading-tight font-semibold text-balance sm:text-2xl"
                    >
                        {{ patient.name }}
                    </h1>
                    <p
                        class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground"
                    >
                        <span
                            class="tabular rounded-md bg-muted px-1.5 py-0.5 text-xs font-medium text-foreground"
                            dir="ltr"
                            >{{ patient.fileNumber }}</span
                        >
                        <span>{{
                            patient.gender === 'female' ? 'أنثى' : 'ذكر'
                        }}</span>
                        <span v-if="patient.age !== null"
                            >· {{ patient.age }} سنة</span
                        >
                        <span
                            v-if="patient.bloodType"
                            class="inline-flex items-center gap-0.5"
                        >
                            · <Droplet class="size-3.5 text-[#dc3c3d]" /> <span
                                dir="ltr"
                                >{{ patient.bloodType }}</span
                            >
                        </span>
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        <Stethoscope class="inline size-3.5" />
                        {{ patient.doctor.name }} ·
                        {{ patient.doctor.specialty }}
                    </p>
                </div>
                <a
                    v-if="tel"
                    :href="tel"
                    class="grid size-12 shrink-0 place-items-center rounded-2xl bg-secondary text-secondary-foreground transition hover:opacity-90 sm:hidden"
                    :aria-label="`اتصال بـ ${patient.name}`"
                >
                    <Phone class="size-5" />
                </a>
            </div>

            <!-- Medical alerts: always visible above everything else -->
            <div
                v-if="patient.allergies || patient.chronicConditions"
                class="grid gap-2 border-t p-3 sm:grid-cols-2 sm:p-4"
            >
                <div
                    v-if="patient.allergies"
                    class="flex items-start gap-2.5 rounded-2xl bg-[#dc3c3d]/10 p-3 text-[#9f2627] dark:text-[#f08788]"
                >
                    <ShieldAlert class="mt-0.5 size-5 shrink-0" />
                    <div>
                        <div class="text-xs font-semibold">حساسية</div>
                        <div class="text-sm font-medium">
                            {{ patient.allergies }}
                        </div>
                    </div>
                </div>
                <div
                    v-if="patient.chronicConditions"
                    class="flex items-start gap-2.5 rounded-2xl bg-[#fbb315]/15 p-3 text-[#7a5200] dark:text-[#fcd06b]"
                >
                    <TriangleAlert class="mt-0.5 size-5 shrink-0" />
                    <div>
                        <div class="text-xs font-semibold">أمراض مزمنة</div>
                        <div class="text-sm font-medium">
                            {{ patient.chronicConditions }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions: big touch targets -->
            <div
                class="grid grid-cols-3 gap-2 border-t p-3 sm:flex sm:justify-end sm:p-4"
            >
                <button
                    type="button"
                    class="flex flex-col items-center justify-center gap-1 rounded-2xl bg-primary px-3 py-2.5 text-xs font-medium text-primary-foreground shadow-sm transition hover:opacity-90 sm:h-10 sm:flex-row sm:gap-2 sm:rounded-xl sm:text-sm"
                    @click="newRecord"
                >
                    <ClipboardPlus class="size-5 sm:size-4" /> زيارة جديدة
                </button>
                <button
                    type="button"
                    class="flex flex-col items-center justify-center gap-1 rounded-2xl border bg-card px-3 py-2.5 text-xs font-medium transition hover:bg-muted sm:h-10 sm:flex-row sm:gap-2 sm:rounded-xl sm:text-sm"
                    @click="bookingOpen = true"
                >
                    <CalendarPlus class="size-5 sm:size-4" /> حجز موعد
                </button>
                <button
                    type="button"
                    class="flex flex-col items-center justify-center gap-1 rounded-2xl border bg-card px-3 py-2.5 text-xs font-medium transition hover:bg-muted sm:h-10 sm:flex-row sm:gap-2 sm:rounded-xl sm:text-sm"
                    @click="editingPatient = true"
                >
                    <Pencil class="size-5 sm:size-4" /> تعديل البيانات
                </button>
            </div>
        </section>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-4">
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">عدد الزيارات</div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(stats.visits) }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">آخر زيارة</div>
                <div class="mt-1 text-sm font-semibold">
                    {{ stats.lastVisit ? formatDay(stats.lastVisit) : '—' }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">الموعد القادم</div>
                <div class="mt-1 text-sm font-semibold">
                    <template v-if="stats.nextAppointment">
                        {{ formatDay(stats.nextAppointment.date) }}
                        <span class="tabular text-muted-foreground">{{
                            formatClock(stats.nextAppointment.time)
                        }}</span>
                    </template>
                    <template v-else>—</template>
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">
                    مواعيد لم يحضرها
                </div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(stats.missed) }}
                </div>
            </div>
        </div>

        <p
            v-if="patient.notes"
            class="rounded-2xl border border-dashed bg-card px-4 py-3 text-sm leading-relaxed"
        >
            <span class="font-semibold">ملاحظات: </span>{{ patient.notes }}
        </p>

        <!-- Tabs (sticky under the header on phones) -->
        <div
            class="sticky top-0 z-20 -mx-3 bg-background/90 px-3 py-2 backdrop-blur sm:static sm:mx-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none"
        >
            <div
                class="grid grid-cols-2 gap-1 rounded-2xl bg-muted p-1 sm:inline-grid sm:w-auto"
                role="tablist"
                aria-label="أقسام الملف"
            >
                <button
                    v-for="t in [
                        {
                            key: 'history',
                            label: 'الهيستوري الطبي',
                            count: records.length,
                        },
                        {
                            key: 'appointments',
                            label: 'المواعيد',
                            count: appointments.length,
                        },
                    ] as const"
                    :key="t.key"
                    type="button"
                    role="tab"
                    :aria-selected="tab === t.key"
                    class="flex h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-medium transition sm:h-10"
                    :class="
                        tab === t.key
                            ? 'bg-card shadow-sm'
                            : 'text-muted-foreground'
                    "
                    @click="tab = t.key"
                >
                    {{ t.label }}
                    <span
                        class="tabular rounded-full bg-background px-1.5 text-[11px]"
                        >{{ t.count }}</span
                    >
                </button>
            </div>
        </div>

        <!-- Medical history timeline -->
        <section v-if="tab === 'history'" aria-label="الهيستوري الطبي">
            <ol v-if="records.length" class="relative grid gap-3 sm:gap-4">
                <li
                    v-for="r in records"
                    :key="r.id"
                    class="relative ps-6 sm:ps-8"
                >
                    <span
                        class="absolute inset-y-0 start-[7px] w-px bg-border sm:start-[11px]"
                        aria-hidden="true"
                    />
                    <span
                        class="absolute start-0 top-5 size-[15px] rounded-full border-[3px] border-background bg-viz sm:size-[23px] sm:border-[5px]"
                        aria-hidden="true"
                    />

                    <article class="rounded-3xl border bg-card">
                        <header
                            class="flex items-start justify-between gap-2 border-b px-4 py-3"
                        >
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold">
                                    {{ formatDay(r.visitDate, true) }}
                                </h3>
                                <p
                                    v-if="isManager"
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{ r.doctor }}
                                </p>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <button
                                    type="button"
                                    class="grid size-11 place-items-center rounded-xl text-muted-foreground hover:bg-muted hover:text-foreground sm:size-9"
                                    aria-label="تعديل الزيارة"
                                    @click="editRecord(r)"
                                >
                                    <FilePenLine class="size-4.5" />
                                </button>
                                <button
                                    type="button"
                                    class="grid size-11 place-items-center rounded-xl text-muted-foreground hover:bg-destructive/10 hover:text-destructive sm:size-9"
                                    aria-label="حذف الزيارة"
                                    @click="deleting = r"
                                >
                                    <Trash2 class="size-4.5" />
                                </button>
                            </div>
                        </header>

                        <div
                            class="grid gap-3 p-4 text-[15px] leading-relaxed sm:text-sm"
                        >
                            <div v-if="r.complaint">
                                <div
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    الشكوى
                                </div>
                                <p>{{ r.complaint }}</p>
                            </div>
                            <div>
                                <div
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    التشخيص
                                </div>
                                <p class="font-semibold">{{ r.diagnosis }}</p>
                            </div>
                            <div v-if="r.treatment">
                                <div
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    العلاج / الخطة
                                </div>
                                <p>{{ r.treatment }}</p>
                            </div>

                            <ul
                                v-if="
                                    r.bloodPressure ||
                                    r.weightKg ||
                                    r.temperatureC
                                "
                                class="flex flex-wrap gap-2"
                                aria-label="العلامات الحيوية"
                            >
                                <li
                                    v-if="r.bloodPressure"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1.5 text-xs"
                                >
                                    <HeartPulse class="size-3.5" /> الضغط
                                    <span
                                        class="tabular font-semibold"
                                        dir="ltr"
                                        >{{ r.bloodPressure }}</span
                                    >
                                </li>
                                <li
                                    v-if="r.weightKg"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1.5 text-xs"
                                >
                                    <Scale class="size-3.5" /> <span
                                        class="tabular font-semibold"
                                        >{{ r.weightKg }}</span
                                    >
                                    كجم
                                </li>
                                <li
                                    v-if="r.temperatureC"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1.5 text-xs"
                                >
                                    <Thermometer class="size-3.5" /> <span
                                        class="tabular font-semibold"
                                        >{{ r.temperatureC }}</span
                                    >°م
                                </li>
                            </ul>

                            <p
                                v-if="r.notes"
                                class="text-sm text-muted-foreground"
                            >
                                {{ r.notes }}
                            </p>
                            <p
                                v-if="r.followUpOn"
                                class="inline-flex items-center gap-1.5 text-sm font-medium"
                            >
                                <CalendarClock class="size-4 text-primary" />
                                متابعة يوم {{ formatDay(r.followUpOn, true) }}
                            </p>
                        </div>

                        <!-- Prescription -->
                        <footer class="border-t p-3 sm:p-4">
                            <div
                                v-if="r.prescription"
                                class="rounded-2xl bg-secondary/60 p-3"
                            >
                                <div
                                    class="mb-2 flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="inline-flex items-center gap-1.5 text-sm font-semibold"
                                    >
                                        <Pill class="size-4 text-primary" />
                                        الروشتة
                                        <span
                                            class="tabular text-xs font-normal text-muted-foreground"
                                            dir="ltr"
                                            >{{ r.prescription.code }}</span
                                        >
                                    </span>
                                </div>
                                <ol class="grid gap-1.5">
                                    <li
                                        v-for="(item, i) in r.prescription
                                            .items"
                                        :key="i"
                                        class="flex gap-2 text-sm"
                                    >
                                        <span
                                            class="tabular w-4 shrink-0 text-muted-foreground"
                                            >{{ i + 1 }}.</span
                                        >
                                        <span class="min-w-0">
                                            <span
                                                class="font-medium"
                                                dir="auto"
                                                >{{ item.name }}</span
                                            >
                                            <span
                                                v-if="
                                                    item.dose ||
                                                    item.frequency ||
                                                    item.duration
                                                "
                                                class="block text-xs text-muted-foreground"
                                            >
                                                {{
                                                    [
                                                        item.dose,
                                                        item.frequency,
                                                        item.duration,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')
                                                }}
                                            </span>
                                        </span>
                                    </li>
                                </ol>
                                <div
                                    class="mt-3 grid grid-cols-2 gap-2 sm:flex"
                                >
                                    <Link
                                        :href="
                                            showPrescription(r.prescription.id)
                                        "
                                        class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-medium text-primary-foreground sm:h-9"
                                    >
                                        <Printer class="size-4" /> عرض وطباعة
                                    </Link>
                                    <button
                                        type="button"
                                        class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl border bg-card px-4 text-sm font-medium hover:bg-muted sm:h-9"
                                        @click="writeRx(r)"
                                    >
                                        <Pencil class="size-4" /> تعديل
                                    </button>
                                </div>
                            </div>
                            <button
                                v-else
                                type="button"
                                class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-2xl border border-dashed text-sm font-medium text-primary transition hover:bg-muted sm:h-10"
                                @click="writeRx(r)"
                            >
                                <FileText class="size-4" /> كتابة روشتة لهذه
                                الزيارة
                            </button>
                        </footer>
                    </article>
                </li>
            </ol>
            <div v-else class="rounded-3xl border bg-card">
                <EmptyState
                    :icon="ClipboardPlus"
                    title="لا توجد زيارات مسجلة"
                    description="سجّل أول زيارة لتبدأ الهيستوري الطبي."
                >
                    <button
                        type="button"
                        class="h-11 rounded-xl bg-primary px-5 text-sm font-medium text-primary-foreground"
                        @click="newRecord"
                    >
                        تسجيل زيارة
                    </button>
                </EmptyState>
            </div>
        </section>

        <!-- Appointments -->
        <section
            v-else
            class="rounded-3xl border bg-card"
            aria-label="المواعيد"
        >
            <ul v-if="appointments.length" class="divide-y">
                <li
                    v-for="a in appointments"
                    :key="a.id"
                    class="flex items-center gap-3 px-4 py-3"
                    :class="a.isUpcoming ? 'bg-secondary/40' : ''"
                >
                    <div class="w-14 shrink-0 text-center">
                        <div class="tabular text-lg leading-none font-semibold">
                            {{ new Date(a.date + 'T00:00').getDate() }}
                        </div>
                        <div class="mt-1 text-[11px] text-muted-foreground">
                            {{
                                formatDate(new Date(`${a.date}T12:00:00`), {
                                    month: 'short',
                                })
                            }}
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium">{{ a.type }}</div>
                        <div class="tabular text-xs text-muted-foreground">
                            {{ formatClock(a.time) }} · {{ formatMoney(a.fee) }}
                        </div>
                    </div>
                    <StatusPill :status="a.status" :label="a.statusLabel" />
                </li>
            </ul>
            <EmptyState
                v-else
                :icon="CalendarClock"
                title="لا توجد مواعيد"
                description="احجز أول موعد لهذا المريض."
            />
        </section>
    </div>

    <PatientForm
        v-model:open="editingPatient"
        :patient="patientForm"
        :doctors="doctors"
    />
    <RecordForm
        v-model:open="recordOpen"
        :patient-id="patient.id"
        :record="editingRecord"
    />
    <PrescriptionForm
        v-model:open="rxOpen"
        :record-id="rxRecord?.id ?? null"
        :diagnosis="rxRecord?.diagnosis"
        :initial="rxRecord?.prescription ?? null"
    />
    <AppointmentForm
        v-model:open="bookingOpen"
        :types="types"
        :patient="bookingPatient"
    />

    <FormDialog
        v-model:open="deleteOpen"
        title="حذف الزيارة؟"
        description="ستُحذف الزيارة وروشتتها من الهيستوري ولا يمكن استرجاعها."
    >
        <p v-if="deleting" class="rounded-2xl bg-muted p-3 text-sm">
            {{ formatDay(deleting.visitDate, true) }} —
            <span class="font-semibold">{{ deleting.diagnosis }}</span>
        </p>
        <template #footer>
            <button
                type="button"
                class="h-11 rounded-xl border px-5 text-sm font-medium hover:bg-muted sm:h-10"
                @click="deleting = null"
            >
                تراجع
            </button>
            <button
                type="button"
                class="h-11 rounded-xl bg-destructive px-5 text-sm font-medium text-white hover:opacity-90 sm:h-10"
                @click="confirmDelete"
            >
                حذف نهائي
            </button>
        </template>
    </FormDialog>
</template>
