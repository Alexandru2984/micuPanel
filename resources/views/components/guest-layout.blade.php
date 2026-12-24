@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$title" />
</head>
<body class="flex min-h-dvh flex-col">
    <header class="flex items-center justify-between p-4 sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold"><x-application-logo class="size-7" />{{ config('app.name') }}</a>
        <x-theme-switch />
    </header>
    <main class="flex flex-1 items-start justify-center px-4 pt-[8vh] pb-16">
        <div class="w-full max-w-sm">{{ $slot }}</div>
    </main>
</body>
</html>
