{{-- Lignes de l'ordonnance (création et modification).
     $items : [['medication_id' => .., 'dosage' => .., 'frequency' => .., 'duration' => ..], ...]
     Le bouton « Ajouter un médicament » copie le <template> (voir [data-repeater] dans app.js). --}}
@php
    $rows = old('items', $items);
    if (empty($rows)) $rows = [['medication_id' => '', 'dosage' => '', 'frequency' => '', 'duration' => '']];
@endphp
<div data-repeater>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="flex items-center gap-2 text-lg font-bold"><i data-lucide="pill" class="size-5 text-[#2563eb]"></i> Ordonnance</h2>
        <button type="button" class="btn btn-ghost !py-2 text-xs" data-add-row><i data-lucide="plus" class="size-4"></i> Ajouter un médicament</button>
    </div>
    <p class="mt-1 text-xs text-slate-500">Une ligne par médicament. Les lignes sans médicament sont ignorées ; aucune ligne = pas d’ordonnance.</p>
    @error('items')<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror

    <div class="mt-3 space-y-2" data-rows>
        @foreach ($rows as $i => $row)
            @include('consultations._item-row', ['i' => $i, 'row' => $row])
        @endforeach
    </div>
    <template>
        @include('consultations._item-row', ['i' => '__i__', 'row' => []])
    </template>
</div>
