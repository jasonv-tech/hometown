{{--
    The help center: server-rendered for search engines, inside the site's
    header and footer. Pages fill the "help" section. The question box posts
    to /help/api/ask and shows the answer with the articles it cites.
--}}
@extends('web.layouts.site')

@section('content')
    <div class="mx-auto w-full max-w-7xl px-4 pb-24 pt-12 sm:px-6 lg:px-8">
        @yield('help')
    </div>
@endsection

@push('scripts')
    <script @if(request()->attributes->get('csp_nonce')) nonce="{{ request()->attributes->get('csp_nonce') }}" @endif>
        document.addEventListener('DOMContentLoaded', () => {
            const button = document.getElementById('ai-ask-btn');
            const input = document.getElementById('ai-ask-input');
            const answer = document.getElementById('ai-ask-answer');
            if (!button || !input || !answer) return;

            // The answer is written by a model, so it goes in as text, never as HTML.
            const show = (text, citations = [], isError = false) => {
                answer.replaceChildren();
                const p = document.createElement('p');
                p.className = isError ? 'text-sm text-destructive' : 'text-sm leading-6 text-foreground';
                p.textContent = text;
                answer.appendChild(p);
                if (citations.length) {
                    const list = document.createElement('div');
                    list.className = 'mt-3 flex flex-wrap gap-2';
                    citations.forEach((c) => {
                        const a = document.createElement('a');
                        a.className = 'rounded-full border border-border bg-background px-3 py-1 text-xs font-medium text-foreground hover:border-foreground/30';
                        a.href = '/help/' + encodeURIComponent(c.category_slug || 'general') + '/' + encodeURIComponent(c.slug);
                        a.textContent = c.title;
                        list.appendChild(a);
                    });
                    answer.appendChild(list);
                }
                answer.hidden = false;
            };

            const submit = async () => {
                const q = input.value.trim();
                if (q.length < 3) return;
                button.disabled = true;
                show('Looking through the help center…');
                try {
                    const res = await fetch('/help/api/ask', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ q }),
                    });
                    // An error page is not an answer: say so instead of "could not reach".
                    if (!res.ok) {
                        show(res.status === 429 ? "That's a lot of questions at once. Try again in a minute." : "We couldn't get an answer right now. Try searching the articles instead.", [], true);
                        return;
                    }
                    const data = await res.json();
                    show(data.answer || "We couldn't find an answer to that. Try searching the articles instead.", data.citations || []);
                } catch (e) {
                    show("We couldn't get an answer right now. Try searching the articles instead.", [], true);
                } finally {
                    button.disabled = false;
                }
            };
            button.addEventListener('click', submit);
            input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); submit(); } });
        });
    </script>
@endpush
