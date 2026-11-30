@extends('web.layouts.site')

@section('title', 'Google reviews')

@section('content')
<article class="site-doc">
    <p class="site-doc-eyebrow">Google reviews</p>
    @if ($ok)
        <h1>Your Google profile is connected</h1>
        <p class="site-doc-lede">Reviews for {{ $title }} are on their way to Hometown. Go back to the app; they show up within a few minutes.</p>
        <p>Hometown keeps each review for 30 days from the last time it reads it, shows your rating as Google gives it, and never hides a review for its stars. You can disconnect at any time from the app, and the copies are deleted at once.</p>
    @else
        <h1>The profile was not connected</h1>
        <p class="site-doc-lede">
            @if (($reason ?? null) === 'no_location')
                This Google account manages no business location. Sign in with the account that owns your Business Profile.
            @else
                The link expired or was already used. Start again from the app.
            @endif
        </p>
    @endif
</article>
@endsection
