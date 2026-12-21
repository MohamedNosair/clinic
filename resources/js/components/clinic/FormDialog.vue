<script setup lang="ts">
import { ArrowLeft, ArrowRight, X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { nextTick, provide, ref, watch } from 'vue';
import { formStepKey } from './formSteps';

/**
 * A dialog on wide screens and a bottom sheet on phones, with a
 * scrollable body and a footer that stays reachable above the keyboard.
 *
 * With `steps`, phones walk through the form one step at a time
 * (wrap each part in <FormStep :index>), while wider screens show it
 * all at once. On phones the footer's buttons appear on the last step,
 * where they replace "التالي" (the cancel button is left to the ✕).
 */
const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        wide?: boolean;
        steps?: string[];
        /** Server errors: the dialog jumps to the first step that shows one. */
        errors?: Record<string, string | undefined>;
    }>(),
    {
        description: undefined,
        wide: false,
        steps: undefined,
        errors: undefined,
    },
);

const open = defineModel<boolean>('open', { default: false });
const step = ref(0);
const body = ref<HTMLElement | null>(null);

provide(formStepKey, props.steps ? step : null);

watch(open, (isOpen) => {
    if (isOpen) {
        step.value = 0;
    }
});

function scrollTop() {
    body.value?.scrollTo({ top: 0 });
}

/** Checks the current step's required fields before moving on. */
function next() {
    const container = body.value?.querySelector<HTMLElement>(
        `[data-step="${step.value}"]`,
    );
    const fields =
        container?.querySelectorAll<
            HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
        >('input, select, textarea') ?? [];

    for (const field of Array.from(fields)) {
        if (!field.checkValidity()) {
            field.reportValidity();

            return;
        }
    }

    step.value = Math.min(step.value + 1, (props.steps?.length ?? 1) - 1);
    nextTick(scrollTop);
}

function back() {
    step.value = Math.max(step.value - 1, 0);
    nextTick(scrollTop);
}

watch(
    () => props.errors,
    async (errors) => {
        if (!props.steps || !errors || !Object.values(errors).some(Boolean)) {
            return;
        }

        await nextTick();
        const withError = Array.from(
            body.value?.querySelectorAll<HTMLElement>('[data-step]') ?? [],
        ).find((el) => el.querySelector('[role="alert"]'));

        if (withError) {
            step.value = Number(withError.dataset.step);
        }
    },
    { deep: true },
);
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay
                class="fixed inset-0 z-50 bg-ink/45 backdrop-blur-[2px] data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0"
            />
            <DialogContent
                class="fixed inset-x-0 bottom-0 z-50 flex max-h-[94svh] flex-col rounded-t-[1.75rem] border bg-background shadow-2xl outline-none data-[state=closed]:animate-out data-[state=closed]:slide-out-to-bottom data-[state=open]:animate-in data-[state=open]:slide-in-from-bottom sm:inset-x-auto sm:top-1/2 sm:bottom-auto sm:left-1/2 sm:max-h-[88vh] sm:w-[calc(100%-2rem)] sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-[1.5rem] sm:data-[state=closed]:slide-out-to-bottom-0 sm:data-[state=closed]:zoom-out-95 sm:data-[state=open]:slide-in-from-bottom-0 sm:data-[state=open]:zoom-in-95"
                :class="wide ? 'sm:max-w-2xl' : 'sm:max-w-lg'"
            >
                <div
                    class="mx-auto mt-2.5 h-1.5 w-10 shrink-0 rounded-full bg-foreground/15 sm:hidden"
                    aria-hidden="true"
                />
                <header
                    class="flex items-start justify-between gap-4 px-5 pt-4 pb-3 sm:px-6 sm:pt-6"
                >
                    <div class="min-w-0">
                        <DialogTitle class="text-lg font-semibold">{{
                            title
                        }}</DialogTitle>
                        <DialogDescription
                            v-if="description"
                            class="mt-0.5 text-sm text-muted-foreground"
                        >
                            {{ description }}
                        </DialogDescription>
                    </div>
                    <DialogClose
                        class="grid size-11 shrink-0 place-items-center rounded-full text-muted-foreground transition hover:bg-muted hover:text-foreground sm:size-9"
                        aria-label="إغلاق"
                    >
                        <X class="size-5 sm:size-4.5" />
                    </DialogClose>
                </header>

                <!-- Phone stepper -->
                <div v-if="steps" class="px-5 pb-3 sm:hidden">
                    <div class="flex gap-1.5" aria-hidden="true">
                        <span
                            v-for="(_, i) in steps"
                            :key="i"
                            class="h-1.5 flex-1 rounded-full transition-colors"
                            :class="i <= step ? 'bg-primary' : 'bg-muted'"
                        />
                    </div>
                    <p
                        class="mt-2 text-xs text-muted-foreground"
                        aria-live="polite"
                    >
                        الخطوة <span class="tabular">{{ step + 1 }}</span> من
                        <span class="tabular">{{ steps.length }}</span>:
                        <span class="font-semibold text-foreground">{{
                            steps[step]
                        }}</span>
                    </p>
                </div>

                <div
                    ref="body"
                    class="min-h-0 flex-1 overflow-y-auto px-5 pb-4 sm:px-6"
                >
                    <slot />
                </div>
                <footer
                    v-if="$slots.footer"
                    class="flex shrink-0 gap-2 border-t bg-background px-5 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:justify-end sm:rounded-b-[1.5rem] sm:px-6 sm:pb-4 [&>*]:max-sm:flex-1"
                    :class="steps ? 'flex-row' : 'flex-col-reverse sm:flex-row'"
                >
                    <template v-if="steps">
                        <button
                            v-if="step > 0"
                            type="button"
                            class="inline-flex h-12 items-center justify-center gap-1.5 rounded-xl border px-4 text-sm font-medium hover:bg-muted sm:hidden"
                            @click="back"
                        >
                            <ArrowRight class="size-4" /> السابق
                        </button>
                        <button
                            v-if="step < steps.length - 1"
                            type="button"
                            class="inline-flex h-12 items-center justify-center gap-1.5 rounded-xl bg-primary px-6 text-sm font-medium text-primary-foreground shadow-sm sm:hidden"
                            @click="next"
                        >
                            التالي <ArrowLeft class="size-4" />
                        </button>
                        <div class="contents max-sm:hidden">
                            <slot name="footer" />
                        </div>
                        <div
                            v-if="step === steps.length - 1"
                            class="contents sm:hidden [&>*]:h-12 [&>*]:flex-1 [&>button[type=button]]:hidden"
                        >
                            <slot name="footer" />
                        </div>
                    </template>
                    <slot v-else name="footer" />
                </footer>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
