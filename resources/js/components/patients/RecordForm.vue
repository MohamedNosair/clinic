<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { computed, watch } from 'vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import FormField from '@/components/clinic/FormField.vue';
import FormStep from '@/components/clinic/FormStep.vue';
import { isoDate } from '@/lib/clinicFormat';
import { fieldClass, textareaClass } from '@/lib/fieldStyles';
import { store, update } from '@/routes/records';
import type { MedicalRecordRow } from '@/types/clinic';

const props = defineProps<{
    patientId: number;
    record?: MedicalRecordRow | null;
}>();
const open = defineModel<boolean>('open', { default: false });
const editing = computed(() => !!props.record);
const today = isoDate();

const form = useForm({
    visit_date: today,
    complaint: '',
    diagnosis: '',
    treatment: '',
    notes: '',
    blood_pressure: '',
    weight_kg: '' as string | number,
    temperature_c: '' as string | number,
    follow_up_on: '',
});

watch(
    open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        const r = props.record;
        form.defaults({
            visit_date: r?.visitDate ?? today,
            complaint: r?.complaint ?? '',
            diagnosis: r?.diagnosis ?? '',
            treatment: r?.treatment ?? '',
            notes: r?.notes ?? '',
            blood_pressure: r?.bloodPressure ?? '',
            weight_kg: r?.weightKg ?? '',
            temperature_c: r?.temperatureC ?? '',
            follow_up_on: r?.followUpOn ?? '',
        });
        form.reset();
        form.clearErrors();
    },
    { immediate: true },
);

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (props.record) {
        form.put(update.url(props.record.id), options);
    } else {
        form.post(store.url(props.patientId), options);
    }
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="editing ? 'تعديل الزيارة' : 'تسجيل زيارة'"
        description="تُحفظ في الهيستوري الطبي للمريض"
        wide
        :steps="['الزيارة والتشخيص', 'العلامات الحيوية', 'العلاج والمتابعة']"
        :errors="form.errors"
    >
        <form
            id="record-form"
            class="grid gap-4 sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <FormStep :index="0">
                <FormField
                    label="تاريخ الزيارة"
                    for="r-date"
                    :error="form.errors.visit_date"
                >
                    <input
                        id="r-date"
                        v-model="form.visit_date"
                        type="date"
                        :max="today"
                        :class="fieldClass"
                        required
                    />
                </FormField>
                <FormField
                    label="الشكوى"
                    for="r-complaint"
                    :error="form.errors.complaint"
                    optional
                >
                    <input
                        id="r-complaint"
                        v-model="form.complaint"
                        :class="fieldClass"
                        placeholder="سبب الزيارة"
                    />
                </FormField>
                <FormField
                    label="التشخيص"
                    for="r-diagnosis"
                    :error="form.errors.diagnosis"
                    class="sm:col-span-2"
                >
                    <input
                        id="r-diagnosis"
                        v-model="form.diagnosis"
                        :class="fieldClass"
                        required
                        :aria-invalid="!!form.errors.diagnosis"
                    />
                </FormField>
            </FormStep>

            <FormStep :index="1">
                <fieldset class="grid grid-cols-3 gap-2.5 sm:col-span-2">
                    <legend class="mb-1.5 text-[13px] font-medium">
                        العلامات الحيوية
                        <span class="font-normal text-muted-foreground"
                            >(اختياري)</span
                        >
                    </legend>
                    <FormField
                        label="الضغط"
                        for="r-bp"
                        :error="form.errors.blood_pressure"
                    >
                        <input
                            id="r-bp"
                            v-model="form.blood_pressure"
                            dir="ltr"
                            inputmode="numeric"
                            placeholder="120/80"
                            :class="[fieldClass, 'text-center']"
                        />
                    </FormField>
                    <FormField
                        label="الوزن (كجم)"
                        for="r-weight"
                        :error="form.errors.weight_kg"
                    >
                        <input
                            id="r-weight"
                            v-model="form.weight_kg"
                            type="number"
                            step="0.1"
                            inputmode="decimal"
                            dir="ltr"
                            :class="[fieldClass, 'text-center']"
                        />
                    </FormField>
                    <FormField
                        label="الحرارة (°م)"
                        for="r-temp"
                        :error="form.errors.temperature_c"
                    >
                        <input
                            id="r-temp"
                            v-model="form.temperature_c"
                            type="number"
                            step="0.1"
                            inputmode="decimal"
                            dir="ltr"
                            :class="[fieldClass, 'text-center']"
                        />
                    </FormField>
                </fieldset>
            </FormStep>

            <FormStep :index="2">
                <FormField
                    label="العلاج / الخطة"
                    for="r-treatment"
                    :error="form.errors.treatment"
                    class="sm:col-span-2"
                    optional
                >
                    <textarea
                        id="r-treatment"
                        v-model="form.treatment"
                        rows="3"
                        :class="textareaClass"
                    />
                </FormField>

                <FormField
                    label="ملاحظات"
                    for="r-notes"
                    :error="form.errors.notes"
                    optional
                >
                    <textarea
                        id="r-notes"
                        v-model="form.notes"
                        rows="2"
                        :class="textareaClass"
                    />
                </FormField>
                <FormField
                    label="موعد المتابعة"
                    for="r-follow"
                    :error="form.errors.follow_up_on"
                    optional
                >
                    <input
                        id="r-follow"
                        v-model="form.follow_up_on"
                        type="date"
                        :min="form.visit_date"
                        :class="fieldClass"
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
                form="record-form"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-medium text-primary-foreground shadow-sm hover:opacity-90 disabled:opacity-60 sm:h-10"
                :disabled="form.processing"
            >
                <LoaderCircle
                    v-if="form.processing"
                    class="size-4 animate-spin"
                />
                {{ editing ? 'حفظ التعديلات' : 'حفظ الزيارة' }}
            </button>
        </template>
    </FormDialog>
</template>
