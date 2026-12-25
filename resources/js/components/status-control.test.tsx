import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import { StatusButton, StatusControl } from './status-control';

describe('<StatusControl>', () => {
    it('keeps the badge outside the button, so only the icon reacts to the mouse', () => {
        const html = renderToStaticMarkup(
            <StatusControl status="active">
                <StatusButton aria-label="Mark as completed">icon</StatusButton>
            </StatusControl>,
        );

        expect(html.indexOf('data-status="active"')).toBeLessThan(
            html.indexOf('<button'),
        );
        expect(html.split('<button')[1]).not.toContain('data-status');
    });

    it('keeps the badge on screen while the new status is saved', () => {
        const html = renderToStaticMarkup(
            <StatusControl status="active">
                <StatusButton loading>icon</StatusButton>
            </StatusControl>,
        );
        const [badge, button] = html.split('<button');

        expect(button).toContain('aria-busy="true"');
        expect(badge).toContain('data-status="active"');
        expect(badge).not.toContain('aria-busy');
    });
});
