export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    role: 'admin' | 'manager' | 'doctor' | null;
    /** The signed-in account's own doctor profile (doctors, and managers who also see patients). */
    doctor: {
        id: number;
        name: string;
        specialty: string;
    } | null;
    /** The clinic this account works in (null for the platform admin). */
    clinic: {
        id: number;
        name: string;
        subscription: import('./clinic').SubscriptionSummary;
    } | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
