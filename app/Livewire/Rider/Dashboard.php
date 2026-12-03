<?php

namespace App\Livewire\Rider;

use App\Models\BattleSubmission;
use App\Models\BracketMatch;
use App\Models\Notification;
use App\Models\QualificationMatch;
use App\Models\Registration;
use App\Models\Rider;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Dashboard — FRAMEBLADESCORE')]
class Dashboard extends Component
{
    use WithFileUploads;

    public string $view = 'overview';

    // Submit video
    public string $selectedMatchType = 'QUALIFICATION';
    public int    $selectedMatchId   = 0;
    public string $videoUrl          = '';
    public bool   $uploadSuccess     = false;
    public string $uploadError       = '';

    // Profile photo
    public $avatarFile        = null;
    public bool $avatarSaved  = false;
    public string $avatarError = '';

    // Create profile
    public string $profileNick     = '';
    public string $profileCity     = '';
    public string $profileDob      = '';   // Y-m-d; usia dihitung dari sini
    /** Kategori: boleh lebih dari satu (minimal satu). Urutan simpan mengikuti Rider::CATEGORY_LABELS. */
    public array  $profileCategories = ['STREET'];
    public string $createProfileError = '';

    // Edit profil (rider yang sudah punya profil)
    public string $profileSponsor = '';
    public string $profileBio     = '';
    public string $profileIg      = '';
    public string $profileYt      = '';
    public string $profileTt      = '';
    public bool   $profileSaved   = false;

    public function mount(): void
    {
        $this->profileNick = auth()->user()->name;
        // Belum punya profil: tawarkan tanggal lahir dari registrasi yang dibuat akun ini lewat form (asli, bukan hasil import).
        $this->profileDob = $this->registrationDob();

        if ($rider = Rider::where('user_id', auth()->id())->first()) {
            $this->fillProfile($rider);
        }
    }

    /** Pindah tab: pesan "tersimpan" dari tab sebelumnya tidak ikut terbawa. */
    public function updatedView(): void
    {
        $this->profileSaved = false;
        $this->avatarSaved  = false;
    }

    private function fillProfile(Rider $rider): void
    {
        $this->profileNick     = $rider->nick ?: $rider->name;
        $this->profileCity     = (string) $rider->city;
        $this->profileDob      = $rider->dob?->format('Y-m-d') ?? $this->registrationDob();
        $this->profileCategories = $rider->category_list ?: ['STREET'];
        $this->profileSponsor  = (string) $rider->sponsor;
        $this->profileBio      = (string) $rider->bio;
        $this->profileIg       = (string) $rider->ig;
        $this->profileYt       = (string) $rider->yt;
        $this->profileTt       = (string) $rider->tt;
    }

    private function registrationDob(): string
    {
        return Registration::where('user_id', auth()->id())->whereNotNull('dob')->latest()->first()?->dob?->format('Y-m-d') ?? '';
    }

    /** Aturan tanggal lahir: usia 5–80 tahun. */
    private function dobRules(): array
    {
        return ['required', 'date', 'before_or_equal:-5 years', 'after_or_equal:-80 years'];
    }

    private function dobMessages(): array
    {
        return [
            'profileDob.required'        => 'Tanggal lahir wajib diisi.',
            'profileDob.date'            => 'Tanggal lahir tidak valid.',
            'profileDob.before_or_equal' => 'Usia minimal 5 tahun.',
            'profileDob.after_or_equal'  => 'Usia maksimal 80 tahun.',
        ];
    }

    public function saveProfile(): void
    {
        $this->profileSaved = false;

        $rider = Rider::where('user_id', auth()->id())->first();
        if (!$rider) {
            $this->createProfileError = 'Profil rider belum dibuat.';
            return;
        }

        $this->validate([
            'profileNick'     => 'required|string|min:2|max:100',
            'profileCity'     => 'required|string|max:100',
            'profileDob'      => $this->dobRules(),
            'profileCategories'   => 'required|array|min:1',
            'profileCategories.*' => 'in:STREET,PARK,VERT,FLAT,MINIRAMP',
            'profileSponsor'  => 'nullable|string|max:100',
            'profileBio'      => 'nullable|string|max:240',
            'profileIg'       => 'nullable|string|max:60',
            'profileYt'       => 'nullable|string|max:100',
            'profileTt'       => 'nullable|string|max:60',
        ], [
            'profileNick.required' => 'Nama panggilan wajib diisi.',
            'profileCity.required' => 'Kota wajib diisi.',
            'profileBio.max'       => 'Bio maksimal 240 karakter.',
            'profileCategories.required' => 'Pilih minimal satu kategori.',
            'profileCategories.min'      => 'Pilih minimal satu kategori.',
        ] + $this->dobMessages());

        $categories = $this->normalizedCategories();

        // @username: simpan selalu dengan satu "@" di depan (kosong tetap kosong).
        $handle = fn (string $v) => ($v = ltrim(trim($v), '@')) === '' ? null : '@' . $v;
        $clean  = fn (string $v) => ($v = trim($v)) === '' ? null : $v;

        $rider->update([
            'nick'     => trim($this->profileNick),
            'city'     => trim($this->profileCity),
            'age'      => \Carbon\Carbon::parse($this->profileDob)->age,
            'dob'      => $this->profileDob,
            'category'   => $categories[0],
            'categories' => $categories,
            'sponsor'  => $clean($this->profileSponsor),
            'bio'      => $clean($this->profileBio),
            'ig'       => $handle($this->profileIg),
            'yt'       => $clean($this->profileYt),
            'tt'       => $handle($this->profileTt),
        ]);

        $this->fillProfile($rider->fresh());
        $this->profileSaved = true;
    }

