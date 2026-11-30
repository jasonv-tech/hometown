import { useState, type FormEvent, type ReactElement } from 'react';
import { ArrowRight, DollarSign, TrendingUp } from 'lucide-react';
import HomieSays from './HomieSays';
import type { ScreenProps } from './types';

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 0 }).format(
        value,
    );
}

function WhatItMeans({ monthlyGoal }: { monthlyGoal: number }): ReactElement {
    return (
        <div className="rounded-xl border border-border bg-card p-6 shadow-sm">
            <div className="flex items-start space-x-3">
                <TrendingUp className="mt-1 h-5 w-5 flex-shrink-0 text-foreground" />
                <div>
                    <p className="mb-2 font-medium text-foreground">Here's what that means:</p>
                    <ul className="space-y-2 text-sm text-muted-foreground">
                        <li>• About {Math.ceil(monthlyGoal / 50 / 4)} jobs per week at $50/job</li>
                        <li>• Or {Math.ceil(monthlyGoal / 100 / 4)} bigger jobs per week at $100/job</li>
                        <li>• {formatCurrency(monthlyGoal * 12)} per year if you stay consistent</li>
                    </ul>
                    <p className="mt-3 text-sm text-foreground">
                        Hometown helps you get there by filling your calendar with the right work.
                    </p>
                </div>
            </div>
        </div>
    );
}

export default function Screen4Ambition({ progress, onNext }: ScreenProps): ReactElement {
    const [monthlyGoal, setMonthlyGoal] = useState(progress.monthly_income_goal || 4000);

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        void onNext({ current_screen: 5, monthly_income_goal: monthlyGoal });
    };

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-xl">
                <HomieSays
                    note={
                        <p className="mt-2 text-sm text-muted-foreground">
                            Be honest. This isn't a job application. We use this to schedule enough work to hit your
                            number.
                        </p>
                    }
                >
                    Let's talk money. What do you want to make each month?
                </HomieSays>

                {/* Form */}
                <form onSubmit={handleSubmit} className="space-y-3">
                    {/* Monthly Goal Display */}
                    <div className="rounded-xl border border-border bg-accent p-8 text-center">
                        <div className="mb-2 flex items-center justify-center">
                            <DollarSign className="h-8 w-8 text-foreground" />
                            <span className="text-6xl font-bold text-foreground">
                                {formatCurrency(monthlyGoal).replace('$', '')}
                            </span>
                        </div>
                        <p className="text-sm text-muted-foreground">per month</p>
                    </div>

                    {/* Slider */}
                    <div className="rounded-xl border border-border bg-card p-6">
                        <input
                            type="range"
                            aria-label="Monthly income goal"
                            min="2000"
                            max="25000"
                            step="500"
                            value={monthlyGoal}
                            onChange={(e) => {
                                setMonthlyGoal(parseInt(e.target.value, 10));
                            }}
                            className="h-3 w-full cursor-pointer appearance-none rounded-lg bg-muted accent-primary"
                        />
                        <div className="mt-3 flex justify-between text-xs text-muted-foreground">
                            <span>$2K</span>
                            <span>$10K</span>
                            <span>$25K+</span>
                        </div>
                    </div>

                    <WhatItMeans monthlyGoal={monthlyGoal} />

                    {/* Submit Button */}
                    <button
                        type="submit"
                        className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                    >
                        <span>Set My Goal</span>
                        <ArrowRight className="h-5 w-5" />
                    </button>

                    <p className="text-center text-xs text-muted-foreground">
                        You can adjust this anytime. It's your business.
                    </p>
                </form>
            </div>
        </div>
    );
}
