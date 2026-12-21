<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { GripVertical, LoaderCircle, Plus, Trash2 } from '@lucide/vue';
import { watch } from 'vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import FormField from '@/components/clinic/FormField.vue';
import FormStep from '@/components/clinic/FormStep.vue';
import type { RxItem } from '@/components/prescriptions/PrescriptionSheet.vue';
import { fieldClass, textareaClass } from '@/lib/fieldStyles';
import { save } from '@/routes/prescriptions';

const props = defineProps<{
    recordId: number | null;
    diagnosis?: string;
    initial?: { items: RxItem[]; instructions: string | null } | null;
}>();
const open = defineModel<boolean>('open', { default: false });

const blank = (): RxItem => ({
    name: '',
    dose: '',
    frequency: '',
    duration: '',
});

const form = useForm({ items: [blank()] as RxItem[], instructions: '' });

watch(
    open,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        form.defaults({
            items: props.initial?.items.length
                ? props.initial.items.map((i) => ({ ...i }))
                : [blank()],
            instructions: props.initial?.instructions ?? '',
        });
        form.reset();
        form.clearErrors();
    },
    { immediate: true },
);

const frequencies = [
    'مرة يومياً',
    'مرتين يومياً',
    '3 مرات يومياً',
    'كل 8 ساعات',
    'كل 12 ساعة',
    'قبل النوم',
    'عند اللزوم',
];
const durations = [
    '3 أيام',
    '5 أيام',
    '7 أيام',
    '10 أيام',
    'أسبوعين',
    'شهر',
    '3 شهور',
    'مستمر',
];

function add() {
    form.items.push(blank());
}

function remove(i: number) {
    form.items.splice(i, 1);

    if (!form.items.length) {
        add();
    }
}

function submit() {
    if (props.recordId) {
        form.put(save.url(props.recordId), {
            onSuccess: () => (open.value = false),
        });
    }
}

const itemError = (i: number) =>
    (form.errors as Record<string, string>)[`items.${i}.name`];
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="initial ? 'تعديل الروشتة' : 'كتابة روشتة'"
        :description="diagnosis ? `التشخيص: ${diagnosis}` : undefined"
        wide
        :steps="['الأدوية', 'التعليمات']"
        :errors="form.errors"
    >
        <form id="rx-form" class="grid gap-4" @submit.prevent="submit">
            <FormStep :index="0">
                <datalist id="rx-frequencies">
                    <option v-for="f in frequencies" :key="f" :value="f" />
                </datalist>
                <datalist id="rx-durations">
                    <option v-for="d in durations" :key="d" :value="d" />
                </datalist>

                <p
                    v-if="form.errors.items"
                    class="rounded-xl bg-destructive/10 px-3 py-2 text-xs font-medium text-destructive"
                >
                    {{ form.errors.items }}
                </p>

                <ol class="grid gap-3">
                    <li
                        v-for="(item, i) in form.items"
                        :key="i"
                        class="relative rounded-2xl border bg-card p-3 sm:p-4"
                    >
                        <div class="mb-2.5 flex items-center justify-between">
                            <span
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted-foreground"
                            >
                                <GripVertical class="size-3.5" /> دواء
                                {{ i + 1 }}
                            </span>
                            <button
                                type="button"
                                class="grid size-11 place-items-center rounded-xl text-muted-foreground hover:bg-destructive/10 hover:text-destructive sm:size-8 sm:rounded-lg"
                                :aria-label="`حذف الدواء ${i + 1}`"
                                @click="remove(i)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                        <div class="grid gap-2.5 sm:grid-cols-6">
                            <FormField
                                label="اسم الدواء"
                                :for="`rx-name-${i}`"
                                :error="itemError(i)"
                                class="sm:col-span-6"
                            >
                                <input
                                    :id="`rx-name-${i}`"
                                    v-model="item.name"
                                    :class="fieldClass"
                                    dir="auto"
                                    placeholder="مثال: أموكسيسيلين 500 مجم"
                                    required
                                />
                            </FormField>
                            <FormField
                                label="الجرعة"
                                :for="`rx-dose-${i}`"
                                class="sm:col-span-2"
                            >
                                <input
                                    :id="`rx-dose-${i}`"
                                    v-model="item.dose"
                                    :class="fieldClass"
                                    placeholder="قرص / 5 مل"
                                />
                            </FormField>
                            <FormField
                                label="عدد المرات"
                                :for="`rx-freq-${i}`"
                                class="sm:col-span-2"
                            >
                                <input
                                    :id="`rx-freq-${i}`"
                                    v-model="item.frequency"
                                    list="rx-frequencies"
                                    :class="fieldClass"
                                    placeholder="مرتين يومياً"
                                />
                            </FormField>
                            <FormField
                                label="المدة"
                                :for="`rx-dur-${i}`"
                                class="sm:col-span-2"
                            >
                                <input
                                    :id="`rx-dur-${i}`"
                                    v-model="item.duration"
                                    list="rx-durations"
                                    :class="fieldClass"
                                    placeholder="7 أيام"
                                />
                            </FormField>
                        </div>
                    </li>
                </ol>

                <button
                    type="button"
                    class="inline-flex h-12 items-center justify-center gap-2 rounded-2xl border border-dashed text-sm font-medium text-primary transition hover:bg-muted sm:h-11"
                    @click="add"
                >
                    <Plus class="size-4" /> إضافة دواء
                </button>
            </FormStep>

            <FormStep :index="1">
                <FormField
                    label="تعليمات للمريض"
                    for="rx-instructions"
                    :error="form.errors.instructions"
                    optional
                >
                    <textarea
                        id="rx-instructions"
                        v-model="form.instructions"
                        rows="3"
                        :class="textareaClass"
                        placeholder="مثال: شرب سوائل كثيرة والراحة، والمراجعة بعد أسبوع"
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
                form="rx-form"
                class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-medium text-primary-foreground shadow-sm hover:opacity-90 disabled:opacity-60 sm:h-10"
                :disabled="form.processing"
            >
                <LoaderCircle
                    v-if="form.processing"
                    class="size-4 animate-spin"
                />
                حفظ وعرض الروشتة
            </button>
        </template>
    </FormDialog>
</template>
