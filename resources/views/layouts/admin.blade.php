<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Espace') · MediGest</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&family=Instrument+Serif:ital@1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{-- Mise en page identique à admin.html (template MediGest V2) --}}

    {{-- ===================== Écran de chargement ===================== --}}
    <div class="splash no-print">
        <div class="splash-logo flex flex-col items-center gap-5">
            <span class="grid size-16 place-items-center rounded-2xl bg-white/5 text-[#bfdbfe] ring-1 ring-white/10"><i data-lucide="heart-pulse" class="size-8"></i></span>
            <span class="splash-bar"></span>
            <span class="text-xs tracking-widest text-white/40">MEDIGEST</span>
        </div>
    </div>
    {{-- L'écran de chargement ne s'affiche qu'une fois par session (pas à chaque clic) --}}
    <script>try { if (sessionStorage.getItem('mg-splash')) document.querySelector('.splash').remove(); sessionStorage.setItem('mg-splash', '1'); } catch (e) {}</script>

    {{-- ===================== Barre latérale en pilule (ordinateur) ===================== --}}
    <aside class="rail no-print fixed inset-y-4 left-4 z-30 hidden w-[4.5rem] flex-col items-center py-5 lg:flex">
        @include('partials.sidebar', ['variant' => 'rail'])
    </aside>

    {{-- ===================== Menu mobile ===================== --}}
    <div id="drawer" class="no-print fixed inset-0 z-50 hidden lg:hidden">
        <div class="absolute inset-0 bg-[#06163a]/50 backdrop-blur-sm" data-drawer-toggle></div>
        <nav class="rail absolute inset-y-3 left-3 flex w-64 flex-col gap-1 p-4 text-white">
            @include('partials.sidebar', ['variant' => 'drawer'])
        </nav>
    </div>

    <div class="px-3 py-4 lg:pl-28 lg:pr-6">

        {{-- ===================== En-tête ===================== --}}
        <header class="no-print flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <button type="button" class="btn-ghost !p-3 lg:hidden" data-drawer-toggle aria-label="Menu"><i data-lucide="menu" class="size-5"></i></button>
                <div>
                    <p class="text-sm text-slate-500">Bonjour 👋</p>
                    <h1 class="font-display text-2xl font-bold">{{ auth()->user()->name }}</h1>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @yield('header-actions')

                <label class="glass !mb-0 hidden items-center gap-2 rounded-full px-4 py-2.5 md:flex">
                    <i data-lucide="search" class="size-4 text-slate-400"></i>
                    <input class="!w-56 !border-0 !bg-transparent !p-0 text-sm !shadow-none outline-none" placeholder="Rechercher dans la page…" data-page-search>
                </label>

                {{-- Cloche : fichier créé par la personne B (B17) --}}
                @includeIf('partials.notification-bell')

                @if (auth()->user()->avatar ?? null)
                    <img src="{{ asset('storage/' . auth()->user()->avatar) }}" alt="" class="size-11 rounded-full object-cover" title="{{ auth()->user()->roleLabel() }}">
                @else
                    <span class="grid size-11 place-items-center rounded-full bg-[#0b2a5b] font-bold text-[#bfdbfe]" title="{{ auth()->user()->roleLabel() }}">
                        {{ mb_substr(str_replace('Dr ', '', auth()->user()->name), 0, 1) }}
                    </span>
                @endif
            </div>
        </header>

        {{-- ===================== Contenu de la page ===================== --}}
        <section class="view is-active mt-6">
            @include('partials.flash')

            @if (auth()->user()->role === 'doctor' && ! auth()->user()->doctor?->is_validated)
                <x-alert type="warning" class="mb-6">
                    ⏳ Votre compte attend la validation de l’administrateur : vous n’apparaissez pas encore dans l’annuaire.
                </x-alert>
            @endif

            @yield('content')
        </section>
    </div>

    {{-- Fenêtre vidéo (cartes « Vidéos santé ») --}}
    <dialog id="video-dialog" class="m-auto w-[min(92vw,860px)] rounded-[2rem] bg-transparent p-0 backdrop:bg-[#06163a]/70 backdrop:backdrop-blur-sm">
        <div class="glass-strong rounded-[2rem] p-3">
            <div class="flex items-center justify-between px-2 pb-2">
                <p class="font-bold" data-video-title></p>
                <form method="dialog"><button class="btn-ghost !px-3 !py-2" aria-label="Fermer"><i data-lucide="x" class="size-4"></i></button></form>
            </div>
            <video class="w-full rounded-[1.5rem]" controls playsinline></video>
        </div>
    </dialog>
</body>
</html>
