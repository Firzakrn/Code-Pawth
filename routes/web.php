
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\TeacherMaterialController;
use App\Http\Controllers\TeacherLevelController;
use App\Http\Controllers\TeacherEvaluationController;
use App\Http\Middleware\EnsureRole;

/*
|--------------------------------------------------------------------------
| 1. HALAMAN PUBLIK
|--------------------------------------------------------------------------
*/

Route::view('/', 'landing-page')->name('home');
Route::get('/level-view', [MateriController::class, 'levelView'])->name('level-view');
Route::get('/knowledge-card', [MateriController::class, 'knowledgeCard'])->name('knowledge-card');
Route::redirect('/auth', '/login')->name('auth');

/*
|--------------------------------------------------------------------------
| 2. MATERI BELAJAR MANDIRI CODEPAWTH
|--------------------------------------------------------------------------
*/

Route::prefix('materi')->name('materi.')->group(function () {

    Route::get('/flashcard', [MateriController::class, 'flashcard'])->name('flashcard');
    Route::get('/evaluasi', [MateriController::class, 'evaluasi'])->name('evaluasi');
    Route::get('/flowchart', [MateriController::class, 'flowchart'])->name('flowchart');
    Route::get('/coding', [MateriController::class, 'coding'])->name('coding');

});

Route::post('/materi/progress', [MateriController::class, 'storeProgress'])->middleware('auth')->name('materi.progress.store');

