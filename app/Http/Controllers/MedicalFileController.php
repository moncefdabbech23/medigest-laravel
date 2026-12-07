<?php
namespace App\Http\Controllers;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\LabTest;
use App\Models\Radiology;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class MedicalFileController extends Controller
{
    // ===================== Analyses =====================

    // POST /doctor/consultations/{consultation}/lab-tests : demander une nouvelle analyse
    public function storeLabTest(Request $request, Consultation $consultation)
    {
        $this->authorizeDoctor($consultation->appointment);
        $data = $request->validate(['type' => 'required|string|max:150']);
        $consultation->labTests()->create($data + ['patient_id' => $consultation->appointment->patient_id]);
        UserNotification::send($consultation->appointment->patient->user_id, 'Votre médecin vous a prescrit une analyse : « ' . $data['type'] . ' ».');
        return back()->with('success', 'Analyse ajoutée.');
    }

    // PATCH /doctor/lab-tests/{labTest} : résultat d'analyse (texte + PDF)
    public function updateLabTest(Request $request, LabTest $labTest)
    {
        $this->authorizeDoctor($labTest->consultation->appointment);
        $data = $request->validate([
            'type' => 'sometimes|required|string|max:150',
            'result' => 'nullable|max:1000',
            'result_file' => 'nullable|file|mimes:pdf|max:5120',   // PDF de 5 Mo maximum
        ]);
        unset($data['result_file']);   // on ne touche au fichier que si un nouveau est envoyé
        if ($request->hasFile('result_file')) {
            if ($labTest->result_file) {
                Storage::disk('public')->delete($labTest->result_file);   // supprimer l'ancien
            }
            $data['result_file'] = $request->file('result_file')->store('lab-tests', 'public');
        }
        $labTest->update($data);
        if ($labTest->result || $labTest->result_file) {
            UserNotification::send($labTest->patient->user_id, 'Le résultat de votre analyse « ' . $labTest->type . ' » est disponible.');
        }
        return back()->with('success', 'Analyse enregistrée.');
    }

    // DELETE /doctor/lab-tests/{labTest}
    public function destroyLabTest(LabTest $labTest)
    {
        $this->authorizeDoctor($labTest->consultation->appointment);
        if ($labTest->result_file) {
            Storage::disk('public')->delete($labTest->result_file);
        }
        $labTest->delete();
        return back()->with('success', 'Analyse supprimée.');
    }

    // ===================== Radios =====================

    // POST /doctor/consultations/{consultation}/radiologies : demander une nouvelle radio
    public function storeRadiology(Request $request, Consultation $consultation)
    {
        $this->authorizeDoctor($consultation->appointment);
        $data = $request->validate(['type' => 'required|string|max:150']);
        $consultation->radiologies()->create($data + ['patient_id' => $consultation->appointment->patient_id]);
        UserNotification::send($consultation->appointment->patient->user_id, 'Votre médecin vous a prescrit une radio : « ' . $data['type'] . ' ».');
        return back()->with('success', 'Radio ajoutée.');
    }

    // PATCH /doctor/radiologies/{radiology} : compte rendu + image
    public function updateRadiology(Request $request, Radiology $radiology)
    {
        $this->authorizeDoctor($radiology->consultation->appointment);
        $data = $request->validate([
            'type' => 'sometimes|required|string|max:150',
            'report' => 'nullable|max:2000',
            'image' => 'nullable|image|max:2048',   // jpg, png, webp... 2 Mo maximum
        ]);
        unset($data['image']);
        if ($request->hasFile('image')) {
            if ($radiology->image) {
                Storage::disk('public')->delete($radiology->image);
            }
            $data['image'] = $request->file('image')->store('radiologies', 'public');
        }
        $radiology->update($data);
        if ($radiology->report || $radiology->image) {
            UserNotification::send($radiology->patient->user_id, 'Votre radio « ' . $radiology->type . ' » est disponible.');
        }
        return back()->with('success', 'Radio enregistrée.');
    }

    // DELETE /doctor/radiologies/{radiology}
    public function destroyRadiology(Radiology $radiology)
    {
        $this->authorizeDoctor($radiology->consultation->appointment);
        if ($radiology->image) {
            Storage::disk('public')->delete($radiology->image);
        }
        $radiology->delete();
        return back()->with('success', 'Radio supprimée.');
    }

    // Seul le médecin de la consultation peut toucher à ses examens
    private function authorizeDoctor(Appointment $appointment): void
    {
        abort_unless($appointment->doctor()->is(auth()->user()->doctor), 403);
    }
}
