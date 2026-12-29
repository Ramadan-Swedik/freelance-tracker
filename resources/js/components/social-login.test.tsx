import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import SocialLogin from './social-login';

const page = vi.hoisted(() => ({
    props: { errors: {} as Record<string, string> },
}));

vi.mock('@inertiajs/react', () => ({ usePage: () => page }));

beforeEach(() => {
    page.props.errors = {};
});

describe('social login buttons', () => {
    it('shows nothing when the server has no provider keys', () => {
        expect(renderToStaticMarkup(<SocialLogin providers={[]} />)).toBe('');
    });

    it('links each configured provider to its sign-in redirect', () => {
        const html = renderToStaticMarkup(
            <SocialLogin providers={['google', 'github']} />,
        );

        expect(html).toContain('href="/auth/google/redirect"');
        expect(html).toContain('Continue with Google');
        expect(html).toContain('href="/auth/github/redirect"');
        expect(html).toContain('Continue with GitHub');
        expect(html.indexOf('Google')).toBeLessThan(html.indexOf('GitHub'));
    });

    it('shows only the providers it is given', () => {
        const html = renderToStaticMarkup(
            <SocialLogin providers={['github']} />,
        );

        expect(html).toContain('Continue with GitHub');
        expect(html).not.toContain('Google');
    });

    it('shows the error the server sent back from a failed sign-in', () => {
        page.props.errors = {
            social: 'This email already has an account. Log in with your password.',
        };

        const html = renderToStaticMarkup(<SocialLogin providers={[]} />);

        expect(html).toContain('role="alert"');
        expect(html).toContain('This email already has an account.');
    });
});
