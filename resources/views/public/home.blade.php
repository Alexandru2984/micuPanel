@php
    $description = 'MicuPanel is a free, self-hosted panel that keeps track of the projects, domains, services and uptime on your server.';
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => config('app.name'),
        'description' => $description,
        'url' => route('home'),
        'applicationCategory' => 'DeveloperApplication',
        'operatingSystem' => 'Linux',
        'license' => 'https://opensource.org/licenses/MIT',
        'codeRepository' => config('micupanel.repository_url'),
        'image' => url('/images/social.png'),
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
    ];
@endphp
<x-public-layout title="Know what runs on your server" :description="$description" :canonical="route('home')" :schema="$schema">
    <section class="mx-auto max-w-6xl px-4 pt-14 pb-10 sm:px-6 sm:pt-20">
        <h1 class="max-w-2xl text-4xl sm:text-5xl">Know what runs on your server</h1>
        <p class="mt-5 max-w-xl text-lg text-ink-2">Which port was that app on? Who renews that certificate? MicuPanel keeps every project, domain, service and note in one place, and tells you when a site goes down.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="#install" class="btn btn-primary min-h-12 px-5 text-base">Install it</a>
            <a href="{{ config('micupanel.repository_url') }}" rel="noopener" class="btn min-h-12 px-5 text-base"><x-icon name="github" />View the source</a>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 sm:px-6" aria-label="Screenshots">
        <figure>
            <picture>
                <source media="(max-width: 640px)" srcset="/images/dashboard-mobile.webp" width="780" height="1688">
                <img src="/images/dashboard.webp" width="1440" height="900" alt="The dashboard, listing what needs attention, recent projects, favorites and open to-dos" fetchpriority="high" class="w-full rounded-xl border border-line">
            </picture>
            <figcaption class="mt-3 text-sm text-ink-3">The dashboard, with sample data.</figcaption>
        </figure>
    </section>

    <section class="mx-auto max-w-6xl space-y-14 px-4 py-20 sm:px-6">
        <div class="grid gap-x-12 gap-y-4 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <h2 class="text-2xl">Everything about a project, on one page</h2>
            <div class="space-y-3 text-ink-2"><p>Path, port, systemd unit, Nginx config, database, repositories, domains, links, notes and to-dos. Press <kbd class="kbd">Ctrl K</kbd> to find any of them.</p><p>You do not have to type it all in: one command scans a folder and adds the projects it finds, with their stack and git remote.</p></div>
        </div>
        <div class="grid gap-x-12 gap-y-4 border-t border-line pt-14 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <h2 class="text-2xl">Uptime checks and a status page</h2>
            <div class="space-y-3 text-ink-2"><p>Sites are checked every five minutes. You see response times, 90 days of history, incidents and how long each certificate has left, and a webhook can alert you.</p><p>Choose which projects are public and they appear on a <a href="{{ route('status') }}" class="text-accent underline underline-offset-2">status page</a> like this one.</p></div>
        </div>
        <div class="grid gap-x-12 gap-y-4 border-t border-line pt-14 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <h2 class="text-2xl">Careful with access</h2>
            <div class="space-y-3 text-ink-2"><p>There is no public sign-up. Two-factor authentication, a list of signed-in devices, an activity log and API tokens that expire are built in.</p><p>The panel records information about your server. It never runs commands on it.</p></div>
        </div>
        <div class="grid gap-x-12 gap-y-4 border-t border-line pt-14 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <h2 class="text-2xl">Works with your scripts</h2>
            <div class="min-w-0 space-y-4 text-ink-2"><p>A small REST API reads and writes projects. Tell the panel about a deployment from any CI job:</p>
                <pre tabindex="0" class="code-block">curl -X POST -H "Authorization: Bearer $TOKEN" \
     https://panel.example.com/api/projects/1/deployed</pre></div>
        </div>
    </section>

    <section id="install" class="border-t border-line bg-surface">
        <div class="mx-auto grid max-w-6xl gap-x-12 gap-y-6 px-4 py-20 sm:px-6 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <div><h2 class="text-2xl">Install</h2><p class="mt-3 text-ink-2">You need PHP 8.3 or newer, Composer and Node.js. Data lives in a single SQLite file unless you choose another database.</p></div>
            <div class="min-w-0" x-data="copy">
                <pre tabindex="0" x-ref="source" class="code-block">git clone {{ config('micupanel.repository_url') }}.git
cd {{ basename(config('micupanel.repository_url')) }}
composer setup
php artisan micupanel:user you@example.com
php artisan serve</pre>
                <button type="button" class="btn mt-3" x-on:click="copy()"><x-icon name="copy" size="16" /><span x-show="!copied">Copy commands</span><span x-show="copied" x-cloak>Copied</span></button>
            </div>
        </div>
    </section>
</x-public-layout>
