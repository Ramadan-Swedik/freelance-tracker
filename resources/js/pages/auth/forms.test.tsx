import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import Login from './login';
import TwoFactorChallenge from './two-factor-challenge';

const form = vi.hoisted(() => ({ errors: {} as Record<string, string> }));

// <Form> needs a running Inertia app: this stands in for it, with the server's errors set by a test.
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    setLayoutProps: () => {},
    usePage: () => ({ props: { errors: {} } }),
    Link: ({ children }: React.ComponentProps<'a'>) => <a>{children}</a>,
    Form: ({ children }: { children: (state: object) => React.ReactNode }) => (
        <form>{children({ processing: false, errors: form.errors })}</form>
    ),
}));

/** The opening tag of the first element with this text in it. */
function tag(html: string, text: string) {
    return html.match(/<[^>]+>/g)?.find((found) => found.includes(text));
}

describe('account forms', () => {
    beforeEach(() => {
        form.errors = {};
    });

    it('ties each login error to its box', () => {
        form.errors = { email: 'Wrong email.', password: 'Wrong password.' };
        const html = renderToStaticMarkup(
            <Login canResetPassword socialProviders={[]} />,
        );

        for (const name of ['email', 'password']) {
            const box = tag(html, `id="${name}"`);

            expect(box).toContain('aria-invalid="true"');
            expect(box).toContain(`aria-describedby="${name}-error"`);
            expect(tag(html, `id="${name}-error"`)).toBeDefined();
        }
    });

    it('lets the keyboard reach "Show password" right after the password', () => {
        const html = renderToStaticMarkup(
            <Login canResetPassword socialProviders={[]} />,
        );

        expect(tag(html, 'id="password"')).toContain('tabindex="2"');
        expect(tag(html, 'aria-label="Show password"')).toContain(
            'tabindex="2"',
        );
    });

    it('puts "Forgot your password?" after "Remember me"', () => {
        const html = renderToStaticMarkup(
            <Login canResetPassword socialProviders={[]} />,
        );

        expect(html.indexOf('Forgot your password?')).toBeGreaterThan(
            html.indexOf('Remember me'),
        );
        expect(
            renderToStaticMarkup(
                <Login canResetPassword={false} socialProviders={[]} />,
            ),
        ).not.toContain('Forgot your password?');
    });

    it('offers Google and GitHub below the email form when they are set up', () => {
        const html = renderToStaticMarkup(
            <Login canResetPassword socialProviders={['google', 'github']} />,
        );

        expect(html.indexOf('Continue with Google')).toBeGreaterThan(
            html.indexOf('data-test="login-button"'),
        );
        expect(html).toContain('Continue with GitHub');
        expect(
            renderToStaticMarkup(
                <Login canResetPassword socialProviders={[]} />,
            ),
        ).not.toContain('Continue with');
    });

    it('names the two-factor code box and ties its error to it', () => {
        form.errors = { code: 'Wrong code.' };
        const html = renderToStaticMarkup(<TwoFactorChallenge />);
        const box = tag(html, 'name="code"');

        expect(box).toContain('aria-label="Authentication code"');
        expect(box).toContain('aria-describedby="code-error"');
        expect(tag(html, 'id="code-error"')).toBeDefined();
    });
});
