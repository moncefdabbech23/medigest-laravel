{{-- resources/views/doctors/appointments/reschedule.blade.php
     Le médecin avance ou reporte un rendez-vous (même déjà accepté) : le patient est prévenu par notification. --}}
@extends('layouts.admin')
@section('title', 'Déplacer le rendez-vous')
@section('content')
    <div class="mx-auto max-w-3xl space-y-4">
        <div class="glass-dark rounded-[2rem] p-6">
            <p class="text-xs font-bold uppercase tracking-widest text-[#bfdbfe]">Déplacer le rendez-vous</p>
            <h1 class="mt-1 !text-white">{{ $appointment->patient->user->name }}</h1>
            <p class="text-sm text-white/60">Actuellement le {{ $appointment->date->format('d/m/Y') }} à {{ $appointment->hour() }} · {{ $appointment->statusLabel() }}</p>
        </div>

        {{-- 1. Choisir le jour --}}
        <form method="GET" action="{{ route('doctor.appointment.reschedule', $appointment) }}" class="glass flex flex-wrap items-end gap-3 rounded-[2rem] p-5">
            <div class="flex-1">
                <label for="day">Nouveau jour (plus tôt pour avancer, plus tard pour reporter)</label>
                <input type="date" id="day" name="date" value="{{ $date }}" min="{{ now()->toDateString() }}">
            </div>
            <button type="submit" class="btn btn-primary">Voir les créneaux</button>
        </form>

        {{-- 2. Choisir l'heure --}}
        <form method="POST" action="{{ route('doctor.appointment.reschedule.update', $appointment) }}" class="glass space-y-4 rounded-[2rem] p-6">
            @csrf
            @method('PATCH')
            <input type="hidden" name="date" value="{{ $date }}">
            <x-form.errors />
            <p class="font-bold">Créneaux du {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l d F') }}</p>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                @forelse ($slots as $slot)
                    <label class="slot !mb-0 cursor-pointer has-[:checked]:!bg-[#0b2a5b] has-[:checked]:!text-white {{ $slot['free'] ? '' : 'pointer-events-none opacity-40 line-through' }}">
                        <input type="radio" name="time" value="{{ $slot['time'] }}" class="sr-only" @disabled(! $slot['free']) @checked(old('time') === $slot['time'])>
                        {{ $slot['time'] }}
                    </label>
                @empty
                    <p class="col-span-full text-sm text-slate-500">Pas de consultation ce jour-là (voir « Mes horaires »).</p>
                @endforelse
            </div>
            <div>
                <label for="message">Message au patient (facultatif)</label>
                <input id="message" name="message" value="{{ old('message') }}" placeholder="Ex. Urgence au cabinet, merci de votre compréhension">
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-primary"><i data-lucide="calendar-check" class="size-4"></i> Confirmer le nouveau créneau</button>
                <a href="{{ route('doctor.appointment.index') }}" class="btn btn-ghost">Retour</a>
            </div>
        </form>
    </div>
@endsection
