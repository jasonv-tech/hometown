import type { ReactElement } from 'react';
import { Star, ArrowRight, Calendar } from 'lucide-react';
import type { ScreenProps } from './types';

export default function Screen6Handoff({ onNext }: ScreenProps): ReactElement {
    const handleSubmit = () => {
        void onNext({
            current_screen: 7,
            schedule_access_granted: true,
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-3xl space-y-3 text-center">
                <div className="flex flex-col items-center space-y-4">
                    <div className="flex h-12 w-12 items-center justify-center rounded-full bg-portal-accent">
                        <Star className="h-6 w-6 text-portal-accent-fg" />
                    </div>
                    <div className="space-y-4 rounded-xl border border-border bg-card p-6 text-left">
                        <h2 className="text-xl font-semibold text-foreground">"This is where it gets real."</h2>
                        <p className="text-muted-foreground">
                            Give me access to your schedule. Not to look at it - to fill it. You tell me when you're
                            available, I fill those hours with paying work. Optimized. Automatic. Without stealing time
                            from your life.
                        </p>
                        <p className="flex items-center space-x-2 text-sm text-muted-foreground">
                            <Calendar className="h-4 w-4" />
                            <span>You stay in control. Block any hours for family, rest, life. I work around you.</span>
                        </p>
                    </div>
                </div>

                <button
                    onClick={handleSubmit}
                    className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                >
                    <span>Give Homie Access</span>
                    <ArrowRight className="h-5 w-5" />
                </button>
            </div>
        </div>
    );
}
