import type { InjectionKey, Ref } from 'vue';

/** Current step of a stepped form dialog (phones show one step at a time). */
export const formStepKey: InjectionKey<Ref<number> | null> = Symbol('formStep');
