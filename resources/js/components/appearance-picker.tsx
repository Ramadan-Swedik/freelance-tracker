import type { LucideIcon } from 'lucide-react';
import { Monitor, Moon, Sun } from 'lucide-react';
import { GalaxyBackground } from '@/components/galaxy-background';
import { Checkbox } from '@/components/ui/checkbox';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

const OPTIONS: {
    value: Appearance;
    icon: LucideIcon;
    label: string;
    description: string;
}[] = [
    {
        value: 'light',
        icon: Sun,
        label: 'Light',
        description: 'Always light',
    },
    { value: 'dark', icon: Moon, label: 'Dark', description: 'Always dark' },
    {
        value: 'system',
        icon: Monitor,
        label: 'System',
        description: 'Matches device',
    },
];

/** Light, Dark or System, each with a small picture of it, and the galaxy on or off for all three. */
export default function AppearancePicker() {
    const { appearance, updateAppearance, galaxy, updateGalaxy } =
        useAppearance();

    return (
        <fieldset className="space-y-4">
            <legend className="sr-only">Theme</legend>
            <div className="grid gap-4 sm:grid-cols-3">
                {OPTIONS.map(({ value, icon: Icon, label, description }) => (
                    <label
                        key={value}
                        className="cursor-pointer overflow-hidden rounded-xl border bg-card text-card-foreground transition-colors hover:border-ring has-checked:border-ring has-checked:ring-1 has-checked:ring-ring has-focus-visible:ring-3 has-focus-visible:ring-ring/50"
                    >
                        <Preview theme={value} stars={galaxy} />
                        <span className="flex items-center gap-3 border-t p-3">
                            <Icon
                                aria-hidden="true"
                                className="size-4 shrink-0"
                            />
                            <span className="grid flex-1 text-sm">
                                <span className="font-medium">{label}</span>
                                <span className="text-xs text-muted-foreground">
                                    {description}
                                </span>
                            </span>
                            <input
                                type="radio"
                                name="appearance"
                                value={value}
                                checked={appearance === value}
                                onChange={() => updateAppearance(value)}
                                className="size-4 shrink-0 accent-primary outline-none"
                            />
                        </span>
                    </label>
                ))}
            </div>
            <label className="flex cursor-pointer items-center gap-3 rounded-xl border bg-card p-4 text-sm text-card-foreground transition-colors hover:border-ring">
                <Checkbox
                    checked={galaxy}
                    onCheckedChange={(checked) =>
                        updateGalaxy(checked === true)
                    }
                    aria-labelledby="galaxy-label"
                    aria-describedby="galaxy-description"
                />
                <span className="grid">
                    <span id="galaxy-label" className="font-medium">
                        Galaxy background
                    </span>
                    <span
                        id="galaxy-description"
                        className="text-xs text-muted-foreground"
                    >
                        Shows stars behind the app, in light and in dark
                    </span>
                </span>
            </label>
        </fieldset>
    );
}

function Preview({ theme, stars }: { theme: Appearance; stars: boolean }) {
    return (
        <span aria-hidden="true" className="flex h-28">
            {theme !== 'dark' && <MiniApp theme="light" stars={stars} />}
            {theme !== 'light' && <MiniApp theme="dark" stars={stars} />}
        </span>
    );
}

/**
 * The `light` or `dark` class sets the theme's colours for this picture only. They are read as
 * `bg-(--card)`, because `bg-card` keeps the colour of the page around it.
 */
function MiniApp({
    theme,
    stars,
}: {
    theme: 'light' | 'dark';
    stars: boolean;
}) {
    return (
        <span
            className={cn(
                theme,
                'relative isolate flex min-w-0 flex-1 overflow-hidden bg-(--background)',
            )}
        >
            {stars && <GalaxyBackground still className="absolute" />}
            <span
                className={cn(
                    'flex w-1/4 flex-col gap-1.5 border-r border-(--border) p-2',
                    !stars && 'bg-(--sidebar)',
                )}
            >
                <span className="h-1.5 rounded-full bg-(--primary)" />
                <span className="h-1.5 rounded-full bg-(--input)" />
                <span className="h-1.5 rounded-full bg-(--input)" />
            </span>
            <span className="flex flex-1 flex-col gap-2 p-2">
                <span className="h-2 w-1/2 rounded-full bg-(--heading)" />
                <span className="flex flex-1 flex-col justify-center gap-2 rounded-md border border-(--border) bg-(--card) p-2">
                    <span className="h-1.5 rounded-full bg-(--muted-foreground)" />
                    <span className="h-1.5 w-2/3 rounded-full bg-(--muted-foreground)" />
                    <span className="h-2.5 w-1/3 btn-brand rounded-sm" />
                </span>
            </span>
        </span>
    );
}
