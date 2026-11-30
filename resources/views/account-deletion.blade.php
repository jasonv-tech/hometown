@extends('web.layouts.site')

@section('title', 'Delete your account')
@section('description', 'Delete your Hometown Workforce account and the personal information tied to it.')
@section('robots', 'noindex')

@section('content')
<div class="site-doc">
    <p class="site-doc-eyebrow">Account</p>

    @if (session('deleted'))
        <h1>Your account is deleted</h1>
        <p class="site-doc-lede">Your name, email and phone number were erased, along with your saved addresses, your profile photo and your sign-in.</p>
        <p><a href="/">Go to the home page</a></p>
    @else
        <h1>Delete your account</h1>
        <p class="site-doc-lede">We’ll email you a link to confirm. Deleting can’t be undone.</p>
        <ul>
            <li>Your name, email and phone number are erased, along with your saved addresses, your profile photo and your sign-in.</li>
            <li>Appointments still ahead are cancelled, and the other person on each one is told.</li>
            <li>If you’re a pro, your business page comes down.</li>
            <li>Pros you hired keep their records of the work they did for you, as any business does.</li>
        </ul>

        <div class="site-doc-card">
            @if (session('status'))
                <p role="status" class="mb-4 rounded-lg border border-border bg-muted px-4 py-3 text-sm text-foreground">{{ session('status') }}</p>
            @endif

            {{-- Visible, above the row, so the button lines up with the field: typing hid what it asks for. --}}
            <label for="deletion-email" class="mb-1.5 block text-sm font-medium text-foreground">The email on your account</label>
            <form method="POST" action="{{ route('account.delete.submit') }}" class="flex flex-col gap-3 sm:flex-row sm:items-start">
                @csrf
                <div class="w-full">
                    <input id="deletion-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" placeholder="name@example.com" required
                           @error('email') aria-invalid="true" aria-describedby="deletion-email-error" @enderror
                           class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                    @error('email')
                        <p id="deletion-email-error" role="alert" class="mt-1.5 text-sm text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="h-10 shrink-0 rounded-lg bg-foreground px-5 text-sm font-medium text-background transition-opacity hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2">Email me the link</button>
            </form>
        </div>

        <p>You can also delete your account in the app (Settings, Edit profile, Delete account), or write to <a href="mailto:privacy@hometownworkforce.com">privacy@hometownworkforce.com</a>.</p>
    @endif
</div>
@endsection
