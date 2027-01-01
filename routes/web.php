<?php

use Illuminate\Support\Facades\Route;
use App\Models\Series;
use App\Models\Franchise;
use App\Models\Genre;
use App\Models\Video;
use Illuminate\Http\Request;
use App\Http\Controllers\Admin\FranchiseController;
use App\Http\Controllers\Admin\GenreController;
use App\Http\Controllers\Admin\SeriesController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;

// Public pages
Route::get('/', function (Request $request) {
    $franchises = Franchise::query()->orderBy('name')->get();
    $query = Series::with(['franchise', 'videos']);

    if ($request->filled('search')) {
        $query->where('title', 'like', '%' . $request->string('search') . '%');
    }

    if ($request->filled('franchise')) {
        $query->where('franchise_id', $request->input('franchise'));
    }

    $series = $query->latest()->get();

    return view('welcome', compact('series', 'franchises'));
})->name('home');

Route::get('/watch/{id}/{video_id?}', function ($id, $video_id = null) {
    $series = Series::with(['franchise', 'videos'])->findOrFail($id);
    $activeVideo = $video_id
        ? $series->videos->firstWhere('id', $video_id)
        : $series->videos->first();

    abort_if($video_id && !$activeVideo, 404);

    return view('show', compact('series', 'activeVideo'));
})->name('watch.show');

// Authentication handled by the application's custom AuthController.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Admin CRUD
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', function () {
        return view('Admin.dashboard', [
            'totalFranchise' => Franchise::count(),
            'totalGenre' => Genre::count(),
            'totalSeries' => Series::count(),
            'totalVideo' => Video::count(),
        ]);
    })->name('dashboard');

    Route::resource('franchises', FranchiseController::class)->names('franchises');
    Route::resource('genres', GenreController::class)->names('genres');
    Route::resource('series', SeriesController::class)->names('series');
    Route::resource('videos', VideoController::class)->names('videos');
});
