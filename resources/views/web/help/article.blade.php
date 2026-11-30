@extends('web.help._layout')

@section('title', $article->title)
@section('description', $article->excerpt ?? Str::limit(strip_tags($article->body_md), 160))

@section('help')
    <nav aria-label="Breadcrumb" class="text-sm text-muted-foreground">
        <a href="{{ route('help.index') }}" class="hover:text-foreground">Help center</a>
        <span aria-hidden="true" class="mx-1.5">›</span>
        <a href="{{ route('help.index') }}#{{ $category->slug }}" class="hover:text-foreground">{{ $category->title }}</a>
    </nav>

    <article class="site-doc site-doc-flush">
        <h1>{{ $article->title }}</h1>
        @if ($article->excerpt)
            <p class="site-doc-lede">{{ $article->excerpt }}</p>
        @endif

        {!! $article->body_html ?: nl2br(e($article->body_md)) !!}

        @if ($related->isNotEmpty())
            <hr>
            <h2>Related articles</h2>
            <ul>
                @foreach ($related as $r)
                    <li><a href="{{ route('help.article', ['categorySlug' => $category->slug, 'articleSlug' => $r->slug]) }}">{{ $r->title }}</a></li>
                @endforeach
            </ul>
        @endif
    </article>
@endsection
