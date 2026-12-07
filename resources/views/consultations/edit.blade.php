{{-- resources/views/consultations/edit.blade.php
     CRUD du médecin sur une consultation : diagnostic, ordonnance (créer / modifier / supprimer),
     analyses et radios (ajouter / modifier + résultat / supprimer). --}}
@extends('layouts.admin')
@section('title', 'Consultation')
@section('content')
    @php
        $appointment = $consultation->appointment;
        $patient = $appointment->patient;
        $items = $consultation->prescription
            ? $consultation->prescription->medications->map(fn ($m) => [
                'medication_id' => $m->id,
                'dosage' => $m->pivot->dosage,
                'frequency' => $m->pivot->frequency,
                'duration' => $m->pivot->duration,
            ])->all()
            : [];
        $iconBtn = 'grid size-9 place-items-center rounded-full text-slate-400 hover:bg-rose-50 hover:text-rose-600';
    @endphp

    {{-- En-tête patient --}}
    <div class="glass-dark relative mb-5 overflow-hidden rounded-[2rem] p-6">
        <video class="absolute inset-0 size-full object-cover opacity-25" src="{{ asset('videos/ecg.mp4') }}" autoplay muted loop playsinline></video>
        <div class="relative flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <span class="grid size-14 place-items-center rounded-2xl bg-[#fed7aa] text-xl font-bold text-[#7c2d12]">{{ mb_strtoupper(mb_substr($patient->user->name, 0, 1)) }}</span>
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-[#bfdbfe]">Consultation du {{ $appointment->date->format('d/m/Y') }}</p>
                    <h1 class="!text-white">{{ $patient->user->name }}</h1>
                    <p class="text-sm text-white/60">{{ $appointment->reason ?: 'Consultation' }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('doctor.patient.record', $patient) }}" class="btn btn-light"><i data-lucide="folder-heart" class="size-4"></i> Dossier</a>
                <a href="{{ route('doctor.consultation.index') }}" class="btn btn-light"><i data-lucide="arrow-left" class="size-4"></i> Consultations</a>
            </div>
        </div>
        @if ($patient->allergies)
            <p class="relative mt-4 inline-flex rounded-full bg-rose-400/20 px-3 py-1 text-xs font-bold text-rose-200">⚠ Allergies : {{ $patient->allergies }}</p>
        @endif
    </div>

    <x-form.errors class="mb-4" />

    {{-- 1. Diagnostic + ordonnance --}}
    <form method="POST" action="{{ route('doctor.consultation.update', $consultation) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="glass grid gap-4 rounded-[2rem] p-6 md:grid-cols-2">
            <x-form.textarea name="diagnosis" label="Diagnostic" rows="3" :value="$consultation->diagnosis" />
            <x-form.textarea name="notes" label="Notes et conseils" rows="3" :value="$consultation->notes" />
        </div>
        <div class="glass rounded-[2rem] p-6">
            @include('consultations._items', ['items' => $items])
            <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-white pt-4">
                <button type="submit" class="btn btn-primary"><i data-lucide="check" class="size-4"></i> Enregistrer diagnostic et ordonnance</button>
                @if ($consultation->prescription)
                    <a href="{{ route('prescription.show', $consultation->prescription) }}" target="_blank" class="btn btn-ghost"><i data-lucide="printer" class="size-4"></i> Voir / imprimer</a>
                @endif
            </div>
        </div>
    </form>
    @if ($consultation->prescription)
        <form method="POST" action="{{ route('doctor.prescription.destroy', $consultation) }}" class="mt-2 text-right">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-xs font-bold text-rose-600 hover:underline" onclick="return confirm('Supprimer toute l’ordonnance ?')">Supprimer l’ordonnance</button>
        </form>
    @endif

    {{-- 2. Analyses et radios --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        {{-- Analyses --}}
        <section class="glass rounded-[2rem] p-6">
            <h2 class="flex items-center gap-2 text-lg font-bold"><i data-lucide="flask-conical" class="size-5 text-[#2563eb]"></i> Analyses <span class="text-sm font-semibold text-slate-400">({{ $consultation->labTests->count() }})</span></h2>

            <div class="mt-4 space-y-3">
                @forelse ($consultation->labTests as $test)
                    <article class="rounded-2xl bg-white/70 p-4">
                        <form method="POST" action="{{ route('doctor.lab-test.update', $test) }}" enctype="multipart/form-data" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <div class="flex items-center gap-2">
                                <input name="type" value="{{ $test->type }}" class="!font-bold" aria-label="Analyse">
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold {{ ($test->result || $test->result_file) ? 'bg-emerald-100 text-emerald-700' : 'bg-[#fed7aa] text-[#7c2d12]' }}">{{ ($test->result || $test->result_file) ? 'Résultat' : 'En attente' }}</span>
                            </div>
                            <input name="result" value="{{ $test->result }}" placeholder="Résultat (ex. Normale, 0,92 g/L)" aria-label="Résultat">
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="file" name="result_file" accept="application/pdf" class="!w-auto flex-1 text-xs" aria-label="PDF du résultat">
                                @if ($test->result_file)
                                    <a href="{{ asset('storage/' . $test->result_file) }}" target="_blank" class="text-xs font-bold text-[#2563eb] hover:underline">Ouvrir le PDF</a>
                                @endif
                            </div>
                            <button type="submit" class="btn btn-primary !py-2 text-xs">Enregistrer</button>
                        </form>
                        <form method="POST" action="{{ route('doctor.lab-test.destroy', $test) }}" class="-mt-9 flex justify-end">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="{{ $iconBtn }}" title="Supprimer l’analyse" aria-label="Supprimer l’analyse" onclick="return confirm('Supprimer cette analyse ?')"><i data-lucide="trash-2" class="size-4"></i></button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-2xl bg-white/70 p-4 text-sm text-slate-500">Aucune analyse demandée.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('doctor.lab-test.store', $consultation) }}" class="mt-4 flex gap-2 border-t border-white pt-4">
                @csrf
                <input name="type" placeholder="Nouvelle analyse (ex. NFS)" required aria-label="Nouvelle analyse">
                <button type="submit" class="btn btn-accent shrink-0 !py-2"><i data-lucide="plus" class="size-4"></i> Ajouter</button>
            </form>
        </section>

        {{-- Radios --}}
        <section class="glass rounded-[2rem] p-6">
            <h2 class="flex items-center gap-2 text-lg font-bold"><i data-lucide="scan" class="size-5 text-[#2563eb]"></i> Radios <span class="text-sm font-semibold text-slate-400">({{ $consultation->radiologies->count() }})</span></h2>

            <div class="mt-4 space-y-3">
                @forelse ($consultation->radiologies as $radiology)
                    <article class="rounded-2xl bg-white/70 p-4">
                        <form method="POST" action="{{ route('doctor.radiology.update', $radiology) }}" enctype="multipart/form-data" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <div class="flex items-center gap-2">
                                <input name="type" value="{{ $radiology->type }}" class="!font-bold" aria-label="Radio">
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-bold {{ ($radiology->report || $radiology->image) ? 'bg-emerald-100 text-emerald-700' : 'bg-[#fed7aa] text-[#7c2d12]' }}">{{ ($radiology->report || $radiology->image) ? 'Compte rendu' : 'En attente' }}</span>
                            </div>
                            <textarea name="report" rows="2" placeholder="Compte rendu" aria-label="Compte rendu">{{ $radiology->report }}</textarea>
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="file" name="image" accept="image/*" class="!w-auto flex-1 text-xs" aria-label="Image de la radio">
                                @if ($radiology->image)
                                    <a href="{{ asset('storage/' . $radiology->image) }}" target="_blank"><img src="{{ asset('storage/' . $radiology->image) }}" alt="{{ $radiology->type }}" class="size-12 rounded-xl object-cover"></a>
                                @endif
                            </div>
                            <button type="submit" class="btn btn-primary !py-2 text-xs">Enregistrer</button>
                        </form>
                        <form method="POST" action="{{ route('doctor.radiology.destroy', $radiology) }}" class="-mt-9 flex justify-end">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="{{ $iconBtn }}" title="Supprimer la radio" aria-label="Supprimer la radio" onclick="return confirm('Supprimer cette radio ?')"><i data-lucide="trash-2" class="size-4"></i></button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-2xl bg-white/70 p-4 text-sm text-slate-500">Aucune radio demandée.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('doctor.radiology.store', $consultation) }}" class="mt-4 flex gap-2 border-t border-white pt-4">
                @csrf
                <input name="type" placeholder="Nouvelle radio (ex. Échographie)" required aria-label="Nouvelle radio">
                <button type="submit" class="btn btn-accent shrink-0 !py-2"><i data-lucide="plus" class="size-4"></i> Ajouter</button>
            </form>
        </section>
    </div>
@endsection
