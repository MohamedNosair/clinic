export type AppointmentStatus =
    | 'scheduled'
    | 'checked_in'
    | 'in_progress'
    | 'completed'
    | 'cancelled'
    | 'no_show';

export type ClinicInfo = {
    now: string;
    openHour: number;
    closeHour: number;
    isOpen: boolean;
    waitWarningMinutes: number;
};

export type TodaySummary = {
    total: number;
    completed: number;
    inProgress: number;
    waiting: number;
    scheduled: number;
    noShow: number;
    cancelled: number;
};

export type Kpis = {
    patients: { value: number; compare: number; trend: number[] };
    revenue: { value: number; compare: number; trend: number[] };
    waiting: {
        value: number;
        avgMinutes: number | null;
        longestMinutes: number | null;
    };
    attendance: { value: number | null; compare: number | null };
    trendDates: string[];
};

export type TimelineAppointment = {
    id: number;
    start: string;
    minute: number;
    duration: number;
    status: AppointmentStatus;
    statusLabel: string;
    type: string;
    patient: string;
};

export type TimelineDoctor = {
    id: number;
    name: string;
    specialty: string;
    room: string | null;
    appointments: TimelineAppointment[];
};

export type QueueCard = {
    id: number;
    ticket: string;
    patient: string;
    fileNumber: string;
    gender: 'male' | 'female';
    doctor: string;
    specialty: string;
    room: string | null;
    type: string;
    scheduledAt: string;
    waitedMinutes: number | null;
    inSessionMinutes: number | null;
    next: AppointmentStatus[];
};

export type Queue = { inSession: QueueCard[]; waiting: QueueCard[] };

export type UpcomingAppointment = {
    id: number;
    patient: string;
    fileNumber: string;
    doctor: string;
    specialty: string;
    type: string;
    time: string;
    date: string;
    isToday: boolean;
    next: AppointmentStatus[];
};

export type WeeklyPoint = {
    start: string;
    end: string;
    visits: number;
    isCurrent: boolean;
};

export type VisitType = { key: string; label: string; count: number };

export type DoctorLoad = {
    id: number;
    name: string;
    specialty: string;
    room: string | null;
    total: number;
    done: number;
    waiting: number;
    revenue: number;
    busy: boolean;
    nextAt: string | null;
};

export type RecentPatients = {
    thisMonth: number;
    lastMonth: number;
    total: number;
    latest: {
        id: number;
        name: string;
        fileNumber: string;
        gender: 'male' | 'female';
        age: number | null;
        registeredAt: string;
    }[];
};

export type SubscriptionSummary = {
    state: 'active' | 'expired' | 'suspended' | 'pending';
    label: string;
    endsAt: string | null;
    daysLeft: number | null;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type DoctorOption = { id: number; name: string; specialty: string };

export type PrescriptionItem = {
    name: string;
    dose: string | null;
    frequency: string | null;
    duration: string | null;
};

export type MedicalRecordRow = {
    id: number;
    visitDate: string;
    complaint: string | null;
    diagnosis: string;
    treatment: string | null;
    notes: string | null;
    bloodPressure: string | null;
    weightKg: string | null;
    temperatureC: string | null;
    followUpOn: string | null;
    doctor: string;
    appointmentId: number | null;
    prescription: {
        id: number;
        code: string;
        items: PrescriptionItem[];
        instructions: string | null;
    } | null;
};
