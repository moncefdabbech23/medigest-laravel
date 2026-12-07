{{-- resources/views/doctors/appointments/index.blade.php
     Agenda du médecin : même rendu que doctor.html (template MediGest V2), avec les vraies données. --}}
@extends('layouts.admin')
@section('title', 'Mes rendez-vous')

@php
    // Bilan du mois en cours
    $monthBase = $doctor->appointments()->whereYear('date', now()->year)->whereMonth('date', now()->month);
    $doneMonth = (clone $monthBase)->where('status', \App\Models\Appointment::DONE)->count();
    $cancelledMonth = (clone $monthBase)->where('status', \App\Models\Appointment::CANCELLED)->count();

    // Rendez-vous d'hier à J+8 pour la frise (la bande des jours les filtre par date)
    $agenda = $doctor->appointments()->with('patient.user', 'consultation')
        ->whereBetween('date', [today()->subDay(), today()->addDays(8)])
        ->whereIn('status', [\App\Models\Appointment::PENDING, \App\Models\Appointment::CONFIRMED, \App\Models\Appointment::DONE])
        ->orderBy('date')->orderBy('time')->get();

    // Frise : 08:00 → 18:00, 1 heure = 120 px (2 px par minute : un rendez-vous de 30 min = 60 px, sans chevauchement)
    $startHour = 8;
    $endHour = 18;
    $px = 120;
    $top = function (string $hour) use ($startHour, $px) {
        [$h, $m] = array_map('intval', explode(':', $hour));
        return max(0, ($h - $startHour) * $px + intdiv($m * $px, 60));
    };
    $nowTop = (now()->hour >= $startHour && now()->hour < $endHour) ? $top(now()->format('H:i')) : null;

    // Couleurs : en attente = pêche, terminé = blanc, confirmé = couleur du type
    $typeColors = [
        'consultation' => 'bg-[#0b2a5b] text-white',
        'controle' => 'bg-[#2563eb] text-white',
        'suivi' => 'bg-sky-600 text-white',
        'operation' => 'bg-rose-600 text-white',
        'urgence' => 'bg-[#ea580c] text-white',
        'teleconsultation' => 'bg-indigo-600 text-white',
    ];
    $colorOf = fn ($a) => match ($a->status) {
        \App\Models\Appointment::PENDING => 'bg-[#fed7aa] text-[#7c2d12]',
        \App\Models\Appointment::DONE => 'bg-white text-[#0b2a5b] shadow-sm',
        default => $typeColors[$a->type] ?? $typeColors['consultation'],
    };

    // Patient suivant : prochain rendez-vous confirmé (aujourd'hui après maintenant, sinon les jours suivants)
    $next = $today->first(fn ($a) => $a->hour() >= now()->format('H:i')) ?? $week->first();

    // Occupation de la semaine (lundi → samedi), en nombre de rendez-vous confirmés / terminés
    $monday = now()->startOfWeek();
    $weekDays = collect(range(0, 5))->map(function ($i) use ($doctor, $monday) {
        $day = $monday->copy()->addDays($i);
        return [
            'label' => ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'][$i],
            'count' => $doctor->appointments()->whereDate('date', $day)
                ->whereIn('status', [\App\Models\Appointment::CONFIRMED, \App\Models\Appointment::DONE])->count(),
            'today' => $day->isToday(),
        ];
    });
    $maxDay = max(1, $weekDays->max('count'));
    $slotsPerDay = ($endHour - $startHour) * 2;   // créneaux de 30 min
    $occupation = (int) round($weekDays->sum('count') / ($slotsPerDay * 6) * 100);
@endphp

