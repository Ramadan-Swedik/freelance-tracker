import { describe, expect, it } from 'vitest';
import { deleteWarning } from './delete-warning';

describe('delete warning', () => {
    it('says how many projects and invoices go too', () => {
        expect(deleteWarning({ project: 3, invoice: 5 })).toBe(
            'This also deletes its 3 projects and 5 invoices. This cannot be undone.',
        );
    });

    it('uses the singular for one, and leaves out what there is none of', () => {
        expect(deleteWarning({ project: 1, invoice: 0 })).toBe(
            'This also deletes its 1 project. This cannot be undone.',
        );
    });

    it('does not mention projects or invoices when there are none', () => {
        expect(deleteWarning({ project: 0, invoice: 0 })).toBe(
            'This cannot be undone.',
        );
    });
});
