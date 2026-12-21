<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';
import { computed, watch } from 'vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import FormField from '@/components/clinic/FormField.vue';
import FormStep from '@/components/clinic/FormStep.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { formatMoney } from '@/lib/clinicFormat';
import { fieldClass } from '@/lib/fieldStyles';
import { store, update } from '@/routes/clinics';
import { planLabel, planMonths, suggestedAmount } from './types';
import type { ClinicRow } from './types';

const props = defineProps<{
    clinic?: ClinicRow | null;
    pricePerMonth: number;
}>();
const open = defineModel<boolean>('open', { default: false });
const editing = computed(() => !!props.clinic);

const form = useForm({
    name: '',
    address: '',
    phone: '',
    hours: '',
    manager_name: '',
    manager_email: '',
    manager_password: '',
    manager_is_doctor: true,
    specialty: '',
    consultation_fee: 400 as number | string,
    months: 3,
    amount: 0 as number | string,
});

watch(
    open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        const c = props.clinic;
        form.defaults({
            name: c?.name ?? '',
            address: c?.address ?? '',
            phone: c?.phone ?? '',
            hours: c?.hours ?? '',
            manager_name: c?.manager?.name ?? '',
            manager_email: c?.manager?.email ?? '',
            manager_password: '',
            manager_is_doctor: true,
            specialty: '',
            consultation_fee: 400,
            months: 3,
            amount: suggestedAmount(3, props.pricePerMonth),
        });
        form.reset();
        form.clearErrors();
    },
    { immediate: true },
);

function pickPlan(months: number) {
    form.months = months;
    form.amount = months ? suggestedAmount(months, props.pricePerMonth) : 0;
}