@section('content')
    <div class="grid gap-4 lg:grid-cols-[1fr_340px]">

        {{-- ================= Colonne principale : agenda ================= --}}
        <section class="space-y-4">
            {{-- Bilan du mois --}}
            <div class="stagger grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="glass-dark rounded-[1.75rem] p-5"><i data-lucide="calendar-check" class="size-5 text-[#bfdbfe]"></i><p class="font-display mt-3 text-3xl font-bold" data-count="{{ $doneMonth }}">{{ $doneMonth }}</p><p class="text-xs text-white/60">terminés ce mois</p></div>
                <div class="rounded-[1.75rem] bg-[#fed7aa] p-5 text-[#7c2d12]"><i data-lucide="hourglass" class="size-5"></i><p class="font-display mt-3 text-3xl font-bold" data-count="{{ $pending->count() }}">{{ $pending->count() }}</p><p class="text-xs">en attente</p></div>
                <div class="glass rounded-[1.75rem] p-5"><i data-lucide="activity" class="size-5 text-[#2563eb]"></i><p class="font-display mt-3 text-3xl font-bold" data-count="{{ $today->count() }}">{{ $today->count() }}</p><p class="text-xs text-slate-500">aujourd’hui</p></div>
                <div class="glass rounded-[1.75rem] p-5"><i data-lucide="x-circle" class="size-5 text-rose-500"></i><p class="font-display mt-3 text-3xl font-bold" data-count="{{ $cancelledMonth }}">{{ $cancelledMonth }}</p><p class="text-xs text-slate-500">annulés ce mois</p></div>
            </div>

            {{-- Agenda --}}
            <div class="glass rounded-[2rem] p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-2xl font-bold" data-month-label></h2>
                        <p class="text-sm text-slate-500" data-day-label>Aujourd’hui</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('doctor.availability.edit') }}" class="btn btn-ghost !py-2"><i data-lucide="clock" class="size-4"></i> Mes horaires</a>
                        <a href="{{ route('doctor.appointment.create') }}" class="btn btn-primary !py-2"><i data-lucide="plus" class="size-4"></i> Nouveau rendez-vous</a>
                    </div>
                </div>
                <div class="scroll-x mt-5 flex gap-2" data-day-strip="10"></div>

                {{-- Frise horaire : chaque rendez-vous est placé en absolu (top = heure) --}}
                <div class="timeline mt-6" style="height: {{ ($endHour - $startHour) * $px }}px" data-day-items>
                    <div class="text-xs font-semibold text-slate-400">
                        @for ($h = $startHour; $h < $endHour; $h++)
                            <p class="absolute left-0 w-12 text-right" style="top: {{ ($h - $startHour) * $px }}px">{{ sprintf('%02d:00', $h) }}</p>
                        @endfor
                    </div>
                    @if ($nowTop !== null)
                        <div class="now-line" style="top: {{ $nowTop }}px" data-date="{{ today()->format('Y-m-d') }}" data-day-marker><span class="absolute -top-3 right-0 rounded-full bg-[#fb923c] px-2 py-0.5 text-[10px] font-bold text-white">Maintenant</span></div>
                    @endif

                    @foreach ($agenda as $appointment)
                        @php($y = $top($appointment->hour()))
                        @php($h = max(40, ($appointment->duration ?: 30) * $px / 60 - 4))
                        @if ($y < ($endHour - $startHour) * $px)
                            <article class="lift absolute left-16 right-0 flex flex-col justify-center overflow-hidden rounded-2xl px-4 {{ $colorOf($appointment) }}"
                                     style="top: {{ $y }}px; height: {{ $h }}px; z-index: {{ $loop->iteration }}"
                                     title="{{ $appointment->reason }}"
                                     data-date="{{ $appointment->date->format('Y-m-d') }}">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-sm font-bold">{{ $appointment->typeLabel() }} · {{ $appointment->patient->user->name }}</p>
                                    <span class="shrink-0 rounded-full bg-black/10 px-2 py-0.5 text-[10px] font-bold">{{ $appointment->statusLabel() }}</span>
                                </div>
                                @if ($h >= 52)
                                    <div class="flex items-center justify-between gap-2 text-xs opacity-80">
                                        <span class="truncate">{{ $appointment->hour() }}–{{ $appointment->endHour() }} · {{ $appointment->durationLabel() }}{{ $appointment->reason ? ' · ' . $appointment->reason : '' }}</span>
                                        <span class="flex shrink-0 gap-3 font-bold">
                                            @if ($appointment->status === \App\Models\Appointment::CONFIRMED)
                                                <a href="{{ route('doctor.consultation.create', $appointment) }}" class="hover:underline">Commencer</a>
                                            @elseif ($appointment->status === \App\Models\Appointment::DONE && $appointment->consultation)
                                                <a href="{{ route('doctor.consultation.edit', $appointment->consultation) }}" class="hover:underline">Consultation</a>
                                            @endif
                                            @if (in_array($appointment->status, [\App\Models\Appointment::PENDING, \App\Models\Appointment::CONFIRMED]))
                                                <a href="{{ route('doctor.appointment.reschedule', $appointment) }}" class="hover:underline">Modifier</a>
                                            @endif
                                        </span>
                                    </div>
                                @endif
                            </article>
                        @endif
                    @endforeach

                    <div class="absolute left-16 right-0 top-1/3 grid place-items-center rounded-2xl border-2 border-dashed border-slate-300 py-6 text-xs font-semibold text-slate-400" data-day-empty>
                        Aucun rendez-vous ce jour-là.
                    </div>
                </div>
            </div>
        </section>

        {{-- ================= Colonne droite ================= --}}
        <aside class="space-y-4">
            {{-- Patient suivant --}}
            <div class="glass-dark relative overflow-hidden rounded-[2rem] p-6">
                <video class="absolute inset-0 size-full object-cover opacity-30" src="{{ asset('videos/ecg.mp4') }}" autoplay muted loop playsinline></video>
                <div class="relative">
                    <p class="text-xs font-bold uppercase tracking-widest text-[#bfdbfe]">Patient suivant</p>
                    @if ($next)
                        @php($p = $next->patient)
                        <div class="mt-4 flex items-center gap-3">
                            <span class="grid size-14 place-items-center rounded-2xl bg-[#fed7aa] text-xl font-bold text-[#7c2d12]">{{ mb_strtoupper(mb_substr($p->user->name, 0, 1)) }}</span>
                            <div>
                                <p class="text-lg font-bold">{{ $p->user->name }}</p>
                                <p class="text-xs text-white/60">
                                    {{ $p->birth_date ? $p->birth_date->age . ' ans · ' : '' }}{{ $p->blood_type ? $p->blood_type . ' · ' : '' }}{{ $next->date->isToday() ? $next->hour() : $next->date->format('d/m') . ' ' . $next->hour() }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($p->allergyList() as $allergy)
                                <span class="rounded-full bg-rose-400/20 px-3 py-1 text-xs font-bold text-rose-200">⚠ {{ ucfirst($allergy) }}</span>
                            @endforeach
                            @if ($next->reason)
                                <span class="rounded-full bg-white/10 px-3 py-1 text-xs">{{ $next->reason }}</span>
                            @endif
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <a href="{{ route('doctor.consultation.create', $next) }}" class="btn btn-accent !py-2.5">Commencer</a>
                            <a href="{{ route('doctor.patient.record', $p) }}" class="btn btn-light !py-2.5">Dossier</a>
                        </div>
                        <a href="{{ route('doctor.appointment.reschedule', $next) }}" class="mt-3 block text-center text-xs font-bold text-white/70 hover:text-white">Avancer ou reporter →</a>
                    @else
                        <p class="mt-4 text-sm text-white/70">Aucun rendez-vous confirmé à venir.</p>
                    @endif
                </div>
            </div>

            {{-- Demandes à confirmer --}}
            <div class="glass rounded-[2rem] p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold">Demandes à confirmer</h3>
                    <span class="grid size-7 place-items-center rounded-full bg-[#fb923c] text-xs font-bold text-white">{{ $pending->count() }}</span>
                </div>
                <ul class="mt-4 max-h-96 space-y-2 overflow-y-auto pr-1">
                    @forelse ($pending as $appointment)
                        <li class="rounded-2xl bg-white/70 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-sm font-bold">{{ $appointment->patient->user->name }}</p>
                                <span class="shrink-0 text-xs text-slate-400">{{ $appointment->date->isToday() ? 'Aujourd’hui' : ucfirst($appointment->date->translatedFormat('D d/m')) }} {{ $appointment->hour() }}</span>
                            </div>
                            @if ($appointment->reason)
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ $appointment->reason }}</p>
                            @endif
                            <div class="mt-2 flex gap-2">
                                @foreach (['confirmed' => 'Accepter', 'cancelled' => 'Refuser'] as $status => $label)
                                    <form method="POST" action="{{ route('doctor.appointment.status', $appointment) }}" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $status }}">
                                        <button type="submit" class="btn {{ $status === 'confirmed' ? 'btn-primary' : 'btn-ghost' }} w-full !py-1.5 text-xs">{{ $label }}</button>
                                    </form>
                                @endforeach
                            </div>
                        </li>
                    @empty
                        <li class="rounded-2xl bg-white/70 p-3 text-sm text-slate-500">Aucune demande en attente.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Rendez-vous acceptés : déplacer (avancer / reporter) ou annuler --}}
            <div class="glass rounded-[2rem] p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold">Rendez-vous acceptés</h3>
                    <span class="grid size-7 place-items-center rounded-full bg-[#0b2a5b] text-xs font-bold text-white">{{ $today->count() + $week->count() }}</span>
                </div>
                <ul class="mt-4 max-h-96 space-y-2 overflow-y-auto pr-1">
                    @forelse ($today->merge($week) as $appointment)
                        <li class="rounded-2xl bg-white/70 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-sm font-bold">{{ $appointment->patient->user->name }}</p>
                                <span class="shrink-0 text-xs text-slate-400">{{ $appointment->date->isToday() ? 'Aujourd’hui' : ucfirst($appointment->date->translatedFormat('D d/m')) }} {{ $appointment->hour() }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $appointment->typeLabel() }} · {{ $appointment->durationLabel() }}</p>
                            <a href="{{ route('doctor.consultation.create', $appointment) }}" class="btn btn-primary mt-2 w-full !py-1.5 text-xs"><i data-lucide="stethoscope" class="size-3.5"></i> Commencer la consultation</a>
                            <div class="mt-2 flex gap-2">
                                <a href="{{ route('doctor.appointment.reschedule', $appointment) }}" class="btn btn-ghost flex-1 !py-1.5 text-xs"><i data-lucide="calendar-days" class="size-3.5"></i> Modifier / déplacer</a>
                                <form method="POST" action="{{ route('doctor.appointment.status', $appointment) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="btn btn-danger w-full !py-1.5 text-xs" onclick="return confirm('Annuler ce rendez-vous ? Le patient sera prévenu.')"><i data-lucide="x" class="size-3.5"></i> Annuler</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="rounded-2xl bg-white/70 p-3 text-sm text-slate-500">Aucun rendez-vous accepté cette semaine.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Occupation de la semaine --}}
            <div class="glass rounded-[2rem] p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold">Occupation de la semaine</h3>
                    <span class="font-display text-2xl font-bold"><span data-count="{{ $occupation }}">{{ $occupation }}</span>%</span>
                </div>
                <div class="mt-4 flex h-24 items-end gap-2">
                    @foreach ($weekDays as $d)
                        <span class="bar flex-1 {{ $d['today'] ? 'bg-[#0b2a5b]' : 'bg-[#2563eb]/40' }}"
                              style="height: {{ max(6, round($d['count'] / $maxDay * 100)) }}%; animation-delay: {{ $loop->index * 0.05 }}s"
                              title="{{ $d['count'] }} rendez-vous"></span>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-xs text-slate-400">
                    @foreach ($weekDays as $d)<span>{{ $d['label'] }}</span>@endforeach
                </div>
            </div>
        </aside>
    </div>
@endsection
