<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Chat · Hometown Workforce</title>
    @include('partials.theme-boot')
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/web-app.tsx'])
</head>
<body class="antialiased h-screen overflow-hidden">
    <div id="web-app"
         data-page="chat-portal"
         data-user="{{ json_encode($user) }}"
         data-chats="{{ json_encode($recentChats) }}">
    </div>
</body>
</html>
