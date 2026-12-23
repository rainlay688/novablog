<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ?? 'Independent stories' }} · NovaBlog</title>
@if ($canonical)
<link rel="canonical" href="{{ $canonical }}">
@else
<meta name="robots" content="noindex, follow">
@endif
<meta name="description" content="{{ $description ?? 'Perspectives on design, culture and the world around us.' }}">
<script>
let dark = matchMedia('(prefers-color-scheme: dark)').matches;
try { dark = localStorage.theme ? localStorage.theme === 'dark' : dark } catch {}
document.documentElement.classList.toggle('dark',dark);
</script>
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="bg-[#faf9f5] text-[#172c28] dark:bg-[#101d1b] dark:text-stone-100 antialiased">
<a href="#main" class="sr-only focus:not-sr-only focus:btn">Skip to content</a>
<header class="border-b" x-data="navigation" @keydown.escape="open=false; $refs.menu.focus()">
<div class="wrap flex flex-wrap items-center gap-1 sm:gap-4 py-3 sm:py-4">
<a href="/" class="flex items-center gap-2 mr-auto text-2xl sm:text-3xl font-bold font-serif tracking-tight"><span aria-hidden="true" class="text-orange-600">✳</span>NovaBlog</a>
<button type="button" aria-label="Switch color theme" class="text-2xl size-11" :aria-pressed="dark.toString()" @click="toggleTheme"><span class="dark:hidden">☾</span><span class="hidden dark:inline">☀</span></button>
<button x-ref="menu" class="lg:hidden min-h-11 px-2" aria-controls="main-nav" :aria-expanded="open.toString()" @click="open=!open">Menu</button>
<nav id="main-nav" aria-label="Primary" :class="{'flex':open,'hidden':!open}" class="hidden basis-full lg:basis-auto lg:flex items-center gap-x-5 gap-y-2 text-sm font-semibold flex-wrap">
<a href="/#browse">Explore</a>
@auth
<a href="/dashboard">Dashboard</a><a href="/profile">Profile</a>
<form action="/logout" method="post">@csrf<button>Log out</button></form>
<a class="btn" href="/posts/create">＋ Write</a>
@else
<a href="/login">Log in</a><a class="btn" href="/register">Join NovaBlog</a>
@endauth
</nav></div></header>
<main id="main" tabindex="-1" class="wrap py-6 md:py-8 min-h-[75vh]">
@if(request()->boolean('verified') && request()->routeIs('dashboard') && auth()->user()?->hasVerifiedEmail())
<p role="status" class="panel mb-5">Email verified.</p>
@endif
@if(session('status') && !request()->routeIs('login','password.request','profile.edit','verification.notice'))<p role="status" class="panel mb-5">{{ str(session('status'))->headline() }}</p>@endif
@if (isset($errors) && $errors->any())
    <div class="mb-5 rounded-xl border border-red-300 bg-red-50 px-5 py-4 text-red-900 dark:border-red-400/60 dark:bg-red-950/40 dark:text-red-100" role="alert">
        <p class="font-semibold">Please check the form and try again.</p>
        @foreach ($errors->getMessages() as $field => $messages)
            @if (in_array($field, ['parent_id', 'token', 'status', 'q', 'category', 'author', 'tag', 'sort']) || str_starts_with($field, 'tags.'))
                <p>{{ $messages[0] }}</p>
            @endif
        @endforeach
    </div>
@endif
{{ $slot }}</main>
<footer class="wrap border-t py-8 text-sm">© {{ date('Y') }} NovaBlog · Independent publishing</footer>
</body></html>
