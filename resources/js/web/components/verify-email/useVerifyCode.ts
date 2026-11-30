import { useEffect, useRef, useState, type ClipboardEvent, type KeyboardEvent, type MutableRefObject } from 'react';
import { resendCode, verifyCode } from './requests';

const EMPTY = ['', '', '', '', '', ''];

/** Counts the seconds before another code can be asked for. */
function useCooldown(): [number, (seconds: number) => void] {
    const [cooldown, setCooldown] = useState(0);
    useEffect(() => {
        if (cooldown <= 0) return undefined;
        const timer = setTimeout(() => {
            setCooldown(cooldown - 1);
        }, 1000);
        return () => {
            clearTimeout(timer);
        };
    }, [cooldown]);
    return [cooldown, setCooldown];
}

/** Asks for a new code, at most once a minute; a new code empties the boxes. */
function useResend(setError: (error: string) => void, startOver: () => void) {
    const [resending, setResending] = useState(false);
    const [cooldown, setCooldown] = useCooldown();
    const resend = async (): Promise<void> => {
        if (cooldown > 0) return;
        setResending(true);
        setError('');
        try {
            const result = await resendCode();
            if (result.sent) {
                setCooldown(60);
                startOver();
            } else {
                setError(result.error ?? 'The email was not sent. Try again in a minute.');
            }
        } catch {
            setError('The email was not sent. Check your internet connection and try again.');
        } finally {
            setResending(false);
        }
    };
    return { resending, cooldown, resend };
}

export interface VerifyCode {
    code: string[];
    busy: boolean;
    resending: boolean;
    error: string;
    verified: { connectedTo: string | null } | null;
    cooldown: number;
    digitsRef: MutableRefObject<(HTMLInputElement | null)[]>;
    verify: (value: string) => Promise<void>;
    onDigit: (index: number, value: string) => void;
    onBack: (index: number, e: KeyboardEvent<HTMLInputElement>) => void;
    onPaste: (e: ClipboardEvent) => void;
    resend: () => Promise<void>;
}

/** The six-digit code, typed, pasted or offered by the phone, checked as soon as it is whole. */
export function useVerifyCode(home: string): VerifyCode {
    const [code, setCode] = useState(EMPTY);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [verified, setVerified] = useState<{ connectedTo: string | null } | null>(null);
    const digitsRef = useRef<(HTMLInputElement | null)[]>([]);

    useEffect(() => {
        digitsRef.current[0]?.focus();
    }, []);

    const startOver = (): void => {
        setCode(EMPTY);
        digitsRef.current[0]?.focus();
    };

    const verify = async (value: string): Promise<void> => {
        setBusy(true);
        setError('');
        try {
            const result = await verifyCode(value);
            if (result.ok) {
                setVerified({ connectedTo: result.connectedTo });
                setTimeout(() => {
                    window.location.href = home;
                }, 2000);
            } else {
                setError(result.error ?? "That code isn't right. Use the code in the newest email.");
                startOver();
            }
        } catch {
            setError('Your code didn’t go through. Check your internet connection and try again.');
        } finally {
            setBusy(false);
        }
    };

    const whole = (digits: string): void => {
        setCode(digits.split(''));
        setError('');
        digitsRef.current[5]?.focus();
        void verify(digits);
    };

    const onDigit = (index: number, value: string): void => {
        // The phone's keyboard offers the code from the email and puts all six digits in the first box.
        const digits = value.replace(/\D/g, '');
        if (digits.length === 6) {
            whole(digits);
            return;
        }
        if (value && !/^\d$/.test(value)) return;
        const next = code.with(index, value);
        setCode(next);
        setError('');
        if (value && index < 5) digitsRef.current[index + 1]?.focus();
        if (value && index === 5 && next.every((d) => d !== '')) void verify(next.join(''));
    };

    const onBack = (index: number, e: KeyboardEvent<HTMLInputElement>): void => {
        if (e.key === 'Backspace' && !code[index] && index > 0) digitsRef.current[index - 1]?.focus();
    };

    const onPaste = (e: ClipboardEvent): void => {
        e.preventDefault();
        const pasted = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
        if (pasted.length === 6) whole(pasted);
    };

    const { resending, cooldown, resend } = useResend(setError, startOver);
    return { code, busy, resending, error, verified, cooldown, digitsRef, verify, onDigit, onBack, onPaste, resend };
}
