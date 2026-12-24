<x-app-layout title="Docs">
    <x-page-header title="Docs" subtitle="How the panel works and how to automate it" />
    <div class="card prose-lite max-w-3xl p-5 sm:p-8 [&>h2:first-child]:mt-0">
        <h2>What goes where</h2>
        <ul>
            <li><strong>Projects</strong> are the core: one entry per application or experiment.</li>
            <li><strong>Domains, repositories, services, notes and links</strong> belong to a project and are added from its page.</li>
            <li><strong>Tags</strong> group projects. A tag disappears once no project uses it.</li>
        </ul>
        <p>Never store passwords, keys or tokens in a project. Everything here is part of the exports.</p>

        <h2>Find projects on this server</h2>
        <p>The command below adds a project for each folder it finds and detects the stack and git remote. Credentials inside remotes are removed.</p>
        <pre tabindex="0" class="code-block">php artisan micupanel:discover --dir=/home/you</pre>

        <h2>Monitoring</h2>
        <p>Turn on “Monitor the public URL” for a project and it is checked every five minutes. A site counts as down after two failed checks in a row. Responses such as 401 and 403 count as up, because the service did answer.</p>
        <p>The scheduler has to run every minute:</p>
        <pre tabindex="0" class="code-block">* * * * * www-data cd {{ base_path() }} && php artisan schedule:run >/dev/null 2>&1</pre>
        <p>Set <code>MICUPANEL_ALERT_WEBHOOK</code> to be told when a site goes down or recovers. Only projects marked “Show on the public status page” appear on the <a href="{{ route('status') }}" class="text-accent underline underline-offset-2">status page</a>, with their name, link and uptime.</p>

        <h2>API</h2>
        <p>Create a token under <a href="{{ route('settings.tokens') }}" class="text-accent underline underline-offset-2">Settings, API tokens</a>. Requests are limited to 60 per minute.</p>
        <pre tabindex="0" class="code-block">curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     {{ url('/api/projects') }}?status=active</pre>
        <p>Record a deployment from a script or CI job, using a token with write access:</p>
        <pre tabindex="0" class="code-block">curl -X POST -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     {{ url('/api/projects/1/deployed') }}</pre>

        <h2>Locked out</h2>
        <p>Both commands run on the server, as the user PHP runs under. The first sets a new password, the second turns two-factor off.</p>
        <pre tabindex="0" class="code-block">sudo -u www-data php artisan micupanel:user you@example.com
sudo -u www-data php artisan micupanel:user you@example.com --reset-2fa</pre>
    </div>
</x-app-layout>
