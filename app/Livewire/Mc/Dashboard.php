<?php

namespace App\Livewire\Mc;

use App\Models\DivisionFinalist;
use App\Models\DivisionGroup;
use App\Models\Event;
use App\Models\EventDivision;
use App\Models\JudgeScore;
use App\Models\Registration;
use App\Models\Rider;
use App\Models\Sponsor;
use App\Services\LiveScoreboardService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Panel MC (pembawa acara) — SEMUA read-only. MC tidak mengatur apa pun di panggung;
 * ia hanya perlu tahu: siapa yang sedang tampil, siapa berikutnya, skor yang muncul di
 * leaderboard /live, profil rider untuk dibacakan, hasil per divisi, dan rundown acara.
 *
 * Sumber kebenarannya sama dengan layar publik (/live): event aktif, divisi/heat/rider yang
 * dipilih Operator, dan LiveScoreboardService — jadi angka di sini selalu sama dengan layar penonton.
 */
#[Layout('layouts.admin')]
#[Title('MC Panel — FRAMEBLADESCORE')]
class Dashboard extends Component
{
    private const TABS = ['live', 'peserta', 'hasil', 'jadwal', 'catatan'];

    public string $tab = 'live';

    /** Divisi yang dilihat di tab Peserta / Hasil. 0 = ikuti divisi yang sedang dipilih Operator. */
    public int $divisionId = 0;

    public string $search = '';

    public function setTab(string $tab): void
    {
        if (in_array($tab, self::TABS, true)) {
            $this->tab = $tab;
        }
    }

    public function updatedDivisionId(): void
    {
        $this->search = '';
    }

    public function render()
    {
        $event = Event::active();
        $svc   = app(LiveScoreboardService::class);

        $divisions = $event
            ? EventDivision::where('event_id', $event->id)->where('is_active', true)->orderBy('name')->get()
            : collect();

        // Divisi yang sedang jalan di panggung (pilihan Operator) — sama dengan aturan di LiveScoring.
        $liveDivision = $event?->active_division_id
            ? $divisions->firstWhere('id', $event->active_division_id)
            : $divisions->first();

        $data = [
            'event'        => $event,
            'divisions'    => $divisions,
            'liveDivision' => $liveDivision,
            'serverNow'    => (int) round(microtime(true) * 1000),
            'phase'        => $event?->live_phase,
        ];

        if ($event) {
            $data += match ($this->tab) {
                'live'    => $this->liveData($event, $liveDivision, $svc),
                'peserta' => $this->pesertaData($divisions, $liveDivision, $svc),
                'hasil'   => $this->hasilData($divisions, $liveDivision, $svc),
                'jadwal'  => $this->jadwalData($event),
                default   => [],
            };
        }

        return view('livewire.mc.dashboard', $data);
    }

    // ─── Tab LIVE ──────────────────────────────────────────────────────────────

