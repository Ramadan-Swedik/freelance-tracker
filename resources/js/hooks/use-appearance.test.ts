import { afterEach, describe, expect, it, vi } from 'vitest';

/** Starts the app's theme with these saved choices and returns the classes on <html>. */
async function start(saved: Record<string, string>, deviceIsDark = false) {
    const classes = new Set<string>();
    const store = new Map(Object.entries(saved));

    vi.resetModules();
    vi.stubGlobal('localStorage', {
        getItem: (key: string) => store.get(key) ?? null,
        setItem: (key: string, value: string) => store.set(key, value),
    });
    vi.stubGlobal('window', {
        matchMedia: () => ({
            matches: deviceIsDark,
            addEventListener: () => {},
        }),
    });
    vi.stubGlobal('document', {
        cookie: '',
        documentElement: {
            style: {},
            classList: {
                toggle: (name: string, on: boolean) =>
                    on ? classes.add(name) : classes.delete(name),
            },
        },
    });

    (await import('./use-appearance')).initializeTheme();

    return [...classes].sort();
}

describe('initializeTheme', () => {
    afterEach(() => vi.unstubAllGlobals());

    it.each([
        ['a new user with a light device', {}, false, ['theme-galaxy']],
        ['a new user with a dark device', {}, true, ['dark', 'theme-galaxy']],
        [
            'light chosen on a dark device',
            { appearance: 'light' },
            true,
            ['theme-galaxy'],
        ],
        [
            'dark without the galaxy',
            { appearance: 'dark', galaxy: 'off' },
            false,
            ['dark'],
        ],
    ])('sets the theme for %s', async (_, saved, deviceIsDark, expected) => {
        expect(await start(saved, deviceIsDark)).toEqual(expected);
    });
});
