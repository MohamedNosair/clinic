<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import SubscriptionBadge from '@/components/clinic/SubscriptionBadge.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useClinicNav } from '@/composables/useClinicNav';
import { formatDay } from '@/lib/clinicFormat';
import { dashboard } from '@/routes';

const { items } = useClinicNav();
const page = usePage();
const clinic = computed(() => page.props.auth.clinic);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" side="right">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="items" />
        </SidebarContent>

        <SidebarFooter>
            <!-- Everyone in a clinic sees which clinic they are in and where its subscription stands. -->
            <div
                v-if="clinic"
                class="mx-1 rounded-2xl bg-sidebar-accent/70 p-3 text-xs group-data-[collapsible=icon]:hidden"
            >
                <div
                    class="truncate text-[13px] font-semibold text-sidebar-foreground"
                >
                    {{ clinic.name }}
                </div>
                <div class="mt-2 flex items-center justify-between gap-2">
                    <span class="text-sidebar-foreground/70"
                        >اشتراك العيادة</span
                    >
                    <SubscriptionBadge :subscription="clinic.subscription" />
                </div>
                <p
                    v-if="clinic.subscription.endsAt"
                    class="mt-1.5 text-sidebar-foreground/60"
                >
                    ساري حتى {{ formatDay(clinic.subscription.endsAt) }}
                </p>
            </div>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
