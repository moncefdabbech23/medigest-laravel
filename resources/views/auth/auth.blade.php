{{-- Connexion / inscription — style du template MediGest V2
     · vidéo MediGest floue derrière toute la page
     · carte en verre : un panneau vidéo glisse entre « Connexion » et « Inscription »
     · même logique Laravel qu'avant : routes login/register, sacs d'erreurs login/register, old(), comptes de démo --}}
@php
    // Si l'inscription a échoué, on rouvre le formulaire d'inscription (et inversement)
    if ($errors->register->any()) { $mode = 'register'; }
    if ($errors->login->any()) { $mode = 'login'; }
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mode === 'register' ? 'Créer un compte' : 'Connexion' }} · MediGest</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&family=Instrument+Serif:ital@1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">

    {{-- ===== Fond : vidéo MediGest floue + voile + halos lumineux ===== --}}
    <div class="auth-bg" aria-hidden="true">
        <video autoplay muted loop playsinline poster="{{ asset('images/poster-hero.jpg') }}">
            <source src="{{ asset('videos/hero-720.mp4') }}" type="video/mp4">
        </video>
        <span class="auth-glow auth-glow-1"></span>
        <span class="auth-glow auth-glow-2"></span>
    </div>

    <div class="relative grid min-h-screen place-items-center px-3 py-6 sm:px-6">
        <div class="w-full max-w-6xl">

            {{-- Logo + retour au site --}}
            <div class="auth-top mb-5 flex items-center justify-between">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white">
                    <span class="grid size-10 place-items-center rounded-full bg-[#2563eb] shadow-lg shadow-blue-500/40"><i data-lucide="heart-pulse" class="size-5"></i></span>
                    <span class="font-display text-xl font-bold">MediGest</span>
                </a>
                <a href="{{ route('home') }}" class="btn-light !py-2 text-xs"><i data-lucide="arrow-left" class="size-4"></i> Retour au site</a>
            </div>

            @include('partials.flash')

            {{-- La classe is-register ouvre directement l'inscription --}}
            <div data-auth data-login-url="{{ route('login') }}" data-register-url="{{ route('register') }}"
                 class="auth auth-card glass-strong rounded-[2.5rem] {{ $mode === 'register' ? 'is-register' : '' }}">

                {{-- ================= Connexion ================= --}}
                <section class="auth-form auth-login">
                    <div class="auth-stagger mx-auto w-full max-w-sm">
                        <p class="text-sm font-bold uppercase tracking-widest text-[#2563eb]">Bon retour</p>
                        <h1 class="font-display mt-1 text-4xl font-bold text-[#0b2a5b]">Connexion</h1>
                        <p class="mt-2 text-sm text-slate-500">Accédez à votre espace patient, médecin ou administrateur.</p>

                        <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">
                            @csrf
                            <div>
                                <label for="login_email">Adresse email</label>
                                <div class="auth-field">
                                    <i data-lucide="mail" class="auth-field-icon"></i>
                                    <input type="email" id="login_email" name="email" value="{{ old('email') }}" placeholder="vous@exemple.tn" autocomplete="email" required>
                                </div>
                                @if ($errors->login->has('email'))
                                    <p class="auth-error">{{ $errors->login->first('email') }}</p>
                                @endif
                            </div>
                            <div>
                                <label for="login_password">Mot de passe</label>
                                <div class="auth-field">
                                    <i data-lucide="lock" class="auth-field-icon"></i>
                                    <input type="password" id="login_password" name="password" autocomplete="current-password" required>
                                    <button type="button" class="auth-eye" data-toggle-password="login_password" aria-label="Afficher le mot de passe"><i data-lucide="eye" class="size-4"></i></button>
                                </div>
                                @if ($errors->login->has('password'))
                                    <p class="auth-error">{{ $errors->login->first('password') }}</p>
                                @endif
                            </div>
                            <label class="!mb-0 flex items-center gap-2 font-semibold text-slate-600">
                                <input type="checkbox" name="remember" value="1"> Se souvenir de moi
                            </label>
                            <button type="submit" class="btn-primary btn-shine w-full !py-3.5">
                                <i data-lucide="log-in" class="size-4"></i> Se connecter
                            </button>
                        </form>

                        {{-- Comptes de démo : seulement en développement (APP_ENV=local) --}}
                        @env('local')
                            <p class="mt-7 text-center text-[11px] font-bold uppercase tracking-widest text-slate-400">Comptes de démonstration</p>
                            <div class="mt-2 grid grid-cols-3 gap-2">
                                @foreach ([['Admin', 'admin@medigest.tn', 'admin123'], ['Médecin', 'amine@medigest.tn', 'medecin123'], ['Patient', 'sarra@medigest.tn', 'patient123']] as [$label, $email, $password])
                                    <button type="button" data-fill-email="{{ $email }}" data-fill-password="{{ $password }}" class="btn-ghost !px-2 !py-2 text-xs">{{ $label }}</button>
                                @endforeach
                            </div>
                        @endenv

                        <p class="mt-6 text-center text-sm text-slate-500 lg:hidden">
                            Pas encore de compte ? <button type="button" data-auth-switch="register" class="font-bold text-[#2563eb]">Créer un compte</button>
                        </p>
                    </div>
                </section>

                {{-- ================= Inscription ================= --}}
                <section class="auth-form auth-register">
                    <div class="auth-stagger mx-auto w-full max-w-sm">
                        <p class="text-sm font-bold uppercase tracking-widest text-[#fb923c]">Bienvenue</p>
                        <h1 class="font-display mt-1 text-4xl font-bold text-[#0b2a5b]">Créer un compte</h1>
                        <p class="mt-2 text-sm text-slate-500">Compte patient : réservez en ligne et suivez votre dossier.</p>

                        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-3">
                            @csrf
                            @foreach ([['name', 'Nom complet', 'text', 'name', 'user'], ['email', 'Adresse email', 'email', 'email', 'mail'], ['phone', 'Téléphone', 'tel', 'tel', 'phone']] as [$field, $label, $type, $auto, $icon])
                                <div>
                                    <label for="register_{{ $field }}">{{ $label }}</label>
                                    <div class="auth-field">
                                        <i data-lucide="{{ $icon }}" class="auth-field-icon"></i>
                                        <input type="{{ $type }}" id="register_{{ $field }}" name="{{ $field }}" autocomplete="{{ $auto }}"
                                               value="{{ $errors->register->any() ? old($field) : '' }}">
                                    </div>
                                    @if ($errors->register->has($field))
                                        <p class="auth-error">{{ $errors->register->first($field) }}</p>
                                    @endif
                                </div>
                            @endforeach
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="register_password">Mot de passe</label>
                                    <div class="auth-field">
                                        <i data-lucide="lock" class="auth-field-icon"></i>
                                        <input type="password" id="register_password" name="password" autocomplete="new-password">
                                        <button type="button" class="auth-eye" data-toggle-password="register_password" aria-label="Afficher le mot de passe"><i data-lucide="eye" class="size-4"></i></button>
                                    </div>
                                </div>
                                <div>
                                    <label for="register_password_confirmation">Confirmation</label>
                                    <div class="auth-field">
                                        <i data-lucide="shield-check" class="auth-field-icon"></i>
                                        <input type="password" id="register_password_confirmation" name="password_confirmation" autocomplete="new-password">
                                    </div>
                                </div>
                            </div>
                            @if ($errors->register->has('password'))
                                <p class="auth-error">{{ $errors->register->first('password') }}</p>
                            @endif
                            <button type="submit" class="btn-accent btn-shine w-full !py-3.5">
                                <i data-lucide="user-plus" class="size-4"></i> Créer mon compte
                            </button>
                        </form>

                        <p class="mt-6 text-center text-sm text-slate-500 lg:hidden">
                            Déjà inscrit ? <button type="button" data-auth-switch="login" class="font-bold text-[#2563eb]">Se connecter</button>
                        </p>
                    </div>
                </section>

                {{-- ================= Panneau vidéo qui glisse (ordinateur) ================= --}}
                <div class="auth-cover">
                    <div class="auth-cover-inner">
                        <video class="absolute inset-0 size-full object-cover" autoplay muted loop playsinline poster="{{ asset('images/poster-building.jpg') }}">
                            <source src="{{ asset('videos/building-720.mp4') }}" type="video/mp4">
                        </video>
                        <div class="absolute inset-0 bg-gradient-to-t from-[#06163a]/90 via-[#0b2a5b]/35 to-transparent"></div>

                        {{-- Cartes en verre décoratives --}}
                        <div class="glass-on-video float absolute left-10 top-10 rounded-3xl p-4" style="--r:-3deg">
                            <p class="flex items-center gap-1.5 text-xs text-white/75"><i data-lucide="calendar-check" class="size-3.5"></i> Rendez-vous en ligne</p>
                            <p class="mt-1 text-2xl font-bold text-white">24 h / 24</p>
                        </div>
                        <div class="glass-on-video float-slow absolute right-10 top-32 rounded-3xl p-4" style="--r:2deg">
                            <p class="flex items-center gap-1.5 text-xs text-white/75"><i data-lucide="activity" class="size-3.5"></i> Dossier médical</p>
                            <p class="mt-1 text-sm font-semibold text-white">Ordonnances · analyses · radios</p>
                        </div>

                        <div class="auth-panel auth-panel-register">
                            <h2 class="font-display text-4xl font-bold">Nouveau <span class="font-script text-[#bfdbfe]">ici</span> ?</h2>
                            <p class="mt-3 max-w-xs text-white/75">Créez votre compte patient en quelques secondes et réservez en ligne.</p>
                            <button type="button" class="btn-light mt-6 w-fit" data-auth-switch="register">Créer un compte <i data-lucide="arrow-right" class="size-4"></i></button>
                        </div>
                        <div class="auth-panel auth-panel-login">
                            <h2 class="font-display text-4xl font-bold">Déjà <span class="font-script text-[#fed7aa]">inscrit</span> ?</h2>
                            <p class="mt-3 max-w-xs text-white/75">Connectez-vous pour retrouver vos rendez-vous et votre dossier médical.</p>
                            <button type="button" class="btn-light mt-6 w-fit" data-auth-switch="login"><i data-lucide="arrow-left" class="size-4"></i> Se connecter</button>
                        </div>
                    </div>
                </div>
            </div>

            <p class="auth-top mt-5 text-center text-xs text-white/50">© {{ date('Y') }} MediGest · Votre santé, notre priorité</p>
        </div>
    </div>
</body>
</html>
