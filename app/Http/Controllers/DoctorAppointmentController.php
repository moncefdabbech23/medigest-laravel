<?php
namespace App\Http\Controllers;
use App\Models\Appointment;
use App\Models\UserNotification;
use App\Services\SlotService;
use Illuminate\Http\Request;
class DoctorAppointmentController extends Controller
{
    // /doctor/appointments : les rendez-vous du médecin connecté
    public function index(Request $request)
    {
        $doctor = $request->user()->doctor;
        $base = $doctor->appointments()->with('patient.user');
        $pending = (clone $base)->where('status', Appointment::PENDING)
            ->whereDate('date', '>=', today())->orderBy('date')->orderBy('time')->get();
        $today = (clone $base)->whereDate('date', today())
            ->where('status', Appointment::CONFIRMED)->orderBy('time')->get();
        $week = (clone $base)->whereBetween('date', [today()->addDay(), today()->addDays(7)])
            ->where('status', Appointment::CONFIRMED)->orderBy('date')->orderBy('time')->get();
        return view('doctors.appointments.index', compact('doctor', 'pending', 'today', 'week'));
    }

    // PATCH /doctor/appointments/{appointment}/status : accepter, refuser, ou annuler un rendez-vous déjà accepté
    public function updateStatus(Request $request, Appointment $appointment)
    {
        $this->authorizeDoctor($appointment);
        $this->ensureOpen($appointment);
        $data = $request->validate([
            'status' => 'required|in:confirmed,cancelled',
            'message' => 'nullable|max:255',   // motif facultatif envoyé au patient
        ]);
        $wasConfirmed = $appointment->status === Appointment::CONFIRMED;
        $appointment->update(['status' => $data['status']]);

        $when = $appointment->date->format('d/m/Y') . ' à ' . $appointment->hour();
        $message = match (true) {
            $data['status'] === Appointment::CONFIRMED => "Votre rendez-vous du $when est confirmé.",
            $wasConfirmed => "Votre rendez-vous du $when a été annulé par le médecin.",
            default => "Votre demande de rendez-vous du $when a été refusée par le médecin.",
        };
        if (! empty($data['message'])) {
            $message .= ' Motif : ' . $data['message'];
        }
        UserNotification::send($appointment->patient->user_id, $message);

        $flash = match (true) {
            $data['status'] === Appointment::CONFIRMED => 'Rendez-vous confirmé.',
            $wasConfirmed => 'Rendez-vous annulé, le patient est prévenu.',
            default => 'Demande refusée.',
        };
        return back()->with('success', $flash);
    }

    // GET /doctor/appointments/create : le médecin ajoute un rendez-vous pour un patient
    public function create(Request $request)
    {
        $appointment = new Appointment([
            'date' => $request->query('date', today()->toDateString()),
            'time' => '09:00',
            'type' => 'consultation',
            'duration' => 30,
            'status' => Appointment::CONFIRMED,
        ]);
        return view('doctors.appointments.form', $this->formData($request, $appointment));
    }

    // POST /doctor/appointments
    public function store(Request $request, SlotService $slotService)
    {
        $doctor = $request->user()->doctor;
        $data = $this->validateForm($request, withPatient: true);
        if (! $slotService->isRangeFree($doctor, $data['date'], $data['time'], $data['duration'])) {
            return back()->withErrors(['time' => 'Ce créneau chevauche un autre rendez-vous.'])->withInput();
        }
        $appointment = $doctor->appointments()->create(collect($data)->except('message')->all() + ['status' => Appointment::CONFIRMED]);
        UserNotification::send($appointment->patient->user_id,
            'Votre médecin vous a donné un rendez-vous (' . $appointment->typeLabel() . ') le ' . $appointment->date->format('d/m/Y') . ' à ' . $appointment->hour() . ', durée ' . $appointment->durationLabel() . '.'
            . (! empty($data['message']) ? ' ' . $data['message'] : ''));
        return to_route('doctor.appointment.index')->with('success', 'Rendez-vous ajouté, le patient est prévenu.');
    }

