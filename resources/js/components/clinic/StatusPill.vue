<script setup lang="ts">
import { statusMeta } from '@/components/dashboard/statusMeta';
import type { AppointmentStatus } from '@/types/clinic';

defineProps<{ status: AppointmentStatus; label?: string }>();
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium whitespace-nowrap ring-1"
        :class="{
            'bg-viz text-white ring-viz': status === 'in_progress',
            'bg-viz-soft text-foreground ring-viz/40': status === 'checked_in',
            'bg-card text-muted-foreground ring-border': status === 'scheduled',
            'bg-foreground/8 text-muted-foreground ring-transparent':
                status === 'completed',
            'bg-muted text-muted-foreground line-through ring-transparent':
                status === 'cancelled' || status === 'no_show',
        }"
    >
        <component :is="statusMeta[status].icon" class="size-3" />
        {{ label ?? statusMeta[status].label }}
    </span>
</template>
