import { describe, expect, it } from 'vitest';
import { timezoneLabel, zonedDate } from './time';

describe('invitation time helpers', () => {
    it('converts a wall clock time in Jakarta to UTC', () => {
        const date = zonedDate('2027-05-15', '09:00', 'Asia/Jakarta');

        expect(date?.toISOString()).toBe('2027-05-15T02:00:00.000Z');
    });

    it('converts a wall clock time in Jayapura to UTC', () => {
        const date = zonedDate('2027-05-15', '09:00:00', 'Asia/Jayapura');

        expect(date?.toISOString()).toBe('2027-05-15T00:00:00.000Z');
    });

    it('labels Indonesian timezones', () => {
        expect(timezoneLabel('Asia/Jakarta')).toBe('WIB');
        expect(timezoneLabel('Asia/Makassar')).toBe('WITA');
        expect(timezoneLabel('Asia/Jayapura')).toBe('WIT');
    });

    it('rejects malformed dates', () => {
        expect(zonedDate('15-05-2027', '09:00', 'Asia/Jakarta')).toBeNull();
    });
});
