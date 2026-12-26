import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useEffect, useRef } from 'react';
import InputError from '@/components/input-error';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { errorProps } from '@/lib/error-props';

/** The six boxes for the code from an authenticator app, and the error under them. */
export function TwoFactorCodeField({
    value,
    onChange,
    disabled,
    error,
}: {
    value: string;
    onChange: (value: string) => void;
    disabled: boolean;
    error?: string;
}) {
    const input = useRef<HTMLInputElement>(null);

    // The boxes are disabled while the code is checked, which drops focus. Bring it back to try again.
    useEffect(() => {
        if (error && !disabled) {
            input.current?.focus();
        }
    }, [error, disabled]);

    return (
        <div className="flex w-full flex-col items-center space-y-3 text-center">
            <InputOTP
                ref={input}
                name="code"
                aria-label="Authentication code"
                maxLength={OTP_MAX_LENGTH}
                value={value}
                onChange={onChange}
                disabled={disabled}
                pattern={REGEXP_ONLY_DIGITS}
                autoFocus
                {...errorProps('code', error)}
            >
                <InputOTPGroup>
                    {Array.from({ length: OTP_MAX_LENGTH }, (_, index) => (
                        <InputOTPSlot key={index} index={index} />
                    ))}
                </InputOTPGroup>
            </InputOTP>
            <InputError id="code-error" message={error} />
        </div>
    );
}
