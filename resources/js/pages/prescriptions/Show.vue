<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    FileDown,
    LoaderCircle,
    PencilLine,
    Printer,
    Send,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import PrescriptionSheet from '@/components/prescriptions/PrescriptionSheet.vue';
import type { RxItem } from '@/components/prescriptions/PrescriptionSheet.vue';
import { usePrescriptionPdf } from '@/components/prescriptions/usePrescriptionPdf';
import { formatDay } from '@/lib/clinicFormat';
import { index as patientsIndex, show as patientShow } from '@/routes/patients';

const props = defineProps<{
    prescription: {
        id: number;
        code: string;
        items: RxItem[];
        instructions: string | null;
        issuedAt: string;
        diagnosis: string | null;
        followUpOn: string | null;
        recordId: number;
    };
    patient: {
        id: number;
        name: string;
        fileNumber: string;
        age: number | null;
        gender: 'male' | 'female';
        phone: string | null;
        whatsapp: string | null;
        allergies: string | null;
    };
    doctor: { name: string; specialty: string; phone: string | null };
    clinic: {
        name: string;
        address: string | null;
        phone: string | null;
        hours: string | null;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'المرضى', href: patientsIndex() }],
    },
});

const sheet = ref<HTMLElement | null>(null);
const frame = ref<HTMLElement | null>(null);
const scale = ref(1);
const { busy, build, download } = usePrescriptionPdf();
const action = ref<'pdf' | 'whatsapp' | null>(null);

const fileName = computed(
    () =>
        `روشتة-${props.patient.name.replace(/\s+/g, '-')}-${props.prescription.issuedAt}.pdf`,
);

// Fit the fixed-size A5 sheet into narrow screens.
function fit() {
    if (frame.value) {
        scale.value = Math.min(1, frame.value.clientWidth / 560);
    }
}

onMounted(() => {
    fit();
    window.addEventListener('resize', fit);
});
onBeforeUnmount(() => window.removeEventListener('resize', fit));

function print() {
    window.print();
}

async function savePdf() {
    if (!sheet.value) {
        return;
    }

    action.value = 'pdf';

    try {
        download(await build(sheet.value, fileName.value));
        toast.success('تم تنزيل الروشتة PDF');
    } catch {
        toast.error('تعذّر إنشاء ملف PDF');
    } finally {
        action.value = null;
    }
}

const message = computed(() => {
    const lines = props.prescription.items.map(
        (i, n) =>
            `${n + 1}. ${i.name}${[i.dose, i.frequency, i.duration].filter(Boolean).length ? ' — ' + [i.dose, i.frequency, i.duration].filter(Boolean).join(' · ') : ''}`,
    );

    return [
        `مرحباً ${props.patient.name}،`,
        `مرفق روشتة زيارتك بتاريخ ${formatDay(props.prescription.issuedAt)} من ${props.doctor.name} (${props.clinic.name}).`,
        '',
        ...lines,
        ...(props.prescription.instructions
            ? ['', `تعليمات: ${props.prescription.instructions}`]
            : []),
        '',
        'مع تمنياتنا بالشفاء العاجل.',
    ].join('\n');
});

/**
 * Phones/tablets: share the PDF file itself through the system sheet (pick WhatsApp).
 * Computers: download the PDF and open the patient's WhatsApp chat with the message ready.
 */
async function sendWhatsapp() {
    if (!sheet.value || !props.patient.whatsapp) {
        return;
    }

    action.value = 'whatsapp';

    try {
        const file = await build(sheet.value, fileName.value);

        if (navigator.canShare?.({ files: [file] })) {
            await navigator.share({
                files: [file],
                title: 'روشتة',
                text: message.value,
            });

            return;
        }

        download(file);
        window.open(
            `https://wa.me/${props.patient.whatsapp}?text=${encodeURIComponent(message.value)}`,
            '_blank',
            'noopener',
        );
        toast.success('تم تنزيل الروشتة وفتح محادثة المريض', {
            description: 'اسحب ملف PDF من التنزيلات داخل المحادثة لإرساله.',
            duration: 8000,
        });
    } catch (e) {
        if ((e as DOMException)?.name !== 'AbortError') {
            toast.error('تعذّر تجهيز الروشتة للإرسال');
        }
    } finally {
        action.value = null;
    }
}
</script>

