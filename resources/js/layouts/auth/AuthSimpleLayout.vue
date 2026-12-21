<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { CalendarCheck2, HeartPulse, ShieldCheck } from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const name = usePage().props.name;

const points = [
    { icon: CalendarCheck2, text: 'جدول اليوم لكل طبيب في نظرة واحدة' },
    { icon: HeartPulse, text: 'قاعة انتظار حيّة بترتيب الوصول' },
    { icon: ShieldCheck, text: 'بياناتك محفوظة محلياً على جهاز العيادة' },
];
</script>

<template>
    <div class="grid min-h-svh bg-background lg:grid-cols-[1fr_minmax(0,46%)]">
        <!-- Form side -->
        <div class="flex flex-col px-5 py-8 sm:px-10">
            <Link
                :href="home()"
                class="inline-flex items-center gap-2.5 self-start font-semibold"
            >
                <span
                    class="grid size-9 place-items-center rounded-xl bg-primary text-primary-foreground shadow-sm"
                    style="--logo-cut: var(--primary)"
                >
                    <AppLogoIcon class="size-5" />
                </span>
                {{ name }}
            </Link>

            <div class="flex flex-1 items-center justify-center py-10">
                <div class="w-full max-w-sm">
                    <div class="mb-8 space-y-2">
                        <h1 class="text-2xl font-semibold tracking-tight">
                            {{ title }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                    <slot />
                </div>
            </div>
        </div>

        <!-- Brand panel (desktop) -->
        <aside
            class="relative isolate m-3 hidden overflow-hidden rounded-[1.75rem] bg-ink p-10 text-ink-foreground lg:flex lg:flex-col lg:justify-between"
        >
            <div
                class="grid-paper pointer-events-none absolute inset-0 -z-10 [mask-image:radial-gradient(100%_80%_at_100%_0%,black,transparent_75%)]"
            />
            <div
                class="pointer-events-none absolute -bottom-32 -left-24 -z-10 size-96 rounded-full bg-viz/30 blur-3xl"
            />
            <svg
                class="pointer-events-none absolute inset-x-0 top-1/2 -z-10 h-32 w-full text-viz opacity-60"
                viewBox="0 0 600 120"
                preserveAspectRatio="none"
                aria-hidden="true"
            >
                <path
                    d="M0 70 H220 l10 -5 l8 5 h22 l9 -50 l14 90 l10 -48 l7 10 h30 l12 -8 l10 8 H600"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    vector-effect="non-scaling-stroke"
                    pathLength="1"
                    stroke-dasharray="1"
                    class="[animation:ecg-draw_2.4s_ease-out_both] motion-reduce:[animation:none]"
                />
            </svg>

            <p class="text-sm text-ink-foreground/60">نظام إدارة العيادة</p>

            <div class="space-y-8">
                <h2
                    class="max-w-md text-3xl leading-snug font-semibold text-balance"
                >
                    يوم العيادة كله، من الاستقبال حتى آخر كشف.
                </h2>
                <ul class="space-y-3">
                    <li
                        v-for="p in points"
                        :key="p.text"
                        class="flex items-center gap-3 text-sm text-ink-foreground/80"
                    >
                        <span
                            class="grid size-8 place-items-center rounded-lg bg-white/10 ring-1 ring-white/10"
                        >
                            <component :is="p.icon" class="size-4" />
                        </span>
                        {{ p.text }}
                    </li>
                </ul>
            </div>
        </aside>
    </div>
</template>