    private function liveData(Event $event, ?EventDivision $division, LiveScoreboardService $svc): array
    {
        $phase = $event->live_phase;
        $isJam = (bool) ($event->live_jam && $phase && $division?->format === 'JAMMING');
        $board = $this->liveBoard($event, $division, $svc);

        // Run yang sedang berjalan; kalau arena kosong, run yang dipilih Operator.
        $run = (int) ($phase ? ($event->live_run_number ?: 1) : ($event->active_run_number ?: 1));

        $onStage = null;       // kartu rider yang sedang di arena (bukan jamming)
        $stageRegId = null;
        $stageRiderId = null;

        if ($phase && !$isJam && $event->live_rider_id && ($rider = Rider::find($event->live_rider_id))) {
            $reg      = Registration::forLiveRider($event, $rider);
            $riderDiv = $reg?->division;
            $mode     = $riderDiv?->best_trick_active ? 'BEST_TRICK' : 'LIVE';
            $rStage   = $riderDiv?->live_stage === 'FINAL' ? 'FINAL' : 'QUALIFICATION';

            // Nilai run lain rider ini. Run yang sedang berjalan sengaja dikecualikan sampai Head Judge reveal,
            // supaya nilai juri yang masuk satu-satu tidak bocor ke MC sebelum diumumkan.
            $past = JudgeScore::where('event_id', $event->id)
                ->where('division_id', $riderDiv?->id)
                ->where('rider_id', $rider->id)
                ->where('scoring_mode', $mode)
                ->where('live_stage', $rStage)
                ->where('status', 'DONE')
                ->when($phase === 'RUNNING', fn ($q) => $q->where('run_number', '!=', $event->live_run_number))
                ->get()
                ->groupBy('run_number')
                ->map(fn ($s) => round($s->avg('total'), 1))
                ->sortKeys();

            $reveal = null;
            if ($phase === 'REVEALING' && $riderDiv) {
                $runScore = JudgeScore::where('event_id', $event->id)
                    ->where('division_id', $riderDiv->id)
                    ->where('rider_id', $rider->id)
                    ->where('run_number', $event->live_run_number)
                    ->where('scoring_mode', $mode)
                    ->where('live_stage', $rStage)
                    ->where('status', 'DONE')
                    ->avg('total');
                $lb = $svc->buildLeaderboard($riderDiv, $rStage);
                $row = $lb->first(fn ($r) => $r['rider']->id === $rider->id);
                $reveal = [
                    'run'   => $runScore !== null ? round($runScore, 1) : null,
                    'total' => $row['total'] ?? null,
                    'rank'  => $row && $row['total'] > 0 ? 1 + $lb->filter(fn ($r) => $r['total'] > $row['total'])->count() : null,
                    'of'    => $lb->count(),
                ];
            }

            $onStage = [
                'card'   => $this->riderCard($reg, $rider),
                'label'  => $riderDiv ? strtoupper($riderDiv->name) . ' · ' . ($riderDiv->best_trick_active ? 'BEST TRICK' : ($rStage === 'FINAL' ? 'FINAL' : 'KUALIFIKASI')) : '',
                'past'   => $past,
                'best'   => $past->isNotEmpty() ? $past->max() : null,
                'reveal' => $reveal,
                'run'    => (int) $event->live_run_number,
            ];
            $stageRegId   = $reg?->id;
            $stageRiderId = $rider->id;
        }

        // Rider yang dipilih Operator untuk berikutnya — hanya kalau belum menjalani run itu
        // (active_registration_id tidak dikosongkan setelah run selesai, jadi bisa basi).
        $next = null;
        if (!$isJam && $event->active_registration_id) {
            $pick = Registration::with('division')->where('status', 'APPROVED')->find($event->active_registration_id);
            if ($pick && $pick->id !== $stageRegId) {
                $pickRun   = (int) ($event->active_run_number ?: 1);
                $pickRider = $this->findRider($pick);
                $pDiv      = $pick->division;
                $pickRan   = $pickRider && $pDiv && JudgeScore::where('event_id', $event->id)
                    ->where('division_id', $pDiv->id)
                    ->where('rider_id', $pickRider->id)
                    ->where('run_number', $pickRun)
                    ->where('scoring_mode', $pDiv->best_trick_active ? 'BEST_TRICK' : 'LIVE')
                    ->where('live_stage', $pDiv->live_stage === 'FINAL' ? 'FINAL' : 'QUALIFICATION')
                    ->where('status', 'DONE')
                    ->exists();
                if (!$pickRan && $pickRider?->id !== $stageRiderId) {
                    $next = [
                        'card'  => $this->riderCard($pick, $pickRider),
                        'run'   => $pickRun,
                        'label' => $pDiv ? strtoupper($pDiv->name) : '',
                    ];
                }
            }
        }

        // Antrian: rider di heat/divisi ini yang belum menjalani run sekarang. Operator memilih rider
        // sesukanya (tidak ada urutan tetap), jadi ini daftar "belum tampil", bukan urutan main.
        $queue = collect();
        if ($division && !$isJam) {
            $poolRiderIds = $board['pool']->map(fn ($r) => $r['rider']->id)->filter()->values();
            $ran = $poolRiderIds->isEmpty() ? collect() : JudgeScore::where('event_id', $event->id)
                ->where('division_id', $division->id)
                ->whereIn('rider_id', $poolRiderIds)
                ->where('run_number', $run)
                ->where('scoring_mode', $division->best_trick_active ? 'BEST_TRICK' : 'LIVE')
                ->where('live_stage', $board['stage'])
                ->where('status', 'DONE')
                ->pluck('rider_id')->unique();

            $queue = $board['pool']
                ->filter(fn ($r) => !$ran->contains($r['rider']->id)
                    && $r['registration']->id !== $stageRegId
                    && $r['registration']->id !== ($next['card']['reg_id'] ?? null))
                ->sortBy(fn ($r) => mb_strtolower($r['rider']->name), SORT_NATURAL)
                ->values();
        }

        // Skor terakhir yang sudah resmi (arena kosong): supaya MC bisa menyebut hasil run barusan.
        $lastScore = null;
        if ($division && !$phase) {
            $last = JudgeScore::where('event_id', $event->id)
                ->whereIn('scoring_mode', ['LIVE', 'BEST_TRICK'])
                ->where('status', 'DONE')
                ->whereNotNull('division_id')
                ->latest('updated_at')->latest('id')->first();
            $lDiv = $last ? EventDivision::find($last->division_id) : null;
            if ($last && $lDiv && $lDiv->format !== 'JAMMING') {
                $lStage = $last->live_stage === 'FINAL' ? 'FINAL' : 'QUALIFICATION';
                $runAvg = JudgeScore::where('event_id', $event->id)
                    ->where('division_id', $last->division_id)->where('rider_id', $last->rider_id)
                    ->where('run_number', $last->run_number)->where('scoring_mode', $last->scoring_mode)
                    ->where('live_stage', $last->live_stage)->where('status', 'DONE')->avg('total');
                $lb  = $svc->buildLeaderboard($lDiv, $lStage);
                $row = $lb->first(fn ($r) => $r['rider']->id === $last->rider_id);
                if ($row) {
                    $lastScore = [
                        'name'  => $row['rider']->name,
                        'city'  => $row['rider']->city,
                        'div'   => strtoupper($lDiv->name) . ' · ' . ($last->scoring_mode === 'BEST_TRICK' ? 'BEST TRICK' : ($lStage === 'FINAL' ? 'FINAL' : 'KUALIFIKASI')),
                        'run'   => (int) $last->run_number,
                        'bt'    => $last->scoring_mode === 'BEST_TRICK',
                        'score' => round((float) $runAvg, 1),
                        'total' => $row['total'],
                        'rank'  => $row['total'] > 0 ? 1 + $lb->filter(fn ($r) => $r['total'] > $row['total'])->count() : null,
                        'of'    => $lb->count(),
                    ];
                }
            }
        }

        $jam = null;
        if ($isJam) {
            $jam = [
                'duration' => (int) ($event->live_duration ?: 180),
                'hold'     => $phase === 'RUNNING',   // nilai heat ditahan sampai reveal
            ];
        }

        return [
            'board'        => $board,
            'isJam'        => $isJam,
            'jam'          => $jam,
            'onStage'      => $onStage,
            'next'         => $next,
            'queue'        => $queue,
            'lastScore'    => $lastScore,
            'run'          => $run,
            'startedAt'    => $event->live_started_at?->timestamp,
            'timerSeconds' => $isJam ? (int) ($event->live_duration ?: 180) : (int) ($event->run_duration ?: 60),
            'stageRiderId' => $stageRiderId,
        ];
    }

