<?php

use App\Livewire\About;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register as RegisterAccount;
use App\Livewire\BracketPage;
use App\Livewire\EventDetail;
use App\Livewire\EventsList;
use App\Livewire\Gallery;
use App\Livewire\Home;
use App\Livewire\Judge\Dashboard as JudgeDashboard;
use App\Livewire\LiveScoring;
use App\Livewire\Mc\Dashboard as McDashboard;
use App\Livewire\NotificationInbox;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\QualificationPage;
use App\Livewire\Rankings;
use App\Livewire\RegistrationForm;
use App\Livewire\Rider\Dashboard as RiderDashboard;
use App\Livewire\RiderProfile;
use App\Livewire\RidersList;
use App\Http\Controllers\HeatSheetController;
use App\Http\Controllers\SimulatorController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ── Auth routes ─────────────────────────────────────────────────────────────
Route::get('/login',  Login::class)->name('login')->middleware('guest');
Route::get('/daftar', RegisterAccount::class)->name('register.account')->middleware('guest');
Route::get('/lupa-password', ForgotPassword::class)->name('password.request')->middleware('guest');
Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset')->middleware('guest');
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// ── Role-protected routes ────────────────────────────────────────────────────
Route::get('/admin', Dashboard::class)->name('admin')->middleware('role:admin,registrar');
Route::get('/judge', JudgeDashboard::class)->name('judge')->middleware('role:judge,head_judge,operator');
Route::get('/print/heat/{division}', [HeatSheetController::class, 'show'])->name('print.heat')->middleware('role:admin,registrar,judge,head_judge,operator');
Route::get('/mc', McDashboard::class)->name('mc')->middleware('role:mc,admin');
Route::get('/rider', RiderDashboard::class)->name('rider.dashboard')->middleware('role:rider');

// ── Public routes ────────────────────────────────────────────────────────────
Route::get('/',          Home::class)->name('home');
Route::get('/events',    EventsList::class)->name('events');
Route::get('/events/{slug}', EventDetail::class)->name('events.show');
Route::get('/events/{slug}/qualification', QualificationPage::class)->name('events.qualification');
Route::get('/rankings',  Rankings::class)->name('rankings');
Route::get('/riders',    RidersList::class)->name('riders');
Route::get('/riders/{slug}', RiderProfile::class)->name('riders.show');
Route::get('/live',      LiveScoring::class)->name('live')->middleware('live.access');
Route::get('/bracket/{slug?}', BracketPage::class)->name('bracket');
Route::get('/register',  RegistrationForm::class)->name('register');
Route::get('/gallery',   Gallery::class)->name('gallery');
Route::get('/about',     About::class)->name('about');
Route::get('/notifications/{entry_code}', NotificationInbox::class)->name('notifications');

// ── Simulator (dev only: SIMULATOR_ENABLED=true) ─────────────────────────────
if (config('app.simulator')) {
    Route::get('/simulator', [SimulatorController::class, 'index'])->name('simulator')->middleware('role:admin');
    Route::get('/simulator/link', [SimulatorController::class, 'link'])->name('simulator.link')->middleware('role:admin');
    Route::get('/simulator/enter', [SimulatorController::class, 'enter'])->name('simulator.enter')->middleware('signed');
}
