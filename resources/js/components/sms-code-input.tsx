import { Label } from '@/components/ui/label';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { toLatinDigits } from '@/lib/i18n';

/** Latin or Bangla digits; Bangla ones are converted as they are typed or pasted. */
const DIGITS = '^[0-9০-৯]+$';

type Props = {
    id?: string;
    label: string;
    length: number;
    value: string;
    onChange: (value: string) => void;
    disabled?: boolean;
    invalid?: boolean;
    describedBy?: string;
};

/**
 * Six large boxes for an SMS code (DESIGN-SYSTEM §6 Input-OTP): auto-advance, paste the whole
 * code, numeric keyboard, one-time-code autofill.
 */
export default function SmsCodeInput({
    id = 'code',
    label,
    length,
    value,
    onChange,
    disabled,
    invalid,
    describedBy,
}: Props) {
    return (
        <div className="grid justify-items-center gap-2">
            <Label htmlFor={id}>{label}</Label>
            <InputOTP
                id={id}
                name="code"
                maxLength={length}
                value={value}
                onChange={(next) => onChange(toLatinDigits(next))}
                pattern={DIGITS}
                inputMode="numeric"
                autoComplete="one-time-code"
                disabled={disabled}
                autoFocus
                aria-invalid={invalid || undefined}
                aria-describedby={describedBy}
            >
                <InputOTPGroup>
                    {Array.from({ length }, (_, index) => (
                        <InputOTPSlot
                            key={index}
                            index={index}
                            className="h-12 w-11 text-xl font-medium tabular-nums"
                        />
                    ))}
                </InputOTPGroup>
            </InputOTP>
        </div>
    );
}
