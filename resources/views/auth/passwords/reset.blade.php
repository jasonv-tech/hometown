@extends('web.layouts.card')

@section('title', $valid ? 'Set a new password' : 'This link no longer works')

@if ($valid)
    @section('heading')
        <h1>Set a new password</h1>
        <p class="lead">Use at least 8 characters.</p>
    @endsection
@endif

@section('content')
    @if (! $valid)
        <div class="icon err">
            <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </div>
        <h1>This link no longer works</h1>
        <p class="lead">It expired or was already used. Ask for a new one, and use it within {{ (int) config('auth.passwords.users.expire', 60) }} minutes.</p>
        <a href="{{ route('password.request') }}" class="btn primary">Ask for a new link</a>
    @else
        @if ($errors->any())
            <div id="reset-error" class="alert err" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="stack">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">

            <label for="password">New password</label>
            <div class="field">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4" stroke-linecap="round"/></svg>
                <input id="password" type="password" name="password" autocomplete="new-password" required minlength="8"
                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="reset-error" @endif>
            </div>

            <label for="password_confirmation">Confirm new password</label>
            <div class="field">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4" stroke-linecap="round"/></svg>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8"
                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="reset-error" @endif>
            </div>

            <button type="submit" class="btn primary">Save password</button>
        </form>

        <p class="small"><a href="{{ route('password.request') }}" class="tap">Ask for a new link</a></p>
    @endif
@endsection
