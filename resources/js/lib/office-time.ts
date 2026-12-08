import { DateTime } from 'luxon';
import type { OfficeConfig } from '@/types/office';

/**
 * Office-time helpers mirroring App\Support\OfficeTime. All wall-clock values the admin
 * sees or types are in the office timezone, whatever the browser's own timezone is.
 */

export function inOffice(iso: string, office: OfficeConfig): DateTime {
    return DateTime.fromISO(iso, { setZone: true })
        .setZone(office.timezone)
        .setLocale('es');
}

/** "lun 8 dic" */
export function formatDay(iso: string, office: OfficeConfig): string {
    return inOffice(iso, office).toFormat('ccc d LLL').replaceAll('.', '');
}

/** "lun 8 dic" for a plain date ("YYYY-MM-DD"). */
export function formatDate(date: string, withYear = false): string {
    return DateTime.fromISO(date)
        .setLocale('es')
        .toFormat(withYear ? 'ccc d LLL yyyy' : 'ccc d LLL')
        .replaceAll('.', '');
}

/** "10:00–11:30" */
export function formatTimeRange(
    startIso: string,
    endIso: string,
    office: OfficeConfig,
): string {
    return `${inOffice(startIso, office).toFormat('HH:mm')}–${inOffice(endIso, office).toFormat('HH:mm')}`;
}

/** Date ("YYYY-MM-DD") and time ("HH:mm") in office time for an ISO instant. */
export function toDateAndTime(
    iso: string,
    office: OfficeConfig,
): { date: string; time: string } {
    const dt = inOffice(iso, office);

    return { date: dt.toISODate()!, time: dt.toFormat('HH:mm') };
}

/** All selectable times between opening and closing, every slotMinutes ("08:00", "08:15", …, "19:00"). */
export function timeOptions(office: OfficeConfig): string[] {
    const options: string[] = [];
    let t = DateTime.fromFormat(office.businessHours.start, 'HH:mm');
    const end = DateTime.fromFormat(office.businessHours.end, 'HH:mm');

    while (t <= end) {
        options.push(t.toFormat('HH:mm'));
        t = t.plus({ minutes: office.slotMinutes });
    }

    return options;
}

/** Latest allowed series end date, matching OfficeTime::maxSeriesEndDate(). */
export function maxSeriesEndDate(
    office: OfficeConfig,
    extend: boolean,
): string {
    const year =
        Number(office.today.slice(0, 4)) +
        (extend && office.canExtendToNextYear ? 1 : 0);

    return `${year}-12-31`;
}

/**
 * Count the occurrences a weekly series would create, matching SeriesOccurrenceGenerator.
 * Dates are YYYY-MM-DD; weekdays are ISO (1 = Monday).
 */
export function countOccurrences(
    startDate: string,
    endDate: string,
    weekdays: number[],
): number {
    if (!startDate || !endDate || weekdays.length === 0) {
        return 0;
    }

    let day = DateTime.fromISO(startDate);
    const last = DateTime.fromISO(endDate);
    let count = 0;

    while (day <= last) {
        if (weekdays.includes(day.weekday)) {
            count++;
        }

        day = day.plus({ days: 1 });
    }

    return count;
}
