import { useState, type FormEvent, type ReactElement } from 'react';
import { ArrowRight, Quote } from 'lucide-react';
import HomieSays from './HomieSays';
import type { ScreenProps } from './types';

export default function Screen12Mission({ progress, onNext }: ScreenProps): ReactElement {
    const [mission, setMission] = useState(progress.mission_statement || '');

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        void onNext({
            current_screen: 13,
            mission_statement: mission,
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-3xl">
                <HomieSays>
                    Homie loves a good origin story. Tell clients why you do this work. We’ll surface it in your
                    profile, proposals, and quest recaps.
                </HomieSays>

                <form onSubmit={handleSubmit} className="space-y-4">
                    <label
                        htmlFor="mission-statement"
                        className="flex items-center space-x-2 text-sm font-semibold text-muted-foreground"
                    >
                        <Quote className="h-4 w-4 text-foreground" />
                        <span>Mission statement</span>
                    </label>
                    <textarea
                        id="mission-statement"
                        value={mission}
                        onChange={(e) => {
                            setMission(e.target.value);
                        }}
                        rows={6}
                        className="w-full rounded-xl border border-border bg-card p-4 text-foreground placeholder-muted-foreground focus:border-primary focus:outline-none"
                        placeholder="Example: “I grew up helping my father run a small electrical crew. Today I bring the same pride…"
                    />
                    <p className="text-right text-xs text-muted-foreground">{mission.length}/500 characters</p>

                    <button
                        type="submit"
                        className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                    >
                        <span>Publish my story</span>
                        <ArrowRight className="h-5 w-5" />
                    </button>
                </form>
            </div>
        </div>
    );
}
