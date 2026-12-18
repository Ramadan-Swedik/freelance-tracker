import { formatMoney } from '@/lib/money';
import type { Amount } from '@/lib/money';
import { cn } from '@/lib/utils';

/**
 * An amount in LYD: the only way a page shows money.
 * Digits are equal width, so a total keeps its width when it changes to another value of the same length.
 */
export function Money({
    amount,
    className,
}: {
    amount: Amount;
    className?: string;
}) {
    return (
        <data
            value={String(amount)}
            dir="ltr"
            className={cn('whitespace-nowrap tabular-nums', className)}
        >
            {formatMoney(amount)}
        </data>
    );
}
