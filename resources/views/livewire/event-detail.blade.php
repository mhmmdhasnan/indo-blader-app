<div>
    {{-- Hero --}}
    <div style="border-bottom:2px solid var(--ink);position:relative;overflow:hidden;">
        @if($event->banner)
            <div style="position:absolute;inset:0;background:url('{{ Storage::url($event->banner) }}') center/cover no-repeat;"></div>
        @else
            <div class="ph no-label scanlines" style="position:absolute;inset:0;"></div>
        @endif
        <div style="position:absolute;inset:0;background:linear-gradient(180deg,color-mix(in srgb,var(--bg) 40%,transparent),var(--bg));"></div>
        <div class="wrap" style="position:relative;padding-top:40px;padding-bottom:34px;">
            <a href="{{ route('events') }}" class="mono dim" style="font-size:11px;letter-spacing:0.14em;">← ALL EVENTS</a>
            <div style="margin-top:22px;">
                <div class="flex gap-s" style="margin-bottom:14px;flex-wrap:wrap;align-items:center;">
                    <x-status-badge :status="$event->status" />
                    <span class="badge badge-out">{{ $event->edition }}</span>
                    @foreach($event->categories as $cat)
                        <x-cat-badge :cat="$cat" />
                    @endforeach
                </div>
                <h1 class="display" style="font-size:clamp(44px,8vw,96px);margin:0 0 8px;">{{ $event->title }}</h1>
                <div class="flex gap-m" style="flex-wrap:wrap;align-items:center;">
                    <span class="dim">📍 {{ $event->venue }}, {{ $event->city }}</span>
                    <span class="mono dim" style="font-size:13px;letter-spacing:0.12em;">{{ $event->date_label }}</span>
                    @unless($event->prize_hidden)
                        <span class="display tnum text-glow-lime" style="font-size:22px;color:var(--lime);">{{ $event->prize_long }}</span>
                    @endunless
                </div>
            </div>
        </div>
    </div>

    {{-- CTA strip --}}
    <div style="border-bottom:2px solid var(--ink);background:var(--bg-2);">
        <div class="wrap between" style="padding-block:20px;gap:16px;flex-wrap:wrap;">
            <div class="flex gap-s" style="flex-wrap:wrap;align-items:center;">
                <div style="height:6px;width:160px;background:var(--panel-2);border:1px solid var(--line);">
                    <div style="height:100%;width:{{ $event->fill_pct }}%;background:{{ $event->fill_pct > 85 ? 'var(--red)' : 'var(--lime)' }};"></div>
                </div>
                <span class="mono tnum" style="font-size:13px;font-weight:700;">{{ $event->filled }}{{ $event->slots !== null ? '/'.$event->slots : '' }} spots filled</span>
                <span class="mono dim" style="font-size:12px;">· {{ $event->riders_count }} rider</span>
            </div>
            <div class="flex gap-s">
                @auth
                    @if(auth()->user()->isRider())
                        <a href="{{ route('register') }}" class="btn btn-lime">Register Now →</a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="btn btn-lime">Login untuk Daftar →</a>
                @endauth
                <a href="{{ route('live') }}" class="btn btn-ghost btn-sm"><span class="live-dot" style="margin-right:6px;"></span>Watch Live</a>
            </div>
        </div>
    </div>

    {{-- Tabs --}}
    <div style="border-bottom:2px solid var(--ink);background:var(--bg);">
        <div class="wrap flex" style="gap:0;overflow-x:auto;">
            @foreach(['OVERVIEW','COMPETITOR','LEADERBOARD','SCHEDULE','CATEGORIES','RULES','PRIZE','LOCATION'] as $t)
                <button wire:click="$set('tab','{{ $t }}')" class="label" style="
                    font-size:12px;padding:18px 20px;border-bottom:3px solid {{ $tab === $t ? 'var(--lime)' : 'transparent' }};
                    color:{{ $tab === $t ? 'var(--ink)' : 'var(--ink-dim)' }};white-space:nowrap;transition:color .15s;
                ">{{ $t }}</button>
            @endforeach
        </div>
    </div>

    <div class="wrap section" style="padding-top:40px;">

        @if($tab === 'OVERVIEW')
            <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:34px;" class="prof-grid">
                <div>
                    <p style="font-size:17px;line-height:1.6;margin-bottom:30px;">{{ $event->blurb }}</p>
                    <div class="panel" style="overflow:hidden;">
                        @foreach([['DATE',$event->date_label],['VENUE',$event->venue],['CITY',$event->city],['PRIZE',$event->prize_hidden ? 'TBA' : $event->prize_long],['SLOTS',($event->slots !== null ? $event->slots.' competitors' : 'Unlimited')],['FORMAT','Single Elimination']] as [$lbl,$val])
                            <div class="between" style="padding:14px 18px;border-bottom:1px solid var(--line);">
                                <span class="mono dim" style="font-size:11px;letter-spacing:0.12em;">{{ $lbl }}</span>
                                <span class="label" style="font-size:14px;">{{ $val }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col" style="gap:20px;">
                    <div class="panel halftone center col" style="padding:30px;gap:10px;text-align:center;">
                        <span class="kicker">PRIZE POOL</span>
                        @if($event->prize_hidden)
                            <span class="display" style="font-size:clamp(28px,5vw,44px);color:var(--ink-dim);">TO BE ANNOUNCED</span>
                        @else
                            <span class="display tnum text-glow-lime" style="font-size:clamp(44px,8vw,80px);color:var(--lime);">{{ $event->prize_formatted }}</span>
                        @endif
                        @auth
                            @if(auth()->user()->isRider())
                                <a href="{{ route('register') }}" class="btn btn-lime btn-sm" style="margin-top:10px;">Register →</a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="btn btn-ghost btn-sm" style="margin-top:10px;">Login untuk Daftar</a>
                        @endauth
                    </div>
                    @foreach($event->categories as $cat)
                        @php
                            $descs = ['STREET'=>'Rails, ledges, stairs and gaps.','PARK'=>'Bowls, transfers and flow lines.','VERT'=>'Big air on the mega ramp.','FLAT'=>'Footwork and balance combos.','MINIRAMP'=>'Quick transitions and lines on a compact ramp.'];
                        @endphp
                        <div class="panel" style="padding:18px;">
                            <x-cat-badge :cat="$cat" />
                            <p class="dim" style="font-size:13px;margin-top:10px;line-height:1.5;">{{ $descs[$cat] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($tab === 'SCHEDULE' && empty($schedule))
            <div class="panel center col" style="padding:40px;gap:8px;text-align:center;max-width:620px;">
                <span class="kicker">SCHEDULE</span>
                <span class="display" style="font-size:clamp(28px,5vw,40px);color:var(--ink-dim);">TBA</span>
                <p class="dim" style="font-size:13px;">Jadwal akan diumumkan lebih lanjut oleh penyelenggara.</p>
            </div>
        @elseif($tab === 'SCHEDULE')
            <div class="col" style="gap:30px;">
                @foreach($schedule as $day)
                    <div>
                        <div class="between" style="margin-bottom:16px;padding-bottom:12px;border-bottom:2px solid var(--ink);">
                            <span class="display" style="font-size:26px;">{{ $day['day'] }}</span>
                            <span class="badge badge-out">{{ $day['title'] }}</span>
                        </div>
                        <div class="col" style="gap:0;">
                            @foreach($day['items'] as $item)
                                <div class="between" style="padding:14px 0;border-bottom:1px solid var(--line);">
                                    <div class="flex" style="gap:20px;align-items:center;">
                                        <span class="mono" style="font-size:13px;color:var(--lime);font-weight:700;min-width:50px;">{{ $item['t'] }}</span>
                                        <span class="label" style="font-size:15px;">{{ $item['name'] }}</span>
                                    </div>
                                    <x-cat-badge :cat="$item['tag']" :sm="true" />
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($tab === 'COMPETITOR')
            <div x-data="competitorPoster(@js(trim($event->title . ($event->city ? ' · ' . $event->city : ''))), @js($event->logo ? Storage::url($event->logo) : null), @js($competitors->map(fn ($regs) => $regs->map(fn ($r) => ['name' => $r->name, 'city' => $r->city])->values())))">
            @if($competitors->isNotEmpty())
                <div class="flex gap-s" style="margin-bottom:16px;align-items:center;flex-wrap:wrap;">
                    <button type="button" @click="downloadAll()" class="btn btn-sm btn-lime">⬇ Download semua divisi</button>
                    <span class="mono dim" style="font-size:10px;">Ukuran 1080×1350, siap upload ke Instagram</span>
                </div>
            @endif
            @forelse($competitors as $divName => $divRegs)
                <div class="panel" style="margin-bottom:16px;overflow:hidden;">
                    <div class="between" style="padding:12px 18px;background:var(--bg-2);border-bottom:2px solid var(--ink);gap:8px;flex-wrap:wrap;">
                        <span class="mono" style="font-size:12px;letter-spacing:0.14em;color:var(--lime);">{{ strtoupper($divName) }}</span>
                        <div class="flex gap-s" style="align-items:center;">
                            <span class="mono dim" style="font-size:10px;">{{ $divRegs->count() }} rider</span>
                            <button type="button" @click="download(@js($divName))" class="btn btn-sm btn-ghost" style="font-size:10px;">⬇ Download</button>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));">
                        @foreach($divRegs as $reg)
                            <div class="flex" style="align-items:center;gap:11px;padding:12px 18px;border-bottom:1px solid var(--line);min-width:0;">
                                <x-avatar :initials="collect(preg_split('/\s+/', trim($reg->name), -1, PREG_SPLIT_NO_EMPTY))->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('')" :src="$reg->photo_url" :size="32" zoom :name="$reg->name" />
                                <div class="col" style="min-width:0;">
                                    <span class="label" style="font-size:13px;">{{ $reg->name }}</span>
                                    <span class="mono dim" style="font-size:9px;">{{ strtoupper($reg->city) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="panel center" style="padding:40px;color:var(--ink-dim);">Belum ada rider yang terdaftar.</div>
            @endforelse
            </div>
        @endif

        @if($tab === 'LEADERBOARD')
            @if(count($lbDivisions) > 1)
                <div class="flex gap-s" style="margin-bottom:16px;flex-wrap:wrap;">
                    @foreach(['' => 'SEMUA'] + $lbDivisions as $id => $name)
                        <button type="button" wire:click="$set('lbDivision','{{ $id }}')" class="btn btn-sm {{ (string) $id === $lbDivision ? 'btn-lime' : 'btn-ghost' }}" style="font-size:10px;">{{ strtoupper($name) }}</button>
                    @endforeach
                </div>
            @endif
            @forelse($leaderboards as $lb)
                <div style="margin-bottom:28px;">
                    <div class="mono" style="font-size:12px;letter-spacing:0.14em;color:var(--lime);margin-bottom:10px;">{{ strtoupper($lb['division']->name) }}</div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:16px;align-items:start;">
                        @foreach($lb['sections'] as $sec)
                            <div class="panel" style="overflow:hidden;">
                                <div class="between" style="padding:10px 16px;background:var(--bg-2);border-bottom:2px solid var(--ink);gap:8px;">
                                    <span class="label" style="font-size:13px;">{{ strtoupper($sec['heat']) }}</span>
                                    <span class="mono dim" style="font-size:10px;">{{ $sec['stage'] }} · {{ $sec['rows']->count() }} rider</span>
                                </div>
                                @include('livewire.partials.score-table', ['rows' => $sec['rows'], 'single' => (bool) $lb['division']->is_jamming, 'hideScores' => true])
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="panel center" style="padding:40px;color:var(--ink-dim);">Belum ada leaderboard untuk event ini.</div>
            @endforelse
        @endif

        @if($tab === 'CATEGORIES')
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;">
                @foreach($event->categories as $cat)
                    @php
                        $info = ['STREET'=>'Rails, ledges, stairs and gaps. Real urban obstacles.','PARK'=>'Bowls, transfers and flow lines in a built skatepark.','VERT'=>'Big air on the mega ramp. Rotations and grabs.','FLAT'=>'Footwork and balance combos on flat ground.','MINIRAMP'=>'Quick transitions and technical lines on a compact ramp.'];
                    @endphp
                    <div class="panel halftone" style="padding:22px;">
                        <x-cat-badge :cat="$cat" />
                        <h3 class="display" style="font-size:30px;margin:14px 0 8px;">{{ ucfirst(strtolower($cat)) === 'Flat' ? 'Flatland' : ucfirst(strtolower($cat)) }}</h3>
                        <p class="dim" style="font-size:14px;line-height:1.5;">{{ $info[$cat] ?? '' }}</p>
                        @if(($divisionsByCategory[$cat] ?? collect())->isNotEmpty())
                            <div class="col" style="gap:8px;margin-top:16px;border-top:1px solid var(--line);padding-top:14px;">
                                <span class="mono dim" style="font-size:9px;letter-spacing:0.12em;">DIVISIONS</span>
                                @foreach($divisionsByCategory[$cat] as $div)
                                    <div class="between" style="align-items:center;gap:10px;">
                                        <div class="flex gap-s" style="align-items:center;flex-wrap:wrap;">
                                            <span class="label" style="font-size:13px;">{{ $div->name }}</span>
                                            @if($div->level)
                                                <span class="mono" style="font-size:9px;padding:1px 5px;background:var(--bg-2);border:1px solid var(--line);">{{ $div->level }}</span>
                                            @endif
                                        </div>
                                        <span class="mono dim" style="font-size:10px;white-space:nowrap;">{{ $div->slots === null ? $div->filled.' terdaftar' : $div->filled.'/'.$div->slots }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if($tab === 'RULES' && empty($rules))
            <div class="panel center col" style="padding:40px;gap:8px;text-align:center;max-width:620px;">
                <span class="kicker">RULES</span>
                <span class="display" style="font-size:clamp(28px,5vw,40px);color:var(--ink-dim);">TBA</span>
                <p class="dim" style="font-size:13px;">Peraturan akan diumumkan lebih lanjut oleh penyelenggara.</p>
            </div>
        @elseif($tab === 'RULES')
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;" class="prof-grid">
                @foreach($rules as $i => $rule)
                    <div class="flex" style="gap:16px;padding:18px 20px;border:2px solid var(--ink);border-radius:3px;align-items:flex-start;">
                        <span class="display" style="font-size:28px;color:var(--lime);line-height:0.9;flex-shrink:0;">{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span>
                        <p style="font-size:15px;line-height:1.5;">{{ $rule }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        @if($tab === 'PRIZE')
            @if($event->prize_hidden)
                <div class="panel center col" style="padding:40px;gap:8px;text-align:center;max-width:620px;">
                    <span class="kicker">PRIZE POOL</span>
                    <span class="display" style="font-size:clamp(28px,5vw,40px);color:var(--ink-dim);">TO BE ANNOUNCED</span>
                    <p class="dim" style="font-size:13px;">Nominal hadiah akan diumumkan lebih lanjut oleh penyelenggara.</p>
                </div>
            @else
                <div style="max-width:620px;">
                    <div class="panel" style="overflow:hidden;">
                        @foreach($prizeSplit as [$place,$frac])
                            <div class="between" style="padding:18px 20px;border-bottom:{{ !$loop->last ? '1px solid var(--line)' : 'none' }};background:{{ $place === 1 ? 'color-mix(in srgb,var(--lime) 10%,transparent)' : 'transparent' }};">
                                <div class="flex" style="align-items:center;gap:16px;">
                                    <span class="display tnum" style="font-size:30px;color:{{ $place === 1 ? 'var(--lime)' : 'var(--ink-faint)' }};width:42px;">{{ $place === 1 ? '★' : str_pad($place,2,'0',STR_PAD_LEFT) }}</span>
                                    <span class="label" style="font-size:16px;">{{ $place === 1 ? 'CHAMPION' : $place.($place===2?'ND':($place===3?'RD':'TH')).' PLACE' }}</span>
                                </div>
                                <span class="display tnum" style="font-size:26px;color:{{ $place === 1 ? 'var(--lime)' : 'var(--ink)' }};">Rp {{ number_format(round($event->prize * $frac), 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="mono dim" style="font-size:11px;margin-top:14px;letter-spacing:0.1em;">TOTAL POOL · {{ $event->prize_long }} · SPLIT PER CATEGORY</p>
                </div>
            @endif
        @endif

        @if($tab === 'LOCATION')
            <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:20px;align-items:stretch;" class="prof-grid">
                @if($event->latitude && $event->longitude)
                    <div
                        x-data="leafletView({{ $event->latitude }}, {{ $event->longitude }}, @js($event->venue))"
                        x-init="mount()"
                        style="min-height:360px;border:2px solid var(--ink);border-radius:3px;"></div>
                @else
                    <div class="ph halftone" data-ph="Venue map" style="min-height:360px;border:2px solid var(--ink);border-radius:3px;position:relative;">
                        <div style="position:absolute;top:46%;left:52%;transform:translate(-50%,-50%);">
                            <div class="center" style="width:44px;height:44px;background:var(--red);border-radius:50% 50% 50% 0;transform:rotate(-45deg);border:2px solid var(--ink);">
                                <span style="transform:rotate(45deg);color:#fff;font-size:18px;">★</span>
                            </div>
                        </div>
                    </div>
                @endif
                <div class="panel" style="padding:22px;">
                    <span class="kicker">VENUE</span>
                    <h3 class="display" style="font-size:30px;margin:8px 0 12px;">{{ $event->venue }}</h3>
                    <p class="dim" style="font-size:14px;line-height:1.6;margin-bottom:18px;">{{ $event->city }}, Indonesia.</p>
                    <div class="col" style="gap:12px;">
                        @foreach([['DATE',$event->date_label],['STATUS',$event->status_label],['SLOTS',($event->slots !== null ? $event->slots.' competitors' : 'Unlimited')],['TYPE',$event->type === 'LIVE_SCORE' ? 'Live Score (Offline)' : 'KO (Online — Upload Video)']] as [$l,$v])
                            <div class="between" style="border-bottom:1px solid var(--line);padding-bottom:10px;">
                                <span class="mono dim" style="font-size:11px;letter-spacing:0.1em;">{{ $l }}</span>
                                <span class="label" style="font-size:14px;">{{ $v }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

    </div>

<script>
    function competitorPoster(eventTitle, logoUrl, data) {
        const PER_PAGE = 30;
        const W = 1080, H = 1350;
        const slug = (t) => t.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        const fit = (ctx, text, max) => {
            if (ctx.measureText(text).width <= max) return text;
            while (text.length > 1 && ctx.measureText(text + '…').width > max) text = text.slice(0, -1);
            return text + '…';
        };
        const loadLogo = () => new Promise((resolve) => {
            if (!logoUrl) return resolve(null);
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => resolve(null);
            img.src = logoUrl;
        });
        const draw = (division, names, page, pages, logo) => {
            const c = document.createElement('canvas');
            c.width = W; c.height = H;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#0c0c0e'; ctx.fillRect(0, 0, W, H);
            ctx.fillStyle = '#c6ff3a'; ctx.fillRect(0, 0, W, 16);
            ctx.textBaseline = 'alphabetic';
            ctx.textAlign = 'left';
            ctx.fillStyle = '#c6ff3a';
            ctx.font = '600 30px ui-monospace, Menlo, Consolas, monospace';
            ctx.fillText(fit(ctx, eventTitle.toUpperCase(), W - 120), 60, 100);

            // Nama divisi di kiri, logo di kanan, keduanya sejajar vertikal.
            let lw = 0, lhh = 0;
            if (logo) {
                const lh = 150;
                lw = Math.min(260, logo.width * lh / logo.height);
                lhh = logo.height * lw / logo.width;
            }
            const textMax = W - 120 - (logo ? lw + 30 : 0);
            ctx.fillStyle = '#f4f1e8';
            let size = 150;
            do { ctx.font = size + "px 'Bebas Neue', Impact, sans-serif"; size -= 6; } while (ctx.measureText(division.toUpperCase()).width > textMax && size > 50);
            const baseY = 250, capCy = baseY - (size + 6) * 0.35;
            ctx.fillText(division.toUpperCase(), 60, baseY);
            if (logo) ctx.drawImage(logo, W - 60 - lw, capCy - lhh / 2, lw, lhh);

            ctx.fillStyle = '#9a978d';
            ctx.font = '28px ui-monospace, Menlo, Consolas, monospace';
            ctx.fillText('COMPETITOR LIST · ' + data[division].length + ' RIDER' + (pages > 1 ? ' · ' + page + '/' + pages : ''), 60, 305);
            const lineY = 335;
            ctx.fillStyle = '#c6ff3a'; ctx.fillRect(60, lineY, W - 120, 4);

            const cols = names.length > 15 ? 2 : 1;
            const rows = Math.ceil(names.length / cols);
            const colW = (W - 120) / cols;
            const top = lineY + 55, bottom = H - 60;
            const rowH = Math.min(70, (bottom - top) / rows);
            const startNo = (page - 1) * PER_PAGE;
            names.forEach((n, i) => {
                const col = Math.floor(i / rows), row = i % rows;
                const x = 60 + col * colW, y = top + row * rowH + rowH * 0.65;
                ctx.fillStyle = '#c6ff3a';
                ctx.font = '600 24px ui-monospace, Menlo, Consolas, monospace';
                ctx.fillText(String(startNo + i + 1).padStart(2, '0'), x, y);
                ctx.fillStyle = '#f4f1e8';
                ctx.font = '600 ' + Math.min(34, rowH * 0.5) + 'px -apple-system, Segoe UI, sans-serif';
                const avail = colW - 90;
                let cityTxt = '', cityW = 0;
                if (n.city) {
                    ctx.font = Math.min(22, rowH * 0.36) + 'px ui-monospace, Menlo, Consolas, monospace';
                    cityTxt = n.city.toUpperCase();
                    cityW = ctx.measureText(cityTxt).width + 16;
                }
                ctx.font = '600 ' + Math.min(34, rowH * 0.5) + 'px -apple-system, Segoe UI, sans-serif';
                const nameTxt = fit(ctx, n.name, avail - cityW);
                ctx.fillStyle = '#f4f1e8';
                ctx.fillText(nameTxt, x + 62, y);
                if (cityTxt) {
                    const nx = x + 62 + ctx.measureText(nameTxt).width + 16;
                    ctx.fillStyle = '#9a978d';
                    ctx.font = Math.min(22, rowH * 0.36) + 'px ui-monospace, Menlo, Consolas, monospace';
                    ctx.fillText(cityTxt, nx, y);
                }
            });
            return c;
        };
        const save = (canvas, name) => new Promise((resolve) => canvas.toBlob((b) => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(b); a.download = name;
            document.body.appendChild(a); a.click(); a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
            resolve();
        }, 'image/png'));
        return {
            async download(division) {
                try { await document.fonts.load("100px 'Bebas Neue'"); } catch (e) {}
                const logo = await loadLogo();
                const names = data[division] || [];
                const pages = Math.max(1, Math.ceil(names.length / PER_PAGE));
                for (let p = 1; p <= pages; p++) {
                    const slice = names.slice((p - 1) * PER_PAGE, p * PER_PAGE);
                    await save(draw(division, slice, p, pages, logo), 'competitor-' + slug(division) + (pages > 1 ? '-' + p : '') + '.png');
                    await new Promise((r) => setTimeout(r, 300));
                }
            },
            async downloadAll() {
                for (const d of Object.keys(data)) await this.download(d);
            },
        };
    }
</script>
</div>
