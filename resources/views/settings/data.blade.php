<x-settings-layout title="Data">
    <section class="card p-5 sm:p-6">
        <h2 class="section-title mb-1">Export</h2>
        <p class="mb-4 text-sm text-ink-3">JSON holds {{ $projects }} {{ Str::plural('project', $projects) }} with everything attached and can be imported again. CSV is a flat list for spreadsheets.</p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('settings.data.json') }}" download="micupanel-{{ now()->toDateString() }}.json" class="btn btn-primary"><x-icon name="download" size="16" />Download JSON</a>
            <a href="{{ route('settings.data.csv') }}" class="btn"><x-icon name="download" size="16" />Download CSV</a>
        </div>
    </section>
    <section class="card p-5 sm:p-6">
        <h2 class="section-title mb-1">Import</h2>
        <p class="mb-4 text-sm text-ink-3">Projects with the same slug are updated, the rest are added, and nothing is deleted. If any entry is invalid, nothing is imported.</p>
        <form method="POST" action="{{ route('settings.data.import') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label for="file" class="label">JSON export, up to 2 MB</label>
                <input id="file" type="file" name="file" accept=".json,application/json" required class="input file:mr-3 file:rounded-md file:border-0 file:bg-sunken file:px-3 file:py-1 file:text-sm file:font-medium file:text-ink" @error('file') aria-invalid="true" aria-describedby="file-error" @enderror>
                <x-input-error :messages="$errors->get('file')" id="file-error" />
            </div>
            <button class="btn"><x-icon name="upload" size="16" />Import</button>
        </form>
    </section>
</x-settings-layout>
