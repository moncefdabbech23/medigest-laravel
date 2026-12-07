<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Doctor;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Prescription;

class DashboardController extends Controller
{
    public function index()
    {
        // --- Chiffres clés ---
        $stats = [
            'patients' => Patient::count(),
            'patientsMonth' => Patient::whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)->count(),
            'doctors' => Doctor::where('is_validated', true)->count(),
            'appointmentsMonth' => Appointment::whereYear('date', now()->year)
                ->whereMonth('date', now()->month)->count(),
            'pendingDoctors' => Doctor::where('is_validated', false)->count(),
            'consultations' => Consultation::count(),
            'prescriptions' => Prescription::count(),
            'labTests' => LabTest::count(),
        ];

        // --- Rendez-vous par statut (en attente, confirmé, annulé, terminé) ---
        $byStatus = Appointment::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Taux de confirmation : confirmés + terminés / total (sans les annulés)
        $totalActive = max(1, $byStatus->except('cancelled')->sum());
        $confirmRate = (int) round((($byStatus['confirmed'] ?? 0) + ($byStatus['done'] ?? 0)) / $totalActive * 100);

        // --- Rendez-vous des 6 derniers mois (graphique « Mois ») ---
        $start = now()->subMonths(5)->startOfMonth();
        $perMonth = Appointment::where('date', '>=', $start)->get()
            ->groupBy(fn ($a) => $a->date->format('Y-m'))
            ->map->count();

        $months = collect(range(0, 5))->map(function ($i) use ($start, $perMonth) {
            $month = $start->copy()->addMonths($i);
            return [
                'label' => ucfirst($month->translatedFormat('M')),
                'total' => $perMonth[$month->format('Y-m')] ?? 0,
            ];
        });
        $maxMonth = max(1, $months->max('total'));   // évite une division par 0

        // --- Rendez-vous de la semaine (graphique « Semaine ») : lundi → dimanche ---
        $monday = now()->startOfWeek();
        $weekAppointments = Appointment::whereBetween('date', [$monday->toDateString(), $monday->copy()->addDays(6)->toDateString()])->get();
        $week = collect(range(0, 6))->map(function ($i) use ($monday, $weekAppointments) {
            $day = $monday->copy()->addDays($i);
            $ofDay = $weekAppointments->filter(fn ($a) => $a->date->isSameDay($day));
            return [
                'label' => ucfirst($day->translatedFormat('D')),
                'isToday' => $day->isToday(),
                'confirmed' => $ofDay->whereIn('status', ['confirmed', 'done'])->count(),
                'pending' => $ofDay->where('status', 'pending')->count(),
            ];
        });
        $maxWeek = max(1, $week->max(fn ($d) => max($d['confirmed'], $d['pending'])));
        $weekTotal = $weekAppointments->count();
        $weekCancelled = $weekAppointments->where('status', 'cancelled')->count();

        // --- Carte calendrier : rendez-vous d'hier à J+5 (la bande des jours les filtre par date) ---
        $calendarAppointments = Appointment::with(['patient.user', 'doctor.user'])
            ->whereBetween('date', [today()->subDay(), today()->addDays(5)])
            ->orderBy('date')
            ->orderBy('time')
            ->get();
        $todayAppointments = $calendarAppointments->filter(fn ($a) => $a->date->isToday());

        // --- Médecins les plus demandés (avatars de la carte principale) ---
        $topDoctors = Doctor::with(['user', 'specialty'])
            ->withCount('appointments')
            ->orderByDesc('appointments_count')
            ->take(5)
            ->get();

        // --- Derniers rendez-vous ---
        $latestAppointments = Appointment::with(['patient.user', 'doctor.user'])
            ->latest()
            ->take(6)
            ->get();

        // --- Notifications de l'administrateur ---
        $notifications = auth()->user()->userNotifications()->latest()->take(4)->get();

        return view('admin.dashboard', compact(
            'stats', 'byStatus', 'confirmRate', 'months', 'maxMonth', 'week', 'maxWeek', 'weekTotal', 'weekCancelled',
            'todayAppointments', 'calendarAppointments', 'topDoctors', 'latestAppointments', 'notifications'
        ));
    }
}
