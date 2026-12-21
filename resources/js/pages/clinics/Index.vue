<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Building2,
    CalendarCheck2,
    Crown,
    Hospital,
    MapPin,
    Pencil,
    Phone,
    Plus,
    Stethoscope,
    Users,
    WalletCards,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import EmptyState from '@/components/clinic/EmptyState.vue';
import PageHeader from '@/components/clinic/PageHeader.vue';
import SearchField from '@/components/clinic/SearchField.vue';
import SubscriptionBadge from '@/components/clinic/SubscriptionBadge.vue';
import ClinicForm from '@/components/clinics/ClinicForm.vue';
import SubscriptionDialog from '@/components/clinics/SubscriptionDialog.vue';
import type { ClinicRow } from '@/components/clinics/types';
import { formatDay, formatNumber } from '@/lib/clinicFormat';
import { index } from '@/routes/clinics';

type State = 'active' | 'expiring' | 'expired' | 'suspended' | 'pending';

const props = defineProps<{
    clinics: ClinicRow[];
    counts: Record<State | 'all', number>;
    filters: { q: string; state: State | null };
    expiringSoonDays: number;
    pricePerMonth: number;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'العيادات والاشتراكات', href: index() }] },
});

const q = ref(props.filters.q);

function visit(state: State | null) {
    router.get(
        index.url({
            query: { q: q.value || undefined, state: state ?? undefined },
        }),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(q, () => visit(props.filters.state));

const chips: { key: State | null; label: string }[] = [
    { key: null, label: 'الكل' },
    { key: 'active', label: 'مفعّلة' },
    { key: 'expiring', label: 'تنتهي قريباً' },
    { key: 'pending', label: 'بانتظار التفعيل' },
    { key: 'suspended', label: 'موقوفة' },
    { key: 'expired', label: 'منتهية' },
];

const formOpen = ref(false);
const editing = ref<ClinicRow | null>(null);
const subOpen = ref(false);
const subClinic = ref<ClinicRow | null>(null);

function add() {
    editing.value = null;
    formOpen.value = true;
}

function edit(c: ClinicRow) {
    editing.value = c;
    formOpen.value = true;
}

function manageSubscription(c: ClinicRow) {
    subClinic.value = c;
    subOpen.value = true;
}
</script>

<template>
    <Head title="العيادات والاشتراكات" />

    <div
        class="mx-auto flex w-full max-w-[1200px] flex-col gap-4 p-3 sm:gap-5 sm:p-5 lg:p-6"
    >
        <PageHeader
            title="العيادات والاشتراكات"
            description="كل عيادة لها مديرها ودكاترتها وبياناتها المنفصلة. العيادة الموقوفة لا يدخلها أحد."
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-medium text-primary-foreground shadow-sm transition hover:opacity-90 sm:h-10"
                    @click="add"
                >
                    <Plus class="size-4" /> إضافة عيادة
                </button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-4">
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">كل العيادات</div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(counts.all) }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">مفعّلة</div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(counts.active) }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">
                    تنتهي خلال {{ expiringSoonDays }} يوم
                </div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(counts.expiring) }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">
                    موقوفة أو منتهية
                </div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(counts.suspended + counts.expired) }}
                </div>
            </div>
        </div>

        <SearchField
            v-model="q"
            placeholder="ابحث باسم العيادة أو المدير أو الطبيب"
            class="sm:max-w-sm"
        />
        <div
            class="-mx-3 flex [scrollbar-width:none] gap-2 overflow-x-auto px-3 pb-1 sm:mx-0 sm:flex-wrap sm:px-0"
            role="tablist"
            aria-label="تصفية حسب الاشتراك"
        >
            <button
                v-for="c in chips"
                :key="c.key ?? 'all'"
                type="button"
                role="tab"
                :aria-selected="filters.state === c.key"
                class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-full border px-4 text-sm font-medium transition"
                :class="
                    filters.state === c.key
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'bg-card hover:bg-muted'
                "
                @click="visit(c.key)"
            >
                {{ c.label }}
                <span class="tabular text-xs opacity-75">{{
                    counts[c.key ?? 'all']
                }}</span>
            </button>
        </div>

        <ul v-if="clinics.length" class="grid gap-3 sm:gap-4 lg:grid-cols-2">
            <li
                v-for="c in clinics"
                :key="c.id"
                class="flex flex-col rounded-3xl border bg-card"
            >
                <div class="flex items-start gap-3 p-4">
                    <span
                        class="grid size-12 shrink-0 place-items-center rounded-2xl bg-ink text-ink-foreground"
                    >
                        <component
                            :is="c.kind === 'center' ? Hospital : Building2"
                            class="size-6"
                        />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-semibold text-balance">{{ c.name }}</h3>
                        <p class="text-xs text-muted-foreground">
                            {{ c.kind === 'center' ? 'مركز طبي' : 'عيادة' }} ·
                            {{ formatNumber(c.doctors.length) }}
                            {{ c.doctors.length === 1 ? 'طبيب' : 'أطباء' }}
                        </p>
                    </div>
                    <SubscriptionBadge
                        :subscription="c.subscription"
                        :soon-days="expiringSoonDays"
                    />
                </div>

                <div class="grid gap-2 px-4 pb-3 text-sm">
                    <p
                        v-if="c.subscription.endsAt"
                        class="text-muted-foreground"
                    >
                        الاشتراك حتى
                        <span class="font-medium text-foreground">{{
                            formatDay(c.subscription.endsAt)
                        }}</span>
                        <template v-if="c.subscription.daysLeft !== null">
                            · باقي
                            <span class="tabular">{{
                                c.subscription.daysLeft
                            }}</span>
                            يوم</template
                        >
                    </p>
                    <p v-if="c.manager" class="flex min-w-0 items-center gap-2">
                        <Crown class="size-4 shrink-0 text-muted-foreground" />
                        <span class="truncate">{{ c.manager.name }}</span>
                        <span
                            class="truncate text-xs text-muted-foreground"
                            dir="ltr"
                            >{{ c.manager.email }}</span
                        >
                    </p>
                    <p
                        v-if="c.address"
                        class="flex items-start gap-2 text-muted-foreground"
                    >
                        <MapPin class="mt-0.5 size-4 shrink-0" />
                        {{ c.address }}
                    </p>
                    <p
                        v-if="c.phone"
                        class="flex items-center gap-2 text-muted-foreground"
                    >
                        <Phone class="size-4" /> <span
                            class="tabular"
                            dir="ltr"
                            >{{ c.phone }}</span
                        >
                    </p>
                    <ul
                        v-if="c.doctors.length"
                        class="flex flex-wrap gap-1.5 pt-1"
                        aria-label="الأطباء"
                    >
                        <li
                            v-for="d in c.doctors"
                            :key="d.id"
                            class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-xs"
                            :class="d.isActive ? '' : 'line-through opacity-60'"
                        >
                            <Stethoscope class="size-3" /> {{ d.name }} ·
                            {{ d.specialty }}
                        </li>
                    </ul>
                </div>

                <dl
                    class="mt-auto grid grid-cols-2 gap-px border-y bg-border text-center"
                >
                    <div class="bg-card p-2.5">
                        <dt
                            class="inline-flex items-center gap-1 text-[11px] text-muted-foreground"
                        >
                            <Users class="size-3" /> ملفات المرضى
                        </dt>
                        <dd class="tabular font-semibold">
                            {{ formatNumber(c.patients) }}
                        </dd>
                    </div>
                    <div class="bg-card p-2.5">
                        <dt
                            class="inline-flex items-center gap-1 text-[11px] text-muted-foreground"
                        >
                            <CalendarCheck2 class="size-3" /> كشوف الشهر
                        </dt>
                        <dd class="tabular font-semibold">
                            {{ formatNumber(c.visitsThisMonth) }}
                        </dd>
                    </div>
                </dl>

                <div class="grid grid-cols-2 gap-2 p-3">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-primary text-sm font-medium text-primary-foreground hover:opacity-90 sm:h-10"
                        @click="manageSubscription(c)"
                    >
                        <WalletCards class="size-4" /> الاشتراك
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl border text-sm font-medium hover:bg-muted sm:h-10"
                        @click="edit(c)"
                    >
                        <Pencil class="size-4" /> تعديل
                    </button>
                </div>
            </li>
        </ul>
        <div v-else class="rounded-3xl border bg-card">
            <EmptyState
                :icon="Building2"
                :title="
                    filters.q || filters.state
                        ? 'لا توجد عيادات بهذا البحث'
                        : 'لا توجد عيادات بعد'
                "
                description="أضف أول عيادة وحساب مديرها."
            />
        </div>
    </div>

    <ClinicForm
        v-model:open="formOpen"
        :clinic="editing"
        :price-per-month="pricePerMonth"
    />
    <SubscriptionDialog
        v-model:open="subOpen"
        :clinic="subClinic"
        :price-per-month="pricePerMonth"
    />
</template>
