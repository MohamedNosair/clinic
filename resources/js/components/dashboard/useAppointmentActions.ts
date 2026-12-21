import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { status as statusRoute } from '@/routes/appointments';
import type { AppointmentStatus } from '@/types/clinic';

const busyId = ref<number | null>(null);

export function useAppointmentActions() {
    function setStatus(id: number, status: AppointmentStatus) {
        if (busyId.value !== null) {
            return;
        }

        busyId.value = id;

        router.patch(
            statusRoute.url(id),
            { status },
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => (busyId.value = null),
            },
        );
    }

    return { busyId, setStatus };
}
