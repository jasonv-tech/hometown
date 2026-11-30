@extends('web.help._layout')

@section('title', 'Help center')
@section('description', 'How to schedule jobs, send quotes, manage your network, get verified and more on Hometown Workforce.')

@section('help')
    <header>
        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-muted-foreground">Help center</p>
        <h1 class="mt-3 font-display text-4xl font-semibold tracking-tight text-foreground">Find an answer</h1>
    </header>

    {{-- Two cards built the same way, so their fields sit on one line; on a phone one under the other. --}}
    <div class="mt-6 grid gap-4 lg:grid-cols-2">
    <section aria-labelledby="search-heading" class="rounded-xl border border-border bg-card p-5">
        <h2 id="search-heading" class="text-sm font-semibold text-foreground">Search the articles</h2>
        <p class="mt-1 text-sm text-muted-foreground">A word or two is enough.</p>
        {{-- No autofocus: on a phone it opens the keyboard over the topics. --}}
        @include('web.help._search-form', ['inCard' => true])
    </section>

    <section aria-labelledby="ask-heading" class="rounded-xl border border-border bg-card p-5">
        <h2 id="ask-heading" class="text-sm font-semibold text-foreground">Ask a question</h2>
        <p class="mt-1 text-sm text-muted-foreground">Write it the way you would say it.</p>
        <div class="mt-4 flex gap-2">
            <label for="ai-ask-input" class="sr-only">Your question</label>
            <input id="ai-ask-input" type="text" placeholder="How do I send an invoice?"
                   class="h-10 min-w-0 flex-1 rounded-lg border border-input bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
            <button id="ai-ask-btn" type="button" class="h-10 shrink-0 rounded-lg bg-foreground px-4 text-sm font-medium text-background transition-opacity hover:opacity-90 disabled:opacity-50">Ask</button>
        </div>
        <div id="ai-ask-answer" class="mt-4 rounded-lg bg-muted/60 p-4" aria-live="polite" hidden></div>
    </section>
    </div>

    <section aria-labelledby="topics-heading" class="mt-12">
        <h2 id="topics-heading" class="text-base font-semibold text-foreground">Browse by topic</h2>
        @if ($categories->isEmpty())
            <p class="mt-3 text-sm text-muted-foreground">Articles are on their way. Until then, <a href="{{ route('support') }}" class="font-medium text-foreground underline underline-offset-4">write to support</a> and a person on our team will answer.</p>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($categories as $category)
                    @php($first = $category->articles->first())
                    <a id="{{ $category->slug }}" href="{{ $first ? route('help.article', ['categorySlug' => $category->slug, 'articleSlug' => $first->slug]) : route('help.index') }}"
                       class="group flex flex-col rounded-xl border border-border bg-card p-5 transition-colors hover:border-foreground/30">
                        <h3 class="text-sm font-semibold text-foreground">{{ $category->title }}</h3>
                        {{-- The first two titles, one per line. A hyphenated word ("re-approval") keeps its halves on one line. --}}
                        <ul class="mt-1.5 flex-1 space-y-1 text-sm text-muted-foreground">
                            @foreach ($category->articles->take(2) as $article)
                                <li class="line-clamp-2">{{ preg_replace('/(\p{L})-(\p{L})/u', "\$1\u{2011}\$2", $article->title) }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-4 text-xs font-medium text-muted-foreground">{{ $category->articles->count() }} {{ Str::plural('article', $category->articles->count()) }}</p>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
