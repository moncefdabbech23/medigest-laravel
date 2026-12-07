{{-- Barre de navigation des pages publiques (annuaire, fiche médecin, réservation) — style MediGest V2 --}}
<nav class="glass no-print sticky top-3 z-30 mx-3 mt-3 rounded-full sm:mx-auto sm:max-w-6xl">
    <div class="flex items-center justify-between gap-3 py-2.5 pl-4 pr-2.5">
        @include('partials.logo')

        <div class="hidden items-center gap-1 text-sm font-semibold text-slate-600 md:flex">
            <a href="{{ route('home') }}" class="rounded-full px-4 py-2 hover:bg-white/80 hover:text-[#0b2a5b]">Accueil</a>
            <a href="{{ route('home') }}#services" class="rounded-full px-4 py-2 hover:bg-white/80 hover:text-[#0b2a5b]">Services</a>
            <a href="{{ route('doctor.index') }}" class="rounded-full px-4 py-2 hover:bg-white/80 hover:text-[#0b2a5b] {{ request()->routeIs('doctor.*') ? 'bg-white/80 text-[#0b2a5b]' : '' }}">Nos médecins</a>
        </div>

        <div class="flex items-center gap-2">
            @auth
                <a href="{{ auth()->user()->homeUrl() }}" class="btn btn-primary !py-2.5">
                    <i data-lucide="layout-grid" class="size-4"></i> Mon espace <span class="hidden sm:inline">· {{ auth()->user()->roleLabel() }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost !p-2.5" title="Déconnexion" aria-label="Déconnexion"><i data-lucide="log-out" class="size-4"></i></button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost !py-2.5">Se connecter</a>
                <a href="{{ route('register') }}" class="btn btn-primary hidden !py-2.5 sm:inline-flex">Créer un compte</a>
            @endauth
        </div>
    </div>
</nav>
