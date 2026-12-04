{{-- Tabel skor ala leaderboard /live.
     Param: $rows (dengan 'rank'), $oneRun (jamming: 1 run), $onCourseRiderId (nilai disembunyikan), $holdAll (sembunyikan semua nilai), $markRegId, $finalistIds --}}
@php
    $oneRun          = $oneRun ?? false;
    $onCourseRiderId = $onCourseRiderId ?? null;
    $holdAll         = $holdAll ?? false;
    $markRegId       = $markRegId ?? null;
    $finalistIds     = $finalistIds ?? collect();
@endphp
<div class="mc-tbl {{ $oneRun ? 'one' : '' }}">
    <div class="mc-tr h"><span>#</span><span>RIDER</span><span>{{ $oneRun ? 'RUN' : 'R1' }}</span>@unless($oneRun)<span>R2</span>@endunless<span>TOTAL</span></div>
    @forelse($rows as $row)
        @php
            $hide  = $holdAll || ($onCourseRiderId && $row['rider']->id === $onCourseRiderId);
            $bonus = (float) ($row['best_trick_bonus'] ?? 0);
        @endphp
        <div class="mc-tr {{ $hide ? 'on' : '' }} {{ $markRegId && $row['registration']->id === $markRegId ? 'me' : '' }}" wire:key="row-{{ $row['registration']->id }}">
            <span class="mc-rk {{ ($row['rank'] ?? null) === 1 && !$hide ? 'first' : '' }}">{{ !$hide && $row['rank'] ? str_pad($row['rank'], 2, '0', STR_PAD_LEFT) : '–' }}</span>
            <span class="mc-rn">
                <b>{{ $row['rider']->name }}</b>
                <small>
                    {{ $hide ? ($onCourseRiderId ? '● ON COURSE' : '● HEAT BERJALAN') : ($row['rider']->city ?? '—') }}
                    @if($finalistIds->contains($row['registration']->id))<em class="lolos">FINALIS</em>@endif
                </small>
            </span>
            @if($hide)
                <span class="mc-sc dim">…</span>@unless($oneRun)<span class="mc-sc dim">…</span>@endunless<span class="mc-sc tot dim">…</span>
            @else
                <span class="mc-sc">{{ $row['run1'] !== null ? number_format($row['run1'], 1) : '–' }}</span>
                @unless($oneRun)<span class="mc-sc">{{ $row['run2'] !== null ? number_format($row['run2'], 1) : '–' }}</span>@endunless
                <span class="mc-sc tot">{{ $row['total'] > 0 ? number_format($row['total'], 1) : '–' }}@if($bonus > 0)<small>+{{ number_format($bonus, 1) }} BT</small>@endif</span>
            @endif
        </div>
    @empty
        <div class="mc-empty">Belum ada rider di tabel ini.</div>
    @endforelse
</div>
