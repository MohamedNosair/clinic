import { usePage } from '@inertiajs/vue3';
import {
    Building2,
    CalendarDays,
    HeartPulse,
    ReceiptText,
    Stethoscope,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { dashboard } from '@/routes';
import { index as accounts } from '@/routes/accounts';
import { index as appointments } from '@/routes/appointments';
import { index as clinics } from '@/routes/clinics';
import { index as doctors } from '@/routes/doctors';
import { index as patients } from '@/routes/patients';
import type { NavItem } from '@/types';

export type ClinicNavItem = NavItem & { short: string };

/**
 * Navigation for the signed-in role:
 * - platform admin: clinics and subscription income only;
 * - clinic manager: the whole clinic, plus its doctors;
 * - doctor: their own day, appointments, patients and revenue.
 */
export function useClinicNav() {
    const page = usePage();
    const role = computed(() => page.props.auth.role);
    const isAdmin = computed(() => role.value === 'admin');
    const isManager = computed(() => role.value === 'manager');

    const items = computed<ClinicNavItem[]>(() => {
        if (isAdmin.value) {
            return [
                {
                    title: 'العيادات والاشتراكات',
                    short: 'العيادات',
                    href: clinics(),
                    icon: Building2,
                },
                {
                    title: 'دخل الاشتراكات',
                    short: 'الحسابات',
                    href: accounts(),
                    icon: ReceiptText,
                },
            ];
        }

        return [
            {
                title: 'لوحة اليوم',
                short: 'اليوم',
                href: dashboard(),
                icon: HeartPulse,
            },
            {
                title: 'المواعيد',
                short: 'المواعيد',
                href: appointments(),
                icon: CalendarDays,
            },
            {
                title: isManager.value ? 'المرضى' : 'مرضاي',
                short: 'المرضى',
                href: patients(),
                icon: Users,
            },
            ...(isManager.value
                ? [
                      {
                          title: 'دكاترة العيادة',
                          short: 'الدكاترة',
                          href: doctors(),
                          icon: Stethoscope,
                      },
                  ]
                : []),
            {
                title: 'الحسابات',
                short: 'الحسابات',
                href: accounts(),
                icon: ReceiptText,
            },
        ];
    });

    return { items, role, isAdmin, isManager };
}
