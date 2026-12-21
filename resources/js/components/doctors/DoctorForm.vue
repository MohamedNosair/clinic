<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { computed, watch } from 'vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import FormField from '@/components/clinic/FormField.vue';
import FormStep from '@/components/clinic/FormStep.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { fieldClass } from '@/lib/fieldStyles';
import { store, update } from '@/routes/doctors';

export type DoctorFormValue = {
    id: number;
    name: string;
    specialty: string;
    room: string | null;
    phone: string | null;
    email: string | null;
    consultationFee: number;
};

const props = defineProps<{ doctor?: DoctorFormValue | null }>();
const open = defineModel<boolean>('open', { default: false });
const editing = computed(() => !!props.doctor);
const specialties = [
    'باطنة',
    'أطفال',
    'أسنان',
    'جلدية',
    'عظام',
    'نساء وتوليد',
    'أنف وأذن',
    'رمد',
    'قلب',
    'مخ وأعصاب',
    'نفسية',
    'علاج طبيعي',
];

const form = useForm({
    name: '',
    specialty: '',
    room: '',
    phone: '',
    consultation_fee: 300 as number | string,
    email: '',
    password: '',
});

watch(
    open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        const d = props.doctor;
        form.defaults({
            name: d?.name ?? 'د. ',
            specialty: d?.specialty ?? '',
            room: d?.room ?? '',
            phone: d?.phone ?? '',
            consultation_fee: d?.consultationFee ?? 300,
            email: d?.email ?? '',
            password: '',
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

    if (props.doctor) {
        form.put(update.url(props.doctor.id), options);
    } else {
        form.post(store.url(), options);
    }
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="editing ? 'تعديل بيانات الطبيب' : 'إضافة طبيب للعيادة'"
        :description="
            editing ? undefined : 'يدخل الطبيب بحسابه ويرى مرضاه ومواعيده فقط'
        "
        wide
        :steps="['بيانات الطبيب', 'حساب الدخول']"
        :errors="form.errors"
    >
        <form
            id="doctor-form"
            class="grid gap-4 sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <datalist id="specialties">
                <option v-for="s in specialties" :key="s" :value="s" />
            </datalist>
            <FormStep :index="0">
                <FormField
                    label="اسم الطبيب"
                    for="d-name"
                    :error="form.errors.name"
                    class="sm:col-span-2"
                >
                    <input
                        id="d-name"
                        v-model="form.name"
                        :class="fieldClass"
                        required
                    />
                </FormField>
                <FormField
                    label="التخصص"
                    for="d-specialty"
                    :error="form.errors.specialty"
                >
                    <input
                        id="d-specialty"
                        v-model="form.specialty"
                        list="specialties"
                        :class="fieldClass"
                        required
                    />
                </FormField>
                <FormField
                    label="سعر الكشف (ج.م)"
                    for="d-fee"
                    :error="form.errors.consultation_fee"
                >
                    <input
                        id="d-fee"
                        v-model="form.consultation_fee"
                        type="number"
                        min="0"
                        inputmode="numeric"
                        dir="ltr"
                        :class="[fieldClass, 'text-start']"
                        required
                    />
                </FormField>
                <FormField
                    label="الغرفة"
                    for="d-room"
                    :error="form.errors.room"
                    optional
                >
                    <input
                        id="d-room"
                        v-model="form.room"
                        :class="fieldClass"
                        inputmode="numeric"
                    />
                </FormField>
                <FormField
                    label="الهاتف"
                    for="d-phone"
                    :error="form.errors.phone"
                    optional
                >
                    <input
                        id="d-phone"
                        v-model="form.phone"
                        type="tel"
                        inputmode="tel"
                        dir="ltr"
                        :class="[fieldClass, 'text-start']"
                    />
                </FormField>
            </FormStep>
            <FormStep :index="1">
                <FormField
                    label="البريد الإلكتروني للدخول"
                    for="d-email"
                    :error="form.errors.email"
                >
                    <input
                        id="d-email"
                        v-model="form.email"
                        type="email"
                        dir="ltr"
                        autocomplete="off"
                        :class="[fieldClass, 'text-start']"
                        required
                    />
                </FormField>
                <FormField
                    :label="editing ? 'كلمة مرور جديدة' : 'كلمة المرور'"
                    for="d-password"
                    :error="form.errors.password"
                    :hint="
                        editing ? 'اتركها فارغة للإبقاء على الحالية' : undefined
                    "
                >
                    <PasswordInput
                        id="d-password"
                        v-model="form.password"
                        autocomplete="new-password"
                        :required="!editing"
                        class="h-11 rounded-xl sm:h-10"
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
                form="doctor-form"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-medium text-primary-foreground shadow-sm hover:opacity-90 disabled:opacity-60 sm:h-10"
                :disabled="form.processing"
            >
                <LoaderCircle
                    v-if="form.processing"
                    class="size-4 animate-spin"
                />
                {{ editing ? 'حفظ التعديلات' : 'إضافة الطبيب' }}
            </button>
        </template>
    </FormDialog>
</template>
