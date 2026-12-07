{{-- Tableau de bord admin — copie de la vue « Tableau de bord » de admin.html (template MediGest V2),
     remplie avec les vraies données envoyées par Admin\DashboardController. --}}
@extends('layouts.admin')
@section('title', 'Tableau de bord')

@section('content')
    @php
        $statusStyle = [
            'pending' => ['bg-[#fed7aa] text-[#7c2d12]', 'text-[#fb923c]', 'bg-[#fb923c]'],
            'confirmed' => ['bg-[#dbeafe] text-[#0b2a5b]', 'text-[#2563eb]', 'bg-[#2563eb]'],
            'done' => ['bg-slate-200 text-slate-600', 'text-slate-500', 'bg-slate-400'],
            'cancelled' => ['bg-rose-100 text-rose-700', 'text-rose-600', 'bg-rose-400'],
        ];
        $avatarColors = ['bg-[#bfdbfe] text-[#0b2a5b]', 'bg-[#fed7aa] text-[#7c2d12]', 'bg-sky-200 text-sky-900', 'bg-rose-200 text-rose-900'];
        $initial = fn ($name) => mb_strtoupper(mb_substr(str_replace('Dr ', '', $name ?? '?'), 0, 1));
    @endphp

    <div class="stagger grid gap-4 xl:grid-cols-[1.6fr_1fr]">

        {{-- Carte héros sombre avec la vidéo du bâtiment --}}
        <div class="glass-dark relative overflow-hidden rounded-[2rem] p-6 sm:p-8">
            <video class="absolute inset-0 size-full object-cover" autoplay muted loop playsinline poster="{{ asset('images/poster-building.jpg') }}">
                <source src="{{ asset('videos/building-720.mp4') }}" type="video/mp4">
            </video>
            <div class="absolute inset-0 bg-gradient-to-r from-[#06163a]/90 via-[#0b2a5b]/60 to-transparent"></div>
            <div class="relative flex flex-wrap items-start justify-between gap-6">
                <div class="max-w-md">
                    <h2 class="font-display text-3xl font-bold leading-tight">Votre clinique, <span class="font-script text-[#bfdbfe]">mieux</span> organisée.</h2>
                    <p class="mt-3 text-sm text-white/70">Suivez les rendez-vous, validez les nouveaux médecins et gardez un œil sur l’activité en temps réel.</p>
                    <div class="mt-6 flex flex-wrap gap-2">
                        <a href="{{ route('admin.doctor.create') }}" class="btn-accent"><i data-lucide="user-plus" class="size-4"></i> Ajouter un médecin</a>
                        <button type="button" onclick="window.print()" class="btn-light"><i data-lucide="file-text" class="size-4"></i> Rapport du mois</button>
                    </div>
                </div>
                <div class="text-right">
                    <div class="avatars justify-end">
                        @foreach ($topDoctors->take(4) as $doctor)
                            <span class="grid size-11 place-items-center rounded-full font-bold {{ $avatarColors[$loop->index % 4] }}" title="{{ $doctor->user->name }}">{{ $initial($doctor->user->name) }}</span>
                        @endforeach
                    </div>
                    @if ($stats['doctors'] > 4)
                        <p class="mt-2 text-xs text-white/60">+ <span data-count="{{ $stats['doctors'] - 4 }}">0</span> autres médecins</p>
                    @endif
                    <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold">
                        <span class="pulse-dot size-2 rounded-full bg-[#bfdbfe] text-[#bfdbfe]"></span> {{ $todayAppointments->count() }} rendez-vous aujourd’hui
                    </span>
                </div>
            </div>
        </div>

        {{-- Calendrier en bande + rendez-vous du jour --}}
        <div class="glass rounded-[2rem] p-6">
            <div class="flex items-center justify-between">
                <h3 class="font-display text-xl font-bold" data-month-label></h3>
                <span class="rounded-full bg-[#dbeafe] px-3 py-1 text-xs font-bold text-[#0b2a5b]">{{ $stats['appointmentsMonth'] }} RDV</span>
            </div>
            <div class="scroll-x mt-4 flex gap-1.5" data-day-strip="7"></div>
            <p class="mt-4 text-xs font-bold uppercase tracking-widest text-slate-400" data-day-label>Aujourd’hui</p>
            <div class="mt-2 max-h-72 space-y-2 overflow-y-auto pr-1" data-day-items>
                @foreach ($calendarAppointments as $appointment)
                    @php([$badge, $text, $bar] = $statusStyle[$appointment->status] ?? $statusStyle['done'])
                    <div class="flex items-center gap-3 rounded-2xl bg-white/70 p-3" data-date="{{ $appointment->date->format('Y-m-d') }}">
                        <span class="h-9 w-1 rounded-full {{ $bar }}"></span>
                        <div class="flex-1">
                            <p class="text-sm font-bold">{{ $appointment->patient->user->name }} · {{ $appointment->doctor->user->name }}</p>
                            <p class="text-xs text-slate-500">{{ $appointment->hour() }}</p>
                        </div>
                        <span class="text-xs font-bold {{ $text }}">{{ $appointment->statusLabel() }}</span>
                    </div>
                @endforeach
                <div class="rounded-2xl bg-white/70 p-4 text-sm text-slate-500" data-day-empty>Aucun rendez-vous ce jour-là.</div>
            </div>
        </div>
    </div>

    {{-- Chiffres clés --}}
    <div class="stagger mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('admin.patient.index') }}" class="glass lift block rounded-[2rem] p-5" data-tilt="6">
            <div class="flex items-center justify-between"><p class="text-sm font-semibold text-slate-500">Patients</p><span class="grid size-9 place-items-center rounded-full bg-[#dbeafe] text-[#2563eb]"><i data-lucide="users" class="size-4"></i></span></div>
            <p class="font-display mt-3 text-4xl font-bold" data-count="{{ $stats['patients'] }}">0</p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">▲ {{ $stats['patientsMonth'] }} ce mois</p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full bg-[#2563eb]" style="width: {{ $stats['patients'] ? max(6, min(100, $stats['patientsMonth'] / $stats['patients'] * 100)) : 0 }}%"></div></div>
        </a>
        <div class="glass lift rounded-[2rem] p-5" data-tilt="6">
            <div class="flex items-center justify-between"><p class="text-sm font-semibold text-slate-500">Rendez-vous ce mois</p><span class="grid size-9 place-items-center rounded-full bg-[#fed7aa] text-[#c2410c]"><i data-lucide="calendar-days" class="size-4"></i></span></div>
            <p class="font-display mt-3 text-4xl font-bold" data-count="{{ $stats['appointmentsMonth'] }}">0</p>
            <p class="mt-1 text-xs text-slate-500">6 derniers mois</p>
            <div class="mt-3 flex h-8 items-end gap-1">
                @foreach ($months as $month)
                    <span class="bar w-full {{ $loop->last ? 'bg-[#fb923c]' : 'bg-[#2563eb]/30' }}" style="height: {{ max(10, $month['total'] / $maxMonth * 100) }}%; animation-delay: {{ $loop->index * .05 }}s" title="{{ $month['label'] }} : {{ $month['total'] }}"></span>
                @endforeach
            </div>
        </div>
        <a href="{{ route('admin.doctor.index') }}" class="glass lift block rounded-[2rem] p-5" data-tilt="6">
            <div class="flex items-center justify-between"><p class="text-sm font-semibold text-slate-500">Médecins actifs</p><span class="grid size-9 place-items-center rounded-full bg-sky-100 text-sky-600"><i data-lucide="stethoscope" class="size-4"></i></span></div>
            <p class="font-display mt-3 text-4xl font-bold" data-count="{{ $stats['doctors'] }}">0</p>
            <p class="mt-1 text-xs font-semibold {{ $stats['pendingDoctors'] ? 'text-amber-600' : 'text-slate-500' }}">{{ $stats['pendingDoctors'] }} en attente de validation</p>
            <div class="mt-3 flex gap-1"><span class="ticks" style="flex: {{ max(1, $stats['doctors']) }}"></span><span class="ticks ticks-off" style="flex: {{ $stats['pendingDoctors'] }}"></span></div>
        </a>
        <div class="glass lift flex items-center justify-between rounded-[2rem] p-5" data-tilt="6">
            <div>
                <p class="text-sm font-semibold text-slate-500">Taux de confirmation</p>
                <p class="font-display mt-3 text-4xl font-bold"><span data-count="{{ $confirmRate }}">0</span><span class="text-xl text-slate-400">%</span></p>
                <p class="mt-1 text-xs text-slate-500">hors rendez-vous annulés</p>
            </div>
            {{-- Jauge verticale en capsule --}}
            <div class="relative h-28 w-12 overflow-hidden rounded-full bg-slate-200">
                <div class="bar absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#0b2a5b] to-[#60a5fa]" style="height: {{ $confirmRate }}%"></div>
            </div>
        </div>
    </div>

    <div class="stagger mt-4 grid gap-4 xl:grid-cols-[1.4fr_1fr]">
        {{-- Graphique en barres : semaine / mois --}}
        <div class="glass rounded-[2rem] p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-display text-xl font-bold">Rendez-vous de la semaine</h3>
                    <p class="text-sm text-slate-500"><strong class="text-[#0b2a5b]" data-count="{{ $weekTotal }}">0</strong> rendez-vous · <strong class="text-[#c2410c]" data-count="{{ $weekCancelled }}">0</strong> annulés</p>
                </div>
                <div class="flex gap-1 rounded-full bg-white/70 p-1" data-tabs="chart">
                    <button type="button" class="tab is-active" data-tab="week">Semaine</button>
                    <button type="button" class="tab" data-tab="month">Mois</button>
                </div>
            </div>
            <div id="chart">
                <div data-panel="week">
                    <div class="mt-6 flex h-52 items-end gap-3 sm:gap-5">
                        @foreach ($week as $day)
                            <div class="flex flex-1 flex-col items-center gap-2">
                                <div class="flex h-44 w-full items-end justify-center gap-1">
                                    <span class="bar w-1/2 max-w-5 {{ $day['isToday'] ? 'bg-[#0b2a5b]' : 'bg-[#2563eb]' }}" style="height: {{ max(4, $day['confirmed'] / $maxWeek * 100) }}%; animation-delay: {{ $loop->index * .05 }}s" title="{{ $day['confirmed'] }} confirmés"></span>
                                    <span class="bar w-1/2 max-w-5 {{ $day['isToday'] ? 'bg-[#fb923c]' : 'bg-[#fdba74]' }}" style="height: {{ max(4, $day['pending'] / $maxWeek * 100) }}%; animation-delay: {{ $loop->index * .05 + .1 }}s" title="{{ $day['pending'] }} en attente"></span>
                                </div>
                                <span class="text-xs {{ $day['isToday'] ? 'font-bold text-[#0b2a5b]' : 'text-slate-500' }}">{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-4 flex gap-5 text-xs text-slate-500">
                        <span class="flex items-center gap-1.5"><span class="size-3 rounded-full bg-[#2563eb]"></span> Confirmés</span>
                        <span class="flex items-center gap-1.5"><span class="size-3 rounded-full bg-[#fdba74]"></span> En attente</span>
                    </p>
                </div>
                <div data-panel="month" hidden>
                    <div class="mt-6 flex h-52 items-end gap-3 sm:gap-5">
                        @foreach ($months as $month)
                            <div class="flex flex-1 flex-col items-center gap-2">
                                <span class="text-xs font-semibold text-slate-600">{{ $month['total'] }}</span>
                                <div class="flex h-40 w-full items-end justify-center">
                                    <span class="bar w-2/3 max-w-8 {{ $loop->last ? 'bg-[#0b2a5b]' : 'bg-[#2563eb]' }}" style="height: {{ max(4, $month['total'] / $maxMonth * 100) }}%"></span>
                                </div>
                                <span class="text-xs text-slate-500">{{ $month['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-4 text-xs text-slate-500">Rendez-vous des 6 derniers mois</p>
                </div>
            </div>
        </div>

        {{-- Notifications avec onglets --}}
        <div class="glass rounded-[2rem] p-6">
            <div class="flex items-center justify-between">
                <h3 class="font-display text-xl font-bold">Notifications</h3>
                @if (Route::has('notification.read'))
                    <form method="POST" action="{{ route('notification.read') }}">
                        @csrf
                        <button type="submit" class="text-xs font-bold text-[#2563eb]">Tout marquer comme lu</button>
                    </form>
                @endif
            </div>
            <div class="mt-4 flex gap-1 rounded-full bg-white/70 p-1" data-tabs="notifs">
                <button type="button" class="tab is-active" data-tab="all">Tout</button>
                <button type="button" class="tab" data-tab="unread">Non lues</button>
                <button type="button" class="tab" data-tab="read">Lues</button>
            </div>
            <ul id="notifs" class="mt-4 space-y-2">
                @forelse ($notifications as $notification)
                    <li data-panel="{{ $notification->is_read ? 'read' : 'unread' }}" class="flex items-start gap-3 rounded-2xl bg-white/70 p-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full {{ $notification->is_read ? 'bg-slate-100 text-slate-500' : 'bg-[#dbeafe] text-[#2563eb]' }}"><i data-lucide="bell-ring" class="size-4"></i></span>
                        <div class="flex-1">
                            <p class="text-sm {{ $notification->is_read ? 'text-slate-600' : 'font-semibold' }}">{{ $notification->message }}</p>
                            <p class="text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>
                    </li>
                @empty
                    <li class="rounded-2xl bg-white/70 p-4 text-sm text-slate-500">Aucune notification.</li>
                @endforelse
            </ul>
            <a href="{{ route('notification.index') }}" class="btn-ghost mt-4 w-full !py-2 text-xs">Voir toutes les notifications</a>
        </div>
    </div>

    <div class="stagger mt-4 grid gap-4 xl:grid-cols-[1fr_1.4fr]">
        {{-- Statistiques des consultations --}}
        <div class="glass rounded-[2rem] p-6">
            @php($upcoming = ($byStatus['confirmed'] ?? 0) + ($byStatus['pending'] ?? 0))
            <h3 class="font-display text-xl font-bold">Consultations</h3>
            <div class="mt-5 flex items-end gap-6">
                <div><p class="font-display text-5xl font-bold" data-count="{{ $byStatus['done'] ?? 0 }}">0</p><p class="text-xs text-slate-500">terminées</p></div>
                <div><p class="font-display text-5xl font-bold text-slate-300" data-count="{{ $upcoming }}">0</p><p class="text-xs text-slate-500">à venir</p></div>
            </div>
            <div class="mt-5 flex gap-1"><span class="ticks" style="flex: {{ max(1, $byStatus['done'] ?? 0) }}"></span><span class="ticks ticks-off" style="flex: {{ max(1, $upcoming) }}"></span></div>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-white/70 p-4"><i data-lucide="pill" class="size-5 text-[#2563eb]"></i><p class="mt-2 text-2xl font-bold" data-count="{{ $stats['prescriptions'] }}">0</p><p class="text-xs text-slate-500">ordonnances</p></div>
                <div class="rounded-2xl bg-white/70 p-4"><i data-lucide="flask-conical" class="size-5 text-[#fb923c]"></i><p class="mt-2 text-2xl font-bold" data-count="{{ $stats['labTests'] }}">0</p><p class="text-xs text-slate-500">analyses</p></div>
            </div>
        </div>

        {{-- Vidéos santé (lecture au survol, clic = grande fenêtre) --}}
        <div class="glass rounded-[2rem] p-6">
            <div class="flex items-center justify-between">
                <h3 class="font-display text-xl font-bold">Vidéos santé récentes</h3>
                <span class="text-xs font-bold text-[#2563eb]">Survolez pour lancer</span>
            </div>
            <div class="scroll-x mt-4 flex gap-3">
                @foreach ([['respiration', 'Respirer contre le stress', 'Bien-être'], ['coeur', 'Prendre soin de son cœur', 'Cardiologie'], ['hydratation', 'Bien s’hydrater', 'Nutrition'], ['marche', '30 minutes de marche', 'Activité']] as [$file, $title, $tag])
                    <button type="button" class="video-card w-52 shrink-0 overflow-hidden rounded-2xl bg-white/70 text-left" data-open-video="{{ asset('videos/' . $file . '.mp4') }}" data-title="{{ $title }}">
                        <div class="relative overflow-hidden">
                            <video class="h-28 w-full object-cover" src="{{ asset('videos/' . $file . '.mp4') }}" poster="{{ asset('images/poster-' . $file . '.jpg') }}" muted loop playsinline></video>
                            <span class="play absolute inset-0 m-auto grid size-10 place-items-center rounded-full bg-white/90"><i data-lucide="play" class="size-4"></i></span>
                            @if ($loop->first)<span class="absolute left-2 top-2 rounded-full bg-white/90 px-2 py-0.5 text-[10px] font-bold">Nouveau</span>@endif
                        </div>
                        <div class="p-3"><p class="text-sm font-bold">{{ $title }}</p><p class="text-xs text-slate-500">{{ $tag }} · 0:30</p></div>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Derniers rendez-vous --}}
    <div class="glass mt-4 overflow-hidden rounded-[2rem] p-6">
        <div class="flex items-center justify-between">
            <h3 class="font-display text-xl font-bold">Derniers rendez-vous</h3>
            <span class="rounded-full bg-white/70 px-3 py-1 text-xs font-bold text-slate-500">{{ $latestAppointments->count() }} derniers</span>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-400"><th class="pb-3">Patient</th><th class="pb-3">Médecin</th><th class="pb-3">Date</th><th class="pb-3">Statut</th></tr></thead>
                <tbody class="divide-y divide-white">
                    @forelse ($latestAppointments as $appointment)
                        @php([$badge] = $statusStyle[$appointment->status] ?? $statusStyle['done'])
                        <tr>
                            <td class="py-3 font-semibold">{{ $appointment->patient->user->name }}</td>
                            <td>{{ $appointment->doctor->user->name }}</td>
                            <td>{{ $appointment->date->format('d/m/Y') }} · {{ $appointment->hour() }}</td>
                            <td><span class="rounded-full px-3 py-1 text-xs font-bold {{ $badge }}">{{ $appointment->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-slate-500">Aucun rendez-vous pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