    /**
     * Leaderboard untuk divisi/heat yang sedang dipilih Operator — aturan yang sama dengan /live.
     * Mengembalikan: stage, groups, groupId (heat terpilih), display (tabel yang ditampilkan),
     * pool (semua rider di tampilan), heats (rail heat) dan nextHeat.
     */
    private function liveBoard(Event $event, ?EventDivision $division, LiveScoreboardService $svc): array
    {
        $empty = ['division' => null, 'stage' => 'QUALIFICATION', 'groupId' => null, 'display' => collect(), 'pool' => collect(), 'heats' => [], 'nextHeat' => null];
        if (!$division) {
            return $empty;
        }

        $stage  = $division->live_stage === 'FINAL' ? 'FINAL' : 'QUALIFICATION';
        $groups = $division->stageGroups();
        $bt     = (bool) $division->best_trick_active;   // Best Trick = gabungan semua finalis, bukan satu heat
        $groupId = (!$bt && $event->active_group_id && $groups->contains('id', (int) $event->active_group_id))
            ? (int) $event->active_group_id
            : null;

        // Percobaan Best Trick yang sedang berjalan ditahan sampai reveal (sama seperti layar publik).
        $hold = ($bt && $event->live_phase === 'RUNNING' && $event->live_rider_id && $event->live_run_number)
            ? ['rider_id' => (int) $event->live_rider_id, 'run_number' => (int) $event->live_run_number]
            : null;

        if ($stage === 'QUALIFICATION') {
            $sections = $svc->buildQualificationSections($division);
        } elseif ($groups->isNotEmpty() && !$bt) {
            $sections = $groups->map(fn ($g) => ['group' => $g, 'leaderboard' => $svc->buildLeaderboard($division, 'FINAL', $g->id)]);
        } else {
            $sections = collect();
        }

        if ($groupId) {
            $picked  = $sections->first(fn ($s) => $s['group'] && (int) $s['group']->id === $groupId);
            $display = collect([['group' => $picked['group'] ?? null, 'rows' => $picked['leaderboard'] ?? collect()]]);
        } elseif ($stage === 'QUALIFICATION') {
            $display = $sections->map(fn ($s) => ['group' => $s['group'], 'rows' => $s['leaderboard']]);
        } else {
            $display = collect([['group' => null, 'rows' => $svc->buildLeaderboard($division, 'FINAL', null, $hold)]]);
        }

        $display = $display->map(fn ($s) => ['group' => $s['group'], 'rows' => $this->withRanks($s['rows'])])->values();
        $pool    = $display->flatMap(fn ($s) => $s['rows'])->unique(fn ($r) => $r['registration']->id)->values();

        $heats = [];
        $nextHeat = null;
        if ($groups->count() > 1) {
            $rail = $sections->filter(fn ($s) => $s['group'] !== null)->values();
            $heats = $rail->map(function ($s, $i) use ($groupId, $division) {
                $rows = $s['leaderboard'];
                $done = $rows->isNotEmpty() && $rows->every(fn ($r) => $r['run1'] !== null && ($division->format === 'JAMMING' || $r['run2'] !== null));

                return [
                    'name'  => 'H' . ($i + 1),
                    'label' => $s['group']->name,
                    'count' => $rows->count(),
                    'state' => $done ? 'done' : ((int) $s['group']->id === $groupId ? 'current' : 'upcoming'),
                ];
            })->all();

            if ($groupId) {
                $idx = $rail->search(fn ($s) => (int) $s['group']->id === $groupId);
                $nx  = $idx !== false ? $rail->get($idx + 1) : null;
                if ($nx) {
                    $nextHeat = [
                        'label' => ($stage === 'FINAL' ? 'FINAL HEAT ' : 'HEAT ') . ($idx + 2) . ' · ' . $nx['group']->name,
                        'names' => $nx['leaderboard']->map(fn ($r) => $r['rider']->name)->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
                    ];
                }
            }
        }

        return compact('division', 'stage', 'groups', 'groupId', 'display', 'pool', 'heats', 'nextHeat');
    }

