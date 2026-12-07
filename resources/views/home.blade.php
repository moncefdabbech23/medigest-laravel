{{-- Page d'accueil MediGest (vidéo fixe derrière toute la page) --}}
@extends('layouts.home')

@section('title', 'MediGest · Votre santé, notre priorité')
@section('body-class', 'cine')

@section('content')
    <!-- ===================== Vidéo fixe derrière toute la page =====================
         Nette en haut, elle devient floue et plus sombre quand on descend (variable --p, voir app.js). -->
    <div data-cine>
        <video class="cine-video" poster="{{ asset('images/poster-hero.jpg') }}" autoplay muted loop playsinline preload="auto">
            <source src="{{ asset('videos/hero-720.mp4') }}" type="video/mp4" media="(max-width: 768px)">
            <source src="{{ asset('videos/hero-4k.mp4') }}" type="video/mp4" media="(min-width: 2400px)">
            <source src="{{ asset('videos/hero-1080.mp4') }}" type="video/mp4">
        </video>
        <div class="cine-veil"></div>
    </div>

    <!-- ===================== Barre de navigation ===================== -->
    <header data-nav class="night fixed inset-x-3 top-3 z-40 mx-auto max-w-6xl rounded-full transition-shadow">
        <div class="flex items-center justify-between gap-4 py-2.5 pl-4 pr-2.5">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <span class="grid size-9 place-items-center rounded-full bg-[#2563eb] text-white shadow-lg shadow-blue-500/40"><i data-lucide="heart-pulse" class="size-5"></i></span>
                <span class="font-display text-lg font-bold">MediGest</span>
            </a>
            <nav class="hidden items-center gap-1 text-sm font-semibold text-white/70 md:flex">
                <a href="#services" class="rounded-full px-4 py-2 hover:bg-white/10 hover:text-white">Services</a>
                <a href="{{ route('doctor.index') }}" class="rounded-full px-4 py-2 hover:bg-white/10 hover:text-white">Médecins</a>
                <a href="#actualites" class="rounded-full px-4 py-2 hover:bg-white/10 hover:text-white">Actualités</a>
                <a href="#contact" class="rounded-full px-4 py-2 hover:bg-white/10 hover:text-white">Contact</a>
            </nav>
            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ auth()->user()->homeUrl() }}" class="hidden rounded-full px-4 py-2.5 text-sm font-semibold text-white/80 hover:bg-white/10 hover:text-white sm:inline-flex">Mon espace</a>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-full px-4 py-2.5 text-sm font-semibold text-white/80 hover:bg-white/10 hover:text-white sm:inline-flex">Se connecter</a>
                @endauth
                <a href="{{ route('doctor.index') }}" class="btn bg-white text-[#0b2a5b] hover:bg-blue-50"><i data-lucide="calendar-plus" class="size-4"></i> Rendez-vous</a>
            </div>
        </div>
    </header>

    <!-- ===================== Héros plein écran ===================== -->
    <section data-cine-hero class="relative flex min-h-[100svh] flex-col justify-end px-5 pb-8 pt-28 sm:px-10 lg:px-16">
        <div class="mx-auto w-full max-w-7xl">
            <div class="max-w-2xl">
                {{-- Badge 3D : tourne entre « 24h/24 » et « 7j/7 » --}}
                <div class="badge3d reveal mb-8" aria-label="Disponible 24 heures sur 24, 7 jours sur 7">
                    <div class="badge3d-inner">
                        <div class="badge3d-face">
                            <i data-lucide="clock" class="badge3d-icon size-6"></i>
                            <p class="badge3d-big font-display">24<span>h/24</span></p>
                            <p class="badge3d-small">Réservation en ligne</p>
                        </div>
                        <div class="badge3d-face badge3d-back">
                            <i data-lucide="calendar-check" class="badge3d-icon size-6"></i>
                            <p class="badge3d-big font-display">7<span>j/7</span></p>
                            <p class="badge3d-small">Rappels &amp; suivi</p>
                        </div>
                    </div>
                </div>
                <p class="eyebrow reveal flex items-center gap-2"><span class="pulse-dot size-2 rounded-full bg-[#60a5fa] text-[#60a5fa]"></span> Clinique connectée · Tunisie</p>
                <h1 class="font-display reveal mt-5 text-5xl font-bold leading-[1.02] tracking-tight sm:text-7xl" data-delay="1">
                    Votre santé,<br><span class="font-script font-normal text-[#93c5fd] text-glow">notre priorité.</span>
                </h1>
                <p class="reveal mt-6 max-w-lg text-lg leading-relaxed text-white/75" data-delay="2">
                    Trouvez le bon médecin, réservez en ligne en moins d’une minute et retrouvez ordonnances, analyses et radios dans un seul dossier.
                </p>
                <div class="reveal mt-8 flex flex-wrap gap-3" data-delay="3">
                    <a href="{{ route('doctor.index') }}" class="btn bg-[#2563eb] px-6 py-3.5 text-white shadow-xl shadow-blue-600/40 hover:bg-[#1d4ed8]"><i data-lucide="calendar-check" class="size-4"></i> Prendre rendez-vous</a>
                    <a href="#services" class="btn night px-6 py-3.5 text-white hover:bg-white/15">Découvrir nos services</a>
                </div>
                <dl class="reveal mt-10 flex flex-wrap gap-x-10 gap-y-4" data-delay="4">
                    <div><dt class="text-xs text-white/50">Médecins</dt><dd class="font-display text-3xl font-bold"><span data-count="{{ $stats['doctors'] ?? $doctors->count() }}">0</span></dd></div>
                    <div><dt class="text-xs text-white/50">Patients suivis</dt><dd class="font-display text-3xl font-bold"><span data-count="{{ $stats['patients'] ?? 0 }}">0</span></dd></div>
                    <div><dt class="text-xs text-white/50">Spécialités</dt><dd class="font-display text-3xl font-bold"><span data-count="{{ $stats['specialties'] ?? $specialties->count() }}">0</span></dd></div>
                </dl>
            </div>

            <!-- Chapitres de la vidéo : cliquables, la barre suit la lecture -->
            <div class="mt-12 flex items-end gap-6">
                <div class="hidden flex-1 grid-cols-6 gap-4 md:grid">
                    <button type="button" class="chapter" data-chapter data-start="0"><span class="chapter-track"><span class="chapter-fill"></span></span><span class="mt-2 block text-xs font-semibold">La clinique</span></button>
                    <button type="button" class="chapter" data-chapter data-start="6.5"><span class="chapter-track"><span class="chapter-fill"></span></span><span class="mt-2 block text-xs font-semibold">Nos médecins</span></button>
                    <button type="button" class="chapter" data-chapter data-start="20"><span class="chapter-track"><span class="chapter-fill"></span></span><span class="mt-2 block text-xs font-semibold">Tout en un</span></button>
                    <button type="button" class="chapter" data-chapter data-start="27"><span class="chapter-track"><span class="chapter-fill"></span></span><span class="mt-2 block text-xs font-semibold">Réservation</span></button>
                    <button type="button" class="chapter" data-chapter data-start="37"><span class="chapter-track"><span class="chapter-fill"></span></span><span class="mt-2 block text-xs font-semibold">Services</span></button>
                    <button type="button" class="chapter" data-chapter data-start="45"><span class="chapter-track"><span class="chapter-fill"></span></span><span class="mt-2 block text-xs font-semibold">Rappels</span></button>
                </div>
                <button type="button" class="night inline-flex items-center gap-2 rounded-full px-4 py-2 text-xs font-bold" data-cine-toggle>
                    <i data-lucide="pause" class="size-3.5"></i> <span data-label>Pause</span>
                </button>
                <a href="#services" class="scroll-cue hidden size-10 place-items-center rounded-full border border-white/25 sm:grid" aria-label="Descendre"><i data-lucide="arrow-down" class="size-4"></i></a>
            </div>
        </div>
    </section>

    <main class="relative px-3 pb-6 sm:px-6">

        <!-- ===================== Services ===================== -->
        <section id="services" class="mx-auto mt-28 max-w-6xl scroll-mt-28">
            <div class="reveal max-w-2xl">
                <p class="eyebrow">Nos services</p>
                <h2 class="font-display mt-3 text-4xl font-bold sm:text-5xl">Une prise en charge <span class="font-script font-normal text-[#93c5fd]">complète</span>, du premier rendez-vous au suivi.</h2>
            </div>
            <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article class="night night-hover reveal rounded-[1.75rem] p-6" data-delay="1"><span class="grid size-12 place-items-center rounded-2xl bg-blue-500/15 text-[#93c5fd] ring-1 ring-blue-400/30"><i data-lucide="stethoscope" class="size-6"></i></span><h3 class="mt-5 text-lg font-bold">Consultation générale</h3><p class="mt-2 text-sm leading-relaxed text-white/60">Un médecin disponible rapidement pour vos soins du quotidien.</p></article>
                <article class="night night-hover reveal rounded-[1.75rem] p-6" data-delay="2"><span class="grid size-12 place-items-center rounded-2xl bg-blue-500/15 text-[#93c5fd] ring-1 ring-blue-400/30"><i data-lucide="flask-conical" class="size-6"></i></span><h3 class="mt-5 text-lg font-bold">Analyses médicales</h3><p class="mt-2 text-sm leading-relaxed text-white/60">Résultats déposés dans votre dossier, avec une notification dès qu’ils sont prêts.</p></article>
                <article class="night night-hover reveal rounded-[1.75rem] p-6" data-delay="3"><span class="grid size-12 place-items-center rounded-2xl bg-blue-500/15 text-[#93c5fd] ring-1 ring-blue-400/30"><i data-lucide="heart-pulse" class="size-6"></i></span><h3 class="mt-5 text-lg font-bold">Suivi médical</h3><p class="mt-2 text-sm leading-relaxed text-white/60">Historique des consultations, allergies et traitements, toujours à jour.</p></article>
                <article class="night night-hover reveal rounded-[1.75rem] p-6" data-delay="1"><span class="grid size-12 place-items-center rounded-2xl bg-blue-500/15 text-[#93c5fd] ring-1 ring-blue-400/30"><i data-lucide="sparkles" class="size-6"></i></span><h3 class="mt-5 text-lg font-bold">Soins spécialisés</h3><p class="mt-2 text-sm leading-relaxed text-white/60">Cardiologie, pédiatrie, dermatologie, ORL et plus encore.</p></article>
                <article class="night night-hover reveal rounded-[1.75rem] p-6" data-delay="2"><span class="grid size-12 place-items-center rounded-2xl bg-blue-500/15 text-[#93c5fd] ring-1 ring-blue-400/30"><i data-lucide="syringe" class="size-6"></i></span><h3 class="mt-5 text-lg font-bold">Vaccination</h3><p class="mt-2 text-sm leading-relaxed text-white/60">Carnet de vaccination et rappels programmés automatiquement.</p></article>
                <article class="night night-hover reveal rounded-[1.75rem] p-6" data-delay="3"><span class="grid size-12 place-items-center rounded-2xl bg-blue-500/15 text-[#93c5fd] ring-1 ring-blue-400/30"><i data-lucide="video" class="size-6"></i></span><h3 class="mt-5 text-lg font-bold">Téléconsultation</h3><p class="mt-2 text-sm leading-relaxed text-white/60">Consultez à distance, ordonnance envoyée directement dans votre espace.</p></article>
            </div>
        </section>

        <!-- ===================== Actualités MediGest (bleu) ===================== -->
        {{-- Pour ajouter une actualité : copiez une ligne du tableau ci-dessous (date, icône Lucide, titre, texte). --}}
        @php
            $news = [
                ['2026-12-04', 'calendar-days', 'Nouveau', 'Vos rendez-vous peuvent être avancés', 'Quand un créneau se libère, votre médecin peut avancer votre rendez-vous. Vous êtes prévenu aussitôt dans vos notifications.'],
                ['2026-11-20', 'file-text', 'Dossier', 'Ordonnances, analyses et radios au même endroit', 'Chaque consultation ajoute automatiquement l’ordonnance, les analyses et les radios à votre dossier médical.'],
                ['2026-11-02', 'bell-ring', 'Rappels', 'Un rappel la veille de chaque rendez-vous', 'MediGest vous envoie une notification la veille pour ne plus oublier aucune consultation.'],
            ];
        @endphp
        <section id="actualites" class="mx-auto mt-28 max-w-6xl scroll-mt-28">
            <div class="reveal relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-[#2563eb] via-[#1d4ed8] to-[#0b2a5b] p-8 shadow-2xl shadow-blue-900/40 sm:p-12">
                <div class="absolute -right-24 -top-24 size-80 rounded-full bg-sky-300/25 blur-3xl"></div>
                <div class="absolute -bottom-32 -left-16 size-80 rounded-full bg-[#fdba74]/15 blur-3xl"></div>
                <div class="relative flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-[#bfdbfe]"><i data-lucide="newspaper" class="size-4"></i> Actualités</p>
                        <h2 class="font-display mt-3 text-4xl font-bold sm:text-5xl">Quoi de neuf chez <span class="font-script font-normal text-[#bfdbfe]">MediGest</span> ?</h2>
                    </div>
                    <a href="{{ route('register') }}" class="btn bg-white px-5 py-3 text-[#0b2a5b] hover:bg-blue-50">Rejoindre MediGest <i data-lucide="arrow-right" class="size-4"></i></a>
                </div>
                <div class="relative mt-10 grid gap-4 md:grid-cols-3">
                    @foreach ($news as [$date, $icon, $tag, $title, $text])
                        <article class="reveal rounded-[1.75rem] border border-white/20 bg-white/10 p-6 transition hover:-translate-y-1 hover:bg-white/15" data-delay="{{ $loop->iteration }}">
                            <div class="flex items-center justify-between">
                                <span class="grid size-11 place-items-center rounded-2xl bg-white text-[#2563eb]"><i data-lucide="{{ $icon }}" class="size-5"></i></span>
                                <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold">{{ $tag }}</span>
                            </div>
                            <p class="mt-5 text-xs font-semibold text-[#bfdbfe]">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('d F Y') }}</p>
                            <h3 class="mt-1 text-lg font-bold leading-snug">{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-white/75">{{ $text }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- ===================== Appel à l'action ===================== -->
        <section id="contact" class="mx-auto mt-28 max-w-6xl scroll-mt-28">
            <div class="night-strong reveal relative overflow-hidden rounded-[2.5rem] px-8 py-16 text-center sm:px-16">
                <div class="absolute -left-20 -top-20 size-72 rounded-full bg-blue-600/30 blur-3xl"></div>
                <div class="absolute -bottom-24 -right-16 size-72 rounded-full bg-sky-400/20 blur-3xl"></div>
                <h2 class="font-display relative text-4xl font-bold sm:text-5xl">Prêt à prendre soin de vous ?</h2>
                <p class="relative mx-auto mt-4 max-w-xl text-white/65">Créez votre compte patient gratuitement et réservez votre premier rendez-vous en ligne.</p>
                <div class="relative mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('register') }}" class="btn bg-white px-6 py-3.5 text-[#0b2a5b] hover:bg-blue-50">Créer mon compte</a>
                    <a href="{{ route('doctor.index') }}" class="btn bg-[#2563eb] px-6 py-3.5 text-white hover:bg-[#1d4ed8]"><i data-lucide="calendar-check" class="size-4"></i> Prendre rendez-vous</a>
                </div>
                <div class="relative mt-10 flex flex-wrap justify-center gap-x-8 gap-y-3 text-sm text-white/60">
                    <span class="flex items-center gap-2"><i data-lucide="phone" class="size-4"></i> +216 71 000 000</span>
                    <span class="flex items-center gap-2"><i data-lucide="mail" class="size-4"></i> contact@medigest.tn</span>
                    <span class="flex items-center gap-2"><i data-lucide="map-pin" class="size-4"></i> Avenue de la Liberté, Tunis</span>
                </div>
            </div>
        </section>
    </main>

    <!-- ===================== Pied de page ===================== -->
    <footer class="night mx-3 mb-3 mt-16 rounded-[2rem] px-6 py-8 text-sm text-white/55 sm:mx-6 sm:px-10">
        <div class="mx-auto flex max-w-6xl flex-col justify-between gap-4 md:flex-row md:items-center">
            <p class="flex items-center gap-2 font-display text-lg font-bold text-white"><i data-lucide="heart-pulse" class="size-5 text-[#60a5fa]"></i> MediGest</p>
            <div class="flex flex-wrap gap-5">
                <a href="{{ route('doctor.index') }}" class="hover:text-white">Nos médecins</a>
                @auth
                    <a href="{{ auth()->user()->homeUrl() }}" class="hover:text-white">Mon espace</a>
                @else
                    <a href="{{ route('login') }}" class="hover:text-white">Connexion</a>
                    <a href="{{ route('register') }}" class="hover:text-white">Créer un compte</a>
                @endauth
            </div>
            <p>© {{ date('Y') }} MediGest</p>
        </div>
    </footer>
@endsection