    /** Pilihan kategori yang valid, urut seperti daftar resmi, tanpa duplikat. */
    private function normalizedCategories(): array
    {
        return array_values(array_intersect(array_keys(Rider::CATEGORY_LABELS), $this->profileCategories));
    }

    /** Kelengkapan profil (%) dan satu saran isian berikutnya, dari kolom yang sudah ada di tabel riders. */
    private function profileCompleteness(Rider $rider): array
    {
        $checks = [
            'foto profil'  => (bool) $rider->avatar,
            'bio'          => filled($rider->bio),
            'Instagram'    => filled($rider->ig),
            'sponsor'      => filled($rider->sponsor),
            'YouTube'      => filled($rider->yt),
            'TikTok'       => filled($rider->tt),
            'kota'         => filled($rider->city),
            'usia'         => (bool) $rider->age,
        ];
        $percent = (int) round(count(array_filter($checks)) / count($checks) * 100);
        $next    = array_search(false, $checks, true);

        return [$percent, $next === false ? null : 'Tambah ' . $next];
    }

    public function createProfile(): void
    {
        $this->createProfileError = '';

        if (Rider::where('user_id', auth()->id())->exists()) {
            $this->createProfileError = 'Profil rider sudah ada.';
            return;
        }

        $this->validate([
            'profileNick'     => 'required|string|min:2|max:100',
            'profileCity'     => 'required|string|max:100',
            'profileDob'      => $this->dobRules(),
            'profileCategories'   => 'required|array|min:1',
            'profileCategories.*' => 'in:STREET,PARK,VERT,FLAT,MINIRAMP',
        ], [
            'profileNick.required' => 'Nama panggilan wajib diisi.',
            'profileCity.required' => 'Kota wajib diisi.',
            'profileCategories.required' => 'Pilih minimal satu kategori.',
            'profileCategories.min'      => 'Pilih minimal satu kategori.',
        ] + $this->dobMessages());

        $categories = $this->normalizedCategories();

        $user = auth()->user();
        $slug = Str::slug($user->name . '-' . $user->id);

        $rider = Rider::create([
            'user_id'  => $user->id,
            'name'     => $user->name,
            'nick'     => $this->profileNick,
            'city'     => $this->profileCity,
            'age'      => \Carbon\Carbon::parse($this->profileDob)->age,
            'dob'      => $this->profileDob,
            'category'   => $categories[0],
            'categories' => $categories,
            'stance'     => 'Regular',   // kolom wajib di tabel riders; tidak lagi ditampilkan / ditanyakan
            'slug'     => $slug,
        ]);

        $this->fillProfile($rider);
    }

    public function uploadAvatar(): void
    {
        $this->avatarSaved = false;
        $this->avatarError = '';

        $this->validate([
            'avatarFile' => 'required|image|max:2048',
        ], [
            'avatarFile.required' => 'Pilih foto terlebih dahulu.',
            'avatarFile.image'    => 'File harus berupa gambar (jpg, png, webp).',
            'avatarFile.max'      => 'Ukuran foto maksimal 2MB.',
        ]);

        $rider = Rider::where('user_id', auth()->id())->first();
        if (!$rider) {
            $this->avatarError = 'Profil rider belum dibuat.';
            return;
        }

        $path = $this->avatarFile->store('avatars', 'public');
        \App\Support\AvatarThumb::make($path);
        $rider->update(['avatar' => $path]);

        $this->avatarFile  = null;
        $this->avatarSaved = true;
    }

    public function markNotificationRead(int $id): void
    {
        $reg = $this->getUserRegistrationIds();
        Notification::whereIn('notifiable_id', $reg)->where('id', $id)->update(['read_at' => now()]);
    }

