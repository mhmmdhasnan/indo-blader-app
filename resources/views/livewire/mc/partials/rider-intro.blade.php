{{-- Bahan perkenalan rider untuk MC. Param: $card (riderCard), $big (bool, ukuran nama), $showBio (bool) --}}
@php $big = $big ?? false; $showBio = $showBio ?? true; @endphp
<div class="mc-intro">
    <div class="mc-ph" style="--s:{{ $big ? 96 : 64 }}px;">
        @if($card['photo'])
            <img src="{{ $card['photo'] }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">
        @endif
        <span>{{ $card['initials'] }}</span>
    </div>
    <div class="mc-intro-body">
        <div class="display mc-name {{ $big ? 'big' : '' }}">{{ $card['name'] }}</div>
        @if($card['nick'])<div class="mono mc-sub">“{{ $card['nick'] }}”</div>@endif
        <div class="mc-facts">
            @if($card['city'])<span>{{ $card['city'] }}</span>@endif
            @if($card['age'])<span>{{ $card['age'] }} thn</span>@endif
            @if($card['stance'])<span>{{ $card['stance'] }}</span>@endif
            @if($card['experience'])<span>{{ $card['experience'] }}</span>@endif
            @if($card['sponsor'])<span class="sp">{{ $card['sponsor'] }}</span>@endif
        </div>
    </div>
</div>
@if(count($card['achievements']))
    <ul class="mc-ach">
        @foreach($card['achievements'] as $ach)<li>{{ $ach }}</li>@endforeach
    </ul>
@endif
@if($showBio && $card['bio'])
    <p class="mc-bio">{{ \Illuminate\Support\Str::limit($card['bio'], 280) }}</p>
@endif
