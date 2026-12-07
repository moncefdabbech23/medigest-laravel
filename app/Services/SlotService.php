<?php
namespace App\Services;
use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Support\Carbon;
// Calcule les créneaux d'un médecin pour un jour donné, à partir de ses disponibilités.
// Chaque rendez-vous occupe [heure, heure + durée[ : une opération de 1 h bloque deux créneaux de 30 min.
class SlotService
{
    /**
     * @return array<int, array{time: string, free: bool}>
     */
    public function slots(Doctor $doctor, string $date, ?int $ignoreAppointmentId = null): array
    {
        $day = Carbon::parse($date);
        $availability = $this->availability($doctor, $day);
        if (! $availability) {
            return [];   // le médecin ne travaille pas ce jour-là
        }
        $busy = $this->busy($doctor, $day->toDateString(), $ignoreAppointmentId);
        $start = Carbon::parse($day->toDateString() . ' ' . $availability->start_time);
        $end = Carbon::parse($day->toDateString() . ' ' . $availability->end_time);
        $step = (int) $availability->slot_duration;
        $slots = [];
        for ($t = $start->copy(); $t->copy()->addMinutes($step)->lte($end); $t->addMinutes($step)) {
            $from = $this->minutes($t->format('H:i'));
            $slots[] = [
                'time' => $t->format('H:i'),
                'free' => ! $this->overlaps($busy, $from, $from + $step) && $t->isFuture(),
            ];
        }
        return $slots;
    }

    public function isFree(Doctor $doctor, string $date, string $time, ?int $ignoreAppointmentId = null): bool
    {
        foreach ($this->slots($doctor, $date, $ignoreAppointmentId) as $slot) {
            if ($slot['time'] === $time) {
                return $slot['free'];
            }
        }
        return false;   // heure hors des horaires du médecin
    }

    // Pour le médecin : une plage libre à n'importe quelle heure (même hors horaires), sans chevauchement
    public function isRangeFree(Doctor $doctor, string $date, string $time, int $duration, ?int $ignoreAppointmentId = null): bool
    {
        $from = $this->minutes($time);
        return ! $this->overlaps($this->busy($doctor, $date, $ignoreAppointmentId), $from, $from + $duration);
    }

    // Durée d'un créneau ce jour-là (30 min par défaut)
    public function slotDuration(Doctor $doctor, string $date): int
    {
        return (int) ($this->availability($doctor, Carbon::parse($date))?->slot_duration ?: 30);
    }

    // ---------- Outils ----------
    private function availability(Doctor $doctor, Carbon $day)
    {
        // 1 = lundi ... 7 = dimanche
        return $doctor->availabilities()
            ->where('weekday', $day->dayOfWeekIso)
            ->where('is_active', true)
            ->first();
    }

    // Plages occupées du jour en minutes : [[début, fin], ...] (hors rendez-vous annulés)
    private function busy(Doctor $doctor, string $date, ?int $ignoreAppointmentId): array
    {
        return $doctor->appointments()
            ->whereDate('date', $date)
            ->where('status', '!=', Appointment::CANCELLED)
            ->when($ignoreAppointmentId, fn ($q) => $q->where('id', '!=', $ignoreAppointmentId))
            ->get(['time', 'duration'])
            ->map(fn ($a) => [$this->minutes(substr($a->time, 0, 5)), $this->minutes(substr($a->time, 0, 5)) + ((int) $a->duration ?: 30)])
            ->all();
    }

    private function overlaps(array $busy, int $from, int $to): bool
    {
        foreach ($busy as [$start, $end]) {
            if ($from < $end && $to > $start) {
                return true;
            }
        }
        return false;
    }

    private function minutes(string $hour): int
    {
        [$h, $m] = array_map('intval', explode(':', $hour));
        return $h * 60 + $m;
    }
}