/*
|--------------------------------------------------------------------------
| 3. AUTENTIKASI
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', fn () => view('auth', ['mode' => 'login']))->name('login');
    Route::get('/daftar', fn () => view('auth', ['mode' => 'register']))->name('register.role');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.submit');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.submit');

});

/*
|--------------------------------------------------------------------------
| 4. HALAMAN SETELAH LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | LOGOUT DAN DASHBOARD
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    $dashboardRedirect = fn () => match (auth()->user()->role) {
        'murid' => redirect()->route('murid.dashboard'),
        'guru' => redirect()->route('guru.dashboard'),
        default => abort(403, 'Role pengguna tidak dikenali.'),
    };

    Route::get('/dashboard', $dashboardRedirect)->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | 5. AREA MURID
    |--------------------------------------------------------------------------
    */

    Route::middleware(EnsureRole::class . ':murid')->prefix('murid')->name('murid.')->group(function () {

        Route::get('/dashboard', function () {
            $studentStats = \App\Services\StudentProfileStats::forStudent(auth()->user());

            return view('murid.dashboard-murid', [
                'classes' => $studentStats['joined_classes'],
                'totalBintang' => $studentStats['total_stars'],
                'studentLevel' => $studentStats['student_level'],
            ]);
        })->name('dashboard');

        Route::redirect('/modul', '/level-view')->name('modul');
        Route::redirect('/belajar-mandiri', '/level-view')->name('mandiri');
        Route::get('/belajar-mandiri/riwayat', [\App\Http\Controllers\PublicLearningController::class, 'history'])->name('mandiri.history');

        Route::get('/peta-level', [TeacherLevelController::class, 'index'])->name('peta-level');

        Route::post('/gabung-kelas', [ClassroomController::class, 'join'])->name('kelas.join');

    });

    /*
    |--------------------------------------------------------------------------
    | 6. AREA GURU
    |--------------------------------------------------------------------------
    */

    Route::middleware(EnsureRole::class . ':guru')->prefix('guru')->name('guru.')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | 6A. DASHBOARD DAN KELAS
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', fn () => view('guru.dashboard-guru', ['classes' => auth()->user()->teachingClasses()->withCount('students')->latest()->get()]))->name('dashboard');

        Route::post('/kelas', [ClassroomController::class, 'store'])->name('kelas.store');

        /*
        |--------------------------------------------------------------------------
        | 6B. STUDIO KONTEN DAN PETA LEVEL
        |--------------------------------------------------------------------------
        */

        Route::get('/studio-konten', fn () => view('guru.studio-konten.index', ['classes' => auth()->user()->teachingClasses()->orderBy('name')->get()]))->name('studio');

        Route::get('/peta-level', [TeacherLevelController::class, 'index'])->name('peta-level');

        /*
        |--------------------------------------------------------------------------
        | 6C. MANAJEMEN MATERI GURU
        |--------------------------------------------------------------------------
        |
        | Flashcard
        | Penjelasan dengan Gambar
        | Coding Python
        |--------------------------------------------------------------------------
        */

        Route::get('/evaluasi-publik', [\App\Http\Controllers\PublicLearningController::class, 'manage'])->name('evaluasi.public.index');
        Route::get('/materi', [TeacherMaterialController::class, 'index'])->name('materi.index');

        Route::get('/materi/buat/{type}', [TeacherMaterialController::class, 'create'])->whereIn('type', ['flashcard', 'artikel', 'foto', 'coding'])->name('materi.create');

        Route::post('/materi', [TeacherMaterialController::class, 'store'])->name('materi.store');

        Route::get('/materi/{material}/edit', [TeacherMaterialController::class, 'edit'])->name('materi.edit');

        Route::put('/materi/{material}', [TeacherMaterialController::class, 'update'])->name('materi.update');

        /*
        |--------------------------------------------------------------------------
        | 6D. MANAJEMEN EVALUASI GURU
        |--------------------------------------------------------------------------
        |
        | matching    : Mencocokkan Pasangan
        | code_choice : Quiz Pemrograman
        | flowchart   : Flowchart + Preview Kode
        |
        | Coding Blocks belum diaktifkan
        |--------------------------------------------------------------------------
        */

        Route::get('/evaluasi/buat/{template}', [TeacherEvaluationController::class, 'create'])->whereIn('template', ['matching', 'code_choice', 'flowchart'])->name('evaluasi.create');

        Route::post('/evaluasi', [TeacherEvaluationController::class, 'store'])->name('evaluasi.store');

        Route::get('/evaluasi/{evaluation}/edit', [TeacherEvaluationController::class, 'edit'])->name('evaluasi.edit');

        Route::put('/evaluasi/{evaluation}', [TeacherEvaluationController::class, 'update'])->name('evaluasi.update');

        /*
        |--------------------------------------------------------------------------
        | 6E. REKAP NILAI
        |--------------------------------------------------------------------------
        */

        Route::get('/rekap-nilai', [\App\Http\Controllers\ClassGradeReportController::class, 'index'])->name('rekap-nilai');
        Route::get('/rekap-nilai/kelas/{class}/level/{level}', [\App\Http\Controllers\ClassGradeReportController::class, 'show'])->whereNumber('class')->whereNumber('level')->name('rekap-nilai.level');
        Route::post('/rekap-nilai/{attempt}/grade', [\App\Http\Controllers\ClassLearningResultController::class, 'grade'])->whereNumber('attempt')->name('rekap-nilai.grade');

    });

    /*
    |--------------------------------------------------------------------------
    | 7. HALAMAN BELAJAR KELAS GURU
    |--------------------------------------------------------------------------
    |
    | Materi  : /belajar/materi/{material}
    | Evaluasi: /belajar/evaluasi/{evaluation}
    |--------------------------------------------------------------------------
    */

    Route::post('/belajar/materi/{material}/complete', [\App\Http\Controllers\ClassLearningResultController::class, 'complete'])->middleware('throttle:60,1')->name('materi.kelas.complete');
    Route::post('/belajar/evaluasi/{evaluation}/submit', [\App\Http\Controllers\ClassLearningResultController::class, 'submit'])->middleware('throttle:30,1')->name('evaluasi.kelas.submit');

    Route::get('/belajar/materi/{material}', [TeacherMaterialController::class, 'show'])->name('materi.kelas.show');

    Route::get('/belajar/evaluasi/{evaluation}', [TeacherEvaluationController::class, 'show'])->name('evaluasi.kelas.show');

    /*
    |--------------------------------------------------------------------------
    | 8. PENGATURAN AKUN
    |--------------------------------------------------------------------------
    */

    Route::view('/pengaturan', 'pengaturan')->name('pengaturan');

    /*
    |--------------------------------------------------------------------------
    | 8A. UPDATE PROFIL
    |--------------------------------------------------------------------------
    */

    $updateAccountSettings = function (Request $request) {

        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'jenjang' => ['nullable', 'in:SD,SMP,SMA'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($user->role === 'murid' && isset($validated['jenjang'])) {

            session(['jenjang' => $validated['jenjang']]);

            if (Schema::hasColumn('users', 'jenjang')) {
                $user->jenjang = $validated['jenjang'];
            }
        }

        $user->save();

        return back()->with('status', 'Perubahan profil berhasil disimpan!');
    };

    Route::put('/pengaturan', $updateAccountSettings)->name('pengaturan.update');

    /*
    |--------------------------------------------------------------------------
    | 8B. HAPUS AKUN
    |--------------------------------------------------------------------------
    */

    $deleteAccount = function (Request $request) {

        $user = auth()->user();

        auth()->logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Akun berhasil dihapus permanen.');
    };

    Route::delete('/akun/hapus', $deleteAccount)->name('akun.hapus');

});