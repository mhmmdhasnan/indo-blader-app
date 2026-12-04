{{-- Pemilih divisi untuk tab Peserta / Hasil. Kosong (0) = ikuti divisi yang sedang dipilih Operator. --}}
<div class="mc-card">
    <div class="mc-lbl"><span>DIVISI</span></div>
    <select wire:model.live="divisionId" class="mc-sel input-field" aria-label="Pilih divisi">
        <option value="0">Ikuti Operator{{ $liveDivision ? ' — ' . $liveDivision->name : '' }}</option>
        @foreach($divisions as $d)
            <option value="{{ $d->id }}">{{ $d->name }}</option>
        @endforeach
    </select>
    @if($divisions->isEmpty())
        <div class="mc-empty">Event ini belum punya divisi aktif.</div>
    @endif
</div>
