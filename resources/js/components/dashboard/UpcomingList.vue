<script setup lang="ts">
import { CalendarCheck2, LoaderCircle, UserCheck } from '@lucide/vue';
import { computed } from 'vue';
import { useAppointmentActions } from '@/components/dashboard/useAppointmentActions';
import { formatClock, formatDay } from '@/lib/clinicFormat';
import type { UpcomingAppointment } from '@/types/clinic';

const props = defineProps<{ items: UpcomingAppointment[] }>();

const { busyId, setStatus } = useAppointmentActions();

const allToday = computed(() => props.items.every((i) => i.isToday));
</script>

<template>
    <section
        id="upcoming"
        class="animate-rise scroll-mt-20 rounded-3xl border bg-card p-4 sm:p-5"
        style="animation-delay: 220ms"
        aria-labelledby="upcoming-title"
    >
        <header class="mb-3">
            <h2 id="upcoming-title" class="text-base font-semibold">
                المواعيد القادمة
            </h2>
            <p class="text-[13px] text-muted-foreground">
                {{
                    allToday
                        ? 'سجّل وصول المريض عند حضوره'
                        : 'أقرب المواعيد في الأيام القادمة'
                }}
            </p>
        </header>

        <ul v-if="items.length" class="space-y-2">
            <li
                v-for="a in items"
                :key="a.id"
                class="flex items-center gap-3 rounded-2xl bg-muted/50 p-2.5 ps-3"
            >
                <div class="w-14 shrink-0 text-center leading-tight">
                    <div class="tabular text-sm font-semibold">
                        {{ formatClock(a.time).split(' ')[0] }}
                    </div>
                    <div class="text-[10px] text-muted-foreground">
                        {{
                            a.isToday
                                ? formatClock(a.time).split(' ')[1]
                                : formatDay(a.date)
                        }}
                    </div>
                </div>
                <div class="min-w-0 flex-1 border-s ps-3">
                    <div class="truncate text-sm font-medium">
                        {{ a.patient }}
                    </div>
                    <div class="truncate text-xs text-muted-foreground">
                        {{ a.doctor }} · {{ a.type }}
                    </div>
                </div>
                <button
                    v-if="a.isToday && a.next.includes('checked_in')"
                    type="button"
                    class="inline-flex shrink-0 items-center gap-1 rounded-xl border bg-card px-2.5 py-1.5 text-xs font-medium transition hover:border-primary hover:text-primary disabled:opacity-60"
                    :disabled="busyId !== null"
                    :aria-label="`تسجيل وصول ${a.patient}`"
                    @click="setStatus(a.id, 'checked_in')"
                >
                    <LoaderCircle
                        v-if="busyId === a.id"
                        class="size-3.5 animate-spin"
                    />
                    <UserCheck v-else class="size-3.5" />
                    وصل
                </button>
            </li>
        </ul>
        <div
            v-else
            class="flex flex-col items-center gap-2 py-8 text-center text-sm text-muted-foreground"
        >
            <CalendarCheck2 class="size-6" />
            لا مواعيد قادمة.
        </div>
    </section>
</template>