const steps = computed(() =>
    editing.value
        ? ['بيانات العيادة', 'حساب المدير']
        : ['بيانات العيادة', 'حساب المدير', 'الاشتراك'],
);

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (props.clinic) {
        form.put(update.url(props.clinic.id), options);
    } else {
        form.post(store.url(), options);
    }
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="editing ? 'تعديل بيانات العيادة' : 'إضافة عيادة'"
        :description="
            editing
                ? undefined
                : 'عيادة بطبيب واحد أو مركز بأكثر من طبيب: مديرها يضيف دكاترتها بعد التفعيل'
        "
        wide
        :steps="steps"
        :errors="form.errors"
    >
        <form
            id="clinic-form"
            class="grid gap-4 sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <FormStep :index="0">
                <FormField
                    label="اسم العيادة أو المركز"
                    for="c-name"
                    :error="form.errors.name"
                    class="sm:col-span-2"
                >
                    <input
                        id="c-name"
                        v-model="form.name"
                        :class="fieldClass"
                        placeholder="مثال: مركز النور الطبي"
                        required
                    />
                </FormField>
                <FormField
                    label="العنوان"
                    for="c-address"
                    :error="form.errors.address"
                    class="sm:col-span-2"
                    optional
                >
                    <input
                        id="c-address"
                        v-model="form.address"
                        :class="fieldClass"
                    />
                </FormField>
                <FormField
                    label="هاتف العيادة"
                    for="c-phone"
                    :error="form.errors.phone"
                    optional
                >
                    <input
                        id="c-phone"
                        v-model="form.phone"
                        type="tel"
                        inputmode="tel"
                        dir="ltr"
                        :class="[fieldClass, 'text-start']"
                    />
                </FormField>
                <FormField
                    label="مواعيد العمل"
                    for="c-hours"
                    :error="form.errors.hours"
                    optional
                    hint="تُطبع على الروشتة"
                >
                    <input
                        id="c-hours"
                        v-model="form.hours"
                        :class="fieldClass"
                        placeholder="يومياً 4 م إلى 10 م"
                    />
                </FormField>
            </FormStep>

            <FormStep :index="1">
                <FormField
                    label="اسم مدير العيادة"
                    for="c-mname"
                    :error="form.errors.manager_name"
                    class="sm:col-span-2"
                >
                    <input
                        id="c-mname"
                        v-model="form.manager_name"
                        :class="fieldClass"
                        required
                    />
                </FormField>
                <FormField
                    label="البريد الإلكتروني للدخول"
                    for="c-memail"
                    :error="form.errors.manager_email"
                >
                    <input
                        id="c-memail"
                        v-model="form.manager_email"
                        type="email"
                        dir="ltr"
                        autocomplete="off"
                        :class="[fieldClass, 'text-start']"
                        required
                    />
                </FormField>
                <FormField
                    :label="editing ? 'كلمة مرور جديدة' : 'كلمة المرور'"
                    for="c-mpass"
                    :error="form.errors.manager_password"
                    :hint="
                        editing ? 'اتركها فارغة للإبقاء على الحالية' : undefined
                    "
                >
                    <PasswordInput
                        id="c-mpass"
                        v-model="form.manager_password"
                        autocomplete="new-password"
                        :required="!editing"
                        class="h-11 rounded-xl sm:h-10"
                    />
                </FormField>

                <template v-if="!editing">
                    <label
                        class="flex min-h-12 cursor-pointer items-center gap-3 rounded-2xl border bg-card px-4 py-3 sm:col-span-2"
                    >
                        <input
                            v-model="form.manager_is_doctor"
                            type="checkbox"
                            class="size-5 accent-[var(--primary)]"
                        />
                        <span>
                            <span class="block text-sm font-medium"
                                >المدير طبيب أيضاً</span
                            >
                            <span class="block text-xs text-muted-foreground"
                                >لعيادة الطبيب الواحد: يدير العيادة ويكشف على
                                مرضاه</span
                            >
                        </span>
                    </label>
                    <template v-if="form.manager_is_doctor">
                        <FormField
                            label="التخصص"
                            for="c-spec"
                            :error="form.errors.specialty"
                        >
                            <input
                                id="c-spec"
                                v-model="form.specialty"
                                :class="fieldClass"
                                required
                            />
                        </FormField>
                        <FormField
                            label="سعر الكشف (ج.م)"
                            for="c-fee"
                            :error="form.errors.consultation_fee"
                        >
                            <input
                                id="c-fee"
                                v-model="form.consultation_fee"
                                type="number"
                                min="0"
                                inputmode="numeric"
                                dir="ltr"
                                :class="[fieldClass, 'text-start']"
                                required
                            />
                        </FormField>
                    </template>
                </template>
            </FormStep>

            <FormStep v-if="!editing" :index="2">
                <FormField
                    label="مدة الاشتراك"
                    :error="form.errors.months"
                    class="sm:col-span-2"
                >
                    <div
                        class="grid grid-cols-3 gap-1.5 sm:grid-cols-5"
                        role="radiogroup"
                        aria-label="مدة الاشتراك"
                    >
                        <button
                            v-for="m in [0, ...planMonths]"
                            :key="m"
                            type="button"
                            role="radio"
                            :aria-checked="form.months === m"
                            class="h-11 rounded-xl border text-sm font-medium transition"
                            :class="
                                form.months === m
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'bg-card hover:bg-muted'
                            "
                            @click="pickPlan(m)"
                        >
                            {{ m === 0 ? 'لاحقاً' : planLabel(m) }}
                        </button>
                    </div>
                </FormField>
                <FormField
                    v-if="form.months > 0"
                    label="المبلغ المدفوع (ج.م)"
                    for="c-amount"
                    :error="form.errors.amount"
                    :hint="`السعر المقترح ${formatMoney(suggestedAmount(form.months, pricePerMonth))}`"
                    class="sm:col-span-2"
                >
                    <input
                        id="c-amount"
                        v-model="form.amount"
                        type="number"
                        min="0"
                        inputmode="numeric"
                        dir="ltr"
                        :class="[fieldClass, 'text-start']"
                        required
                    />
                </FormField>
                <p
                    v-else
                    class="rounded-2xl bg-muted p-3 text-sm text-muted-foreground sm:col-span-2"
                >
                    ستُضاف العيادة بانتظار التفعيل، ولن يستطيع أحد فيها الدخول
                    حتى تفعّل اشتراكها.
                </p>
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
                form="clinic-form"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-medium text-primary-foreground shadow-sm hover:opacity-90 disabled:opacity-60 sm:h-10"
                :disabled="form.processing"
            >
                <LoaderCircle
                    v-if="form.processing"
                    class="size-4 animate-spin"
                />
                {{ editing ? 'حفظ التعديلات' : 'إضافة العيادة' }}
            </button>
        </template>
    </FormDialog>
</template>
