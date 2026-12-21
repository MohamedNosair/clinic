<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check, LoaderCircle, Search, X } from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import FormField from '@/components/clinic/FormField.vue';
import FormStep from '@/components/clinic/FormStep.vue';
import { isoDate } from '@/lib/clinicFormat';
import { fieldClass } from '@/lib/fieldStyles';
import { store, update } from '@/routes/appointments';
import { lookup } from '@/routes/patients';

type PatientPick = {
    id: number;
    name: string;
    fileNumber: string;
    phone: string | null;
    doctor?: string;
};

export type AppointmentFormValue = {
    id: number;
    date: string;
    time: string;
    duration: number;
    type: string;
    fee: number;
    patient: PatientPick;
};

const props = defineProps<{
    types: { value: string; label: string }[];
    appointment?: AppointmentFormValue | null;
    /** Pre-selected patient (booking from a patient's file). */
    patient?: PatientPick | null;
    date?: string;
}>();
const open = defineModel<boolean>('open', { default: false });

const editing = computed(() => !!props.appointment);
const today = isoDate();

const form = useForm({
    patient_id: null as number | null,
    date: today,
    time: '10:00',
    duration: 20,
    type: 'new',
    fee: '' as string | number,
});

const picked = ref<PatientPick | null>(null);
const patientGuard = ref<HTMLInputElement | null>(null);
watchEffect(() =>
    patientGuard.value?.setCustomValidity(
        form.patient_id ? '' : 'اختر المريض أولاً',
    ),
);
const query = ref('');
const results = ref<PatientPick[]>([]);
const searching = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;

watch(
    open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        const a = props.appointment;
        picked.value = a?.patient ?? props.patient ?? null;
        form.defaults({
            patient_id: picked.value?.id ?? null,
            date:
                a?.date ??
                (props.date && props.date >= today ? props.date : today),
            time: a?.time ?? '10:00',
            duration: a?.duration ?? 20,
            type: a?.type ?? 'new',
            fee: a?.fee ?? '',
        });
        form.reset();
        form.clearErrors();
        query.value = '';
        results.value = [];

        if (!picked.value) {
            search();
        }
    },
    { immediate: true },
);

