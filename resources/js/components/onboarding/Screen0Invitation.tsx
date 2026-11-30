import type { ReactElement } from 'react';
import { Star, ArrowRight } from 'lucide-react';
import type { ScreenProps } from './types';

export default function Screen0Invitation({ onNext }: ScreenProps): ReactElement {
    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-2xl text-center">
                {/* Homie Avatar */}
                <div className="mx-auto mb-8 flex h-24 w-24 items-center justify-center rounded-full bg-portal-accent shadow-sm">
                    <Star className="h-12 w-12 text-portal-accent-fg" />
                </div>

                {/* Welcome */}
                <h1 className="mb-6 text-4xl font-bold text-foreground md:text-5xl">Welcome to Hometown.</h1>

                <div className="mb-12 space-y-3 text-lg text-muted-foreground">
                    <p>Build a real business from your skills, with Hometown handling the busywork.</p>

                    <p>No resumes. No interviews. No begging for work.</p>

                    <p className="text-xl font-semibold text-foreground">
                        Just you, your tools, and jobs that come to you.
                    </p>

                    <div className="mt-8 rounded-xl border border-border bg-card p-6 shadow-sm">
                        <p className="mb-3 font-medium text-foreground">Here's what we'll do together:</p>
                        <ul className="space-y-2 text-left text-muted-foreground">
                            <li>✓ Find jobs in your area that match your skills</li>
                            <li>✓ Schedule them automatically around your life</li>
                            <li>✓ Handle the boring stuff (invoices, reminders, follow-ups)</li>
                            <li>✓ Help you hit your income goals every month</li>
                        </ul>
                    </div>

                    <p className="mt-8 text-base text-muted-foreground">
                        It takes about 15 minutes, and you can stop and come back.
                    </p>
                </div>

                {/* CTA Button */}
                <button
                    onClick={() => void onNext({ current_screen: 2 })}
                    className="mx-auto flex items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                >
                    <span>Let's start</span>
                    <ArrowRight className="h-5 w-5" />
                </button>

                <p className="mt-6 text-xs text-muted-foreground">
                    By continuing, you agree to the{' '}
                    <a href="/terms" className="underline underline-offset-2 hover:text-foreground">
                        Terms of Service
                    </a>{' '}
                    and the{' '}
                    <a href="/privacy-policy" className="underline underline-offset-2 hover:text-foreground">
                        Privacy Policy
                    </a>
                    .
                </p>
            </div>
        </div>
    );
}
