<x-app-layout>
    <x-slot:title>Profile</x-slot:title>
    <h1 class="heading mb-6">Profile</h1>
    <div>
        <div class="max-w-3xl space-y-6">
            <div class="panel">
                <div class="max-w-2xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="panel">
                <div class="max-w-2xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="panel">
                <div class="max-w-2xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