function search() {
    clearTimeout(timer);
    timer = setTimeout(async () => {
        controller?.abort();
        controller = new AbortController();
        searching.value = true;

        try {
            const res = await fetch(lookup.url({ query: { q: query.value } }), {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            results.value = res.ok ? await res.json() : [];
        } catch {
            /* aborted */
        } finally {
            searching.value = false;
        }
    }, 200);
}

watch(query, search);

function choose(p: PatientPick) {
    picked.value = p;
    form.patient_id = p.id;
}

function clearPick() {
    picked.value = null;
    form.patient_id = null;
    search();
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (props.appointment) {
        form.transform((d) => ({ ...d, fee: d.fee === '' ? null : d.fee })).put(
            update.url(props.appointment.id),
            options,
        );
    } else {
        form.transform((d) => ({
            ...d,
            fee: d.fee === '' ? null : d.fee,
        })).post(store.url(), options);
    }
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="editing ? 'تعديل الموعد' : 'حجز موعد'"
        wide
        :steps="['المريض', 'الموعد']"
        :errors="form.errors"
    >
        <form
            id="appointment-form"
            class="grid gap-4 sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <FormStep :index="0">
                <!-- Patient -->
                <FormField
                    label="المريض"
                    :error="form.errors.patient_id"
                    class="sm:col-span-2"
                >
                    <!-- Lets the phone stepper refuse "التالي" until a patient is picked. -->
                    <input
                        class="sr-only"
                        tabindex="-1"
                        aria-hidden="true"
                        ref="patientGuard"
                        :value="form.patient_id ?? ''"
                    />
                    <div
                        v-if="picked"
                        class="flex items-center justify-between gap-3 rounded-xl border bg-secondary/50 px-3 py-2.5"
                    >
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium">
                                {{ picked.name }}
                            </div>
                            <div class="truncate text-xs text-muted-foreground">
                                <span dir="ltr">{{ picked.fileNumber }}</span>
                                <template v-if="picked.phone">
                                    ·
                                    <span dir="ltr">{{
                                        picked.phone
                                    }}</span></template
                                >
                                <template v-if="picked.doctor">
                                    · {{ picked.doctor }}</template
                                >
                            </div>
                        </div>
                        <button
                            v-if="!editing && !patient"
                            type="button"
                            class="grid size-8 shrink-0 place-items-center rounded-lg text-muted-foreground hover:bg-muted"
                            aria-label="تغيير المريض"
                            @click="clearPick"
                        >
                            <X class="size-4" />
                        </button>
                    </div>
                    <div v-else class="rounded-xl border">
                        <div class="relative border-b">
                            <Search
                                class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <input
                                v-model="query"
                                type="search"
                                class="h-11 w-full rounded-t-xl bg-transparent ps-9 pe-3 text-sm outline-none"
                                placeholder="ابحث بالاسم أو الهاتف أو رقم الملف"
                                aria-label="بحث عن مريض"
                            />
                            <LoaderCircle
                                v-if="searching"
                                class="absolute end-3 top-1/2 size-4 -translate-y-1/2 animate-spin text-muted-foreground"
                            />
                        </div>
                        <ul class="max-h-52 overflow-y-auto p-1" role="listbox">
                            <li v-for="p in results" :key="p.id">
                                <button
                                    type="button"
                                    role="option"
                                    :aria-selected="false"
                                    class="flex min-h-12 w-full items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-start hover:bg-muted sm:min-h-0"
                                    @click="choose(p)"
                                >
                                    <span class="min-w-0">
                                        <span
                                            class="block truncate text-sm font-medium"
                                            >{{ p.name }}</span
                                        >
                                        <span
                                            class="block truncate text-xs text-muted-foreground"
                                        >
                                            <span dir="ltr">{{
                                                p.fileNumber
                                            }}</span
                                            ><template v-if="p.doctor">
                                                · {{ p.doctor }}</template
                                            >
                                        </span>
                                    </span>
                                    <Check
                                        class="size-4 shrink-0 text-transparent"
                                    />
                                </button>
                            </li>
                            <li
                                v-if="!searching && !results.length"
                                class="px-3 py-4 text-center text-xs text-muted-foreground"
                            >
                                لا توجد نتائج
                            </li>
                        </ul>
                    </div>
                </FormField>
            </FormStep>

            <FormStep :index="1">
                <FormField
                    label="التاريخ"
                    for="a-date"
                    :error="form.errors.date"
                >
                    <input
                        id="a-date"
                        v-model="form.date"
                        type="date"
                        :min="editing ? undefined : today"
                        :class="fieldClass"
                        required
                    />
                </FormField>
                <FormField label="الوقت" for="a-time" :error="form.errors.time">
                    <input
                        id="a-time"
                        v-model="form.time"
                        type="time"
                        step="300"
                        :class="fieldClass"
                        required
                    />
                </FormField>

                <FormField
                    label="نوع الزيارة"
                    :error="form.errors.type"
                    class="sm:col-span-2"
                >
                    <div
                        class="grid grid-cols-2 gap-1.5 sm:grid-cols-4"
                        role="radiogroup"
                        aria-label="نوع الزيارة"
                    >
                        <button
                            v-for="t in types"
                            :key="t.value"
                            type="button"
                            role="radio"
                            :aria-checked="form.type === t.value"
                            class="h-10 rounded-xl border text-sm font-medium transition"
                            :class="
                                form.type === t.value
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'bg-card hover:bg-muted'
                            "
                            @click="form.type = t.value"
                        >
                            {{ t.label }}
                        </button>
                    </div>
                </FormField>

                <FormField
                    label="المدة"
                    for="a-duration"
                    :error="form.errors.duration"
                >
                    <select
                        id="a-duration"
                        v-model.number="form.duration"
                        :class="fieldClass"
                    >
                        <option
                            v-for="m in [10, 15, 20, 30, 45, 60]"
                            :key="m"
                            :value="m"
                        >
                            {{ m }} دقيقة
                        </option>
                    </select>
                </FormField>
                <FormField
                    label="الرسوم (ج.م)"
                    for="a-fee"
                    :error="form.errors.fee"
                    hint="تُحسب تلقائياً من سعر كشف الطبيب"
                    optional
                >
                    <input
                        id="a-fee"
                        v-model="form.fee"
                        type="number"
                        min="0"
                        inputmode="numeric"
                        dir="ltr"
                        :class="[fieldClass, 'text-start']"
                        placeholder="تلقائي"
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
                form="appointment-form"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-medium text-primary-foreground shadow-sm hover:opacity-90 disabled:opacity-60 sm:h-10"
                :disabled="form.processing || !form.patient_id"
            >
                <LoaderCircle
                    v-if="form.processing"
                    class="size-4 animate-spin"
                />
                {{ editing ? 'حفظ التعديل' : 'تأكيد الحجز' }}
            </button>
        </template>
    </FormDialog>
</template>
