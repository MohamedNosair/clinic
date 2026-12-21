<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    BadgeCheck,
    CircleOff,
    Crown,
    DoorOpen,
    Mail,
    Pencil,
    Phone,
    Power,
    Stethoscope,
    UserPlus,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import EmptyState from '@/components/clinic/EmptyState.vue';
import FormDialog from '@/components/clinic/FormDialog.vue';
import InitialsAvatar from '@/components/clinic/InitialsAvatar.vue';
import PageHeader from '@/components/clinic/PageHeader.vue';
import SearchField from '@/components/clinic/SearchField.vue';
import DoctorForm from '@/components/doctors/DoctorForm.vue';
import type { DoctorFormValue } from '@/components/doctors/DoctorForm.vue';
import { formatMoney, formatNumber } from '@/lib/clinicFormat';
import { index, toggle } from '@/routes/doctors';

type DoctorRow = DoctorFormValue & {
    isActive: boolean;
    isManager: boolean;
    patients: number;
    visitsThisMonth: number;
    revenueThisMonth: number;
    today: number;
};

const props = defineProps<{
    doctors: DoctorRow[];
    filters: { q: string };
    counts: { all: number; active: number; inactive: number };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'دكاترة العيادة', href: index() }] },
});

const q = ref(props.filters.q);
watch(q, () =>
    router.get(
        index.url({ query: { q: q.value || undefined } }),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    ),
);

const formOpen = ref(false);
const editing = ref<DoctorRow | null>(null);
const toggling = ref<DoctorRow | null>(null);
const toggleOpen = computed({
    get: () => toggling.value !== null,
    set: (v) => {
        if (!v) {
            toggling.value = null;
        }
    },
});

function add() {
    editing.value = null;
    formOpen.value = true;
}

function edit(d: DoctorRow) {
    editing.value = d;
    formOpen.value = true;
}

function confirmToggle() {
    if (!toggling.value) {
        return;
    }

    router.patch(
        toggle.url(toggling.value.id),
        {},
        { preserveScroll: true, onFinish: () => (toggling.value = null) },
    );
}
</script>

