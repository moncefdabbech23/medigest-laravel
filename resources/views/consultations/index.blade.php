{{-- resources/views/consultations/index.blade.php : toutes les consultations du médecin --}}
@extends('layouts.admin')
@section('title', 'Consultations')
@section('content')
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1>Consultations</h1>
            <p class="text-sm text-slate-500">Ordonnances, analyses et radios de vos patients. Une consultation se crée depuis un rendez-vous accepté (« Commencer »).</p>
        </div>
        <a href="{{ route('doctor.appointment.index') }}" class="btn btn-primary"><i data-lucide="calendar-days" class="size-4"></i> Mes rendez-vous</a>
    </div>

    {{-- Rendez-vous acceptés sans consultation : bouton « Commencer » --}}
    <div class="glass-dark mb-5 rounded-[2rem] p-6">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold">À consulter</h2>
            <span class="grid size-8 place-items-center rounded-full bg-[#fb923c] text-sm font-bold text-white">{{ $toConsult->count() }}</span>
        </div>
        <p class="mt-1 text-sm text-white/60">Rendez-vous acceptés : commencez la consultation pour créer l’ordonnance, les analyses et les radios.</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($toConsult as $appointment)
                <div class="rounded-2xl bg-white/10 p-4">
                    <p class="font-bold">{{ $appointment->patient->user->name }}</p>
                    <p class="text-xs text-white/60">{{ $appointment->date->isToday() ? 'Aujourd’hui' : ucfirst($appointment->date->translatedFormat('l d/m')) }} à {{ $appointment->hour() }}{{ $appointment->reason ? ' · ' . $appointment->reason : '' }}</p>
                    <a href="{{ route('doctor.consultation.create', $appointment) }}" class="btn btn-accent mt-3 w-full !py-2 text-xs"><i data-lucide="stethoscope" class="size-4"></i> Commencer la consultation</a>
                </div>
            @empty
                <p class="text-sm text-white/60 sm:col-span-2 lg:col-span-3">Aucun rendez-vous accepté en attente de consultation.</p>
            @endforelse
        </div>
    </div>

    <div class="glass overflow-x-auto rounded-[2rem] p-5">
        <table class="w-full text-left text-sm">
            <thead>
                <tr><th>Date</th><th>Patient</th><th>Diagnostic</th><th>Ordonnance</th><th>Analyses</th><th>Radios</th><th class="text-right">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($consultations as $consultation)
                    @php($appointment = $consultation->appointment)
                    <tr>
                        <td class="whitespace-nowrap font-semibold">{{ $appointment->date->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap">{{ $appointment->patient->user->name }}</td>
                        <td class="max-w-56 truncate text-slate-600">{{ $consultation->diagnosis }}</td>
                        <td>
                            @if ($consultation->prescription)
                                <span class="rounded-full bg-[#dbeafe] px-2.5 py-1 text-xs font-bold text-[#1d4ed8]">{{ $consultation->prescription->medications->count() }} médicament(s)</span>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        <td>{{ $consultation->lab_tests_count }}</td>
                        <td>{{ $consultation->radiologies_count }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('doctor.consultation.edit', $consultation) }}" class="btn btn-primary">Gérer</a>
                            @if ($consultation->prescription)
                                <a href="{{ route('prescription.show', $consultation->prescription) }}" target="_blank" class="btn btn-ghost">Imprimer</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-6 text-center text-slate-500">Aucune consultation pour le moment.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $consultations->links() }}</div>
@endsection
