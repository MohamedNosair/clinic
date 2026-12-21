<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle, PauseCircle, PlayCircle, RefreshCcw } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import FormField from '@/components/clinic/FormField.vue';
import SubscriptionBadge from '@/components/clinic/SubscriptionBadge.vue';
import { formatDay, formatMoney } from '@/lib/clinicFormat';
import { fieldClass } from '@/lib/fieldStyles';
import { subscription } from '@/routes/clinics';
import { planLabel, planMonths, suggestedAmount } from './types';
import type { ClinicRow } from './types';

const props = defineProps<{
    clinic: ClinicRow | null;
    pricePerMonth: number;
}>();
const open = defineModel<boolean>('open', { default: false });

type Action = 'renew' | 'suspend' | 'resume';
const action = ref<Action>('renew');
const form = useForm({
    action: 'renew' as Action,
    months: 1,
    amount: 0 as number | string,
    note: '',
});

const canResume = computed(() => {
    const s = props.clinic?.subscription;

    return (
        s?.state === 'suspended' &&
        !!s.endsAt &&
        new Date(`${s.endsAt}T23:59:59`) > new Date()
    );
});
const canSuspend = computed(
    () => props.clinic?.subscription.state === 'active',
);

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    action.value = 'renew';
    form.defaults({
        action: 'renew',
        months: 1,
        amount: suggestedAmount(1, props.pricePerMonth),
        note: '',
    });
    form.reset();
    form.clearErrors();
});

function pickPlan(m: number) {
    form.months = m;
    form.amount = suggestedAmount(m, props.pricePerMonth);
}

function submit() {
    if (!props.clinic) {
        return;
    }

    form.action = action.value;
    form.post(subscription.url(props.clinic.id), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="clinic ? `اشتراك ${clinic.name}` : 'الاشتراك'"
    >
        <div v-if="clinic" class="grid gap-4">
            <div
                class="flex items-center justify-between gap-3 rounded-2xl bg-muted p-3 text-sm"
            >
                <div>
                    <div class="text-xs text-muted-foreground">
                        الحالة الحالية
                    </div>
                    <div v-if="clinic.subscription.endsAt" class="mt-0.5">
                        حتى {{ formatDay(clinic.subscription.endsAt) }}
                        <span
                            v-if="clinic.subscription.daysLeft !== null"
                            class="text-muted-foreground"
                            >(باقي {{ clinic.subscription.daysLeft }} يوم)</span
                        >
                    </div>
                </div>
                <SubscriptionBadge :subscription="clinic.subscription" />
            </div>

            <div
                class="grid grid-cols-3 gap-1 rounded-2xl bg-muted p-1"
                role="radiogroup"
                aria-label="الإجراء"
            >
                <button
                    v-for="a in [
                        {
                            key: 'renew',
                            label: 'تجديد',
                            icon: RefreshCcw,
                            enabled: true,
                        },
                        {
                            key: 'resume',
                            label: 'إعادة تفعيل',
                            icon: PlayCircle,
                            enabled: canResume,
                        },
                        {
                            key: 'suspend',
                            label: 'إيقاف',
                            icon: PauseCircle,
                            enabled: canSuspend,
                        },
                    ] as const"
                    :key="a.key"
                    type="button"
                    role="radio"
                    :aria-checked="action === a.key"
                    :disabled="!a.enabled"
                    class="flex h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-xs font-medium transition disabled:opacity-40 sm:h-11 sm:flex-row sm:gap-1.5 sm:text-sm"
                    :class="
                        action === a.key
                            ? 'bg-card shadow-sm'
                            : 'text-muted-foreground'
                    "
                    @click="action = a.key"
                >
                    <component :is="a.icon" class="size-4" /> {{ a.label }}
                </button>
            </div>

            <form id="sub-form" class="grid gap-4" @submit.prevent="submit">
                <template v-if="action === 'renew'">
                    <FormField label="المدة" :error="form.errors.months">
                        <div
                            class="grid grid-cols-4 gap-1.5"
                            role="radiogroup"
                            aria-label="المدة"
                        >
                            <button
                                v-for="m in planMonths"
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
                                {{ planLabel(m) }}
                            </button>
                        </div>
                    </FormField>
                    <FormField
                        label="المبلغ المدفوع (ج.م)"
                        for="s-amount"
                        :error="form.errors.amount"
                        :hint="`المقترح ${formatMoney(suggestedAmount(form.months, pricePerMonth))}`"
                    >
                        <input
                            id="s-amount"
                            v-model="form.amount"
                            type="number"
                            min="0"
                            inputmode="numeric"
                            dir="ltr"
                            :class="[fieldClass, 'text-start']"
                            required
                        />
                    </FormField>
                    <FormField
                        label="ملاحظة"
                        for="s-note"
                        :error="form.errors.note"
                        optional
                    >
                        <input
                            id="s-note"
                            v-model="form.note"
                            :class="fieldClass"
                            placeholder="مثال: دفع نقدي"
                        />
                    </FormField>
                    <p class="text-xs text-muted-foreground">
                        يُمدّ الاشتراك من تاريخ انتهائه إن كان سارياً، أو من اليوم.
                    </p>
                </template>
                <p
                    v-else-if="action === 'suspend'"
                    class="rounded-2xl bg-[#dc3c3d]/10 p-3 text-sm text-[#9f2627] dark:text-[#f08788]"
                >
                    لن يستطيع مدير العيادة ولا أي طبيب فيها الدخول حتى تعيد
                    التفعيل. البيانات تبقى محفوظة.
                </p>
                <p v-else class="rounded-2xl bg-secondary p-3 text-sm">
                    يعود الدخول لكل حسابات العيادة حتى نهاية المدة المدفوعة.
                </p>
                <p
                    v-if="form.errors.action"
                    class="text-sm font-medium text-destructive"
                    role="alert"
                >
                    {{ form.errors.action }}
                </p>
            </form>
        </div>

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
                form="sub-form"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl px-6 text-sm font-medium shadow-sm hover:opacity-90 disabled:opacity-60 sm:h-10"
                :class="
                    action === 'suspend'
                        ? 'bg-destructive text-white'
                        : 'bg-primary text-primary-foreground'
                "
                :disabled="form.processing"
            >
                <LoaderCircle
                    v-if="form.processing"
                    class="size-4 animate-spin"
                />
                {{
                    action === 'renew'
                        ? 'تسجيل الدفع والتفعيل'
                        : action === 'suspend'
                          ? 'إيقاف الاشتراك'
                          : 'إعادة التفعيل'
                }}
            </button>
        </template>
    </FormDialog>
</template>
