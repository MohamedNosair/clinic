/**
 * Formatting helpers for the clinic UI: Arabic words, Latin digits
 * (easier to scan in tables), Cairo time zone.
 */
export const LOCALE = 'ar-EG-u-nu-latn';
export const TIME_ZONE = 'Africa/Cairo';

const numberFmt = new Intl.NumberFormat(LOCALE);
const compactFmt = new Intl.NumberFormat(LOCALE, {
    notation: 'compact',
    maximumFractionDigits: 1,
});

export function formatNumber(value: number): string {
    return numberFmt.format(value);
}

/**
 * Arabic count with the right noun form, e.g. 1 → «موعد واحد», 2 → «موعدان»,
 * 3–10 → «5 مواعيد», 11+ → «30 موعداً».
 */
export function countLabel(
    value: number,
    forms: { one: string; two: string; few: string; many: string },
): string {
    if (value === 1) {
        return forms.one;
    }

    if (value === 2) {
        return forms.two;
    }

    const n = formatNumber(value);
    const rest = value % 100;

    return rest >= 3 && rest <= 10 ? `${n} ${forms.few}` : `${n} ${forms.many}`;
}

/** Title plus first name: «د. إبراهيم منصور» → «د. إبراهيم», «منى علي» → «منى». */
export function shortName(fullName: string): string {
    const parts = fullName.trim().split(/\s+/).filter(Boolean);
    const titles = ['د', 'دكتور', 'دكتورة', 'أ', 'أستاذ', 'أستاذة', 'م'];
    const isTitle = (part: string) =>
        part.endsWith('.') || titles.includes(part);

    if (parts.length > 1 && isTitle(parts[0])) {
        return `${parts[0]} ${parts[1]}`;
    }

    return parts[0] ?? '';
}

export function formatCompact(value: number): string {
    return value >= 10000 ? compactFmt.format(value) : numberFmt.format(value);
}

export function formatMoney(value: number): string {
    return `${formatCompact(value)} ج.م`;
}

/** "14:30" -> "2:30 م" */
export function formatClock(hhmm: string): string {
    const [h, m] = hhmm.split(':').map(Number);
    const suffix = h < 12 ? 'ص' : 'م';
    const hour12 = h % 12 === 0 ? 12 : h % 12;

    return `${hour12}:${String(m).padStart(2, '0')} ${suffix}`;
}

export function formatHour(hour: number): string {
    const suffix = hour < 12 ? 'ص' : 'م';
    const hour12 = hour % 12 === 0 ? 12 : hour % 12;

    return `${hour12} ${suffix}`;
}

export function formatMinutes(minutes: number): string {
    if (minutes < 60) {
        return `${formatNumber(minutes)} د`;
    }

    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    return m === 0 ? `${h} س` : `${h} س ${m} د`;
}

export function formatDate(
    value: string | Date,
    options: Intl.DateTimeFormatOptions,
): string {
    const date = typeof value === 'string' ? new Date(value) : value;

    return new Intl.DateTimeFormat(LOCALE, {
        timeZone: TIME_ZONE,
        ...options,
    }).format(date);
}

/** ISO date "2026-12-21" -> "21 ديسمبر" (date-only strings parsed as local noon). */
export function formatDay(isoDate: string, withWeekday = false): string {
    // Accepts "2026-12-20" as well as "2026-12-20 00:00:00" / ISO strings.
    return formatDate(new Date(`${isoDate.slice(0, 10)}T12:00:00`), {
        day: 'numeric',
        month: 'short',
        ...(withWeekday ? { weekday: 'long' } : {}),
    });
}

export function formatHijri(value: Date): string {
    return new Intl.DateTimeFormat('ar-EG-u-ca-islamic-umalqura-nu-latn', {
        timeZone: TIME_ZONE,
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(value);
}

/** Percentage change, or null when there is nothing to compare with. */
export function percentChange(value: number, compare: number): number | null {
    if (!compare) {
        return null;
    }

    return Math.round(((value - compare) / compare) * 100);
}

/** "أحمد محمد" -> "أم" */
export function initials(name: string): string {
    return name
        .replace(/^د\.\s*/, '')
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('');
}

/** "YYYY-MM-DD" of a date in the clinic's time zone (not UTC). */
export function isoDate(value: Date = new Date()): string {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: TIME_ZONE,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(value);
}
