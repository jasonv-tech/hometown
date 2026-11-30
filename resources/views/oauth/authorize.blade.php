@extends('web.layouts.site')

@section('title', 'Connect '.$client->name)

@section('content')
@php
    $optional = $client instanceof \App\Models\Oauth\OauthClient ? $client->optionalScopes() : [];
    $labels = [
        'customers:read' => 'See your customers', 'customers:write' => 'Add and change your customers',
        'jobs:read' => 'See your jobs', 'jobs:write' => 'Add and change your jobs',
        'estimates:read' => 'See your estimates, invoices, receipts and mileage', 'estimates:write' => 'Draft estimates',
        'schedule:read' => 'See your calendar', 'schedule:write' => 'Book appointments and block time',
        'messages:read' => 'Read your conversations', 'messages:write' => 'Send messages as you',
        'reviews:read' => 'See your Google reviews', 'social:read' => 'See your profile and feed', 'social:write' => 'Post and react as you',
    ];
@endphp
<article class="site-doc">
    <p class="site-doc-eyebrow">Connect an app</p>
    <h1>{{ $client->name }} wants to reach your business</h1>
    <p class="site-doc-lede">Signed in as {{ $user->email }}. You can disconnect it at any time from your account.</p>

    <form method="post" action="{{ route('passport.authorizations.approve') }}">
        @csrf
        <input type="hidden" name="state" value="{{ $request->state }}">
        <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
        <input type="hidden" name="auth_token" value="{{ $authToken }}">

        <h2>It needs to</h2>
        <ul>
            @foreach ($scopes as $scope)
                @unless (in_array($scope->id, $optional, true))
                    <li>{{ $labels[$scope->id] ?? $scope->id }}</li>
                @endunless
            @endforeach
        </ul>

        @php($asked = collect($scopes)->pluck('id')->intersect($optional))
        @if ($asked->isNotEmpty())
            <h2>It would also like to</h2>
            @foreach ($asked as $scope)
                <p><label><input type="checkbox" name="optional_scopes[]" value="{{ $scope }}" checked> {{ $labels[$scope] ?? $scope }}</label></p>
            @endforeach
        @endif

        <p><button type="submit" class="btn primary">Connect</button></p>
    </form>

    <form method="post" action="{{ route('passport.authorizations.deny') }}">
        @csrf
        @method('DELETE')
        <input type="hidden" name="state" value="{{ $request->state }}">
        <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
        <input type="hidden" name="auth_token" value="{{ $authToken }}">
        <p><button type="submit" class="btn">Cancel</button></p>
    </form>
</article>
@endsection
