<div class="grid items-center gap-2 rounded-2xl bg-white/60 p-2 md:grid-cols-[1.4fr_1fr_1fr_1fr_auto]" data-row>
    <select name="items[{{ $i }}][medication_id]" aria-label="Médicament">
        <option value="">— Médicament —</option>
        @foreach ($medications as $medication)
            <option value="{{ $medication->id }}" @selected(($row['medication_id'] ?? '') == $medication->id)>{{ $medication->name }}</option>
        @endforeach
    </select>
    <input name="items[{{ $i }}][dosage]" placeholder="Dosage (1 comprimé)" value="{{ $row['dosage'] ?? '' }}" aria-label="Dosage">
    <input name="items[{{ $i }}][frequency]" placeholder="Fréquence (3 fois/jour)" value="{{ $row['frequency'] ?? '' }}" aria-label="Fréquence">
    <input name="items[{{ $i }}][duration]" placeholder="Durée (5 jours)" value="{{ $row['duration'] ?? '' }}" aria-label="Durée">
    <button type="button" class="grid size-10 place-items-center rounded-full text-slate-400 hover:bg-rose-50 hover:text-rose-600" data-remove-row aria-label="Retirer la ligne"><i data-lucide="x" class="size-4"></i></button>
</div>
