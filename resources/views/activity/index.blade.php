<x-app-layout title="Activity">
    <x-page-header title="Activity" subtitle="Changes and sign-ins, kept for 180 days" />
    <nav aria-label="Filter" class="mb-5 flex flex-wrap gap-1.5">
        @foreach ([null => 'Everything', 'changes' => 'Changes', 'auth' => 'Sign-ins and access'] as $key => $label)
            <a href="{{ route('activity', array_filter(['group' => $key])) }}" class="btn {{ (string) $group === (string) $key ? '' : 'btn-quiet' }}" @if ((string) $group === (string) $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="card">
        @if ($activities->isEmpty())
            <x-empty icon="history" title="Nothing recorded yet">Changes to projects and sign-ins show up here.</x-empty>
        @else
            <x-activity-list :activities="$activities" show-project />
        @endif
    </div>
    <div class="mt-6">{{ $activities->links('components.pagination') }}</div>
</x-app-layout>
