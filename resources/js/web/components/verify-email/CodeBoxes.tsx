import type { ClipboardEvent, KeyboardEvent, MutableRefObject, ReactElement } from 'react';

const SLOTS = ['d1', 'd2', 'd3', 'd4', 'd5', 'd6'] as const;

interface Props {
    code: string[];
    digitsRef: MutableRefObject<(HTMLInputElement | null)[]>;
    error: boolean;
    disabled: boolean;
    onDigit: (index: number, value: string) => void;
    onBack: (index: number, e: KeyboardEvent<HTMLInputElement>) => void;
    onPaste: (e: ClipboardEvent) => void;
}

/** Six boxes, one digit each; the first takes the whole code when the phone offers it. */
export function CodeBoxes({ code, digitsRef, error, disabled, onDigit, onBack, onPaste }: Props): ReactElement {
    return (
        <div className="mb-5 flex justify-center gap-2" onPaste={onPaste}>
            {SLOTS.map((slot, index) => (
                <input
                    key={slot}
                    ref={(el) => {
                        digitsRef.current[index] = el;
                    }}
                    type="text"
                    inputMode="numeric"
                    autoComplete={index === 0 ? 'one-time-code' : 'off'}
                    maxLength={index === 0 ? 6 : 1}
                    aria-label={`Digit ${String(index + 1)} of 6`}
                    value={code[index] ?? ''}
                    onChange={(e) => {
                        onDigit(index, e.target.value);
                    }}
                    onKeyDown={(e) => {
                        onBack(index, e);
                    }}
                    className={`h-12 w-11 border bg-muted text-center text-lg font-semibold ${
                        error ? 'border-destructive' : 'border-border'
                    } rounded-lg transition-all focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none`}
                    disabled={disabled}
                />
            ))}
        </div>
    );
}
