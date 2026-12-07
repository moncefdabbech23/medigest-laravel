<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
class Appointment extends Model
{
    // Les 4 statuts possibles
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';
    public const DONE = 'done';
    // Libellés affichés en français
    public const LABELS = [
        'pending' => 'En attente',
        'confirmed' => 'Confirmé',
        'cancelled' => 'Annulé',
        'done' => 'Terminé',
    ];
    // Types de rendez-vous (colonne « type ») et leurs libellés
    public const TYPES = [
        'consultation' => 'Consultation',
        'controle' => 'Contrôle',
        'suivi' => 'Suivi',
        'operation' => 'Opération',
        'urgence' => 'Urgence',
        'teleconsultation' => 'Téléconsultation',
    ];
    // Durées proposées (minutes)
    public const DURATIONS = [15, 20, 30, 45, 60, 90, 120, 180];

    protected $fillable = ['patient_id', 'doctor_id', 'date', 'time', 'type', 'duration', 'reason', 'status'];
    protected $casts = [
        'date' => 'date',
    ];
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
    // Un rendez-vous terminé a UNE consultation (étape B4)
    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }
    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }
    // Heure au format 09:30 (la base renvoie 09:30:00)
    public function hour(): string
    {
        return substr($this->time, 0, 5);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type ?? 'consultation'] ?? ucfirst((string) $this->type);
    }

    // Heure de fin au format 10:30 (heure + durée)
    public function endHour(): string
    {
        return \Illuminate\Support\Carbon::createFromFormat('H:i', $this->hour())
            ->addMinutes($this->duration ?: 30)->format('H:i');
    }

    // Durée lisible : 30 min, 1 h, 1 h 30
    public function durationLabel(): string
    {
        $m = $this->duration ?: 30;
        return $m < 60 ? "$m min" : intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) : '');
    }
}
