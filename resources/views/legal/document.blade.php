@extends('web.layouts.site')

@section('title', $document->title)
@section('description', $spanish ? $document->title.' de Hometown Workforce, LLC.' : $document->title.' of Hometown Workforce, LLC.')

@section('content')
<article class="site-doc" lang="{{ $lang }}">
    <p class="site-doc-eyebrow">Legal</p>
    <h1>{{ $document->title }}</h1>
    @if ($document->version !== null)
        <p class="site-doc-lede">
            @if ($spanish)
                Versión {{ $document->version }}, vigente desde {{ $document->effective === null || $document->effective === $document->version ? 'esa fecha' : $document->effective }}.
            @else
                Version {{ $document->version }}, in effect since {{ $document->effective === null || $document->effective === $document->version ? 'that date' : $document->effective }}.
            @endif
            @if ($otherLanguage !== null)
                <a href="{{ $otherLanguage }}" lang="{{ $spanish ? 'en' : 'es' }}" hreflang="{{ $spanish ? 'en' : 'es' }}">{{ $spanish ? 'Read in English' : 'Leer en español' }}</a>
            @endif
        </p>
    @endif
    @if (count($document->sections) > 2)
        <nav class="site-doc-contents" aria-label="{{ $spanish ? 'Contenido' : 'Contents' }}">
            <p class="site-doc-contents-title">{{ $spanish ? 'Contenido' : 'Contents' }}</p>
            <ol>
                @foreach ($document->sections as $section)
                    <li><a href="#{{ $section['id'] }}">{{ $section['label'] }}</a></li>
                @endforeach
            </ol>
        </nav>
    @endif
    {!! $document->html !!}
</article>
@endsection
