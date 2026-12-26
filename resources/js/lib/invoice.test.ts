import { describe, expect, it } from 'vitest';
import { dueNote, statusChoices } from './invoice';

// Late in the evening: the hour must not change the number of days.
const today = new Date(2026, 11, 17, 23, 30);

describe('statusChoices', () => {
    it('offers Overdue only for an invoice that already is', () => {
        expect(statusChoices('overdue')).toContain('overdue');
        expect(statusChoices('pending')).toEqual(['draft', 'pending', 'paid']);
    });
});

describe('dueNote', () => {
    it.each([
        ['2026-12-22', 'Due in 5 days'],
        ['2026-12-18', 'Due in 1 day'],
        ['2026-12-17', 'Due today'],
        ['2026-12-16', '1 day overdue'],
        ['2026-11-10', '37 days overdue'],
    ])('counts the days to %s: %s', (due_date, note) => {
        expect(dueNote({ due_date, status: 'pending' }, today)).toBe(note);
    });

    it.each(['paid', 'draft'] as const)('says nothing when %s', (status) => {
        expect(dueNote({ due_date: '2026-11-10', status }, today)).toBeNull();
    });
});
