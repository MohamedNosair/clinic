<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { formatNumber } from '@/lib/clinicFormat';
import type { Paginated } from '@/types/clinic';

defineProps<{ page: Paginated<unknown> }>();
</script>

<template>
    <nav
        v-if="page.last_page > 1"
        class="flex items-center justify-between gap-3 text-sm"
        aria-label="الصفحات"
    >
        <span class="text-xs text-muted-foreground">
            {{ formatNumber(page.from ?? 0) }}–{{
                formatNumber(page.to ?? 0)
            }}
            من {{ formatNumber(page.total) }}
        </span>
        <div class="flex items-center gap-1.5">
            <component
                :is="page.prev_page_url ? Link : 'span'"
                :href="page.prev_page_url ?? undefined"
                preserve-scroll
                class="inline-flex h-9 items-center gap-1 rounded-xl border bg-card px-3 text-[13px] font-medium"
                :class="{
                    'pointer-events-none opacity-40': !page.prev_page_url,
                }"
            >
                <ChevronRight class="size-4" /> السابق
            </component>
            <span class="tabular px-2 text-xs text-muted-foreground"
                >{{ page.current_page }} / {{ page.last_page }}</span
            >
            <component
                :is="page.next_page_url ? Link : 'span'"
                :href="page.next_page_url ?? undefined"
                preserve-scroll
                class="inline-flex h-9 items-center gap-1 rounded-xl border bg-card px-3 text-[13px] font-medium"
                :class="{
                    'pointer-events-none opacity-40': !page.next_page_url,
                }"
            >
                التالي <ChevronLeft class="size-4" />
            </component>
        </div>
    </nav>
</template>