    // ─── Tab PESERTA ───────────────────────────────────────────────────────────

    private function pesertaData(Collection $divisions, ?EventDivision $liveDivision, LiveScoreboardService $svc): array
    {
        $division = $this->selectedDivision($divisions, $liveDivision);
        if (!$division) {
            return ['viewDivision' => null, 'roster' => collect()];
        }

        $finalistIds = DivisionFinalist::where('event_division_id', $division->id)->pluck('registration_id');
        $needle      = mb_strtolower(trim($this->search));

        $groupsById = DivisionGroup::where('event_division_id', $division->id)->get()->keyBy('id');

        $roster = $svc->buildLeaderboard($division, 'QUALIFICATION')
            ->map(function ($r) use ($finalistIds, $division, $groupsById) {
                $reg = $r['registration'];
                $reg->setRelation('divisionGroup', $groupsById->get($reg->division_group_id));   // hindari query per rider
                $r['finalist'] = $finalistIds->contains($reg->id);
                $r['heat']     = $reg->divisionGroup?->name;
                $r['card']     = $this->riderCard($reg, $r['rider']->exists ? $r['rider'] : null, $division);

                return $r;
            })
            ->when($needle !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['rider']->name . ' ' . ($r['rider']->city ?? '')), $needle)))
            ->sortBy(fn ($r) => mb_strtolower($r['rider']->name), SORT_NATURAL)
            ->values();

        return ['viewDivision' => $division, 'roster' => $roster, 'finalistCount' => $finalistIds->count()];
    }

    // ─── Tab HASIL ─────────────────────────────────────────────────────────────

    private function hasilData(Collection $divisions, ?EventDivision $liveDivision, LiveScoreboardService $svc): array
    {
        $division = $this->selectedDivision($divisions, $liveDivision);
        if (!$division) {
            return ['viewDivision' => null];
        }

        $qualSections = $svc->buildQualificationSections($division)
            ->map(fn ($s) => ['group' => $s['group'], 'rows' => $this->withRanks($s['leaderboard'])])
            ->filter(fn ($s) => $s['rows']->isNotEmpty())->values();

        $finalRows = DivisionFinalist::where('event_division_id', $division->id)->exists()
            ? $this->withRanks($svc->buildLeaderboard($division, 'FINAL'))
            : collect();

        $finalistIds = DivisionFinalist::where('event_division_id', $division->id)->pluck('registration_id');

        return [
            'viewDivision' => $division,
            'qualSections' => $qualSections,
            'finalRows'    => $finalRows,
            'finalistIds'  => $finalistIds,
            'podium'       => $finalRows->filter(fn ($r) => $r['total'] > 0)->take(3)->values(),
        ];
    }

    // ─── Tab JADWAL ────────────────────────────────────────────────────────────

    private function jadwalData(Event $event): array
    {
        return [
            'schedule' => is_array($event->schedule) ? $event->schedule : [],
            'sponsors' => Sponsor::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'),
        ];
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function selectedDivision(Collection $divisions, ?EventDivision $liveDivision): ?EventDivision
    {
        return ($this->divisionId ? $divisions->firstWhere('id', $this->divisionId) : null) ?? $liveDivision;
    }

    /** Peringkat seri berbagi nomor; rider tanpa nilai tidak diberi peringkat (sama seperti /live). */
    private function withRanks(Collection $rows): Collection
    {
        $totals = $rows->map(fn ($r) => (float) $r['total']);

        return $rows->map(function ($r) use ($totals) {
            $t = (float) $r['total'];
            $r['rank'] = $t > 0 ? 1 + $totals->filter(fn ($v) => $v > $t)->count() : null;

            return $r;
        })->values();
    }

    /** Rider profil (kalau ada) untuk sebuah registrasi — urutan pencocokan sama dengan LiveScoreboardService. */
    private function findRider(Registration $reg): ?Rider
    {
        if ($reg->user_id && $rider = Rider::where('user_id', $reg->user_id)->whereRaw('LOWER(name) = ?', [mb_strtolower($reg->name)])->first()) {
            return $rider;
        }

        return Rider::where('name', $reg->name)->first();
    }

    /** Bahan perkenalan rider untuk dibacakan MC. */
    private function riderCard(?Registration $reg, ?Rider $rider, ?EventDivision $division = null): array
    {
        $rider ??= $reg ? $this->findRider($reg) : null;
        $division ??= $reg?->division;

        return [
            'reg_id'       => $reg?->id,
            'name'         => $reg?->name ?? $rider?->name ?? '—',
            'nick'         => $rider?->nick && $rider->nick !== ($reg?->name ?? $rider->name) ? $rider->nick : null,
            'city'         => $reg?->city ?: $rider?->city,
            'stance'       => $reg?->stance ?: $rider?->stance,
            'age'          => $reg?->dob?->age ?? $rider?->age,
            'experience'   => $reg?->experience,
            'division'     => $division?->name,
            'heat'         => $reg?->divisionGroup?->name,
            'sponsor'      => $rider?->sponsor,
            'bio'          => $rider?->bio,
            'achievements' => collect($rider?->achievements ?? [])->filter(fn ($a) => is_string($a) && $a !== '')->take(4)->values()->all(),
            'ig'           => $rider?->ig,
            'photo'        => $reg?->photo_url ?: ($rider?->avatar ? asset('storage/' . $rider->avatar) : null),
            'initials'     => $rider?->initials ?? collect(preg_split('/\s+/', trim((string) $reg?->name), -1, PREG_SPLIT_NO_EMPTY))->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode(''),
        ];
    }
}
