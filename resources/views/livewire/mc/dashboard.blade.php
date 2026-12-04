@php
    $phaseMeta = match($phase) {
        'NEXT'      => ['BERSIAP', 'lime'],
        'RUNNING'   => ['ON COURSE', 'red'],
        'REVEALING' => ['SKOR DIUMUMKAN', 'lime'],
        default     => ['ARENA KOSONG', 'out'],
    };
    $tabs = ['live' => 'LIVE', 'peserta' => 'PESERTA', 'hasil' => 'HASIL', 'jadwal' => 'JADWAL', 'catatan' => 'CATATAN'];
    $stageLabel = fn ($d) => $d ? strtoupper($d->name) . ' · ' . ($d->best_trick_active ? 'BEST TRICK' : ($d->live_stage === 'FINAL' ? 'FINAL' : 'KUALIFIKASI')) : '';
@endphp

<div class="mc" wire:poll.4s>
    <style>
    .mc{max-width:1180px;margin:0 auto;padding:0 16px 80px;color:var(--ink)}
    .mc-top{position:sticky;top:0;z-index:30;background:color-mix(in srgb,var(--bg) 92%,transparent);backdrop-filter:blur(8px);border-bottom:2px solid var(--ink);margin:0 -16px 16px;padding:10px 16px 0}
    .mc-top-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
    .mc-top-row .grow{flex:1;min-width:0}
    .mc-ev{font-size:22px;line-height:1.05;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .mc-tabs{display:flex;gap:0;overflow-x:auto;margin-top:10px;scrollbar-width:none}
    .mc-tabs::-webkit-scrollbar{display:none}
    .mc-tabs button{flex:1 0 auto;min-height:46px;padding:0 18px;background:transparent;border:0;border-bottom:4px solid transparent;color:var(--ink-dim);font:700 13px var(--font-mono);letter-spacing:.12em;cursor:pointer}
    .mc-tabs button.on{color:var(--ink);border-bottom-color:var(--lime)}
    .mc-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);gap:16px;align-items:start}
    @media (max-width:900px){.mc-grid{grid-template-columns:1fr}}
    .mc-col{display:flex;flex-direction:column;gap:16px;min-width:0}
    .mc-card{border:2px solid var(--ink);background:var(--panel);padding:16px;display:flex;flex-direction:column;gap:12px;min-width:0}
    .mc-card.stage{border-color:var(--lime)}
    .mc-card.stage.run{border-color:var(--red)}
    .mc-lbl{font:700 11px/16px var(--font-mono);letter-spacing:.14em;text-transform:uppercase;color:var(--ink-dim);display:flex;align-items:center;gap:8px;justify-content:space-between}
    .mc-intro{display:flex;gap:14px;align-items:center;min-width:0}
    .mc-ph{--s:64px;width:var(--s);height:var(--s);flex:none;position:relative;overflow:hidden;background:var(--bg-2);border:2px solid var(--ink);display:flex;align-items:center;justify-content:center;font:400 calc(var(--s)*.4) 'Bebas Neue',sans-serif}
    .mc-ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:top center}
    .mc-intro-body{min-width:0}
    .mc-name{font-size:26px;line-height:1.02;overflow-wrap:anywhere}
    .mc-name.big{font-size:clamp(34px,6vw,52px)}
    .mc-sub{font-size:13px;color:var(--ink-dim);margin-top:2px}
    .mc-facts{display:flex;flex-wrap:wrap;gap:4px 10px;margin-top:6px;font-size:14px;color:var(--ink-dim)}
    .mc-facts span+span::before{content:'·';margin-right:10px;opacity:.6}
    .mc-facts .sp{color:var(--lime)}
    .mc-ach{margin:0;padding:0 0 0 18px;font-size:14px;line-height:1.5;color:var(--ink-dim)}
    .mc-bio{margin:0;font-size:14px;line-height:1.5;color:var(--ink-dim)}
    .mc-chips{display:flex;flex-wrap:wrap;gap:8px}
    .mc-chip{display:inline-flex;gap:8px;align-items:center;padding:6px 12px;background:var(--bg-2);font:700 13px var(--font-mono);letter-spacing:.06em}
    .mc-chip b{color:var(--lime);font-size:16px}
    .mc-timer{font-size:clamp(64px,14vw,112px);line-height:.9;letter-spacing:.02em}
    .mc-timer.low{color:var(--red)}
    .mc-reveal{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .mc-reveal>div{background:var(--bg-2);padding:12px 14px;display:flex;flex-direction:column;gap:2px;border-left:4px solid var(--lime)}
    .mc-reveal .n{font-size:clamp(44px,9vw,64px);line-height:1}
    .mc-reveal small{font:700 11px var(--font-mono);letter-spacing:.12em;color:var(--ink-dim)}
    .mc-tbl{display:flex;flex-direction:column}
    .mc-tr{display:grid;grid-template-columns:38px minmax(0,1fr) 54px 54px 72px;gap:6px;align-items:center;padding:9px 6px;border-bottom:1px solid var(--line)}
    .mc-tbl.one .mc-tr{grid-template-columns:38px minmax(0,1fr) 62px 72px}
    .mc-tr.h{font:700 10px var(--font-mono);letter-spacing:.14em;color:var(--ink-dim);border-bottom:2px solid var(--ink);padding-top:2px}
    .mc-tr.on{background:color-mix(in srgb,var(--red) 14%,transparent)}
    .mc-tr.me{outline:2px solid var(--lime);outline-offset:-2px}
    .mc-rk{font:400 24px 'Bebas Neue',sans-serif;text-align:center}
    .mc-rk.first{color:var(--lime)}
    .mc-rn{display:flex;flex-direction:column;min-width:0}
    .mc-rn b{font-size:15px;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .mc-rn small{font:11px var(--font-mono);color:var(--ink-dim);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .mc-sc{font:700 15px var(--font-mono);text-align:right}
    .mc-sc.tot{font-size:19px;color:var(--lime)}
    .mc-sc.tot.dim{color:var(--ink-dim)}
    .mc-sc small{display:block;font-size:9px;color:var(--ink-dim);letter-spacing:.06em}
    .lolos{font-style:normal;margin-left:6px;padding:1px 6px;background:var(--lime);color:#0a0a0b;font-size:9px;letter-spacing:.1em}
    .mc-empty{padding:18px 6px;color:var(--ink-dim);font-size:14px}
    .mc-heats{display:flex;flex-wrap:wrap;gap:6px}
    .mc-heat{padding:5px 10px;border:2px solid var(--ink-faint);font:700 12px var(--font-mono);letter-spacing:.08em;color:var(--ink-dim)}
    .mc-heat.done{background:#2b3314;border-color:#2b3314;color:var(--lime)}
    .mc-heat.current{background:var(--lime);border-color:var(--lime);color:#0a0a0b}
    .mc-q{display:flex;flex-direction:column}
    .mc-q-i{display:flex;gap:10px;align-items:baseline;padding:8px 2px;border-bottom:1px solid var(--line);font-size:15px}
    .mc-q-i small{margin-left:auto;font:11px var(--font-mono);color:var(--ink-dim);white-space:nowrap}
    .mc-last{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
    .mc-last .n{font-size:56px;line-height:1;color:var(--lime)}
    .mc-sel{width:100%;min-height:48px}
    .mc-search{width:100%;min-height:48px;padding:0 14px;background:var(--bg-2);border:2px solid var(--ink);color:var(--ink);font:inherit;font-size:16px}
    .mc-ros{border-bottom:1px solid var(--line)}
    .mc-ros>button{width:100%;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:center;text-align:left;background:transparent;border:0;color:inherit;font:inherit;padding:12px 4px;min-height:56px;cursor:pointer}
    .mc-ros .st{font:700 11px var(--font-mono);letter-spacing:.08em;padding:3px 8px;border:2px solid var(--ink-faint);color:var(--ink-dim);white-space:nowrap}
    .mc-ros .st.ok{border-color:var(--lime);color:var(--lime)}
    .mc-ros-d{padding:4px 4px 16px;display:flex;flex-direction:column;gap:10px}
    .mc-day{display:flex;justify-content:space-between;gap:10px;align-items:center;border-bottom:2px solid var(--ink);padding-bottom:8px;margin:0 0 4px}
    .mc-sched{display:grid;grid-template-columns:64px minmax(0,1fr) auto;gap:12px;align-items:center;padding:12px 0;border-bottom:1px solid var(--line)}
    .mc-sched .t{font:700 14px var(--font-mono);color:var(--lime)}
    .mc-notes{width:100%;min-height:55vh;padding:14px;background:var(--bg-2);border:2px solid var(--ink);color:var(--ink);font:inherit;font-size:17px;line-height:1.5;resize:vertical}
    .mc-pod{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
    .mc-pod>div{background:var(--bg-2);padding:12px;border-top:4px solid var(--lime);display:flex;flex-direction:column;gap:2px;min-width:0}
    .mc-pod b{overflow-wrap:anywhere}
    .mc-nodiv{padding:40px 16px;text-align:center;color:var(--ink-dim)}
    </style>

    {{-- Realtime: perubahan pilihan Operator & fase live langsung memicu refresh (poll 4 dtk jadi cadangan). --}}
    @if($event)
        <div wire:key="mc-echo-{{ $event->id }}" style="display:none" x-data="{
            subs: [],
            init() {
                if (!window.Echo) return;
                let t = null;
                const sync = () => { clearTimeout(t); t = setTimeout(() => $wire.$refresh(), 60); };
                ['live-scoring.{{ $event->id }}', 'operator-pick.{{ $event->id }}'].forEach((ch) => {
                    window.Echo.channel(ch).listen(ch.startsWith('live') ? '.updated' : '.picked', sync);
                    this.subs.push(ch);
                });
            },
            destroy() { this.subs.forEach((ch) => window.Echo && window.Echo.leave(ch)); }
        }"></div>
    @endif

    {{-- ── HEADER ── --}}
    <header class="mc-top">
        <div class="mc-top-row">
            <div class="grow">
                <span class="kicker">MC PANEL · {{ auth()->user()->name }}</span>
                <div class="display mc-ev">{{ $event?->title ?? 'FRAMEBLADESCORE' }}</div>
            </div>
            @if($event)
                <span class="badge badge-{{ $phaseMeta[1] }}">@if($phase === 'RUNNING')<span class="live-dot"></span>@endif{{ $phaseMeta[0] }}</span>
            @endif
            <a href="{{ route('live') }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm" style="font-size:11px;">LAYAR PUBLIK ↗</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin') }}" class="btn btn-ghost btn-sm" style="font-size:11px;">ADMIN</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm" style="font-size:11px;">LOGOUT</button>
            </form>
        </div>
        <nav class="mc-tabs" aria-label="Menu MC">
            @foreach($tabs as $key => $label)
                <button type="button" wire:click="setTab('{{ $key }}')" class="{{ $tab === $key ? 'on' : '' }}">{{ $label }}</button>
            @endforeach
        </nav>
    </header>

    @if(!$event)
        <div class="mc-card mc-nodiv">Belum ada event. Minta Admin membuat / mengaktifkan event.</div>
    @else

    {{-- ═════════════════ TAB: LIVE ═════════════════ --}}
    @if($tab === 'live')
        @php
            $board = $board ?? ['display' => collect(), 'heats' => [], 'nextHeat' => null, 'groupId' => null, 'division' => null, 'stage' => 'QUALIFICATION'];
        @endphp
        @if($event->idle_screen)
            <div class="mc-card" style="margin-bottom:16px;border-style:dashed;"><span class="mc-lbl">Layar publik sedang menampilkan layar IDLE (logo). Operator belum menayangkan leaderboard.</span></div>
        @endif

        <div class="mc-grid">
            {{-- Kolom kiri: arena sekarang & berikutnya --}}
            <div class="mc-col">
                {{-- DI ARENA --}}
                <section class="mc-card stage {{ $phase === 'RUNNING' ? 'run' : '' }}">
                    <div class="mc-lbl">
                        <span>● DI ARENA{{ $liveDivision ? ' · ' . $stageLabel($liveDivision) : '' }}</span>
                        <span>RUN {{ $run }}</span>
                    </div>

                    @if($isJam)
                        {{-- Heat jamming: semua rider heat tampil bersamaan --}}
                        <div class="display mc-name big">{{ data_get($board['display']->first(), 'group.name', 'HEAT') }}</div>
                        <div wire:key="mc-timer-{{ $startedAt }}-{{ $phase }}" x-data="{
                            start: {{ $startedAt ?? 'null' }}, dur: {{ $timerSeconds }}, off: {{ $serverNow }} - Date.now(), left: {{ $timerSeconds }}, t: null,
                            tick() { if (this.start === null) { this.left = this.dur; return; } this.left = Math.max(0, Math.ceil(this.dur - ((Date.now() + this.off) / 1000 - this.start))); },
                            fmt(s) { return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); },
                            init() { this.tick(); this.t = setInterval(() => this.tick(), 250); },
                            destroy() { clearInterval(this.t); }
                        }">
                            <div class="display mc-timer" :class="{ low: start !== null && left <= 10 }" x-text="fmt(left)">{{ gmdate('i:s', $timerSeconds) }}</div>
                        </div>
                        <p class="mono dim" style="font-size:12px;">
                            {{ $phase === 'RUNNING' ? 'Heat berjalan — nilai tampil setelah Head Judge reveal.' : ($phase === 'REVEALING' ? 'Hasil heat sudah diumumkan di layar publik.' : 'Heat bersiap — belum dimulai.') }}
                        </p>
                    @elseif($onStage)
                        @include('livewire.mc.partials.rider-intro', ['card' => $onStage['card'], 'big' => true])

                        <div class="mc-chips">
                            @if($onStage['label'])<span class="mc-chip">{{ $onStage['label'] }}</span>@endif
                            @foreach($onStage['past'] as $n => $score)
                                <span class="mc-chip">{{ $onStage['label'] && str_contains($onStage['label'], 'BEST TRICK') ? 'BT' : 'RUN' }} {{ $n }} <b>{{ number_format($score, 1) }}</b></span>
                            @endforeach
                        </div>

                        @if($phase === 'RUNNING' || $phase === 'NEXT')
                            <div wire:key="mc-timer-{{ $startedAt }}-{{ $phase }}" x-data="{
                                start: {{ $startedAt ?? 'null' }}, dur: {{ $timerSeconds }}, off: {{ $serverNow }} - Date.now(), left: {{ $timerSeconds }}, t: null,
                                tick() { if (this.start === null) { this.left = this.dur; return; } this.left = Math.max(0, Math.ceil(this.dur - ((Date.now() + this.off) / 1000 - this.start))); },
                                fmt(s) { return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); },
                                init() { this.tick(); this.t = setInterval(() => this.tick(), 250); },
                                destroy() { clearInterval(this.t); }
                            }">
                                <div class="display mc-timer" :class="{ low: start !== null && left <= 10 }" x-text="fmt(left)">{{ gmdate('i:s', $timerSeconds) }}</div>
                                <span class="mono dim" style="font-size:12px;" x-show="start !== null && left === 0">TIME'S UP — menunggu nilai juri</span>
                                <span class="mono dim" style="font-size:12px;" x-show="start === null">Timer belum dijalankan</span>
                            </div>
                        @endif

                        @if($phase === 'REVEALING' && $onStage['reveal'])
                            <div class="mc-reveal">
                                <div><small>NILAI RUN {{ $onStage['run'] }}</small><span class="display n">{{ $onStage['reveal']['run'] !== null ? number_format($onStage['reveal']['run'], 1) : '–' }}</span></div>
                                <div><small>TOTAL DI LEADERBOARD</small><span class="display n">{{ $onStage['reveal']['total'] !== null ? number_format($onStage['reveal']['total'], 1) : '–' }}</span>
                                    @if($onStage['reveal']['rank'])<small>PERINGKAT {{ $onStage['reveal']['rank'] }} DARI {{ $onStage['reveal']['of'] }}</small>@endif
                                </div>
                            </div>
                        @elseif($phase === 'RUNNING')
                            <p class="mono dim" style="font-size:12px;">Nilai run ini disembunyikan sampai Head Judge reveal.</p>
                        @endif
                    @else
                        <div class="display mc-name" style="color:var(--ink-dim);">Belum ada yang tampil</div>
                        <p class="mono dim" style="font-size:12px;">Arena kosong. Rider berikutnya muncul di bawah begitu Operator memilihnya.</p>
                    @endif
                </section>

                {{-- BERIKUTNYA --}}
                @if($isJam)
                    <section class="mc-card">
                        <div class="mc-lbl"><span>▶ HEAT BERIKUTNYA</span></div>
                        @if($board['nextHeat'])
                            <div class="display mc-name">{{ $board['nextHeat']['label'] }}</div>
                            <p class="mc-bio">{{ implode(' · ', $board['nextHeat']['names']) }}</p>
                        @else
                            <p class="mc-bio">Tidak ada heat berikutnya.</p>
                        @endif
                    </section>
                @else
                    <section class="mc-card" style="border-color:var(--ink);">
                        <div class="mc-lbl"><span>▶ PESERTA BERIKUTNYA</span>@if($next)<span>RUN {{ $next['run'] }}</span>@endif</div>
                        @if($next)
                            @include('livewire.mc.partials.rider-intro', ['card' => $next['card'], 'big' => false])
                            <span class="mono dim" style="font-size:11px;">Dipilih Operator{{ $next['label'] ? ' · ' . $next['label'] : '' }}</span>
                        @else
                            <p class="mc-bio">Operator belum memilih rider berikutnya.</p>
                        @endif
                    </section>
                @endif

                {{-- SKOR TERAKHIR (arena kosong) --}}
                @if($lastScore)
                    <section class="mc-card">
                        <div class="mc-lbl"><span>✓ SKOR TERAKHIR</span><span>{{ $lastScore['bt'] ? 'PERCOBAAN' : 'RUN' }} {{ $lastScore['run'] }}</span></div>
                        <div class="mc-last">
                            <span class="display n">{{ number_format($lastScore['score'], 1) }}</span>
                            <div>
                                <div class="display mc-name">{{ $lastScore['name'] }}</div>
                                <div class="mono mc-sub">{{ $lastScore['div'] }}{{ $lastScore['city'] ? ' · ' . $lastScore['city'] : '' }}</div>
                                <div class="mono mc-sub">Total {{ number_format($lastScore['total'], 1) }}{{ $lastScore['rank'] ? ' · peringkat ' . $lastScore['rank'] . ' dari ' . $lastScore['of'] : '' }}</div>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- BELUM TAMPIL --}}
                @unless($isJam)
                    <section class="mc-card">
                        <div class="mc-lbl"><span>BELUM TAMPIL DI RUN {{ $run }}</span><span>{{ $queue->count() }} RIDER</span></div>
                        <div class="mc-q">
                            @forelse($queue->take(40) as $q)
                                <div class="mc-q-i" wire:key="q-{{ $q['registration']->id }}">
                                    <b>{{ $q['rider']->name }}</b>
                                    <small>{{ $q['rider']->city ?? '—' }}</small>
                                </div>
                            @empty
                                <div class="mc-empty">Semua rider di tampilan ini sudah menjalani Run {{ $run }}.</div>
                            @endforelse
                        </div>
                        <span class="mono dim" style="font-size:10px;">Urutan tampil dipilih Operator, jadi daftar ini diurut abjad.</span>
                    </section>
                @endunless
            </div>

            {{-- Kolom kanan: leaderboard seperti di layar publik --}}
            <div class="mc-col">
                <section class="mc-card">
                    <div class="mc-lbl">
                        <span>LEADERBOARD · {{ $board['division'] ? $stageLabel($board['division']) : 'BELUM ADA DIVISI' }}</span>
                    </div>
                    @if(count($board['heats']))
                        <div class="mc-heats">
                            @foreach($board['heats'] as $h)
                                <span class="mc-heat {{ $h['state'] }}" title="{{ $h['label'] }} · {{ $h['count'] }} rider">{{ $h['name'] }}{{ $h['state'] === 'done' ? ' ✓' : '' }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if($board['display']->isEmpty() || $board['display']->every(fn ($s) => $s['rows']->isEmpty()))
                        <div class="mc-empty">Belum ada rider di divisi ini.</div>
                    @endif
                    @foreach($board['display'] as $section)
                        @if($section['rows']->isNotEmpty())
                            <div wire:key="sec-{{ $section['group']?->id ?? 'all' }}">
                                @if($section['group'] || $board['display']->count() > 1)
                                    <div class="mc-lbl" style="padding:8px 6px;background:var(--bg-2);margin-bottom:2px;">{{ $section['group']?->name ?? 'BELUM MASUK HEAT' }}</div>
                                @endif
                                @include('livewire.mc.partials.board-table', [
                                    'rows' => $section['rows'],
                                    'oneRun' => $board['division']?->format === 'JAMMING',
                                    'onCourseRiderId' => $phase === 'RUNNING' && !$isJam ? $stageRiderId : null,
                                    'holdAll' => $isJam && $jam['hold'],
                                    'markRegId' => $next['card']['reg_id'] ?? null,
                                ])
                            </div>
                        @endif
                    @endforeach
                    @if($next)<span class="mono dim" style="font-size:10px;">Kotak hijau = peserta berikutnya.</span>@endif
                </section>
            </div>
        </div>
    @endif

    {{-- ═════════════════ TAB: PESERTA ═════════════════ --}}
    @if($tab === 'peserta')
        @include('livewire.mc.partials.division-picker')
        @if($viewDivision)
            <div class="mc-card" style="margin-top:16px;">
                <input type="search" wire:model.live.debounce.250ms="search" class="mc-search" placeholder="Cari nama / kota rider…" aria-label="Cari rider">
                <div class="mc-lbl"><span>{{ $roster->count() }} RIDER{{ $search !== '' ? ' (HASIL CARI)' : '' }}</span><span>{{ $finalistCount }} FINALIS</span></div>
                @forelse($roster as $r)
                    @php
                        $c = $r['card'];
                        $status = $r['run1'] === null && $r['run2'] === null ? ['BELUM TAMPIL', false] : [($r['run2'] !== null ? 'RUN 1+2 ✓' : 'RUN 1 ✓'), true];
                    @endphp
                    <div class="mc-ros" wire:key="ros-{{ $r['registration']->id }}" x-data="{ open: false }">
                        <button type="button" @click="open = !open" :aria-expanded="open">
                            <span class="mc-rn">
                                <b>{{ $r['rider']->name }}@if($r['finalist'])<em class="lolos">FINALIS</em>@endif</b>
                                <small>{{ collect([$r['rider']->city, $r['heat']])->filter()->implode(' · ') ?: '—' }}</small>
                            </span>
                            <span style="display:flex;gap:10px;align-items:center;">
                                @if($r['total'] > 0)<span class="mc-sc tot">{{ number_format($r['total'], 1) }}</span>@endif
                                <span class="st {{ $status[1] ? 'ok' : '' }}">{{ $status[0] }}</span>
                            </span>
                        </button>
                        <div class="mc-ros-d" x-show="open" x-cloak>
                            @include('livewire.mc.partials.rider-intro', ['card' => $c, 'big' => false])
                        </div>
                    </div>
                @empty
                    <div class="mc-empty">Tidak ada rider{{ $search !== '' ? ' yang cocok' : '' }}.</div>
                @endforelse
            </div>
        @endif
    @endif

    {{-- ═════════════════ TAB: HASIL ═════════════════ --}}
    @if($tab === 'hasil')
        @include('livewire.mc.partials.division-picker')
        @if($viewDivision)
            <div class="mc-col" style="margin-top:16px;">
                <div class="mc-card">
                    <div class="mc-lbl">
                        <span>STATUS PENGUMUMAN · {{ strtoupper($viewDivision->name) }}</span>
                    </div>
                    <div class="mc-chips">
                        <span class="mc-chip">KUALIFIKASI: {{ $viewDivision->qualification_announced_at ? 'SUDAH DIUMUMKAN' : 'BELUM' }}</span>
                        <span class="mc-chip">FINAL: {{ $viewDivision->final_announced_at ? 'SUDAH DIUMUMKAN' : 'BELUM' }}</span>
                        <span class="mc-chip">TAHAP: {{ $viewDivision->best_trick_active ? 'BEST TRICK' : ($viewDivision->live_stage === 'FINAL' ? 'FINAL' : 'KUALIFIKASI') }}</span>
                    </div>
                </div>

                @if($podium->isNotEmpty())
                    <div class="mc-card stage">
                        <div class="mc-lbl"><span>🏆 PODIUM{{ $viewDivision->final_announced_at ? '' : ' (SEMENTARA — belum diumumkan Operator)' }}</span></div>
                        <div class="mc-pod">
                            @foreach($podium as $i => $p)
                                <div wire:key="pod-{{ $p['registration']->id }}">
                                    <span class="display" style="font-size:30px;color:var(--lime);">#{{ $i + 1 }}</span>
                                    <b>{{ $p['rider']->name }}</b>
                                    <span class="mono dim" style="font-size:11px;">{{ $p['rider']->city ?? '—' }}</span>
                                    <span class="mc-sc tot" style="text-align:left;">{{ number_format($p['total'], 1) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($finalRows->isNotEmpty())
                    <section class="mc-card">
                        <div class="mc-lbl"><span>HASIL FINAL{{ $viewDivision->best_trick_active || $finalRows->contains(fn ($r) => $r['best_trick_bonus'] > 0) ? ' + BEST TRICK' : '' }}</span><span>{{ $finalRows->count() }} FINALIS</span></div>
                        @include('livewire.mc.partials.board-table', ['rows' => $finalRows, 'oneRun' => $viewDivision->format === 'JAMMING'])
                    </section>
                @endif

                <section class="mc-card">
                    <div class="mc-lbl"><span>HASIL KUALIFIKASI</span></div>
                    @forelse($qualSections as $section)
                        <div wire:key="qs-{{ $section['group']?->id ?? 'none' }}">
                            @if($qualSections->count() > 1)
                                <div class="mc-lbl" style="padding:8px 6px;background:var(--bg-2);margin-bottom:2px;">{{ $section['group']?->name ?? 'BELUM MASUK HEAT' }}</div>
                            @endif
                            @include('livewire.mc.partials.board-table', ['rows' => $section['rows'], 'oneRun' => $viewDivision->format === 'JAMMING', 'finalistIds' => $finalistIds])
                        </div>
                    @empty
                        <div class="mc-empty">Belum ada rider.</div>
                    @endforelse
                </section>
            </div>
        @endif
    @endif

    {{-- ═════════════════ TAB: JADWAL ═════════════════ --}}
    @if($tab === 'jadwal')
        <div class="mc-grid">
            <div class="mc-col">
                <section class="mc-card">
                    <div class="mc-lbl"><span>RUNDOWN ACARA</span></div>
                    @forelse($schedule as $day)
                        <div wire:key="day-{{ $loop->index }}">
                            <div class="mc-day"><span class="display" style="font-size:24px;">{{ $day['day'] ?? '' }}</span><span class="badge badge-out">{{ $day['title'] ?? '' }}</span></div>
                            @foreach($day['items'] ?? [] as $item)
                                <div class="mc-sched">
                                    <span class="t">{{ $item['t'] ?? '' }}</span>
                                    <span class="label">{{ $item['name'] ?? '' }}</span>
                                    @if(!empty($item['tag']))<span class="badge badge-out">{{ $item['tag'] }}</span>@endif
                                </div>
                            @endforeach
                        </div>
                    @empty
                        <div class="mc-empty">Rundown belum diisi Admin (event &gt; Schedule).</div>
                    @endforelse
                </section>
            </div>
            <div class="mc-col">
                <section class="mc-card">
                    <div class="mc-lbl"><span>INFO EVENT</span></div>
                    <div class="display mc-name">{{ $event->title }}</div>
                    <div class="mc-facts">
                        @if($event->date)<span>{{ $event->date->translatedFormat('l, d F Y · H:i') }}</span>@endif
                        @if($event->venue)<span>{{ $event->venue }}</span>@endif
                        @if($event->city)<span>{{ $event->city }}</span>@endif
                    </div>
                    @if(!$event->prize_hidden && $event->prize)
                        <div class="mono">Total hadiah <b style="color:var(--lime);">{{ $event->prize_long }}</b></div>
                    @endif
                    @if($event->instagram)<div class="mono dim">IG: {{ $event->instagram }}</div>@endif
                    <div class="mono dim" style="font-size:12px;">Divisi: {{ $divisions->pluck('name')->implode(' · ') ?: '—' }}</div>
                </section>
                <section class="mc-card">
                    <div class="mc-lbl"><span>SPONSOR (UNTUK DISEBUT)</span></div>
                    <p class="mc-bio" style="font-size:16px;">{{ $sponsors->isEmpty() ? 'Belum ada sponsor aktif.' : $sponsors->implode(' · ') }}</p>
                </section>
            </div>
        </div>
    @endif

    {{-- ═════════════════ TAB: CATATAN ═════════════════ --}}
    @if($tab === 'catatan')
        <div class="mc-card" wire:ignore x-data="{
            key: 'mcNotes:{{ $event->id }}', text: '', saved: false,
            init() {
                try { this.text = localStorage.getItem(this.key) || ''; } catch (e) {}
                this.$watch('text', (v) => { try { localStorage.setItem(this.key, v); this.saved = true; setTimeout(() => this.saved = false, 1200); } catch (e) {} });
            }
        }">
            <div class="mc-lbl"><span>CATATAN / SCRIPT MC</span><span x-show="saved" x-cloak style="color:var(--lime);">TERSIMPAN</span></div>
            <textarea class="mc-notes" x-model="text" placeholder="Tulis catatan, jokes, atau script opening di sini. Tersimpan otomatis di perangkat ini saja."></textarea>
            <span class="mono dim" style="font-size:10px;">Disimpan di browser perangkat ini (tidak dikirim ke server dan tidak terlihat orang lain).</span>
        </div>
    @endif

    @endif
</div>
