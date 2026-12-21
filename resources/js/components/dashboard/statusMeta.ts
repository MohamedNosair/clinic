import {
    CircleCheck,
    CircleDashed,
    CircleSlash,
    Clock3,
    Stethoscope,
    UserX,
} from '@lucide/vue';
import type { Component } from 'vue';
import type { AppointmentStatus } from '@/types/clinic';

type StatusMeta = {
    label: string;
    icon: Component;
    /** Timeline block / swatch styling. */
    block: string;
};

export const statusMeta: Record<AppointmentStatus, StatusMeta> = {
    in_progress: {
        label: 'في الكشف',
        icon: Stethoscope,
        block: 'bg-viz text-white shadow-sm ring-1 ring-viz',
    },
    checked_in: {
        label: 'في الانتظار',
        icon: Clock3,
        block: 'bg-viz-soft text-foreground ring-1 ring-viz/60',
    },
    scheduled: {
        label: 'محجوز',
        icon: CircleDashed,
        block: 'bg-card text-foreground border border-dashed border-foreground/30',
    },
    completed: {
        label: 'تم الكشف',
        icon: CircleCheck,
        block: 'bg-foreground/20 text-muted-foreground dark:bg-foreground/25',
    },
    no_show: {
        label: 'لم يحضر',
        icon: UserX,
        block: 'hatch bg-muted text-muted-foreground line-through',
    },
    cancelled: {
        label: 'ملغي',
        icon: CircleSlash,
        block: 'hatch bg-muted text-muted-foreground line-through',
    },
};

export const legendOrder: AppointmentStatus[] = [
    'in_progress',
    'checked_in',
    'scheduled',
    'completed',
    'no_show',
];
