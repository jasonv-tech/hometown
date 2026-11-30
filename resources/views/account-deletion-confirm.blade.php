@extends('web.layouts.site')

@section('title', 'Confirm account deletion')
@section('robots', 'noindex')

@section('content')
<div class="site-doc">
    <p class="site-doc-eyebrow">Account</p>
    <h1>Confirm account deletion</h1>
    {{-- A pro reads this too: who is told is whoever is on the other side of each appointment. --}}
    <p class="site-doc-lede">This deletes your Hometown Workforce account, and it can’t be undone. Appointments still ahead are cancelled, and the other person on each one is told.</p>

    <div class="site-doc-card">
        @if (session('status'))
            <p id="deletion-confirmation-error" role="alert" class="mb-4 rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('account.delete.destroy') }}" class="flex flex-col gap-3">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="deletion-confirmation" class="text-sm font-medium text-foreground">Type DELETE to confirm</label>
            <input id="deletion-confirmation" type="text" name="confirmation" autocomplete="off" autocapitalize="characters" spellcheck="false" required
                   @if (session('status')) aria-invalid="true" aria-describedby="deletion-confirmation-error" @endif
                   class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm text-foreground focus-visible:border-ring focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
            <button type="submit" class="mt-1 h-10 rounded-lg bg-destructive px-5 text-sm font-medium text-destructive-foreground transition-opacity hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 sm:self-start">Delete your account</button>
        </form>
    </div>
</div>
@endsection
