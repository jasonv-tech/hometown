{{-- A quote link that leads nowhere says so, and who can send a new one. --}}
@php($quoteLink = request()->is('q/*'))
@include('errors.layout', [
    'code' => 404,
    'heading' => $quoteLink ? 'This quote link doesn’t work' : 'Page not found',
    'message' => $quoteLink
        ? 'It may have been mistyped, or replaced by a newer quote. Ask your pro to send it again.'
        : "The page you're looking for moved or no longer exists.",
])
