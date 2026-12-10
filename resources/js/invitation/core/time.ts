export const timezoneLabels: Record<string, string> = {
    'Asia/Jakarta': 'WIB',
    'Asia/Makassar': 'WITA',
    'Asia/Jayapura': 'WIT',
};

export function timezoneLabel(timezone: string): string {
    return timezoneLabels[timezone] ?? timezone;
}

function zoneOffset(date: Date, timeZone: string): number {
    const parts = new Intl.DateTimeFormat('en-US', {
        timeZone,
        hour12: false,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }).formatToParts(date);

    const value = (type: string): number => {
        const part = parts.find((item) => item.type === type)?.value ?? '0';
        return Number.parseInt(part, 10);
    };

    const hour = value('hour') === 24 ? 0 : value('hour');
    const asUtc = Date.UTC(value('year'), value('month') - 1, value('day'), hour, value('minute'), value('second'));

    return asUtc - date.getTime();
}

/**
 * Convert a wall-clock date and time in an IANA timezone to a real Date.
 * This keeps the countdown aligned with the event timezone even when the
 * guest's device is in another timezone.
 */
export function zonedDate(date: string, time: string | null | undefined, timeZone: string): Date | null {
    const dateMatch = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date);
    if (!dateMatch) {
        return null;
    }

    const [hours, minutes, seconds] = (time || '00:00').split(':').map((part) => Number.parseInt(part, 10));
    const wallClock = Date.UTC(
        Number.parseInt(dateMatch[1], 10),
        Number.parseInt(dateMatch[2], 10) - 1,
        Number.parseInt(dateMatch[3], 10),
        Number.isFinite(hours) ? hours : 0,
        Number.isFinite(minutes) ? minutes : 0,
        Number.isFinite(seconds) ? seconds : 0,
    );

    let result = wallClock - zoneOffset(new Date(wallClock), timeZone);
    // Re-evaluate once so DST transitions use the final offset.
    result = wallClock - zoneOffset(new Date(result), timeZone);

    return new Date(result);
}