<template>
    <Head title="دكاترة العيادة" />

    <div
        class="mx-auto flex w-full max-w-[1200px] flex-col gap-4 p-3 sm:gap-5 sm:p-5 lg:p-6"
    >
        <PageHeader
            title="دكاترة العيادة"
            description="كل طبيب يرى مرضاه ومواعيده وروشتاته فقط، وأنت ترى الجميع"
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-medium text-primary-foreground shadow-sm transition hover:opacity-90 sm:h-10"
                    @click="add"
                >
                    <UserPlus class="size-4" /> إضافة طبيب
                </button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-3 gap-2.5 sm:gap-4">
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div class="text-xs text-muted-foreground">الأطباء</div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(counts.all) }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div
                    class="flex items-center gap-1 text-xs text-muted-foreground"
                >
                    <BadgeCheck class="size-3.5 text-[#0aac23]" /> مفعّل
                </div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(counts.active) }}
                </div>
            </div>
            <div class="rounded-2xl border bg-card p-3 sm:p-4">
                <div
                    class="flex items-center gap-1 text-xs text-muted-foreground"
                >
                    <CircleOff class="size-3.5" /> موقوف
                </div>
                <div class="tabular mt-1 text-xl font-semibold">
                    {{ formatNumber(counts.inactive) }}
                </div>
            </div>
        </div>

        <SearchField
            v-model="q"
            placeholder="ابحث بالاسم أو التخصص أو البريد"
            class="sm:max-w-sm"
        />

        <ul
            v-if="doctors.length"
            class="grid gap-3 sm:gap-4 md:grid-cols-2 xl:grid-cols-3"
        >
            <li
                v-for="d in doctors"
                :key="d.id"
                class="flex flex-col rounded-3xl border bg-card"
                :class="d.isActive ? '' : 'opacity-75'"
            >
                <div class="flex items-start gap-3 p-4">
                    <InitialsAvatar
                        :name="d.name"
                        :tone="d.isActive ? 'ink' : 'default'"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h3 class="truncate font-semibold">{{ d.name }}</h3>
                            <span
                                v-if="d.isManager"
                                class="inline-flex items-center gap-0.5 rounded-full bg-accent px-2 py-0.5 text-[10px] font-semibold text-accent-foreground"
                            >
                                <Crown class="size-3" /> المدير
                            </span>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            <Stethoscope class="inline size-3.5" />
                            {{ d.specialty }}
                            <template v-if="d.room">
                                · <DoorOpen class="inline size-3.5" /> غرفة
                                {{ d.room }}</template
                            >
                        </p>
                    </div>
                    <span
                        class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-1 text-[11px] font-semibold"
                        :class="
                            d.isActive
                                ? 'bg-[#0aac23]/12 text-[#077a19] dark:text-[#5fd672]'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        <component
                            :is="d.isActive ? BadgeCheck : CircleOff"
                            class="size-3.5"
                        />
                        {{ d.isActive ? 'مفعّل' : 'موقوف' }}
                    </span>
                </div>

                <dl
                    class="grid grid-cols-2 gap-px border-y bg-border text-center sm:grid-cols-4"
                >
                    <div class="bg-card p-2.5">
                        <dt class="text-[11px] text-muted-foreground">اليوم</dt>
                        <dd class="tabular font-semibold">
                            {{ formatNumber(d.today) }}
                        </dd>
                    </div>
                    <div class="bg-card p-2.5">
                        <dt class="text-[11px] text-muted-foreground">
                            المرضى
                        </dt>
                        <dd class="tabular font-semibold">
                            {{ formatNumber(d.patients) }}
                        </dd>
                    </div>
                    <div class="bg-card p-2.5">
                        <dt class="text-[11px] text-muted-foreground">
                            كشوف الشهر
                        </dt>
                        <dd class="tabular font-semibold">
                            {{ formatNumber(d.visitsThisMonth) }}
                        </dd>
                    </div>
                    <div class="bg-card p-2.5">
                        <dt class="text-[11px] text-muted-foreground">
                            إيراد الشهر
                        </dt>
                        <dd class="tabular text-sm font-semibold">
                            {{ formatMoney(d.revenueThisMonth) }}
                        </dd>
                    </div>
                </dl>

                <div class="grid gap-1 px-4 py-3 text-sm text-muted-foreground">
                    <span
                        v-if="d.email"
                        class="inline-flex min-w-0 items-center gap-2"
                        ><Mail class="size-4 shrink-0" /><span
                            class="truncate"
                            dir="ltr"
                            >{{ d.email }}</span
                        ></span
                    >
                    <span v-if="d.phone" class="inline-flex items-center gap-2"
                        ><Phone class="size-4" /><span
                            class="tabular"
                            dir="ltr"
                            >{{ d.phone }}</span
                        ></span
                    >
                    <span class="inline-flex items-center gap-2"
                        >كشف:
                        <span class="tabular font-medium text-foreground">{{
                            formatMoney(d.consultationFee)
                        }}</span></span
                    >
                </div>

                <div class="mt-auto grid grid-cols-2 gap-2 border-t p-3">
                    <button
                        type="button"
                        class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl border text-sm font-medium hover:bg-muted sm:h-10"
                        @click="edit(d)"
                    >
                        <Pencil class="size-4" /> تعديل
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50 sm:h-10"
                        :class="
                            d.isActive
                                ? 'border text-destructive hover:bg-destructive/10'
                                : 'bg-primary text-primary-foreground hover:opacity-90'
                        "
                        :disabled="d.isManager"
                        :title="
                            d.isManager
                                ? 'لا يمكن إيقاف حساب مدير العيادة'
                                : undefined
                        "
                        @click="toggling = d"
                    >
                        <Power class="size-4" />
                        {{ d.isActive ? 'إيقاف' : 'تفعيل' }}
                    </button>
                </div>
            </li>
        </ul>
        <div v-else class="rounded-3xl border bg-card">
            <EmptyState
                :icon="Stethoscope"
                :title="
                    filters.q ? 'لا يوجد طبيب بهذا البحث' : 'لا يوجد أطباء بعد'
                "
                description="أضف أول طبيب في العيادة."
            />
        </div>
    </div>

    <DoctorForm v-model:open="formOpen" :doctor="editing" />

    <FormDialog
        v-model:open="toggleOpen"
        :title="
            toggling?.isActive
                ? `إيقاف ${toggling?.name}؟`
                : `تفعيل ${toggling?.name}؟`
        "
        :description="
            toggling?.isActive
                ? 'لن يستطيع الدخول، وتبقى ملفات مرضاه محفوظة في العيادة.'
                : 'سيستطيع الدخول ورؤية مرضاه ومواعيده.'
        "
    >
        <template #footer>
            <button
                type="button"
                class="h-11 rounded-xl border px-5 text-sm font-medium hover:bg-muted sm:h-10"
                @click="toggling = null"
            >
                تراجع
            </button>
            <button
                type="button"
                class="h-11 rounded-xl px-5 text-sm font-medium sm:h-10"
                :class="
                    toggling?.isActive
                        ? 'bg-destructive text-white'
                        : 'bg-primary text-primary-foreground'
                "
                @click="confirmToggle"
            >
                {{ toggling?.isActive ? 'إيقاف الحساب' : 'تفعيل الحساب' }}
            </button>
        </template>
    </FormDialog>
</template>
