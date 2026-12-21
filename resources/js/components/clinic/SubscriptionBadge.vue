<script setup lang="ts">
import {
    CircleCheck,
    CircleSlash,
    Clock3,
    Hourglass,
    TriangleAlert,
} from '@lucide/vue';
import { computed } from 'vue';
import type { SubscriptionSummary } from '@/types/clinic';

const props = withDefaults(
    defineProps<{ subscription: SubscriptionSummary; soonDays?: number }>(),
    { soonDays: 14 },
);

const meta = computed(() => {
    const s = props.subscription;
    const soon =
        s.state === 'active' &&
        s.daysLeft !== null &&
        s.daysLeft <= props.soonDays;

    if (soon) {
        return {
            icon: Hourglass,
            text: `ينتهي خلال ${s.daysLeft} يوم`,
            cls: 'bg-status-warning/20 text-foreground ring-status-warning/50',
        };
    }

    return {
        active: {
            icon: CircleCheck,
            text: s.label,
            cls: 'bg-[#0aac23]/12 text-[#0a7a1d] ring-[#0aac23]/30 dark:text-[#4fd068]',
        },
        expired: {
            icon: TriangleAlert,
            text: s.label,
            cls: 'bg-[#dc3c3d]/12 text-[#b42d2e] ring-[#dc3c3d]/30 dark:text-[#f08788]',
        },
        suspended: {
            icon: CircleSlash,
            text: s.label,
            cls: 'bg-[#dc3c3d]/12 text-[#b42d2e] ring-[#dc3c3d]/30 dark:text-[#f08788]',
        },
        pending: {
            icon: Clock3,
            text: s.label,
            cls: 'bg-muted text-muted-foreground ring-border',
        },
    }[s.state];
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap ring-1"
        :class="meta.cls"
    >
        <component :is="meta.icon" class="size-3.5" />
        {{ meta.text }}
    </span>
</template>
