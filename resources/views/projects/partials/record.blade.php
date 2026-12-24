@switch ($type->value)
    @case ('domains')
        <a href="https://{{ ltrim($record->domain, '*.') }}" target="_blank" rel="noopener noreferrer" class="[overflow-wrap:anywhere] hover:text-accent hover:underline">{{ $record->domain }}</a>
        <p class="text-sm text-ink-3">{{ collect([ucfirst($record->type), $record->ssl_enabled ? 'HTTPS' : 'No HTTPS', $record->cloudflare_enabled ? 'Cloudflare' : null])->filter()->implode(', ') }}</p>
        @break
    @case ('repositories')
        <p class="font-mono text-sm [overflow-wrap:anywhere]">{{ $record->repo_url }}</p>
        <p class="text-sm text-ink-3">{{ $record->provider }}, branch {{ $record->default_branch }}</p>
        @break
    @case ('services')
        <p class="font-mono text-sm [overflow-wrap:anywhere]">{{ $record->service_name }}</p>
        <p class="text-sm text-ink-3">{{ $record->service_type }}@if ($record->local_port), port {{ $record->local_port }}@endif</p>
        @if ($record->config_path)<p class="font-mono text-xs text-ink-3 [overflow-wrap:anywhere]">{{ $record->config_path }}</p>@endif
        @if ($record->log_hint)<p class="font-mono text-xs text-ink-3 [overflow-wrap:anywhere]">{{ $record->log_hint }}</p>@endif
        @break
    @case ('notes')
        <div class="flex items-start gap-1">
            <form method="POST" action="{{ route('notes.toggle', $record) }}" class="-my-1.5 -ml-2.5">@csrf<button class="btn-icon" aria-label="{{ $record->completed_at ? 'Reopen' : 'Mark as done' }}: {{ $record->title }}">@if ($record->completed_at)<x-icon name="up" class="text-good" />@else<span class="size-4.5 rounded-full border-2 border-line-strong"></span>@endif</button></form>
            <div class="min-w-0">
                <p class="[overflow-wrap:anywhere] {{ $record->completed_at ? 'text-ink-3 line-through' : 'font-medium' }}">{{ $record->title }}</p>
                <p class="text-sm text-ink-3">{{ ucfirst($record->type) }}@if ($record->pinned), pinned @endif</p>
                @unless ($record->completed_at)<p class="mt-1 text-sm whitespace-pre-line text-ink-2 [overflow-wrap:anywhere]">{{ Str::limit($record->body, 400) }}</p>@endunless
            </div>
        </div>
        @break
    @case ('links')
        <a href="{{ $record->url }}" target="_blank" rel="noopener noreferrer" class="hover:text-accent hover:underline">{{ $record->label }}</a>
        <p class="truncate text-sm text-ink-3">{{ ucfirst($record->type) }}, {{ parse_url($record->url, PHP_URL_HOST) }}</p>
        @break
@endswitch
@if ($type->value !== 'notes' && $type->value !== 'links' && $record->notes)
    <p class="mt-1 text-sm whitespace-pre-line text-ink-2 [overflow-wrap:anywhere]">{{ $record->notes }}</p>
@endif
