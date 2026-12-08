export type OfficeConfig = {
    timezone: string;
    businessHours: { start: string; end: string };
    businessDays: number[];
    slotMinutes: number;
    roomColors: string[];
    canExtendToNextYear: boolean;
    /** Today's date in office time (YYYY-MM-DD). */
    today: string;
};
