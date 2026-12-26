import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { ErrorPageProps } from '@/types';

const messages: Record<
    ErrorPageProps['status'],
    { title: string; description: string }
> = {
    403: {
        title: 'You cannot open this page',
        description: 'It belongs to another account.',
    },
    404: {
        title: 'Page not found',
        description: 'The address is wrong, or the page was deleted.',
    },
    500: {
        title: 'This page did not load',
        description: 'The server had a problem. Try again in a moment.',
    },
};

export default function ErrorPage({ status }: ErrorPageProps) {
    const { title, description } = messages[status];

    setLayoutProps({ title, description });

    return (
        <>
            <Head title={title} />
            <Button asChild className="w-full">
                <Link href={dashboard()}>Go to dashboard</Link>
            </Button>
        </>
    );
}
