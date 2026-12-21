<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { computed, watch } from 'vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import FormField from '@/components/clinic/FormField.vue';
import FormStep from '@/components/clinic/FormStep.vue';
import { isoDate } from '@/lib/clinicFormat';
import { fieldClass, textareaClass } from '@/lib/fieldStyles';
import { store, update } from '@/routes/patients';
import type { DoctorOption } from '@/types/clinic';

export type PatientFormValue = {
    id: number;
    doctorId: number;
    name: string;
    phone: string | null;
    gender: 'male' | 'female';
    birthDate: string | null;
    bloodType: string | null;
    allergies: string | null;
    chronicConditions: string | null;
    notes: string | null;
};

const props = defineProps<{
    patient?: PatientFormValue | null;
    doctors: DoctorOption[];
    nextFileNumber?: string;
}>();
const open = defineModel<boolean>('open', { default: false });

const isManager = computed(() => usePage().props.auth.role === 'manager');
const editing = computed(() => !!props.patient);
const bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const today = isoDate();

const form = useForm({
    name: '',
    phone: '',
    gender: 'male' as 'male' | 'female',
    birth_date: '',
    blood_type: '',
    allergies: '',
    chronic_conditions: '',
    notes: '',
    doctor_id: null as number | null,
});

function fill() {
    const p = props.patient;
    form.defaults({
        name: p?.name ?? '',
        phone: p?.phone ?? '',
        gender: p?.gender ?? 'male',
        birth_date: p?.birthDate ?? '',
        blood_type: p?.bloodType ?? '',
        allergies: p?.allergies ?? '',
        chronic_conditions: p?.chronicConditions ?? '',
        notes: p?.notes ?? '',
        doctor_id:
            p?.doctorId ??
            (props.doctors.length === 1 ? props.doctors[0].id : null),
    });
    form.reset();
    form.clearErrors();
}

watch(open, (isOpen) => isOpen && fill(), { immediate: true });

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (props.patient) {
        form.put(update.url(props.patient.id), options);
    } else {
        form.post(store.url(), options);
    }
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="editing ? 'تعديل بيانات المريض' : 'ملف مريض جديد'"
        :description="
            editing ? undefined : `سيأخذ الملف الرقم ${nextFileNumber ?? ''}`
        "
        wide
        :steps="['البيانات الأساسية', 'المعلومات الطبية']"
        :errors="form.errors"
    >
        <form
            id="patient-form"
            class="grid gap-4 sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <FormStep :index="0">
                <FormField
                    label="الاسم بالكامل"
                    for="p-name"
                    :error="form.errors.name"
                    class="sm:col-span-2"
                >
                    <input
                        id="p-name"
                        v-model="form.name"
                        :class="fieldClass"
                        autocomplete="off"
                        required
                        :aria-invalid="!!form.errors.name"
                    />
                </FormField>

                <FormField
                    label="رقم الهاتف"
                    for="p-phone"
                    :error="form.errors.phone"
                    optional
                >
                    <input
                        id="p-phone"
                        v-model="form.phone"
                        type="tel"
                        inputmode="tel"
                        dir="ltr"
                        :class="[fieldClass, 'text-start']"
                        placeholder="01xxxxxxxxx"
                    />
                </FormField>

                <FormField label="النوع" :error="form.errors.gender">
                    <div
                        class="grid h-11 grid-cols-2 gap-1 rounded-xl bg-muted p-1 sm:h-10"
                        role="radiogroup"
                        aria-label="النوع"
                    >
                        <button
                            v-for="g in [
                                { v: 'male', l: 'ذكر' },
                                { v: 'female', l: 'أنثى' },
                            ] as const"
                            :key="g.v"
                            type="button"
                            role="radio"
                            :aria-checked="form.gender === g.v"
                            class="rounded-lg text-sm font-medium transition"
                            :class="
                                form.gender === g.v
                                    ? 'bg-card shadow-sm'
                                    : 'text-muted-foreground'
                            "
                            @click="form.gender = g.v"
                        >
                            {{ g.l }}
                        </button>
                    </div>
                </FormField>

                <FormField
                    label="تاريخ الميلاد"
                    for="p-birth"
                    :error="form.errors.birth_date"
                    optional
                >
                    <input
                        id="p-birth"
                        v-model="form.birth_date"
                        type="date"
                        :max="today"
                        :class="fieldClass"
                    />
                </FormField>

                <FormField
                    v-if="isManager"
                    label="الطبيب المعالج"
                    for="p-doctor"
                    :error="form.errors.doctor_id"
                    class="sm:col-span-2"
                >
                    <select
                        id="p-doctor"
                        v-model="form.doctor_id"
                        :class="fieldClass"
                        required
                    >
                        <option :value="null" disabled>اختر الطبيب</option>
                        <option v-for="d in doctors" :key="d.id" :value="d.id">
                            {{ d.name }} — {{ d.specialty }}
                        </option>
                    </select>
                </FormField>
            </FormStep>

            <FormStep :index="1">
                <FormField
                    label="فصيلة الدم"
                    for="p-blood"
                    :error="form.errors.blood_type"
                    optional
                >
                    <select
                        id="p-blood"
                        v-model="form.blood_type"
                        :class="fieldClass"
                        dir="ltr"
                    >
                        <option value="">غير معروفة</option>
                        <option v-for="b in bloodTypes" :key="b" :value="b">
                            {{ b }}
                        </option>
                    </select>
                </FormField>

                <FormField
                    label="الحساسية"
                    for="p-allergy"
                    :error="form.errors.allergies"
                    hint="أدوية أو أطعمة يتحسس منها المريض"
                    optional
                >
                    <input
                        id="p-allergy"
                        v-model="form.allergies"
                        :class="fieldClass"
                        placeholder="مثال: بنسلين"
                    />
                </FormField>

                <FormField
                    label="أمراض مزمنة"
                    for="p-chronic"
                    :error="form.errors.chronic_conditions"
                    optional
                >
                    <input
                        id="p-chronic"
                        v-model="form.chronic_conditions"
                        :class="fieldClass"
                        placeholder="مثال: سكري، ضغط"
                    />
                </FormField>

                <FormField
                    label="ملاحظات"
                    for="p-notes"
                    :error="form.errors.notes"
                    class="sm:col-span-2"
                    optional
                >
                    <textarea
                        id="p-notes"
                        v-model="form.notes"
                        rows="2"
                        :class="textareaClass"
                    />
                </FormField>
            </FormStep>
        </form>

        <template #footer>
            <button
                type="button"
                class="h-11 rounded-xl border px-5 text-sm font-medium hover:bg-muted sm:h-10"
                @click="open = false"
            >
                إلغاء
            </button>
            <button
                type="submit"
                form="patient-form"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-medium text-primary-foreground shadow-sm transition hover:opacity-90 disabled:opacity-60 sm:h-10"
                :disabled="form.processing"
            >
                <LoaderCircle
                    v-if="form.processing"
                    class="size-4 animate-spin"
                />
                {{ editing ? 'حفظ التعديلات' : 'فتح الملف' }}
            </button>
        </template>
    </FormDialog>
</template>
