@php
    $bag = $type->value.'-'.($record?->id ?? 'new');
    $defaults = $type->defaults();
@endphp
<x-dialog :id="$bag" :title="($record ? 'Edit ' : 'Add ').$type->singular()" :open="$errors->getBag($bag)->any()">
    <form method="POST" action="{{ $record ? route('projects.records.update', [$project, $type->value, $record->id]) : route('projects.records.store', [$project, $type->value]) }}" class="space-y-4">
        @csrf
        @if ($record) @method('PUT') @endif
        @foreach ($type->fields() as $name => $field)
            <x-field :name="$name" :label="$field[0]" :type="$field[1]" :options="$field[2] ?? null" :value="$record?->{$name} ?? $defaults[$name] ?? null" :bag="$bag" :prefix="$bag.'-'" />
        @endforeach
        <button class="btn btn-primary w-full">{{ $record ? 'Save' : 'Add '.$type->singular() }}</button>
    </form>
    @if ($record)
        <form method="POST" action="{{ route('projects.records.destroy', [$project, $type->value, $record->id]) }}" class="mt-2" data-confirm="Delete {{ $record->activityLabel() }}?">@csrf @method('DELETE')<button class="btn btn-quiet w-full text-bad"><x-icon name="trash" size="16" />Delete</button></form>
    @endif
</x-dialog>
