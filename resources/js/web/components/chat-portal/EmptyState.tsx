import type { ReactElement } from 'react';
import { Bot } from 'lucide-react';
import type { SuggestedPrompt } from './usePersonalizedPrompts';

function LocationNote(): ReactElement {
    return (
        <div className="mb-4 flex items-center gap-1.5 text-xs text-green-600">
            <svg className="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path
                    fillRule="evenodd"
                    d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z"
                    clipRule="evenodd"
                />
            </svg>
            <span>Your location is included in suggestions</span>
        </div>
    );
}

function Suggestions({
    isLoading,
    prompts,
    onSelect,
}: {
    isLoading: boolean;
    prompts: SuggestedPrompt[];
    onSelect: (prompt: SuggestedPrompt) => void;
}): ReactElement {
    return (
        <div className="grid w-full max-w-2xl grid-cols-1 gap-2 sm:grid-cols-2 sm:gap-3">
            {isLoading
                ? [1, 2, 3, 4].map((i) => <div key={i} className="h-12 animate-pulse rounded-xl bg-muted px-4 py-3" />)
                : prompts.map((prompt) => (
                      <button
                          type="button"
                          key={prompt.text}
                          onClick={() => {
                              onSelect(prompt);
                          }}
                          className="rounded-xl border border-border bg-muted px-4 py-3 text-left text-sm transition-all hover:border-foreground/25 hover:bg-muted"
                      >
                          {prompt.text}
                      </button>
                  ))}
        </div>
    );
}

/** The first screen of a new conversation, with suggestions until the customer starts typing. */
export default function EmptyState({
    showSuggestions,
    hasLocationData,
    isLoadingPrompts,
    prompts,
    onSelectPrompt,
}: {
    showSuggestions: boolean;
    hasLocationData: boolean;
    isLoadingPrompts: boolean;
    prompts: SuggestedPrompt[];
    onSelectPrompt: (prompt: SuggestedPrompt) => void;
}): ReactElement {
    return (
        <div className="flex h-full flex-col items-center justify-center px-4 text-center">
            <div className="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-primary sm:mb-6 sm:h-20 sm:w-20">
                <Bot className="h-8 w-8 text-primary-foreground sm:h-10 sm:w-10" />
            </div>
            <h3 className="mb-2 text-xl font-bold sm:text-2xl">What do you need done?</h3>
            <p className="mb-4 max-w-md text-sm text-muted-foreground sm:mb-6 sm:text-base">
                Describe the job and we'll match you with the right local pro and options.
            </p>
            {showSuggestions && hasLocationData && <LocationNote />}
            {showSuggestions && (
                <Suggestions isLoading={isLoadingPrompts} prompts={prompts} onSelect={onSelectPrompt} />
            )}
        </div>
    );
}
