{{-- Reusable leaderboard table body — expects $rows (collection of buildLeaderboard() rows)
     $hideScores (opsional): true = cek heat saja (tab LEADERBOARD publik) — tanpa nilai, urut nama, nomor = urutan. --}}
@php
    $single     = $single ?? false;
    $hideScores = $hideScores ?? false;
    if ($hideScores) {
        $rows = collect($rows)->sortBy(fn ($r) => mb_strtolower($r['rider']->name ?? ''))->values();
    }
@endphp
<div class="score-scroll {{ $single ? 'score-single' : '' }} {{ $hideScores ? 'score-nosc' : '' }}">
    <div class="score-header">
        @foreach($hideScores ? ['#','RIDER'] : ($single ? ['#','RIDER','RUN 1','BEST'] : ['#','RIDER','RUN 1','RUN 2','BEST']) as $i => $h)
            <span class="mono {{ $h === 'RUN 1' ? 'score-hide' : ($h === 'RUN 2' ? 'score-hide-2' : '') }}"
                style="font-size:10px;letter-spacing:0.12em;color:var(--ink-dim);text-align:{{ $i >= 2 ? 'right' : 'left' }};">{{ $h }}</span>
        @endforeach
    </div>
    @foreach($rows as $i => $row)
        <div class="score-row" style="border-bottom:{{ !$loop->last ? '1px solid var(--line)' : 'none' }};">
            <span class="display tnum" style="font-size:26px;color:{{ $hideScores ? 'var(--ink)' : ($i === 0 ? 'var(--lime)' : ($i < 3 ? 'var(--ink)' : 'var(--ink-faint)')) }};">{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span>
            <div class="flex" style="align-items:center;gap:12px;">
                <x-avatar :initials="$row['rider']->initials" :src="\App\Support\AvatarThumb::url(($row['registration'] ?? null)?->photo ?: ($row['rider']->avatar ?? null))" :size="36" :ring="!$hideScores && $i === 0" />
                <span class="label" style="font-size:14px;">{{ $row['rider']->name }}</span>
            </div>
            @unless($hideScores)
            <span class="mono tnum score-hide" style="font-size:14px;text-align:right;color:var(--ink-dim);">{{ $row['run1'] !== null ? number_format($row['run1'], 1) : '—' }}</span>
            @unless($single)
            <span class="mono tnum score-hide-2" style="font-size:14px;text-align:right;color:var(--ink-dim);">{{ $row['run2'] !== null ? number_format($row['run2'], 1) : '—' }}</span>
            @endunless
            <span class="display tnum" style="font-size:22px;text-align:right;color:{{ $i === 0 ? 'var(--lime)' : 'var(--ink)' }};">
                {{ $row['total'] > 0 ? number_format($row['total'], 1) : '—' }}
                @if(($row['best_trick_bonus'] ?? 0) > 0)
                    <span class="mono dim" style="font-size:10px;">(+{{ number_format($row['best_trick_bonus'], 1) }})</span>
                @endif
            </span>
            @endunless
        </div>
    @endforeach
</div>
