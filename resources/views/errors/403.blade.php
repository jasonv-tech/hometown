{{-- Also where an expired link lands, a signed invoice PDF among them, for people with no account. --}}
@include('errors.layout', [
    'code' => 403,
    'heading' => 'You can’t open this page',
    'message' => 'You may not have access to it, or the link that brought you here may have expired: ask whoever sent it for a new one, or write to '.config('mail.support_address').'.',
])
