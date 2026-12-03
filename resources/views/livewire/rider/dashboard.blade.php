@php
    $displayName = $rider?->name ?? auth()->user()->name;
    $avatarUrl   = $rider?->avatar ? asset('storage/' . $rider->avatar) : null;
    $initial     = mb_strtoupper(mb_substr($displayName, 0, 1));
    $catLabels   = \App\Models\Rider::CATEGORY_LABELS;
    $socialUrl   = function (?string $v, string $base) {
        $v = trim((string) $v);
        if ($v === '') return null;
        return str_starts_with($v, 'http') ? $v : $base . ltrim($v, '@/');
    };
@endphp
<div class="rd">
    <style>
        .rd { max-width:1120px; margin:0 auto; padding:clamp(24px,4vw,40px) clamp(16px,3vw,32px) 64px; display:flex; flex-direction:column; gap:24px; }
        .rd-tabs { display:flex; gap:4px; border-bottom:2px solid var(--ink); overflow-x:auto; }
        .rd-tab { display:inline-flex; align-items:center; gap:8px; min-height:48px; padding:0 18px; background:transparent; border:0; border-bottom:4px solid transparent; margin-bottom:-2px; color:var(--ink-dim); font-family:var(--font-mono); font-size:12px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; cursor:pointer; white-space:nowrap; }
        .rd-tab:hover { color:var(--ink); }
        .rd-tab.on { color:var(--ink); border-bottom-color:var(--lime); }
        .rd-lbl { font-family:var(--font-mono); font-size:12px; line-height:16px; font-weight:700; letter-spacing:.12em; text-transform:uppercase; color:var(--ink-dim); }
        .rd-hero { display:grid; grid-template-columns:300px minmax(0,1fr); gap:32px; padding:32px; }
        .rd-photo { position:relative; aspect-ratio:4/5; border:2px solid var(--ink); overflow:hidden; background:repeating-linear-gradient(135deg,var(--panel-2) 0 14px,var(--panel) 14px 28px); display:flex; align-items:center; justify-content:center; }
        .rd-photo img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; object-position:top center; }
        .rd-photo .rd-ini { font-family:var(--font-display,'Bebas Neue',sans-serif); font-size:170px; line-height:1; color:var(--line-strong); }
        .rd-name { font-size:clamp(56px,9vw,112px); line-height:.88; margin:0; overflow-wrap:anywhere; }
        .rd-chip { display:inline-flex; align-items:center; min-height:32px; padding:0 12px; border:2px solid var(--line-strong); font-family:var(--font-mono); font-size:12px; font-weight:700; letter-spacing:.1em; text-transform:uppercase; color:var(--ink); }
        .rd-stats { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:2px; background:var(--line-strong); }
        .rd-stat { background:var(--panel); padding:20px 24px; display:flex; flex-direction:column; gap:8px; min-width:0; }
        .rd-stat b { font-family:var(--font-display,'Bebas Neue',sans-serif); font-weight:400; font-size:clamp(40px,4.6vw,64px); line-height:.9; letter-spacing:.02em; }
        .rd-two { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(0,1fr); gap:24px; align-items:stretch; }
        .rd-row { background:var(--panel-2); padding:16px; display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .rd-form { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:20px; }
        .rd-social { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:20px; }
        .rd-field { display:flex; flex-direction:column; gap:8px; min-width:0; }
        .rd-prof { display:grid; grid-template-columns:360px minmax(0,1fr); gap:24px; align-items:start; }
        .rd-cats { display:flex; flex-wrap:wrap; gap:8px; }
        .rd-cat { position:relative; display:inline-flex; }
        .rd-cat input { position:absolute; opacity:0; inset:0; width:100%; height:100%; margin:0; cursor:pointer; }
        .rd-cat span { display:inline-flex; align-items:center; gap:8px; min-height:48px; padding:0 18px; border:2px solid var(--line-strong); color:var(--ink); font-family:var(--font-mono); font-weight:700; font-size:13px; letter-spacing:.1em; text-transform:uppercase; }
        .rd-cat input:checked + span { background:var(--ink); border-color:var(--ink); color:var(--bg); }
        .rd-cat input:checked + span::before { content:'✓'; }
        .rd-cat input:focus-visible + span { outline:3px solid var(--lime); outline-offset:2px; }
        .rd-seg { display:flex; }
        .rd-seg button { flex:1; min-height:48px; background:transparent; border:2px solid var(--line-strong); margin-left:-2px; color:var(--ink); font-family:var(--font-mono); font-weight:700; font-size:13px; letter-spacing:.1em; text-transform:uppercase; cursor:pointer; }
        .rd-seg button:first-child { margin-left:0; }
        .rd-seg button.on { background:var(--ink); border-color:var(--ink); color:var(--bg); }
        .rd-bar { min-height:88px; border-top:2px solid var(--ink); padding:0 24px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
        .rd-err { color:var(--red); font-size:12px; }
        @media (max-width:860px) {
            .rd-hero { grid-template-columns:1fr; padding:16px; gap:16px; }
            .rd-photo { aspect-ratio:1/1; }
            .rd-photo .rd-ini { font-size:120px; }
            .rd-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .rd-stats .rd-stat:last-child { grid-column:1 / -1; }
            .rd-stat { padding:16px; }
            .rd-two, .rd-prof, .rd-form, .rd-social { grid-template-columns:1fr; }
            .rd-row { flex-direction:column; align-items:flex-start; }
        }
    </style>

    {{-- Judul + notifikasi --}}
    <div class="between" style="gap:16px;">
        <span class="kicker">RIDER DASHBOARD</span>
        @if($unreadCount > 0)
            <span class="badge badge-red">{{ $unreadCount }} notif baru</span>
        @endif
    </div>

    {{-- Tab --}}
    <nav class="rd-tabs" aria-label="Dashboard">
        @foreach([
            ['overview',      'Overview'],
            ['registrations', 'Registrasi'],
            ['notifications', 'Notifikasi' . ($unreadCount > 0 ? " ({$unreadCount})" : '')],
            ['upload',        'Upload Video'],
        ] as [$k,$lbl])
            <button type="button" wire:click="$set('view','{{ $k }}')" class="rd-tab {{ ($view === $k || ($k === 'overview' && $view === 'profile')) ? 'on' : '' }}">{{ $lbl }}</button>
        @endforeach
    </nav>

    {{-- ── OVERVIEW ── --}}
    @if($view === 'overview')

        {{-- Hero: foto + profil rider (atau ajakan melengkapi profil) --}}
        @if($rider)
            <section class="panel rd-hero" aria-label="Profil rider">
                <div style="display:flex;flex-direction:column;gap:16px;">
                    <div class="rd-photo">
                        @if($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="Foto {{ $displayName }}" decoding="async">
                        @else
                            <span class="rd-ini">{{ $initial }}</span>
                            <span class="rd-lbl" style="position:absolute;left:12px;bottom:12px;">Belum ada foto</span>
                        @endif
                        @if($rider->category_list)
                            <div style="position:absolute;left:12px;top:12px;right:12px;display:flex;flex-wrap:wrap;gap:6px;">
                                @foreach($rider->category_list as $cat)
                                    <span class="badge badge-lime">{{ $catLabels[$cat] ?? $cat }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <button type="button" wire:click="$set('view','profile')" class="btn btn-ghost" style="width:100%;">{{ $avatarUrl ? 'Ganti foto' : '↑ Upload foto' }}</button>
                </div>

                <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">
                    <div class="between" style="gap:16px;flex-wrap:wrap;">
                        <span class="kicker">RIDER{{ $rider->city ? ' · ' . strtoupper($rider->city) : '' }}</span>
                        <span class="rd-lbl">Profil {{ $completeness }}% lengkap</span>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:8px;">
                        <h1 class="display rd-name">{{ $displayName }}</h1>
                        @if($rider->nick && mb_strtolower($rider->nick) !== mb_strtolower($displayName))
                            <span class="dim" style="font-size:20px;line-height:24px;font-weight:700;">a.k.a. {{ $rider->nick }}</span>
                        @endif
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:8px;">
                        @if($rider->city)<span class="rd-chip">{{ $rider->city }}</span>@endif
                        @if($rider->age)<span class="rd-chip">{{ $rider->age }} tahun</span>@endif
                        @if($rider->sponsor)<span class="rd-chip" style="border-color:var(--lime);color:var(--lime);">Sponsor · {{ $rider->sponsor }}</span>@endif
                    </div>

                    @if($rider->bio)
                        <p style="margin:0;font-size:15px;line-height:22px;max-width:60ch;">{{ $rider->bio }}</p>
                    @else
                        <p class="dim" style="margin:0;font-size:15px;line-height:22px;max-width:60ch;">Belum ada bio. Tulis singkat tentang gaya dan targetmu di tab Profil.</p>
                    @endif

                    @php
                        $socials = array_filter([
                            ['IG', $rider->ig, $socialUrl($rider->ig, 'https://www.instagram.com/')],
                            ['YT', $rider->yt, $socialUrl($rider->yt, 'https://www.youtube.com/@')],
                            ['TT', $rider->tt, $socialUrl($rider->tt, 'https://www.tiktok.com/@')],
                        ], fn ($x) => $x[2]);
                    @endphp
                    @if($socials)
                        <div style="display:flex;flex-wrap:wrap;gap:12px;">
                            @foreach($socials as [$net, $label, $url])
                                <a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-ghost" style="padding:15px 18px;">{{ $net }} · {{ $label }}</a>
                            @endforeach
                        </div>
                    @endif

                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;border-top:2px solid var(--line);padding-top:20px;margin-top:auto;">
                        <button type="button" wire:click="$set('view','profile')" class="btn">Edit profil</button>
                        @if($rider->slug)
                            <a href="{{ route('riders.show', $rider->slug) }}" class="btn btn-ghost">Lihat profil publik →</a>
                        @endif
                        <div style="flex:1;min-width:160px;display:flex;flex-direction:column;gap:6px;margin-left:8px;">
                            <div style="height:8px;background:var(--line-strong);"><div style="width:{{ $completeness }}%;height:8px;background:var(--lime);"></div></div>
                            <span class="mono dim" style="font-size:12px;">{{ $profileHint ?? 'Profil sudah lengkap' }}</span>
                        </div>
                    </div>
                </div>
            </section>
        @else
            <section class="panel rd-hero" aria-label="Lengkapi profil">
                <div class="rd-photo" style="flex-direction:column;gap:12px;">
                    <span class="rd-ini" style="font-size:96px;">+</span>
                    <span class="rd-lbl">Belum ada foto</span>
                </div>
                <div style="display:flex;flex-direction:column;gap:24px;min-width:0;">
                    <span class="kicker">LANGKAH 1 DARI 3</span>
                    <div style="display:flex;flex-direction:column;gap:12px;">
                        <h1 class="display" style="font-size:clamp(44px,7vw,88px);line-height:.9;margin:0;">LENGKAPI PROFIL RIDER</h1>
                        <p class="dim" style="margin:0;font-size:15px;line-height:22px;max-width:56ch;">Profil dipakai di halaman publik, papan skor, dan kartu hasil. Isi data singkat dan upload foto supaya namamu tampil lengkap.</p>
                    </div>
                    <ol style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;">
                        <li class="rd-row" style="justify-content:flex-start;gap:16px;border:2px solid var(--lime);">
                            <span class="display" style="font-size:32px;color:var(--lime);width:40px;">01</span>
                            <span style="font-size:18px;font-weight:700;flex:1;">Buat profil rider</span>
                            <span class="badge badge-lime">Sekarang</span>
                        </li>
                        <li class="rd-row" style="justify-content:flex-start;gap:16px;">
                            <span class="display dim" style="font-size:32px;width:40px;">02</span>
                            <span class="dim" style="font-size:18px;font-weight:700;flex:1;">Upload foto profil</span>
                        </li>
                        <li class="rd-row" style="justify-content:flex-start;gap:16px;">
                            <span class="display dim" style="font-size:32px;width:40px;">03</span>
                            <span class="dim" style="font-size:18px;font-weight:700;flex:1;">Daftar event pertama</span>
                        </li>
                    </ol>
                    <div style="margin-top:auto;">
                        <button type="button" wire:click="$set('view','profile')" class="btn btn-lime btn-lg">Buat profil →</button>
                    </div>
                </div>
            </section>
        @endif

        {{-- Statistik --}}
        <section class="panel rd-stats" aria-label="Statistik" style="padding:0;">
            <div class="rd-stat">
                <span class="rd-lbl">Poin nasional</span>
                <b style="color:{{ $rider ? 'var(--lime)' : 'var(--ink-dim)' }};">{{ $rider ? number_format((int) $rider->points, 0, ',', '.') : '—' }}</b>
                @if($rider)<span class="mono dim" style="font-size:12px;">Peringkat #{{ $rank }}</span>@endif
            </div>
            <div class="rd-stat"><span class="rd-lbl">Menang</span><b>{{ $rider ? (int) $rider->wins : '—' }}</b></div>
            <div class="rd-stat"><span class="rd-lbl">Podium</span><b>{{ $rider ? (int) $rider->podiums : '—' }}</b></div>
            <div class="rd-stat"><span class="rd-lbl">Kompetisi</span><b>{{ $rider ? (int) $rider->comps : $registrations->count() }}</b></div>
            <div class="rd-stat"><span class="rd-lbl">Skor terbaik</span><b>{{ $rider && $rider->best_score > 0 ? number_format($rider->best_score, 1) : '—' }}</b></div>
        </section>

        {{-- Registrasi + aksi --}}
        <div class="rd-two">
            <section class="panel" style="padding:24px;display:flex;flex-direction:column;gap:16px;" aria-label="Registrasi terbaru">
                <div class="between" style="gap:12px;">
                    <span class="rd-lbl">Registrasi terbaru</span>
                    @if($registrations->count() > 3)
                        <button type="button" wire:click="$set('view','registrations')" class="mono" style="font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;background:none;border:0;color:var(--ink);cursor:pointer;">Lihat semua →</button>
                    @endif
                </div>
                @forelse($registrations->take(3) as $reg)
                    <div class="rd-row">
                        <div style="display:flex;flex-direction:column;gap:4px;min-width:0;">
                            <span style="font-size:18px;line-height:22px;font-weight:700;">{{ $reg->event?->title ?? 'Event' }}</span>
                            <span class="mono dim" style="font-size:12px;">{{ strtoupper((string) $reg->category) }}@if($reg->competition_category) · {{ strtoupper((string) $reg->competition_category) }}@endif</span>
                        </div>
                        <div class="flex gap-s" style="flex-shrink:0;flex-wrap:wrap;">
                            <span class="badge badge-{{ match($reg->status){ 'APPROVED'=>'lime','REJECTED'=>'out',default=>'red' } }}">{{ $reg->status }}</span>
                            <span class="badge badge-{{ match($reg->payment_status){ 'VERIFIED'=>'lime','UNPAID'=>'out',default=>'red' } }}">{{ $reg->payment_status }}</span>
                        </div>
                    </div>
                @empty
                    <div class="rd-row" style="flex-direction:column;align-items:center;text-align:center;padding:32px 16px;gap:12px;">
                        <span style="font-size:18px;font-weight:700;">Belum ada registrasi</span>
                        <span class="dim" style="font-size:15px;line-height:22px;max-width:40ch;">Daftar event pertamamu, lalu statusnya muncul di sini.</span>
                        <a href="{{ route('events') }}" class="btn btn-ghost" style="margin-top:8px;">Lihat daftar event</a>
                    </div>
                @endforelse
            </section>

            <div style="display:flex;flex-direction:column;gap:24px;">
                <section class="panel" style="padding:24px;display:flex;flex-direction:column;gap:12px;" aria-label="Aksi cepat">
                    <span class="rd-lbl">Aksi cepat</span>
                    <a href="{{ route('register') }}" class="btn btn-lime btn-lg" style="width:100%;">+ Daftar event baru</a>
                    <button type="button" wire:click="$set('view','upload')" class="btn btn-ghost" style="width:100%;">▶ Upload video</button>
                    <button type="button" wire:click="$set('view','notifications')" class="btn btn-ghost" style="width:100%;gap:8px;">Notifikasi @if($unreadCount > 0)<span class="badge badge-red">{{ $unreadCount }}</span>@endif</button>
                </section>

                @if($latestNotifications->isNotEmpty())
                    <section class="panel" style="padding:24px;display:flex;flex-direction:column;gap:16px;flex:1;" aria-label="Notifikasi terbaru">
                        <span class="rd-lbl">Notifikasi terbaru</span>
                        @foreach($latestNotifications as $notif)
                            <div style="display:flex;gap:12px;align-items:flex-start;opacity:{{ $notif->read_at ? '.6' : '1' }};">
                                <span style="width:10px;height:10px;border-radius:999px;background:{{ $notif->read_at ? 'var(--line-strong)' : 'var(--lime)' }};margin-top:7px;flex-shrink:0;"></span>
                                <div style="display:flex;flex-direction:column;gap:4px;min-width:0;">
                                    <span style="font-size:15px;line-height:22px;font-weight:700;">{{ $notif->title }}</span>
                                    <span class="dim" style="font-size:15px;line-height:22px;">{{ \Illuminate\Support\Str::limit($notif->body, 110) }}</span>
                                    <span class="mono dim" style="font-size:12px;">{{ $notif->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </section>
                @endif
            </div>
        </div>
    @endif

    {{-- ── REGISTRASI ── --}}
    @if($view === 'registrations')
        @if($registrations->count())
            <div class="col" style="gap:12px;">
                @foreach($registrations as $reg)
                    <div class="panel" style="padding:18px;">
                        <div class="between" style="flex-wrap:wrap;gap:8px;">
                            <div class="col" style="gap:4px;">
                                <span class="label" style="font-size:15px;">{{ $reg->event?->title ?? 'Event' }}</span>
                                <span class="mono dim" style="font-size:10px;">{{ $reg->entry_code }} · {{ $reg->category }}</span>
                                @if($reg->competition_category)
                                    <span class="mono dim" style="font-size:10px;">Kategori: {{ $reg->competition_category }}</span>
                                @endif
                            </div>
                            <div class="flex gap-s" style="align-items:center;flex-wrap:wrap;">
                                <span class="badge badge-{{ match($reg->status){ 'APPROVED'=>'lime','REJECTED'=>'out',default=>'red' } }}">{{ $reg->status }}</span>
                                <span class="badge badge-{{ match($reg->payment_status){ 'VERIFIED'=>'lime','UNPAID'=>'out',default=>'red' } }}">{{ $reg->payment_status }}</span>
                            </div>
                        </div>
                        <div style="margin-top:10px;">
                            <a href="{{ route('notifications', $reg->entry_code) }}" class="btn btn-sm btn-ghost">Lihat Notifikasi →</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="panel center col" style="padding:50px;gap:12px;text-align:center;">
                <span style="font-size:40px;">📋</span>
                <p class="dim">Belum ada registrasi. Daftar event dulu!</p>
                <a href="{{ route('register') }}" class="btn btn-lime">Daftar Sekarang</a>
            </div>
        @endif
    @endif

    {{-- ── NOTIFIKASI ── --}}
    @if($view === 'notifications')
        @if($unreadCount > 0)
            <div style="margin-bottom:16px;">
                <button wire:click="markAllRead" class="btn btn-ghost btn-sm">✓ Tandai Semua Dibaca</button>
            </div>
        @endif

        @if(isset($notifications) && $notifications->count())
            <div class="col" style="gap:8px;">
                @foreach($notifications as $notif)
                    <div class="panel" style="padding:16px;opacity:{{ $notif->read_at ? '0.6' : '1' }};border-left:3px solid {{ $notif->read_at ? 'var(--line)' : 'var(--lime)' }};">
                        <div class="between" style="flex-wrap:wrap;gap:6px;">
                            <div class="col" style="gap:4px;">
                                <span class="label" style="font-size:14px;">{{ $notif->title }}</span>
                                <p style="font-size:13px;color:var(--ink-dim);margin:4px 0;">{{ $notif->body }}</p>
                                <span class="mono dim" style="font-size:10px;">{{ $notif->created_at->diffForHumans() }}</span>
                            </div>
                            @if(!$notif->read_at)
                                <button wire:click="markNotificationRead({{ $notif->id }})" class="btn btn-sm btn-ghost" style="font-size:11px;">Tandai Dibaca</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="panel center col" style="padding:50px;gap:12px;text-align:center;">
                <span style="font-size:40px;">🔔</span>
                <p class="dim">Belum ada notifikasi.</p>
            </div>
        @endif
    @endif

    {{-- ── PROFIL ── --}}
    @if($view === 'profile')
        <div>
            <button type="button" wire:click="$set('view','overview')" class="btn btn-ghost btn-sm">← Kembali ke overview</button>
        </div>
        @if(!$rider)
            <div class="panel" style="padding:24px;max-width:560px;">
                <span class="kicker" style="display:block;margin-bottom:4px;">BUAT PROFIL RIDER</span>
                <p class="mono dim" style="font-size:12px;margin-bottom:20px;">Lengkapi data di bawah. Foto, bio, dan tautan sosial bisa ditambah setelah profil jadi.</p>

                @if($createProfileError)
                    <div style="padding:12px 16px;background:var(--bg-2);border-left:3px solid var(--red);margin-bottom:16px;">
                        <span class="label" style="font-size:13px;color:var(--red);">{{ $createProfileError }}</span>
                    </div>
                @endif

                <div class="col" style="gap:16px;">
                    <div class="rd-field">
                        <label class="rd-lbl" for="pf-nick">Nama panggilan</label>
                        <input id="pf-nick" wire:model="profileNick" type="text" class="input-field">
                        @error('profileNick') <span class="rd-err">{{ $message }}</span> @enderror
                    </div>
                    <div class="rd-field">
                        <label class="rd-lbl" for="pf-city">Kota</label>
                        <input id="pf-city" wire:model="profileCity" type="text" class="input-field">
                        @error('profileCity') <span class="rd-err">{{ $message }}</span> @enderror
                    </div>
                    <div class="rd-field">
                                <label class="rd-lbl" for="pf-dob">Tanggal lahir</label>
                                <input id="pf-dob" wire:model="profileDob" type="date" min="{{ now()->subYears(80)->toDateString() }}" max="{{ now()->subYears(5)->toDateString() }}" class="input-field">
                                @error('profileDob') <span class="rd-err">{{ $message }}</span> @else <span class="mono dim" style="font-size:12px;">Usia dihitung otomatis</span> @enderror
                            </div>
<div class="rd-field">
    <span class="rd-lbl" id="cat-lbl">Kategori <span style="text-transform:none;letter-spacing:0;">(bisa lebih dari satu)</span></span>
    <div class="rd-cats" role="group" aria-labelledby="cat-lbl">
        @foreach($catLabels as $v => $l)
            <label class="rd-cat"><input type="checkbox" wire:model="profileCategories" value="{{ $v }}"><span>{{ $l }}</span></label>
        @endforeach
    </div>
    @error('profileCategories') <span class="rd-err">{{ $message }}</span> @enderror
</div>

                    <button type="button" wire:click="createProfile" class="btn btn-lime btn-lg" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="createProfile">+ Buat profil</span>
                        <span wire:loading wire:target="createProfile">Menyimpan...</span>
                    </button>
                </div>
            </div>
        @else
            <div class="rd-prof">

                {{-- Foto --}}
                <section class="panel" style="padding:24px;display:flex;flex-direction:column;gap:16px;" aria-label="Foto profil">
                    <span class="rd-lbl">Foto profil</span>

                    <div class="rd-photo">
                        @if($avatarFile)
                            <img src="{{ $avatarFile->temporaryUrl() }}" alt="Pratinjau foto baru">
                            <span class="badge badge-lime" style="position:absolute;left:12px;bottom:12px;">Pratinjau</span>
                        @elseif($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="Foto profil saat ini">
                        @else
                            <span class="rd-ini">{{ $initial }}</span>
                            <span class="rd-lbl" style="position:absolute;left:12px;bottom:12px;">Belum ada foto</span>
                        @endif
                    </div>

                    @if($avatarSaved)
                        <div style="padding:12px 16px;background:var(--bg-2);border-left:3px solid var(--lime);">
                            <span class="label" style="font-size:13px;color:var(--lime);">✓ Foto profil diperbarui</span>
                        </div>
                    @endif
                    @if($avatarError)
                        <div style="padding:12px 16px;background:var(--bg-2);border-left:3px solid var(--red);">
                            <span class="label" style="font-size:13px;color:var(--red);">{{ $avatarError }}</span>
                        </div>
                    @endif

                    <label for="avatarFile" class="btn btn-ghost" style="width:100%;">↑ Pilih foto {{ $avatarUrl ? 'baru' : '' }}</label>
                    <input id="avatarFile" wire:model="avatarFile" type="file" accept="image/*" style="position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;">
                    @error('avatarFile') <span class="rd-err">{{ $message }}</span> @enderror

                    @if($avatarFile)
                        <button type="button" wire:click="uploadAvatar" class="btn btn-lime" style="width:100%;" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="uploadAvatar">↑ Simpan foto</span>
                            <span wire:loading wire:target="uploadAvatar">Mengupload...</span>
                        </button>
                    @endif

                    <span class="mono dim" style="font-size:12px;line-height:18px;">JPG · PNG · WEBP · maks 2 MB</span>
                    <div style="background:var(--panel-2);padding:12px 16px;display:flex;flex-direction:column;gap:4px;">
                        <span class="rd-lbl" style="color:var(--ink);">Tips foto</span>
                        <span class="dim" style="font-size:15px;line-height:22px;">Foto tegak 4:5 dengan wajah di bagian atas. Dipakai di profil publik, papan skor, dan kartu hasil.</span>
                    </div>
                </section>

                {{-- Data rider --}}
                <section class="panel" style="display:flex;flex-direction:column;" aria-label="Data rider">
                    <div style="padding:24px;display:flex;flex-direction:column;gap:24px;">
                        <span class="rd-lbl">Data rider</span>

                        <div class="rd-form">
                            <div class="rd-field">
                                <label class="rd-lbl" for="pf-nick">Nama panggilan</label>
                                <input id="pf-nick" wire:model="profileNick" type="text" class="input-field">
                                @error('profileNick') <span class="rd-err">{{ $message }}</span> @enderror
                            </div>
                            <div class="rd-field">
                                <label class="rd-lbl" for="pf-city">Kota</label>
                                <input id="pf-city" wire:model="profileCity" type="text" class="input-field">
                                @error('profileCity') <span class="rd-err">{{ $message }}</span> @enderror
                            </div>
                            <div class="rd-field">
                                <label class="rd-lbl" for="pf-dob">Tanggal lahir</label>
                                <input id="pf-dob" wire:model="profileDob" type="date" min="{{ now()->subYears(80)->toDateString() }}" max="{{ now()->subYears(5)->toDateString() }}" class="input-field">
                                @error('profileDob') <span class="rd-err">{{ $message }}</span> @else <span class="mono dim" style="font-size:12px;">Usia dihitung otomatis</span> @enderror
                            </div>
                            <div class="rd-field">
                                <label class="rd-lbl" for="pf-sponsor">Sponsor</label>
                                <input id="pf-sponsor" wire:model="profileSponsor" type="text" class="input-field">
                                @error('profileSponsor') <span class="rd-err">{{ $message }}</span> @enderror
                            </div>
<div class="rd-field" style="grid-column:1 / -1;">
    <span class="rd-lbl" id="cat-lbl">Kategori <span style="text-transform:none;letter-spacing:0;">(bisa lebih dari satu)</span></span>
    <div class="rd-cats" role="group" aria-labelledby="cat-lbl">
        @foreach($catLabels as $v => $l)
            <label class="rd-cat"><input type="checkbox" wire:model="profileCategories" value="{{ $v }}"><span>{{ $l }}</span></label>
        @endforeach
    </div>
    @error('profileCategories') <span class="rd-err">{{ $message }}</span> @enderror
</div>
                        </div>

                        <div class="rd-field">
                            <label class="rd-lbl" for="pf-bio">Bio</label>
                            <textarea id="pf-bio" wire:model="profileBio" rows="4" maxlength="240" class="input-field" style="resize:vertical;line-height:22px;"></textarea>
                            <span class="mono dim" style="font-size:12px;align-self:flex-end;">Maks 240 karakter</span>
                            @error('profileBio') <span class="rd-err">{{ $message }}</span> @enderror
                        </div>

                        <div style="border-top:2px solid var(--line);padding-top:24px;display:flex;flex-direction:column;gap:16px;">
                            <span class="rd-lbl">Tautan sosial</span>
                            <div class="rd-social">
                                <div class="rd-field">
                                    <label class="rd-lbl" for="pf-ig">Instagram</label>
                                    <input id="pf-ig" wire:model="profileIg" type="text" class="input-field" placeholder="@username">
                                    @error('profileIg') <span class="rd-err">{{ $message }}</span> @enderror
                                </div>
                                <div class="rd-field">
                                    <label class="rd-lbl" for="pf-yt">YouTube</label>
                                    <input id="pf-yt" wire:model="profileYt" type="text" class="input-field" placeholder="nama channel">
                                    @error('profileYt') <span class="rd-err">{{ $message }}</span> @enderror
                                </div>
                                <div class="rd-field">
                                    <label class="rd-lbl" for="pf-tt">TikTok</label>
                                    <input id="pf-tt" wire:model="profileTt" type="text" class="input-field" placeholder="@username">
                                    @error('profileTt') <span class="rd-err">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Action bar --}}
                    <div class="rd-bar">
                        <span style="display:flex;align-items:center;gap:10px;font-size:15px;line-height:22px;">
                            @if($profileSaved)
                                <span style="width:10px;height:10px;border-radius:999px;background:var(--lime);display:inline-block;" wire:dirty.remove></span>
                                <span wire:dirty.remove style="color:var(--lime);">Profil tersimpan</span>
                            @else
                                <span wire:dirty.remove class="dim">Isi data lalu simpan</span>
                            @endif
                            <span wire:dirty style="display:none;align-items:center;gap:10px;">
                                <span style="width:10px;height:10px;border-radius:999px;background:#ffb020;display:inline-block;"></span>Perubahan belum disimpan
                            </span>
                        </span>
                        <button type="button" wire:click="saveProfile" class="btn btn-lime btn-lg" wire:loading.attr="disabled" wire:target="saveProfile">
                            <span wire:loading.remove wire:target="saveProfile">Simpan profil</span>
                            <span wire:loading wire:target="saveProfile">Menyimpan...</span>
                        </button>
                    </div>
                </section>
            </div>
        @endif
    @endif

    {{-- ── UPLOAD VIDEO ── --}}
    @if($view === 'upload')
        @if($uploadSuccess)
            <div class="panel" style="padding:20px;border-left:3px solid var(--lime);margin-bottom:20px;">
                <span class="label" style="color:var(--lime);">✓ Link video berhasil dikirim! Menunggu review dari judge.</span>
            </div>
        @endif
        @if($uploadError)
            <div class="panel" style="padding:20px;border-left:3px solid var(--red);margin-bottom:20px;">
                <span class="label" style="color:var(--red);">{{ $uploadError }}</span>
            </div>
        @endif

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;" class="prof-grid">
            <div class="panel" style="padding:22px;">
                <span class="kicker" style="display:block;margin-bottom:4px;">SUBMIT LINK VIDEO</span>
                <p class="mono dim" style="font-size:11px;margin-bottom:16px;">Post video di Instagram, lalu paste link-nya di sini.</p>

                <div class="col" style="gap:14px;">
                    <div>
                        <span class="mono dim" style="font-size:10px;display:block;margin-bottom:6px;">TIPE MATCH</span>
                        <select wire:model.live="selectedMatchType" class="input-field" style="width:100%;">
                            <option value="QUALIFICATION">Qualification</option>
                            <option value="PLAYOFF">Playoff (Bracket)</option>
                        </select>
                    </div>

                    <div>
                        <span class="mono dim" style="font-size:10px;display:block;margin-bottom:6px;">PILIH MATCH</span>
                        <select wire:model.live="selectedMatchId" class="input-field" style="width:100%;">
                            <option value="0">— pilih match —</option>
                            @if($selectedMatchType === 'QUALIFICATION')
                                @forelse(isset($qualMatches) ? $qualMatches : [] as $m)
                                    <option value="{{ $m->id }}">
                                        {{ $m->qualificationRound?->event?->title }} — {{ $m->qualificationRound?->name }}
                                        ({{ $m->riderA?->name ?? '?' }} vs {{ $m->riderB?->name ?? '?' }})
                                    </option>
                                @empty
                                    <option disabled>Tidak ada qualification match</option>
                                @endforelse
                            @else
                                @forelse(isset($bracketMatches) ? $bracketMatches : [] as $m)
                                    <option value="{{ $m->id }}">
                                        {{ $m->bracket?->event?->title }} — {{ $m->round }}
                                        ({{ $m->riderA?->name ?? '?' }} vs {{ $m->riderB?->name ?? '?' }})
                                    </option>
                                @empty
                                    <option disabled>Tidak ada bracket match</option>
                                @endforelse
                            @endif
                        </select>
                    </div>

                    {{-- Trick yang harus dilakukan --}}
                    @if($selectedMatchId && isset($selectedTrick))
                        @if($selectedTrick)
                            <div style="padding:14px 16px;background:var(--bg-2);border:2px solid var(--lime);border-radius:3px;">
                                <span class="mono" style="font-size:9px;letter-spacing:0.14em;color:var(--lime);display:block;margin-bottom:6px;">TRICK YANG HARUS DILAKUKAN</span>
                                <span class="label" style="font-size:15px;">{{ $selectedTrick->name }}</span>
                                @if($selectedTrick->difficulty)
                                    <span class="badge badge-{{ match($selectedTrick->difficulty){ 'Easy'=>'lime','Medium'=>'out','Hard'=>'red',default=>'out' } }}" style="margin-left:8px;font-size:9px;">{{ strtoupper($selectedTrick->difficulty) }}</span>
                                @endif
                                @if($selectedTrick->description)
                                    <p class="mono dim" style="font-size:12px;margin-top:8px;line-height:1.5;">{{ $selectedTrick->description }}</p>
                                @endif
                            </div>
                        @else
                            <div style="padding:12px 16px;background:var(--bg-2);border:1px solid var(--line);border-radius:3px;">
                                <span class="mono dim" style="font-size:11px;">Belum ada trick yang ditentukan untuk match ini.</span>
                            </div>
                        @endif
                    @endif

                    <div>
                        <span class="mono dim" style="font-size:10px;display:block;margin-bottom:6px;">LINK INSTAGRAM</span>
                        <input wire:model="videoUrl" type="url"
                            placeholder="https://www.instagram.com/reel/ABC123/"
                            style="width:100%;padding:12px 14px;background:var(--surface);border:2px solid var(--line);border-radius:3px;color:var(--ink);font-family:inherit;font-size:13px;outline:none;"
                            onfocus="this.style.borderColor='var(--lime)'" onblur="this.style.borderColor='var(--line)'">
                        @error('videoUrl') <p style="color:var(--red);font-size:12px;margin-top:4px;">{{ $message }}</p> @enderror
                        <p class="mono dim" style="font-size:10px;margin-top:6px;">
                            Format: <code>https://www.instagram.com/p/KODE/</code> atau <code>/reel/KODE/</code>
                        </p>
                    </div>

                    {{-- Preview link Instagram --}}
                    @if($videoUrl && preg_match('#instagram\.com/(p|reel)/([A-Za-z0-9_-]+)#', $videoUrl, $igm))
                        <div>
                            <span class="mono dim" style="font-size:10px;display:block;margin-bottom:6px;">PREVIEW</span>
                            <iframe
                                src="https://www.instagram.com/p/{{ $igm[2] }}/embed/"
                                width="100%" height="300"
                                style="border:none;border-radius:4px;background:#000;"
                                allowfullscreen scrolling="no" frameborder="0">
                            </iframe>
                        </div>
                    @endif

                    <button wire:click="submitVideo" class="btn btn-lime" wire:loading.attr="disabled" @if(!$selectedMatchId) disabled @endif>
                        <span wire:loading.remove wire:target="submitVideo">▶ Submit Link</span>
                        <span wire:loading wire:target="submitVideo">Mengirim...</span>
                    </button>
                </div>
            </div>

            <div class="panel" style="padding:22px;">
                <span class="kicker" style="display:block;margin-bottom:16px;">RIWAYAT SUBMISSION</span>
                @if(isset($submissions) && $submissions->count())
                    <div class="col" style="gap:10px;">
                        @foreach($submissions as $sub)
                            <div style="padding:12px;background:var(--bg-2);border-radius:3px;border:1px solid var(--line);">
                                <div class="between" style="margin-bottom:4px;">
                                    <span class="mono" style="font-size:10px;">{{ $sub->match_type }} #{{ $sub->match_id }}</span>
                                    <span class="badge badge-{{ match($sub->status){ 'APPROVED'=>'lime','REJECTED'=>'out','NEED_REUPLOAD'=>'red',default=>'red' } }}" style="font-size:9px;">{{ $sub->status }}</span>
                                </div>
                                @if($sub->judge_feedback)
                                    <p style="font-size:12px;color:var(--ink-dim);margin-top:4px;">{{ $sub->judge_feedback }}</p>
                                @endif
                                <span class="mono dim" style="font-size:10px;">{{ $sub->created_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="center col" style="padding:30px;gap:8px;text-align:center;">
                        <span style="font-size:32px;">▶</span>
                        <p class="dim" style="font-size:13px;">Belum ada submission.</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

</div>