<template>
    <Head :title="`روشتة ${patient.name}`" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-3 sm:p-5 lg:p-6">
        <!-- Toolbar (never printed) -->
        <div
            class="rx-no-print flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="min-w-0">
                <Link
                    :href="patientShow(patient.id)"
                    class="inline-flex items-center gap-1 text-[13px] text-muted-foreground hover:text-foreground"
                >
                    <ArrowRight class="size-4" /> ملف {{ patient.name }}
                </Link>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">
                    روشتة
                    <span class="tabular text-muted-foreground" dir="ltr">{{
                        prescription.code
                    }}</span>
                </h1>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                <button
                    type="button"
                    class="col-span-2 inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-[#1fa855] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1b974c] disabled:opacity-60 sm:h-10"
                    :disabled="busy || !patient.whatsapp"
                    :title="
                        patient.whatsapp
                            ? `إرسال إلى ${patient.phone}`
                            : 'لا يوجد رقم هاتف للمريض'
                    "
                    @click="sendWhatsapp"
                >
                    <LoaderCircle
                        v-if="action === 'whatsapp'"
                        class="size-4 animate-spin"
                    />
                    <Send v-else class="size-4" />
                    إرسال PDF على واتساب
                </button>
                <button
                    type="button"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-medium text-primary-foreground shadow-sm transition hover:opacity-90 sm:h-10"
                    @click="print"
                >
                    <Printer class="size-4" /> طباعة
                </button>
                <button
                    type="button"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border bg-card px-4 text-sm font-medium transition hover:bg-muted disabled:opacity-60 sm:h-10"
                    :disabled="busy"
                    @click="savePdf"
                >
                    <LoaderCircle
                        v-if="action === 'pdf'"
                        class="size-4 animate-spin"
                    />
                    <FileDown v-else class="size-4" />
                    تحميل PDF
                </button>
                <Link
                    :href="
                        patientShow(
                            { patient: patient.id },
                            { query: { rx: prescription.recordId } },
                        )
                    "
                    class="col-span-2 inline-flex h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-medium text-muted-foreground transition hover:bg-muted sm:col-span-1 sm:h-10"
                >
                    <PencilLine class="size-4" /> تعديل
                </Link>
            </div>
        </div>

        <p
            v-if="!patient.whatsapp"
            class="rx-no-print -mt-2 rounded-xl bg-muted px-3 py-2 text-xs text-muted-foreground"
        >
            لا يوجد رقم هاتف في ملف المريض، أضِفه من ملفه لتفعيل الإرسال على
            واتساب.
        </p>

        <!-- Phones: the same prescription at a readable size (the paper below is scaled down) -->
        <section
            class="rx-no-print grid gap-3 rounded-3xl border bg-card p-4 sm:hidden"
            aria-label="محتوى الروشتة"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-base font-semibold">
                        {{ patient.name }}
                    </div>
                    <div class="text-sm text-muted-foreground">
                        {{ formatDay(prescription.issuedAt, true) }}
                    </div>
                </div>
                <span
                    class="tabular shrink-0 rounded-lg bg-muted px-2 py-1 text-xs"
                    dir="ltr"
                    >{{ prescription.code }}</span
                >
            </div>
            <p
                v-if="patient.allergies"
                class="rounded-2xl bg-[#dc3c3d]/10 px-3 py-2 text-sm font-medium text-[#9f2627] dark:text-[#f08788]"
            >
                ⚠ حساسية: {{ patient.allergies }}
            </p>
            <p v-if="prescription.diagnosis" class="text-[15px]">
                <span class="text-muted-foreground">التشخيص: </span
                >{{ prescription.diagnosis }}
            </p>
            <ol class="grid gap-2">
                <li
                    v-for="(item, i) in prescription.items"
                    :key="i"
                    class="flex gap-3 rounded-2xl bg-secondary/60 p-3"
                >
                    <span
                        class="tabular grid size-7 shrink-0 place-items-center rounded-full bg-primary text-sm font-semibold text-primary-foreground"
                        >{{ i + 1 }}</span
                    >
                    <div class="min-w-0">
                        <div class="text-base font-semibold" dir="auto">
                            {{ item.name }}
                        </div>
                        <div
                            class="mt-0.5 grid gap-0.5 text-[15px] text-muted-foreground"
                        >
                            <span v-if="item.dose"
                                >الجرعة:
                                <span class="text-foreground">{{
                                    item.dose
                                }}</span></span
                            >
                            <span v-if="item.frequency"
                                >المرات:
                                <span class="text-foreground">{{
                                    item.frequency
                                }}</span></span
                            >
                            <span v-if="item.duration"
                                >المدة:
                                <span class="text-foreground">{{
                                    item.duration
                                }}</span></span
                            >
                        </div>
                    </div>
                </li>
            </ol>
            <p
                v-if="prescription.instructions"
                class="rounded-2xl border border-dashed p-3 text-[15px] leading-relaxed"
            >
                <span class="block text-xs font-semibold text-muted-foreground"
                    >تعليمات</span
                >{{ prescription.instructions }}
            </p>
            <p v-if="prescription.followUpOn" class="text-[15px] font-medium">
                متابعة يوم {{ formatDay(prescription.followUpOn, true) }}
            </p>
        </section>
        <h2
            class="rx-no-print -mb-2 text-sm font-medium text-muted-foreground sm:hidden"
        >
            شكل الروشتة المطبوعة
        </h2>

        <!-- Sheet preview -->
        <div ref="frame" class="rx-frame flex justify-center">
            <div
                class="rx-paper origin-top overflow-hidden rounded-md shadow-[0_24px_60px_-28px_rgb(10_40_45/0.5),0_0_0_1px_rgb(10_40_45/0.06)]"
                :style="{
                    width: `${560 * scale}px`,
                    height: `${794 * scale}px`,
                }"
            >
                <div
                    data-rx-scale
                    class="origin-top-right"
                    :style="{ transform: `scale(${scale})` }"
                >
                    <div ref="sheet">
                        <PrescriptionSheet
                            :code="prescription.code"
                            :issued-at="prescription.issuedAt"
                            :items="prescription.items"
                            :instructions="prescription.instructions"
                            :diagnosis="prescription.diagnosis"
                            :follow-up-on="prescription.followUpOn"
                            :patient="patient"
                            :doctor="doctor"
                            :clinic="clinic"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style>
@media print {
    @page {
        size: A5 portrait;
        margin: 0;
    }

    html,
    body {
        background: #fff !important;
    }

    /* Print only the sheet, at its real size. */
    body * {
        visibility: hidden !important;
    }

    .rx-sheet,
    .rx-sheet * {
        visibility: visible !important;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }

    .rx-sheet {
        position: fixed !important;
        inset: 0 0 auto auto;
        width: 148mm !important;
        height: 210mm !important;
    }

    [data-rx-scale] {
        transform: none !important;
    }

    .rx-paper {
        box-shadow: none !important;
    }
}
</style>
