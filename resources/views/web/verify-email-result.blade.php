@extends('web.layouts.card')

@section('title', 'Email verification')

@section('content')
    @if ($state === 'success')
        <div class="icon ok">
            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1>Email verified</h1>
        <p class="lead">
            @if ($connectedTo)
                You're connected with {{ $connectedTo }}. Their quotes, appointments, and invoices are in your account.
            @else
                Your account is ready.
            @endif
        </p>
        <a href="{{ ($user?->is_contractor) ? '/portal/contractor' : '/portal/client' }}" class="btn primary">Open your account</a>

    @elseif ($state === 'log-in')
        <div class="icon neutral">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>
        </div>
        <h1>Sign in to verify your email</h1>
        @if ($signedIn)
            <p class="lead">You're signed in with another account. Sign out, and this link brings you back.</p>
            <form method="POST" action="{{ url('/logout') }}">
                @csrf
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
                <button type="submit" class="btn primary">Sign out</button>
            </form>
        @else
            <p class="lead">
                For your security, your email is verified only after you sign in. Use the email and password you signed up with, and
                @if ($connectedTo)
                    you're connected with {{ $connectedTo }} right after.
                @else
                    you're done.
                @endif
                This link works for 24 hours.
            </p>
            <a href="{{ url('/login').'?return_to='.urlencode($returnTo) }}" class="btn primary">Sign in</a>
            <p class="small"><a href="{{ url('/reset-password') }}" class="tap">Forgot your password?</a></p>
            <p class="small">Still on the sign-up page? Enter the 6-digit code from the email there instead.</p>
        @endif

    @elseif ($state === 'already-verified')
        <div class="icon ok">
            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1>Already verified</h1>
        <p class="lead">This email was already verified.</p>
        @if ($signedIn)
            <a href="{{ ($user?->is_contractor) ? '/portal/contractor' : '/portal/client' }}" class="btn primary">Open your account</a>
        @else
            <a href="{{ url('/login') }}" class="btn primary">Sign in</a>
        @endif

    @elseif ($state === 'expired')
        <div class="icon warn">
            <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0z"/></svg>
        </div>
        <h1>Link expired</h1>
        <p class="lead">Verification links last 24 hours.</p>

        @if (session('resend_ok'))
            <div class="alert ok">A new link is on its way. Check your inbox.</div>
        @elseif (session('resend_err'))
            <div class="alert err">{{ session('resend_err') }}</div>
        @else
            @auth
                <form method="POST" action="{{ url('/verify-email/resend') }}" class="resend-form">
                    @csrf
                    <button type="submit" class="btn primary">Send a new link</button>
                </form>
            @else
                <p class="small">Sign in, and you can ask for a new link from there.</p>
                <a href="{{ url('/login') }}" class="btn primary">Sign in</a>
            @endauth
        @endif

    @else
        <div class="icon err">
            <svg fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </div>
        <h1>This link no longer works</h1>
        <p class="lead">A newer email replaced it, or it was already used. Use the button in the newest email, or sign in and ask for a new code.</p>
        <a href="{{ url('/login') }}" class="btn primary">Sign in</a>
    @endif
@endsection
