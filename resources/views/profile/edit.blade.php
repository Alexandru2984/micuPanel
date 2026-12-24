<x-settings-layout title="Profile">
    <section class="card p-5 sm:p-6">
        <h2 class="section-title mb-4">Profile</h2>
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
            @csrf @method('PATCH')
            <x-field name="name" label="Name" :value="$user->name" required autocomplete="name" />
            <x-field name="email" label="Email" type="email" :value="$user->email" required autocomplete="username" />
            <x-field name="current_password" label="Current password" type="password" hint="Only needed when you change the email." autocomplete="current-password" />
            <button class="btn btn-primary">Save profile</button>
        </form>
    </section>
    <section class="card p-5 sm:p-6">
        <h2 class="section-title mb-1">Delete account</h2>
        <p class="mb-4 text-sm text-ink-3">Removes your login and API tokens. Projects stay. The last remaining account cannot be deleted.</p>
        <button type="button" class="btn" data-dialog-open="delete-account">Delete account</button>
    </section>
    <x-dialog id="delete-account" title="Delete your account?" :open="$errors->userDeletion->any()">
        <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-5">
            @csrf @method('DELETE')
            <x-field name="password" label="Password" type="password" bag="userDeletion" prefix="delete-" required autocomplete="current-password" />
            <button class="btn btn-danger w-full">Delete account</button>
        </form>
    </x-dialog>
</x-settings-layout>
