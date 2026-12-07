{{-- resources/views/consultations/create.blade.php
     Étape 1 du médecin après le rendez-vous : diagnostic + ordonnance + analyses + radios en une fois.
     Tout reste modifiable ensuite dans « Consultations » (consultations/edit). --}}
@extends('layouts.admin')
@section('title', 'Consultation')
@section('content')
    @php($patient = $appointment->patient)

    <div class="glass-dark relative mb-5 overflow-hidden rounded-[2rem] p-6">
        <video class="absolute inset-0 size-full object-cover opacity-25" src="{{ asset('videos/ecg.mp4') }}" autoplay muted loop playsinline></video>
        <div class="relative flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <span class="grid size-14 place-items-center rounded-2xl bg-[#fed7aa] text-xl font-bold text-[#7c2d12]">{{ mb_strtoupper(mb_substr($patient->user->name, 0, 1)) }}</span>
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-[#bfdbfe]">Nouvelle consultation</p>
                    <h1 class="!text-white">{{ $patient->user->name }}</h1>
                    <p class="text-sm text-white/60">{{ $appointment->date->format('d/m/Y') }} à {{ $appointment->hour() }}{{ $appointment->reason ? ' · ' . $appointment->reason : '' }}</p>
                </div>
            </div>
            <a href="{{ route('doctor.patient.record', $patient) }}" class="btn btn-light"><i data-lucide="folder-heart" class="size-4"></i> Dossier</a>
        </div>
        @if ($patient->allergies)
            <p class="relative mt-4 inline-flex rounded-full bg-rose-400/20 px-3 py-1 text-xs font-bold text-rose-200">⚠ Allergies : {{ $patient->allergies }}</p>
        @endif
    </div>

    <x-form.errors class="mb-4" />

    <form method="POST" action="{{ route('doctor.consultation.store', $appointment) }}" class="space-y-4">
        @csrf
        <div class="glass grid gap-4 rounded-[2rem] p-6 md:grid-cols-2">
            <x-form.textarea name="diagnosis" label="Diagnostic" rows="3" />
            <x-form.textarea name="notes" label="Notes et conseils" rows="3" />
        </div>

        <div class="glass rounded-[2rem] p-6">
            @include('consultations._items', ['items' => []])
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            @foreach (['lab_tests' => ['Analyses demandées', 'flask-conical', 'Ex. Glycémie à jeun'], 'radiologies' => ['Radios demandées', 'scan', 'Ex. Radiographie thoracique']] as $field => [$title, $icon, $placeholder])
                <div class="glass rounded-[2rem] p-6" data-repeater>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="flex items-center gap-2 text-lg font-bold"><i data-lucide="{{ $icon }}" class="size-5 text-[#2563eb]"></i> {{ $title }}</h2>
                        <button type="button" class="btn btn-ghost !py-2 text-xs" data-add-row><i data-lucide="plus" class="size-4"></i> Ajouter</button>
                    </div>
                    <div class="mt-3 space-y-2" data-rows>
                        @foreach (old($field, ['']) as $value)
                            <div class="flex gap-2" data-row>
                                <input name="{{ $field }}[]" placeholder="{{ $placeholder }}" value="{{ $value }}" aria-label="{{ $title }}">
                                <button type="button" class="grid size-10 shrink-0 place-items-center rounded-full text-slate-400 hover:bg-rose-50 hover:text-rose-600" data-remove-row aria-label="Retirer"><i data-lucide="x" class="size-4"></i></button>
                            </div>
                        @endforeach
                    </div>
                    <template>
                        <div class="flex gap-2" data-row>
                            <input name="{{ $field }}[]" placeholder="{{ $placeholder }}" aria-label="{{ $title }}">
                            <button type="button" class="grid size-10 shrink-0 place-items-center rounded-full text-slate-400 hover:bg-rose-50 hover:text-rose-600" data-remove-row aria-label="Retirer"><i data-lucide="x" class="size-4"></i></button>
                        </div>
                    </template>
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn btn-primary"><i data-lucide="check" class="size-4"></i> Enregistrer la consultation</button>
            <a href="{{ route('doctor.appointment.index') }}" class="btn btn-ghost">Retour</a>
        </div>
    </form>
@endsection
