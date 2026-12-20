@php
    $code = $exception->getStatusCode();
    [$heading, $message] = match ($code) {
        403 => ['Access restricted', 'Your account does not have permission to open this page.'],
        404 => ['Page not found', 'The link may be out of date or the story may have moved.'],
        419 => ['Session expired', 'Refresh the previous page and try again.'],
        429 => ['Too many requests', 'Please wait a minute before trying again.'],
        default => ['Request unavailable', 'Check the address and try again.'],
    };
@endphp
<x-app-layout>
    <x-slot:title>{{ $heading }}</x-slot:title>
    <section class="panel mx-auto max-w-xl sm:my-12">
        <p class="kicker">Error {{ $code }}</p>
        <h1 class="heading my-4">{{ $heading }}</h1>
        <p class="mb-6">{{ $message }}</p>
        <a class="btn" href="{{ route('home') }}">Browse stories</a>
    </section>
</x-app-layout>
