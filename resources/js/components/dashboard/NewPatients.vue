<script setup lang="ts">
import { computed } from 'vue';
import {
    formatDate,
    formatNumber,
    initials,
    percentChange,
} from '@/lib/clinicFormat';
import type { RecentPatients } from '@/types/clinic';

const props = defineProps<{ data: RecentPatients }>();

const change = computed(() =>
    percentChange(props.data.thisMonth, props.data.lastMonth),
);
</script>

<template>
    <section
        class="animate-rise rounded-3xl border bg-card p-4 sm:p-5"
        style="animation-delay: 320ms"
        aria-labelledby="patients-title"
    >
        <header class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 id="patients-title" class="text-base font-semibold">
                    ملفات جديدة
                </h2>
                <p class="text-[13px] text-muted-foreground">
                    من إجمالي
                    <span class="tabular">{{ formatNumber(data.total) }}</span>
                    ملف
                </p>
            </div>
            <div class="text-end">
                <div class="tabular text-xl font-semibold">
                    {{ formatNumber(data.thisMonth) }}
                </div>
                <div class="text-[11px] text-muted-foreground">
                    هذا الشهر
                    <span
                        v-if="change !== null"
                        class="tabular font-semibold"
                        :class="
                            change >= 0
                                ? 'text-[#0a7a1d] dark:text-[#4fd068]'
                                : 'text-[#b42d2e] dark:text-[#f08788]'
                        "
                        dir="ltr"
                        >{{ change >= 0 ? '+' : '−'
                        }}{{ Math.abs(change) }}%</span
                    >
                </div>
            </div>
        </header>

        <ul class="space-y-2.5">
            <li
                v-for="p in data.latest"
                :key="p.id"
                class="flex items-center gap-3"
            >
                <span
                    class="grid size-9 shrink-0 place-items-center rounded-full text-[11px] font-semibold"
                    :class="
                        p.gender === 'female'
                            ? 'bg-accent text-accent-foreground'
                            : 'bg-secondary text-secondary-foreground'
                    "
                    >{{ initials(p.name) }}</span
                >
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-medium">{{ p.name }}</div>
                    <div class="text-xs text-muted-foreground">
                        {{ p.gender === 'female' ? 'أنثى' : 'ذكر' }}
                        <template v-if="p.age !== null">
                            · {{ formatNumber(p.age) }} سنة</template
                        >
                        ·
                        <span class="tabular" dir="ltr">{{
                            p.fileNumber
                        }}</span>
                    </div>
                </div>
                <span class="shrink-0 text-[11px] text-muted-foreground">
                    {{
                        formatDate(p.registeredAt, {
                            day: 'numeric',
                            month: 'short',
                        })
                    }}
                </span>
            </li>
        </ul>
    </section>
</template>
