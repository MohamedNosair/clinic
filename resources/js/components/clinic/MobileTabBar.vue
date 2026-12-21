<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useClinicNav } from '@/composables/useClinicNav';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const { items } = useClinicNav();
const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <!-- Thumb-reach navigation on phones; the sidebar sheet stays for settings. -->
    <nav
        class="fixed inset-x-0 bottom-0 z-40 border-t bg-background/90 pb-[env(safe-area-inset-bottom)] backdrop-blur-lg md:hidden"
        aria-label="التنقل الرئيسي"
    >
        <ul class="mx-auto flex max-w-lg items-stretch justify-around px-1">
            <li v-for="item in items" :key="item.short" class="flex-1">
                <Link
                    :href="item.href"
                    :prefetch="['hover', 'click']"
                    cache-for="5s"
                    class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium transition-colors"
                    :class="
                        isCurrentOrParentUrl(item.href)
                            ? 'text-primary'
                            : 'text-muted-foreground'
                    "
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                >
                    <span
                        class="grid h-7 w-12 place-items-center rounded-full transition-colors"
                        :class="
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-secondary'
                                : ''
                        "
                    >
                        <component :is="item.icon" class="size-[1.15rem]" />
                    </span>
                    {{ item.short }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
