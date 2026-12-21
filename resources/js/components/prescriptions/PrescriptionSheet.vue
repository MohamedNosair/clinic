<script setup lang="ts">
import { formatDay } from '@/lib/clinicFormat';

export type RxItem = {
    name: string;
    dose: string | null;
    frequency: string | null;
    duration: string | null;
};

defineProps<{
    code: string;
    issuedAt: string;
    items: RxItem[];
    instructions: string | null;
    diagnosis: string | null;
    followUpOn: string | null;
    patient: {
        name: string;
        fileNumber: string;
        age: number | null;
        gender: 'male' | 'female';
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
</script>

<template>
    <!--
        A5 sheet (148 × 210 mm at 96dpi ≈ 560 × 794 px). Plain hex colours
        so the canvas renderer and printers reproduce it exactly.
    -->
    <article
        dir="rtl"
        class="rx-sheet relative flex h-[794px] w-[560px] flex-col overflow-hidden bg-white text-[#16323a]"
        style="font-family: 'IBM Plex Sans Arabic', sans-serif"
    >
        <!-- Header -->
        <header class="relative bg-[#0f3b40] px-8 pt-7 pb-6 text-white">
            <svg
                class="absolute inset-x-0 bottom-0 h-10 w-full"
                viewBox="0 0 560 40"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <path
                    d="M0 28 H210 l8 -4 l6 4 h16 l7 -22 l11 34 l8 -20 l5 8 h24 l8 -5 l7 5 H560"
                    fill="none"
                    stroke="#5ee0cc"
                    stroke-opacity="0.45"
                    stroke-width="1.6"
                />
            </svg>
            <div class="relative flex items-start justify-between gap-4">
                <div>
                    <div class="text-[22px] leading-tight font-bold">
                        {{ doctor.name }}
                    </div>
                    <div class="mt-1 text-[13px] text-[#a9e8de]">
                        أخصائي {{ doctor.specialty }}
                    </div>
                </div>
                <div class="flex items-center gap-2.5 text-start">
                    <div class="text-[11px] leading-snug text-[#cfe3e0]">
                        <div class="text-[13px] font-semibold text-white">
                            {{ clinic.name }}
                        </div>
                        <div v-if="clinic.phone" dir="ltr" class="text-end">
                            {{ clinic.phone }}
                        </div>
                    </div>
                    <svg
                        viewBox="0 0 32 32"
                        class="size-10 shrink-0"
                        aria-hidden="true"
                    >
                        <rect width="32" height="32" rx="9" fill="#5ee0cc" />
                        <path
                            fill="#0f3b40"
                            d="M13 6h6a1.5 1.5 0 0 1 1.5 1.5V12H25a1.5 1.5 0 0 1 1.5 1.5v6A1.5 1.5 0 0 1 25 21h-4.5v4.5A1.5 1.5 0 0 1 19 27h-6a1.5 1.5 0 0 1-1.5-1.5V21H7a1.5 1.5 0 0 1-1.5-1.5v-6A1.5 1.5 0 0 1 7 12h4.5V7.5A1.5 1.5 0 0 1 13 6Z"
                        />
                    </svg>
                </div>
            </div>
        </header>

        <!-- Patient strip -->
        <section
            class="grid grid-cols-[1fr_auto] gap-x-4 gap-y-1 border-b border-[#e3ebe9] bg-[#f5f9f8] px-8 py-3.5 text-[12px]"
        >
            <div>
                <span class="text-[#6b8189]">المريض: </span>
                <span class="text-[14px] font-semibold">{{
                    patient.name
                }}</span>
            </div>
            <div class="text-end">
                <span class="text-[#6b8189]">التاريخ: </span>
                <span class="font-semibold"
                    >{{ formatDay(issuedAt) }} {{ issuedAt.slice(0, 4) }}</span
                >
            </div>
            <div class="text-[#6b8189]">
                {{ patient.gender === 'female' ? 'أنثى' : 'ذكر' }}
                <template v-if="patient.age !== null">
                    · {{ patient.age }} سنة</template
                >
                · ملف <span dir="ltr">{{ patient.fileNumber }}</span>
            </div>
            <div class="text-end text-[#6b8189]" dir="ltr">{{ code }}</div>
        </section>

        <div
            v-if="patient.allergies"
            class="mx-8 mt-3 rounded-md border border-[#f1b9b9] bg-[#fdf0f0] px-3 py-1.5 text-[11.5px] text-[#a12b2c]"
        >
            ⚠ حساسية: {{ patient.allergies }}
        </div>

        <!-- Body -->
        <section class="flex-1 px-8 pt-4">
            <div v-if="diagnosis" class="mb-3 text-[12px] text-[#6b8189]">
                التشخيص:
                <span class="font-medium text-[#16323a]">{{ diagnosis }}</span>
            </div>

            <div
                class="mb-2 font-serif text-[34px] leading-none font-bold text-[#0f6f68]"
                dir="ltr"
                style="font-family: Georgia, serif"
            >
                ℞
            </div>

            <ol class="space-y-3">
                <li v-for="(item, i) in items" :key="i" class="flex gap-3">
                    <span
                        class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-[#e3f4f1] text-[11px] font-bold text-[#0f6f68]"
                        >{{ i + 1 }}</span
                    >
                    <div
                        class="min-w-0 flex-1 border-b border-dashed border-[#dbe5e3] pb-2.5"
                    >
                        <div class="text-[14.5px] font-bold" dir="auto">
                            {{ item.name }}
                        </div>
                        <div
                            class="mt-1 flex flex-wrap gap-x-4 gap-y-0.5 text-[12px] text-[#40575f]"
                        >
                            <span v-if="item.dose"
                                ><span class="text-[#8aa0a7]">الجرعة:</span>
                                {{ item.dose }}</span
                            >
                            <span v-if="item.frequency"
                                ><span class="text-[#8aa0a7]">المرات:</span>
                                {{ item.frequency }}</span
                            >
                            <span v-if="item.duration"
                                ><span class="text-[#8aa0a7]">المدة:</span>
                                {{ item.duration }}</span
                            >
                        </div>
                    </div>
                </li>
            </ol>

            <div
                v-if="instructions"
                class="mt-4 rounded-lg bg-[#f5f9f8] px-4 py-3 text-[12.5px] leading-relaxed"
            >
                <div class="mb-0.5 text-[11px] font-semibold text-[#0f6f68]">
                    تعليمات
                </div>
                {{ instructions }}
            </div>

            <div v-if="followUpOn" class="mt-3 text-[12px]">
                <span class="text-[#6b8189]">موعد المتابعة:</span>
                <span class="font-semibold">
                    {{ formatDay(followUpOn, true) }}</span
                >
            </div>
        </section>

        <!-- Signature + footer -->
        <div class="flex items-end justify-between px-8 pb-4">
            <div class="text-[10px] text-[#8aa0a7]">
                مع تمنياتنا بالشفاء العاجل
            </div>
            <div class="w-40 text-center">
                <div class="h-10 border-b border-[#9fb3b8]" />
                <div class="mt-1 text-[11px] text-[#6b8189]">توقيع الطبيب</div>
            </div>
        </div>
        <footer
            class="flex flex-wrap items-center justify-center gap-x-3 gap-y-0.5 border-t-4 border-[#5ee0cc] bg-[#0f3b40] px-6 py-2.5 text-[10.5px] text-[#cfe3e0]"
        >
            <span v-if="clinic.address">{{ clinic.address }}</span>
            <span v-if="clinic.phone" dir="ltr">☎ {{ clinic.phone }}</span>
            <span v-if="clinic.hours">{{ clinic.hours }}</span>
        </footer>
    </article>
</template>
