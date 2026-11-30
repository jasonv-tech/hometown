@extends('web.help._layout')

@section('title', 'Search the help center')
@section('robots', 'noindex')

@section('help')
    <nav aria-label="Breadcrumb" class="text-sm text-muted-foreground">
        <a href="{{ route('help.index') }}" class="hover:text-foreground">Help center</a>
        <span aria-hidden="true" class="mx-1.5">›</span>
        <span>Search</span>
    </nav>

    <header class="mt-6 max-w-2xl">
        <h1 class="font-display text-3xl font-semibold tracking-tight text-foreground">Results for “{{ $query }}”</h1>
        @include('web.help._search-form', ['query' => $query])
    </header>

    <section aria-label="Results" class="mt-8 max-w-2xl space-y-3">
        @forelse ($results as $r)
            <a href="{{ route('help.article', ['categorySlug' => $r['category_slug'] ?? 'general', 'articleSlug' => $r['slug']]) }}"
               class="block rounded-xl border border-border bg-card p-5 transition-colors hover:border-foreground/30">
                <h2 class="text-sm font-semibold text-foreground">{{ $r['title'] }}</h2>
                <p class="mt-1 text-sm leading-6 text-muted-foreground">{{ $r['snippet'] }}</p>
            </a>
        @empty
            <p class="text-sm text-muted-foreground">No articles match “{{ $query }}”. Try fewer words, or <a href="{{ route('help.index') }}" class="font-medium text-foreground underline underline-offset-4">ask a question</a> on the help center page.</p>
        @endforelse
    </section>
@endsection
