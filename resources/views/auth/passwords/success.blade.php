@extends('web.layouts.card')

@section('title', 'Password updated')

@section('content')
    <div class="icon ok">
        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
    </div>
    <h1>Password updated</h1>
    <p class="lead">Sign in with your new password. We signed out every device that used the old one.</p>
    <a href="{{ route('web.login') }}" class="btn primary">Sign in</a>
@endsection
