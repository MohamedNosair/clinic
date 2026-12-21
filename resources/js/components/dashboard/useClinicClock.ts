import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Ref } from 'vue';

/**
 * A ticking clock anchored to the server's time, so the "now" line and
 * greetings follow clinic time even if the device clock or zone differs.
 */
export function useClinicClock(serverNow: Ref<string>) {
    const anchor = ref({
        server: Date.parse(serverNow.value),
        local: Date.now(),
    });
    const tick = ref(Date.now());
    let timer: ReturnType<typeof setInterval> | undefined;

    watch(serverNow, (value) => {
        anchor.value = { server: Date.parse(value), local: Date.now() };
    });

    onMounted(() => {
        timer = setInterval(() => (tick.value = Date.now()), 15_000);
    });

    onBeforeUnmount(() => clearInterval(timer));

    // Minutes since midnight in clinic time, read from the ISO offset string.
    const baseMinutes = computed(() => {
        const match = serverNow.value.match(/T(\d{2}):(\d{2})/);

        return match ? Number(match[1]) * 60 + Number(match[2]) : 0;
    });

    const elapsedMinutes = computed(
        () => (tick.value - anchor.value.local) / 60_000,
    );

    const minuteOfDay = computed(
        () => baseMinutes.value + elapsedMinutes.value,
    );

    const date = computed(
        () => new Date(anchor.value.server + (tick.value - anchor.value.local)),
    );

    return { minuteOfDay, date };
}
