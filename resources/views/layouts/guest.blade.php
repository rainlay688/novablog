@php($heading = match(request()->route()->getName()) {
    'login' => 'Log in', 'register' => 'Create account',
    'password.request' => 'Forgot password?', 'password.reset' => 'Reset password',
    'password.confirm' => 'Confirm password', 'verification.notice' => 'Verify your email',
    default => 'Account'
})
<x-app-layout>
    <x-slot:title>{{ $heading }}</x-slot:title>
    <section class="panel max-w-md mx-auto sm:my-12">
        <h1 class="heading mb-6">{{ $heading }}</h1>
        {{ $slot }}
    </section>
</x-app-layout>
