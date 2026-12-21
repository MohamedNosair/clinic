<script setup lang="ts">
import { Search, X } from '@lucide/vue';
import { ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{ modelValue: string; placeholder?: string; delay?: number }>(),
    {
        placeholder: 'بحث…',
        delay: 300,
    },
);
const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

// Local text updates immediately; the bound value is debounced.
const text = ref(props.modelValue);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => props.modelValue,
    (v) => {
        if (v !== text.value) {
            text.value = v;
        }
    },
);

watch(text, (v) => {
    clearTimeout(timer);
    timer = setTimeout(() => emit('update:modelValue', v), props.delay);
});
</script>

<template>
    <div class="relative">
        <Search
            class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
        />
        <input
            v-model="text"
            type="search"
            :placeholder="placeholder"
            :aria-label="placeholder"
            class="h-11 w-full rounded-xl border border-input bg-card ps-9 pe-9 text-sm transition outline-none placeholder:text-muted-foreground/70 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/30 sm:h-10 [&::-webkit-search-cancel-button]:hidden"
        />
        <button
            v-if="text"
            type="button"
            class="absolute end-2 top-1/2 grid size-7 -translate-y-1/2 place-items-center rounded-full text-muted-foreground hover:bg-muted"
            aria-label="مسح البحث"
            @click="text = ''"
        >
            <X class="size-3.5" />
        </button>
    </div>
</template>
