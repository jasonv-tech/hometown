@extends('web.layouts.card')

@section('title', 'Reset your password')

@section('heading')
    <h1>Forgot your password?</h1>
    <p class="lead">Enter the email you signed up with, and we'll send you a link to set a new one.</p>
@endsection

@section('content')
    @if (session('status'))
        <div class="alert ok" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="stack">
        @csrf
        <label for="email">Email</label>
        <div class="field">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{-- No autofocus, as on the sign-in page: on a phone it opens the keyboard over the page. --}}
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        </div>
        @error('email')
            <p id="email-error" class="field-error">{{ $message }}</p>
        @enderror
        <button type="submit" class="btn primary">Send link</button>
    </form>

    <p class="small"><a href="{{ route('web.login') }}" class="tap">Back to sign in</a></p>
@endsection