    // GET /doctor/appointments/{appointment}/reschedule : modifier jour, heure, type, durée (avancer / reporter)
    public function editSchedule(Request $request, Appointment $appointment)
    {
        $this->authorizeDoctor($appointment);
        $this->ensureOpen($appointment);
        $appointment->load('patient.user');
        return view('doctors.appointments.form', $this->formData($request, $appointment));
    }

    // PATCH /doctor/appointments/{appointment}/reschedule
    public function reschedule(Request $request, Appointment $appointment, SlotService $slotService)
    {
        $this->authorizeDoctor($appointment);
        $this->ensureOpen($appointment);
        $data = $this->validateForm($request, withPatient: false);
        if (! $slotService->isRangeFree($appointment->doctor, $data['date'], $data['time'], $data['duration'], $appointment->id)) {
            return back()->withErrors(['time' => 'Ce créneau chevauche un autre rendez-vous.'])->withInput();
        }
        $old = $appointment->date->format('d/m/Y') . ' à ' . $appointment->hour();
        $appointment->update(collect($data)->except('message')->all() + ['status' => Appointment::CONFIRMED]);
        $message = "Votre rendez-vous du $old a été modifié : " . $appointment->typeLabel() . ' le ' . $appointment->date->format('d/m/Y') . ' à ' . $appointment->hour() . ' (' . $appointment->durationLabel() . ').';
        if (! empty($data['message'])) {
            $message .= ' Motif : ' . $data['message'];
        }
        UserNotification::send($appointment->patient->user_id, $message);
        return to_route('doctor.appointment.index')->with('success', 'Rendez-vous modifié, le patient est prévenu.');
    }

    // DELETE /doctor/appointments/{appointment} : supprimer (la consultation liée part avec)
    public function destroy(Appointment $appointment)
    {
        $this->authorizeDoctor($appointment);
        $appointment->delete();   // cascade : consultation, ordonnance, analyses, radios
        return to_route('doctor.appointment.index')->with('success', 'Rendez-vous supprimé.');
    }

    // ---------- Outils du formulaire ----------
    private function formData(Request $request, Appointment $appointment): array
    {
        $doctor = $request->user()->doctor;
        $date = $request->query('date', $appointment->date?->toDateString() ?? today()->toDateString());
        $dayAppointments = $doctor->appointments()->with('patient.user')
            ->whereDate('date', $date)
            ->where('status', '!=', Appointment::CANCELLED)
            ->when($appointment->exists, fn ($q) => $q->where('id', '!=', $appointment->id))
            ->orderBy('time')->get();
        $patients = $appointment->exists ? collect() : \App\Models\Patient::with('user')->get()->sortBy('user.name');
        return compact('appointment', 'date', 'dayAppointments', 'patients');
    }

    private function validateForm(Request $request, bool $withPatient): array
    {
        return $request->validate(($withPatient ? ['patient_id' => 'required|exists:patients,id'] : []) + [
            'type' => 'required|in:' . implode(',', array_keys(Appointment::TYPES)),
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i',
            'duration' => 'required|integer|min:5|max:480',
            'reason' => 'nullable|max:255',
            'message' => 'nullable|max:255',
        ]);
    }

    // Sécurité : un médecin ne touche qu'à SES rendez-vous
    private function authorizeDoctor(Appointment $appointment): void
    {
        abort_unless($appointment->doctor()->is(auth()->user()->doctor), 403);
    }

    // Un rendez-vous terminé ou annulé ne se modifie plus
    private function ensureOpen(Appointment $appointment): void
    {
        abort_unless(in_array($appointment->status, [Appointment::PENDING, Appointment::CONFIRMED]), 403,
            'Ce rendez-vous ne peut plus être modifié.');
    }
}