    public function markAllRead(): void
    {
        $reg = $this->getUserRegistrationIds();
        Notification::whereIn('notifiable_id', $reg)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function submitVideo(): void
    {
        $this->uploadError   = '';
        $this->uploadSuccess = false;

        $this->validate([
            'selectedMatchId' => 'required|integer|min:1',
            'videoUrl'        => [
                'required',
                'url',
                'regex:#^https://www\.instagram\.com/(p|reel)/[A-Za-z0-9_-]+/?#',
            ],
        ], [
            'selectedMatchId.min' => 'Pilih match terlebih dahulu.',
            'videoUrl.required'   => 'Masukkan link Instagram.',
            'videoUrl.regex'      => 'Format link harus: https://www.instagram.com/p/KODE/ atau /reel/KODE/',
        ]);

        $user          = auth()->user();
        $registrations = Registration::where('user_id', $user->id)->pluck('id');

        if ($this->selectedMatchType === 'QUALIFICATION') {
            $match = QualificationMatch::findOrFail($this->selectedMatchId);
            $regId = $registrations->intersect(
                collect([$match->rider_a_registration_id, $match->rider_b_registration_id])
            )->first();
        } else {
            $match = BracketMatch::findOrFail($this->selectedMatchId);
            if ($match->submission_deadline && now()->gt($match->submission_deadline)) {
                $this->uploadError = 'Batas waktu submit untuk match ini sudah berakhir.';
                return;
            }
            $regId = $registrations->intersect(
                collect([$match->rider_a_registration_id, $match->rider_b_registration_id])
            )->first();
        }

        if (!$regId) {
            $this->uploadError = 'Kamu tidak terdaftar dalam match ini.';
            return;
        }

        $existing = BattleSubmission::where('match_type', $this->selectedMatchType)
            ->where('match_id', $this->selectedMatchId)
            ->where('registration_id', $regId)
            ->whereNotIn('status', ['REJECTED'])
            ->first();

        if ($existing && $existing->status !== 'NEED_REUPLOAD') {
            $this->uploadError = 'Kamu sudah submit video untuk match ini.';
            return;
        }

        $cleanUrl = rtrim($this->videoUrl, '/') . '/';

        if ($existing) {
            $existing->update(['video_path' => $cleanUrl, 'status' => 'PENDING', 'judge_feedback' => null]);
        } else {
            BattleSubmission::create([
                'match_type'      => $this->selectedMatchType,
                'match_id'        => $this->selectedMatchId,
                'registration_id' => $regId,
                'video_path'      => $cleanUrl,
                'status'          => 'PENDING',
            ]);
        }

        $this->videoUrl        = '';
        $this->selectedMatchId = 0;
        $this->uploadSuccess   = true;
    }

    private function getUserRegistrationIds(): array
    {
        return Registration::where('user_id', auth()->id())->pluck('id')->toArray();
    }

    public function render()
    {
        $user          = auth()->user();
        $registrations = Registration::where('user_id', $user->id)->with('event')->latest()->get();
        $regIds        = $registrations->pluck('id')->toArray();

        $unreadCount = Notification::whereIn('notifiable_id', $regIds)->whereNull('read_at')->count();
        $rider       = Rider::where('user_id', $user->id)->first();

        $rank = $rider ? Rider::where('points', '>', (int) $rider->points)->count() + 1 : null;
        [$completeness, $profileHint] = $rider ? $this->profileCompleteness($rider) : [0, null];

        $data = compact('registrations', 'unreadCount', 'rider', 'rank', 'completeness', 'profileHint');

        if ($this->view === 'overview') {
            $data['latestNotifications'] = Notification::whereIn('notifiable_id', $regIds)
                ->orderByRaw('read_at IS NOT NULL')
                ->orderByDesc('created_at')
                ->limit(2)
                ->get();
        }

        if ($this->view === 'notifications') {
            $data['notifications'] = Notification::whereIn('notifiable_id', $regIds)
                ->orderByRaw('read_at IS NOT NULL')
                ->orderByDesc('created_at')
                ->get();
        }

        if ($this->view === 'upload') {
            $data['qualMatches'] = QualificationMatch::whereIn('rider_a_registration_id', $regIds)
                ->orWhereIn('rider_b_registration_id', $regIds)
                ->with(['qualificationRound.event', 'trick'])
                ->get();
            $data['bracketMatches'] = BracketMatch::whereIn('rider_a_registration_id', $regIds)
                ->orWhereIn('rider_b_registration_id', $regIds)
                ->with(['bracket.event', 'trick'])
                ->get();
            $data['submissions'] = BattleSubmission::whereIn('registration_id', $regIds)
                ->latest()
                ->get();

            // Trick for currently selected match
            $data['selectedTrick'] = null;
            if ($this->selectedMatchId) {
                if ($this->selectedMatchType === 'QUALIFICATION') {
                    $data['selectedTrick'] = QualificationMatch::with('trick')->find($this->selectedMatchId)?->trick;
                } else {
                    $data['selectedTrick'] = BracketMatch::with('trick')->find($this->selectedMatchId)?->trick;
                }
            }
        }

        return view('livewire.rider.dashboard', $data);
    }
}
