{{-- resources/views/doctors/appointments/form.blade.php
     Le médecin ajoute un rendez-vous pour un patient, ou modifie / déplace un rendez-vous existant :
     type (consultation, contrôle, opération...), jour, heure, durée, motif. --}}
@extends('layouts.admin')
@section('title', $appointment->exists ? 'Modifier le rendez-vous' : 'Nouveau rendez-vous')
@section('content')
    @php
        $isNew = ! $appointment->exists;
        $action = $isNew ? route('doctor.appointment.store') : route('doctor.appointment.reschedule.update', $appointment);
        $currentType = old('type', $appointment->type ?: 'consultation');
        $currentDuration = (int) old('duration', $appointment->duration ?: 30);
        $typeIcons = ['consultation' => 'stethoscope', 'controle' => 'activity', 'suivi' => 'heart-pulse', 'operation' => 'syringe', 'urgence' => 'bell-ring', 'teleconsultation' => 'video'];
    @endphp

    <div class="mx-auto max-w-4xl space-y-4">
        <div class="glass-dark flex flex-wrap items-center justify-between gap-3 rounded-[2rem] p-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-[#bfdbfe]">{{ $isNew ? 'Nouveau rendez-vous' : 'Modifier / déplacer' }}</p>
                <h1 class="mt-1 !text-white">{{ $isNew ? 'Ajouter un rendez-vous' : $appointment->patient->user->name }}</h1>
                @unless ($isNew)
                    <p class="text-sm text-white/60">Actuellement : {{ $appointment->typeLabel() }} le {{ $appointment->date->format('d/m/Y') }} à {{ $appointment->hour() }} ({{ $appointment->durationLabel() }}) · {{ $appointment->statusLabel() }}</p>
                @endunless
            </div>
            <a href="{{ route('doctor.appointment.index') }}" class="btn btn-light"><i data-lucide="arrow-left" class="size-4"></i> Agenda</a>
        </div>

        <form method="POST" action="{{ $action }}" class="glass space-y-5 rounded-[2rem] p-6">
            @csrf
            @unless ($isNew) @method('PATCH') @endunless
            <x-form.errors />

            @if ($isNew)
                <div>
                    <label for="patient_id">Patient</label>
                    <select id="patient_id" name="patient_id" required>
                        <option value="">— Choisir un patient —</option>
                        @foreach ($patients as $patient)
                            <option value="{{ $patient->id }}" @selected(old('patient_id') == $patient->id)>{{ $patient->user->name }}{{ $patient->phone ? ' · ' . $patient->phone : '' }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            {{-- Type de rendez-vous --}}
            <div>
                <label>Type de rendez-vous</label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach (\App\Models\Appointment::TYPES as $value => $label)
                        <label class="!mb-0 flex cursor-pointer items-center gap-2 rounded-2xl border border-white bg-white/70 px-4 py-3 text-sm font-bold transition hover:-translate-y-0.5 has-[:checked]:border-[#0b2a5b] has-[:checked]:bg-[#0b2a5b] has-[:checked]:text-white">
                            <input type="radio" name="type" value="{{ $value }}" class="sr-only" @checked($currentType === $value)>
                            <i data-lucide="{{ $typeIcons[$value] ?? 'calendar-days' }}" class="size-4"></i> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="date">Jour</label>
                    <input type="date" id="date" name="date" value="{{ old('date', $date) }}" min="{{ now()->toDateString() }}" required data-date-reload>
                </div>
                <div>
                    <label for="time">Heure de début</label>
                    <input type="time" id="time" name="time" value="{{ old('time', $appointment->hour()) }}" step="300" required>
                </div>
                <div>
                    <label for="duration">Durée</label>
                    <select id="duration" name="duration">
                        @foreach (collect(\App\Models\Appointment::DURATIONS)->push($currentDuration)->unique()->sort() as $minutes)
                            <option value="{{ $minutes }}" @selected($currentDuration === (int) $minutes)>{{ $minutes < 60 ? "$minutes min" : intdiv($minutes, 60) . ' h' . ($minutes % 60 ? ' ' . $minutes % 60 : '') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Ce qui est déjà pris ce jour-là --}}
            <div class="rounded-2xl bg-white/60 p-4">
                <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Déjà prévu le {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l d F') }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @forelse ($dayAppointments as $other)
                        <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 shadow-sm">{{ $other->hour() }}–{{ $other->endHour() }} · {{ $other->typeLabel() }} · {{ $other->patient->user->name }}</span>
                    @empty
                        <span class="text-sm text-slate-500">Rien, la journée est libre.</span>
                    @endforelse
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="reason">Motif (visible dans l’agenda)</label>
                    <input id="reason" name="reason" value="{{ old('reason', $appointment->reason) }}" placeholder="Ex. Contrôle après opération">
                </div>
                <div>
                    <label for="message">Message au patient (facultatif)</label>
                    <input id="message" name="message" value="{{ old('message') }}" placeholder="Ex. Venez à jeun">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-white pt-4">
                <button type="submit" class="btn btn-primary"><i data-lucide="calendar-check" class="size-4"></i> {{ $isNew ? 'Ajouter le rendez-vous' : 'Enregistrer les changements' }}</button>
                <a href="{{ route('doctor.appointment.index') }}" class="btn btn-ghost">Retour</a>
            </div>
        </form>

        @unless ($isNew)
            <form method="POST" action="{{ route('doctor.appointment.destroy', $appointment) }}" class="text-right">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs font-bold text-rose-600 hover:underline" onclick="return confirm('Supprimer définitivement ce rendez-vous ?')">Supprimer ce rendez-vous</button>
            </form>
        @endunless
    </div>
@endsection
