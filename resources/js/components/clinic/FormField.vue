<script setup lang="ts">
withDefaults(
    defineProps<{
        label: string;
        for?: string;
        error?: string;
        hint?: string;
        optional?: boolean;
    }>(),
    { for: undefined, error: undefined, hint: undefined, optional: false },
);
</script>

<template>
    <div class="grid gap-1.5">
        <label :for="$props.for" class="text-[13px] font-medium">
            {{ label }}
            <span v-if="optional" class="font-normal text-muted-foreground"
                >(اختياري)</span
            >
        </label>
        <slot />
        <p
            v-if="error"
            class="text-xs font-medium text-destructive"
            role="alert"
        >
            {{ error }}
        </p>
        <p v-else-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>
