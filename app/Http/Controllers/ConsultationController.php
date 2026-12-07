<?php
namespace App\Http\Controllers;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ConsultationController extends Controller
{
    // GET /doctor/consultations : toutes les consultations du médecin (ordonnances, analyses, radios)
    public function index(Request $request)
    {
        $consultations = Consultation::query()
            ->whereHas('appointment', fn ($q) => $q->where('doctor_id', $request->user()->doctor->id))
            ->with(['appointment.patient.user', 'prescription.medications'])
            ->withCount(['labTests', 'radiologies'])
            ->latest()
            ->paginate(10);
        // Rendez-vous acceptés qui n'ont pas encore de consultation : c'est d'ici qu'on la crée
        $toConsult = $request->user()->doctor->appointments()
            ->with('patient.user')
            ->where('status', Appointment::CONFIRMED)
            ->whereDoesntHave('consultation')
            ->orderBy('date')->orderBy('time')
            ->get();
        return view('consultations.index', compact('consultations', 'toConsult'));
    }

    // GET /doctor/appointments/{appointment}/consultation/create
    public function create(Appointment $appointment)
    {
        $this->authorizeDoctor($appointment);
        abort_unless(in_array($appointment->status, [Appointment::CONFIRMED, Appointment::DONE]), 403,
            'Acceptez d’abord le rendez-vous avant de commencer la consultation.');
        if ($appointment->consultation()->exists()) {
            return to_route('doctor.consultation.edit', $appointment->consultation)
                ->with('success', 'La consultation existe déjà : vous pouvez la modifier ici.');
        }
        $appointment->load('patient.user', 'doctor.user');
        $medications = Medication::orderBy('name')->get();
        return view('consultations.create', compact('appointment', 'medications'));
    }

    // POST : diagnostic + ordonnance + analyses + radios en une fois
    public function store(Request $request, Appointment $appointment)
    {
        $this->authorizeDoctor($appointment);
        abort_if($appointment->consultation()->exists(), 409, 'Consultation déjà enregistrée.');
        $data = $this->validateConsultation($request, withExams: true);
        if ($error = $this->allergyError($appointment->patient, $data['items'])) {
            return back()->withErrors(['items' => $error])->withInput();
        }
        DB::transaction(function () use ($data, $appointment) {
            $consultation = $appointment->consultation()->create([
                'diagnosis' => $data['diagnosis'],
                'notes' => $data['notes'] ?? null,
            ]);
            $this->savePrescription($consultation, $data['items']);
            foreach ($data['lab_tests'] as $type) {
                $consultation->labTests()->create(['patient_id' => $appointment->patient_id, 'type' => $type]);
            }
            foreach ($data['radiologies'] as $type) {
                $consultation->radiologies()->create(['patient_id' => $appointment->patient_id, 'type' => $type]);
            }
            $appointment->update(['status' => Appointment::DONE]);
        });
        UserNotification::send($appointment->patient->user_id, 'Votre dossier médical a été mis à jour par votre médecin.');
        return to_route('doctor.consultation.edit', $appointment->consultation)->with('success', 'Consultation enregistrée.');
    }

    // GET /doctor/consultations/{consultation}/edit : modifier diagnostic, ordonnance, analyses, radios
    public function edit(Consultation $consultation)
    {
        $this->authorizeDoctor($consultation->appointment);
        $consultation->load(['appointment.patient.user', 'prescription.medications', 'labTests', 'radiologies']);
        $medications = Medication::orderBy('name')->get();
        return view('consultations.edit', compact('consultation', 'medications'));
    }

    // PUT : diagnostic, notes et lignes de l'ordonnance (aucune ligne = ordonnance supprimée)
    public function update(Request $request, Consultation $consultation)
    {
        $appointment = $consultation->appointment;
        $this->authorizeDoctor($appointment);
        $data = $this->validateConsultation($request, withExams: false);
        if ($error = $this->allergyError($appointment->patient, $data['items'])) {
            return back()->withErrors(['items' => $error])->withInput();
        }
        DB::transaction(function () use ($data, $consultation) {
            $consultation->update(['diagnosis' => $data['diagnosis'], 'notes' => $data['notes'] ?? null]);
            $this->savePrescription($consultation, $data['items']);
        });
        UserNotification::send($appointment->patient->user_id, 'Votre médecin a mis à jour votre consultation du ' . $appointment->date->format('d/m/Y') . '.');
        return back()->with('success', 'Consultation mise à jour.');
    }

    // DELETE /doctor/consultations/{consultation}/prescription
    public function destroyPrescription(Consultation $consultation)
    {
        $this->authorizeDoctor($consultation->appointment);
        if ($consultation->prescription) {
            $consultation->prescription->medications()->detach();
            $consultation->prescription->delete();
        }
        return back()->with('success', 'Ordonnance supprimée.');
    }

    // ---------- Outils ----------
    private function validateConsultation(Request $request, bool $withExams): array
    {
        // Ignorer les lignes d'ordonnance et les examens laissés vides
        $request->merge([
            'items' => array_values(array_filter($request->input('items', []), fn ($i) => ! empty($i['medication_id']))),
            'lab_tests' => array_values(array_filter($request->input('lab_tests', []))),
            'radiologies' => array_values(array_filter($request->input('radiologies', []))),
        ]);
        $rules = [
            'diagnosis' => 'required|max:2000',
            'notes' => 'nullable|max:2000',
            'items' => 'array',
            'items.*.medication_id' => 'required|integer|distinct|exists:medications,id',
            'items.*.dosage' => 'required|max:100',
            'items.*.frequency' => 'required|max:100',
            'items.*.duration' => 'required|max:100',
        ];
        if ($withExams) {
            $rules += [
                'lab_tests' => 'array',
                'lab_tests.*' => 'string|max:150',
                'radiologies' => 'array',
                'radiologies.*' => 'string|max:150',
            ];
        }
        return $request->validate($rules) + ['items' => [], 'lab_tests' => [], 'radiologies' => []];
    }

    // Refuser un médicament auquel le patient est allergique
    private function allergyError(Patient $patient, array $items): ?string
    {
        $allergies = $patient->allergyList();
        $names = Medication::whereIn('id', collect($items)->pluck('medication_id'))->pluck('name');
        foreach ($names as $name) {
            foreach ($allergies as $allergy) {
                if (str_contains(mb_strtolower($name), $allergy)) {
                    return "Allergie du patient : « $allergy ». $name ne peut pas être prescrit.";
                }
            }
        }
        return null;
    }

    // Crée, met à jour ou supprime l'ordonnance selon les lignes reçues
    private function savePrescription(Consultation $consultation, array $items): void
    {
        $prescription = $consultation->prescription;
        if (empty($items)) {
            if ($prescription) {
                $prescription->medications()->detach();
                $prescription->delete();
            }
            return;
        }
        $prescription ??= $consultation->prescription()->create(['date' => today()]);
        $prescription->medications()->sync(
            collect($items)->mapWithKeys(fn ($item) => [
                $item['medication_id'] => [
                    'dosage' => $item['dosage'],
                    'frequency' => $item['frequency'],
                    'duration' => $item['duration'],
                ],
            ])->all()
        );
    }

    private function authorizeDoctor(Appointment $appointment): void
    {
        abort_unless($appointment->doctor()->is(auth()->user()->doctor), 403);
    }
}
