import {
    useCallback,
    useEffect,
    useRef,
    useState,
    type KeyboardEvent,
    type ReactElement,
    type ReactNode,
    type RefObject,
} from 'react';
import { Search, MessageSquare, Loader2 } from 'lucide-react';
import { buildPromptFromSuggestion, type CustomerPlace } from '@/data/homeServices';
import type { Suggestion } from './autocompleteSuggestions';
import { useSuggestions, type Suggestions } from './useSuggestions';

/** The query in the suggestion, marked. */
function Highlighted({ text, query }: { text: string; query: string }): ReactElement {
    const index = text.toLowerCase().indexOf(query.toLowerCase());
    if (index === -1) return <>{text}</>;
    return (
        <>
            {text.slice(0, index)}
            <mark className="rounded bg-info/10 px-0.5 font-medium text-info-ink">
                {text.slice(index, index + query.length)}
            </mark>
            {text.slice(index + query.length)}
        </>
    );
}

function SuggestionList({
    suggestions,
    query,
    selectedIndex,
    onPick,
    onHover,
}: {
    suggestions: Suggestion[];
    query: string;
    selectedIndex: number;
    onPick: (s: Suggestion) => void;
    onHover: (index: number) => void;
}): ReactElement {
    return (
        <div
            role="listbox"
            className="absolute right-0 bottom-full left-0 z-50 mb-2 max-h-60 overflow-y-auto rounded-xl border border-border bg-card shadow-lg"
        >
            {suggestions.map((suggestion, index) => (
                <div
                    key={suggestion.text}
                    role="option"
                    aria-selected={index === selectedIndex}
                    tabIndex={-1}
                    className={`flex cursor-pointer items-center gap-3 px-4 py-3 transition-colors first:rounded-t-xl last:rounded-b-xl ${
                        index === selectedIndex ? 'bg-muted' : 'hover:bg-muted'
                    }`}
                    onMouseDown={(e) => {
                        e.preventDefault();
                        onPick(suggestion);
                    }}
                    onMouseEnter={() => {
                        onHover(index);
                    }}
                >
                    {suggestion.source === 'ai' ? (
                        <MessageSquare className="h-4 w-4 flex-shrink-0 text-foreground" />
                    ) : (
                        <Search className="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                    )}
                    <span className="flex-1 text-sm text-foreground">
                        <Highlighted text={suggestion.text} query={query} />
                    </span>
                    {suggestion.source === 'ai' && (
                        <span className="flex-shrink-0 rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-foreground">
                            Suggested
                        </span>
                    )}
                </div>
            ))}
        </div>
    );
}

interface ListState {
    suggestions: Suggestion[];
    showDropdown: boolean;
    setShowDropdown: (show: boolean) => void;
}

interface KeyContext {
    suggestions: Suggestion[];
    selected: Suggestion | undefined;
    setSelectedIndex: (update: (prev: number) => number) => void;
    setShowDropdown: (show: boolean) => void;
    pick: (s: Suggestion) => void;
    submit: () => void;
}

/** What each key does while the suggestions are open; each returns whether it took the key from the browser. */
function keyWhileOpen(key: string, ctx: KeyContext): boolean {
    const { selected } = ctx;
    switch (key) {
        case 'ArrowDown':
            ctx.setSelectedIndex((prev) => Math.min(prev + 1, ctx.suggestions.length - 1));
            return true;
        case 'ArrowUp':
            ctx.setSelectedIndex((prev) => Math.max(prev - 1, -1));
            return true;
        case 'Enter':
            if (selected) ctx.pick(selected);
            else ctx.submit();
            ctx.setSelectedIndex(() => -1);
            return true;
        case 'Tab':
            if (!selected) return false;
            ctx.pick(selected);
            ctx.setSelectedIndex(() => -1);
            return true;
        case 'Escape':
            ctx.setShowDropdown(false);
            ctx.setSelectedIndex(() => -1);
            return false;
        default:
            return false;
    }
}

/** Up and down move through the suggestions, Enter or Tab takes one, Escape closes them; without them Enter sends. */
function useKeys(list: ListState, pick: (s: Suggestion) => void, onSubmit: () => void) {
    const [selectedIndex, setSelectedIndex] = useState(-1);
    const { suggestions, showDropdown, setShowDropdown } = list;

    const onKeyDown = (e: KeyboardEvent) => {
        const submit = (): void => {
            setShowDropdown(false);
            onSubmit();
        };
        if (showDropdown && suggestions.length > 0) {
            const ctx = {
                suggestions,
                selected: suggestions[selectedIndex],
                setSelectedIndex,
                setShowDropdown,
                pick,
                submit,
            };
            if (keyWhileOpen(e.key, ctx)) e.preventDefault();
            return;
        }
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            submit();
        }
    };

    return { selectedIndex, setSelectedIndex, onKeyDown };
}

/** A click outside the box closes the suggestions. */
function useOutsideCloses(boxRef: RefObject<HTMLDivElement>, close: (show: boolean) => void): void {
    useEffect(() => {
        const handleClickOutside = (e: MouseEvent) => {
            if (e.target instanceof Node && !boxRef.current?.contains(e.target)) close(false);
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
        };
    }, [boxRef, close]);
}

export interface ChatAutocompleteProps {
    value: string;
    onChange: (val: string) => void;
    onSubmit: () => void;
    placeholder?: string;
    disabled?: boolean;
    className?: string;
    children?: { prepend?: ReactNode; append?: ReactNode };
    /** The customer's place, for a suggestion turned into a full first message. */
    userData?: CustomerPlace | null;
    /** Only the first message gets suggestions. */
    enableAutocomplete?: boolean;
    hidePlaceholderOnFocus?: boolean;
    onInputFocus?: (() => void) | undefined;
}

function MessageArea({
    props,
    inputRef,
    list,
    keys,
}: {
    props: ChatAutocompleteProps;
    inputRef: RefObject<HTMLTextAreaElement>;
    list: Suggestions;
    keys: ReturnType<typeof useKeys>;
}): ReactElement {
    const [isFocused, setIsFocused] = useState(false);
    const { value, onChange } = props;
    const placeholder = props.placeholder ?? 'Type your message…';
    return (
        <textarea
            ref={inputRef}
            aria-label="Chat message"
            value={value}
            onChange={(e) => {
                onChange(e.target.value);
                keys.setSelectedIndex(-1);
                list.lookUp(e.target.value);
            }}
            onKeyDown={keys.onKeyDown}
            onFocus={() => {
                setIsFocused(true);
                props.onInputFocus?.();
                if (value.length >= 2 && list.suggestions.length > 0) list.setShowDropdown(true);
            }}
            onBlur={() => {
                setIsFocused(false);
            }}
            placeholder={props.hidePlaceholderOnFocus && isFocused ? '' : placeholder}
            disabled={props.disabled}
            rows={1}
            className="flex-1 resize-none border-none bg-transparent px-2 py-1.5 text-sm text-foreground placeholder-muted-foreground outline-none md:px-3 md:py-2 md:text-base"
        />
    );
}

export default function ChatAutocomplete(props: ChatAutocompleteProps): ReactElement {
    const { value, onChange, children } = props;
    const inputRef = useRef<HTMLTextAreaElement>(null);
    const boxRef = useRef<HTMLDivElement>(null);
    const list = useSuggestions(props.enableAutocomplete ?? true);
    const { suggestions, showDropdown, setShowDropdown } = list;
    const userData = props.userData ?? null;

    const pick = useCallback(
        (suggestion: Suggestion) => {
            onChange(buildPromptFromSuggestion(suggestion.text, userData));
            setShowDropdown(false);
            inputRef.current?.focus();
        },
        [onChange, userData, setShowDropdown],
    );
    const keys = useKeys(list, pick, props.onSubmit);
    useOutsideCloses(boxRef, setShowDropdown);

    return (
        <div className={`relative ${props.className ?? ''}`} ref={boxRef}>
            <div className="flex items-end gap-2">
                {children?.prepend}
                <MessageArea props={props} inputRef={inputRef} list={list} keys={keys} />
                {list.isLoading && (
                    <Loader2 className="mr-2 h-4 w-4 flex-shrink-0 animate-spin text-muted-foreground" />
                )}
                {children?.append}
            </div>
            {showDropdown && suggestions.length > 0 && (
                <SuggestionList
                    suggestions={suggestions}
                    query={value}
                    selectedIndex={keys.selectedIndex}
                    onPick={pick}
                    onHover={keys.setSelectedIndex}
                />
            )}
        </div>
    );
}
