import type { SubscriptionSummary } from '@/types/clinic';

export type ClinicRow = {
    id: number;
    name: string;
    address: string | null;
    phone: string | null;
    hours: string | null;
    kind: 'single' | 'center';
    manager: {
        id: number;
        name: string;
        email: string;
        isDoctor: boolean;
        specialty: string | null;
        consultationFee: number | null;
    } | null;
    doctors: {
        id: number;
        name: string;
        specialty: string;
        isActive: boolean;
    }[];
    subscription: SubscriptionSummary;
    patients: number;
    visitsThisMonth: number;
    lastPaymentAt: string | null;
};

export const planMonths = [1, 3, 6, 12] as const;

/** Suggested price: a yearly plan costs 10 months. */
export function suggestedAmount(months: number, pricePerMonth: number): number {
    return months === 12 ? pricePerMonth * 10 : pricePerMonth * months;
}

export function planLabel(months: number): string {
    return (
        { 1: 'شهر', 3: '3 شهور', 6: '6 شهور', 12: 'سنة' }[months] ??
        `${months} شهور`
    );
}
