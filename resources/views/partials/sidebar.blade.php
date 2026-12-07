{{-- Menu des espaces (comme admin.html du template MediGest V2)
     · $variant = 'rail'   : barre fine en pilule avec infobulles (ordinateur)
     · $variant = 'drawer' : liste avec texte (téléphone)
     Un lien n'apparaît que si sa route existe. Icônes : noms Lucide (resources/js/app.js). --}}
@php
    $variant = $variant ?? 'rail';
    $user = auth()->user();
    $params = ['doctor' => $user->doctor?->id, 'patient' => $user->patient?->id, 'user' => $user->id];

    $items = match ($user->role) {
        'admin' => [
            [['admin.dashboard'], 'Tableau de bord', 'layout-grid'],
            [['admin.doctor.index'], 'Médecins', 'stethoscope'],
            [['admin.patient.index'], 'Patients', 'user-round'],
            [['admin.specialty.index'], 'Spécialités', 'layers'],
            [['admin.city.index'], 'Villes', 'map-pin'],
            [['admin.medication.index'], 'Médicaments', 'pill'],
        ],
        'doctor' => [
            [['doctor.appointment.index'], 'Mes rendez-vous', 'calendar-days'],
            [['doctor.consultation.index'], 'Consultations', 'file-text'],
            [['doctor.availability.edit'], 'Mes horaires', 'clock'],
            [['doctor.profile.edit'], 'Mon profil', 'user-round'],
        ],
        default => [
            [['my.appointment.index', 'patient.appointment.index'], 'Mes rendez-vous', 'calendar-days'],
            [['doctor.index'], 'Prendre rendez-vous', 'calendar-plus'],
            [['my.record', 'patient.record'], 'Mon dossier médical', 'folder-heart'],
            [['my.profile.edit'], 'Mon profil', 'user-round'],
        ],
    };
    $extra = [
        [['notification.index'], 'Notifications', 'bell'],
        [['home'], 'Retour au site', 'globe'],
    ];

    $link = function (array $names) use ($params) {
        foreach ($names as $name) {
            if (Route::has($name)) {
                $needed = Route::getRoutes()->getByName($name)->parameterNames();
                return [$name, route($name, array_intersect_key($params, array_flip($needed)))];
            }
        }
        return [null, null];
    };
    $isActive = fn ($name) => $name && (request()->routeIs($name) || request()->routeIs(str_replace('.index', '.*', $name)));
@endphp

@if ($variant === 'rail')
    {{-- ================= Barre fine en pilule (ordinateur) ================= --}}
    <a href="{{ route('home') }}" class="grid size-11 place-items-center rounded-2xl text-[#bfdbfe]" aria-label="Accueil du site">
        <i data-lucide="heart-pulse" class="size-6"></i>
    </a>
    <nav class="mt-8 flex flex-1 flex-col items-center gap-2">
        @foreach ($items as [$names, $label, $icon])
            @php([$name, $url] = $link($names))
            @if ($url)
                <a href="{{ $url }}" class="rail-link {{ $isActive($name) ? 'is-active' : '' }}">
                    <i data-lucide="{{ $icon }}" class="size-5"></i><span class="tip">{{ $label }}</span>
                </a>
            @endif
        @endforeach
        <span class="my-2 h-px w-8 bg-white/10"></span>
        @foreach ($extra as [$names, $label, $icon])
            @php([$name, $url] = $link($names))
            @if ($url)
                <a href="{{ $url }}" class="rail-link {{ $name !== 'home' && $isActive($name) ? 'is-active' : '' }}">
                    <i data-lucide="{{ $icon }}" class="size-5"></i><span class="tip">{{ $label }}</span>
                </a>
            @endif
        @endforeach
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="rail-link" aria-label="Déconnexion">
            <i data-lucide="log-out" class="size-5"></i><span class="tip">Déconnexion</span>
        </button>
    </form>
@else
    {{-- ================= Menu mobile (tiroir) ================= --}}
    <p class="mb-4 flex items-center gap-2 font-display text-lg font-bold"><i data-lucide="heart-pulse" class="size-6 text-[#bfdbfe]"></i> MediGest</p>
    @foreach (array_merge($items, $extra) as [$names, $label, $icon])
        @php([$name, $url] = $link($names))
        @if ($url)
            <a href="{{ $url }}" class="flex items-center gap-3 rounded-2xl px-4 py-3 font-semibold hover:bg-white/10 {{ $name !== 'home' && $isActive($name) ? 'bg-white/10' : '' }}">
                <i data-lucide="{{ $icon }}" class="size-5 text-[#bfdbfe]"></i> {{ $label }}
            </a>
        @endif
    @endforeach
    <form method="POST" action="{{ route('logout') }}" class="mt-auto">
        @csrf
        <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-4 py-3 font-semibold text-[#fed7aa] hover:bg-white/10">
            <i data-lucide="log-out" class="size-5"></i> Déconnexion
        </button>
    </form>
@endif
