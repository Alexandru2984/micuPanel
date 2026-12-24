@props(['title' => null, 'description', 'canonical', 'schema' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$title" :description="$description" :canonical="$canonical">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ $title ?? config('app.name') }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:image" content="{{ url('/images/social.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ config('app.name') }}, a self-hosted control panel for your projects">
        <meta name="twitter:card" content="summary_large_image">
        @if ($schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endif
    </x-head>
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#content" class="btn btn-primary fixed top-2 left-2 z-50 -translate-y-20 focus:translate-y-0">Skip to content</a>
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-1 px-4 sm:gap-2 sm:px-6">
            <a href="{{ route('home') }}" class="mr-auto flex items-center gap-2.5 font-semibold"><x-application-logo class="size-7" />{{ config('app.name') }}</a>
            <a href="{{ route('status') }}" class="btn btn-quiet">Status</a>
            <a href="{{ config('micupanel.repository_url') }}" class="btn btn-quiet hidden sm:inline-flex" rel="noopener">Source code</a>
            <x-theme-switch />
            <a href="{{ route('login') }}" class="btn">Sign in</a>
        </div>
    </header>
    <main id="content" class="flex-1">{{ $slot }}</main>
    <footer class="border-t border-line">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-8 text-sm text-ink-3 sm:px-6">
            <span>{{ config('app.name') }} is free software under the MIT license.</span>
            <span class="flex gap-5"><a href="{{ route('status') }}" class="hover:text-ink hover:underline">Status</a><a href="{{ config('micupanel.repository_url') }}" rel="noopener" class="hover:text-ink hover:underline">GitHub</a></span>
        </div>
    </footer>
</body>
</html>
