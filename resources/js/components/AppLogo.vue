<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground shadow-sm"
        style="--logo-cut: var(--sidebar-primary)"
    >
        <AppLogoIcon class="size-5 text-sidebar-primary-foreground" />
    </div>
    <div class="ms-1 grid flex-1 text-start text-sm">
        <span class="truncate leading-tight font-semibold">{{ name }}</span>
        <span class="truncate text-[11px] leading-tight opacity-70"
            >لوحة الاستقبال والمتابعة</span
        >
    </div>
</template>
