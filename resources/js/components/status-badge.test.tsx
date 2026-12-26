import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import type { Status } from '@/types';
import { STATUS_STYLES, StatusBadge } from './status-badge';

const ALL: Status[] = [
    'active',
    'completed',
    'draft',
    'pending',
    'paid',
    'overdue',
];

/** The label a reader sees: the one span that is not invisible. */
function visibleLabel(html: string) {
    return [...html.matchAll(/<span class="([^"]*)">([^<]+)<\/span>/g)]
        .filter(([, classes]) => !classes.includes('invisible'))
        .map(([, , text]) => text);
}

describe('<StatusBadge>', () => {
    it.each(ALL)('shows only the label for %s', (status) => {
        const html = renderToStaticMarkup(<StatusBadge status={status} />);

        expect(visibleLabel(html)).toEqual([STATUS_STYLES[status].label]);
        expect(html).toContain(STATUS_STYLES[status].className);
    });

    it('reserves room for every label, so the width is the same for all statuses', () => {
        const html = renderToStaticMarkup(<StatusBadge status="paid" />);

        for (const status of ALL) {
            expect(html).toContain(`>${STATUS_STYLES[status].label}</span>`);
        }
    });

    it('gives each status its own colour and icon', () => {
        const styles = Object.values(STATUS_STYLES);

        expect(new Set(styles.map((s) => s.className)).size).toBe(ALL.length);
        expect(new Set(styles.map((s) => s.icon)).size).toBe(ALL.length);
    });
});
