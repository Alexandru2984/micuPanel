@props(['title' => null, 'description' => null, 'canonical' => null])

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $title ? "{$title} · ".config('app.name') : config('app.name') }}</title>
@if ($description)<meta name="description" content="{{ $description }}">@endif
@if ($canonical)<link rel="canonical" href="{{ $canonical }}">@else<meta name="robots" content="noindex, nofollow">@endif
<meta name="theme-color" content="#f6f6f7" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#101113" media="(prefers-color-scheme: dark)">
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" href="/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<script src="/theme.js"></script>
{{ $slot }}
@vite(['resources/css/app.css', 'resources/js/app.js'])
