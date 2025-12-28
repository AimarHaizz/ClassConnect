<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Assignments Routes
Route::middleware('auth')->group(function () {
    Route::resource('assignments', AssignmentController::class);
    // Student submission
    Route::get('assignments/{assignment}/submit', [SubmissionController::class, 'create'])->name('submissions.create');
    Route::post('assignments/{assignment}/submit', [SubmissionController::class, 'store'])->name('submissions.store');
    Route::get('my-submissions', [SubmissionController::class, 'my'])->name('submissions.my');
    Route::get('submissions/{submission}/download', [SubmissionController::class, 'download'])->name('submissions.download');
    Route::get('/assignments/{assignment}/download', [AssignmentController::class, 'download'])
        ->name('assignments.download');
    Route::get('submissions/{submission}/edit', [SubmissionController::class, 'edit'])->name('submissions.edit');
    Route::put('submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
    Route::delete('submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');

    // Lecturer grading
    Route::get('assignments/{assignment}/submissions', [GradingController::class, 'index'])->name('assignments.submissions');
    Route::get('assignments/{assignment}/submissions/{submission}', [GradingController::class, 'show'])->name('grading.show');
    Route::post('assignments/{assignment}/submissions/{submission}/grade', [GradingController::class, 'store'])->name('grading.store');
});
// Root route - shows login page for guests, redirects authenticated users to dashboard
Route::get('/', [AuthController::class, 'showLogin'])->name('home');

// Clear session route - for testing/debugging
Route::get('/clear-session', function () {
    session()->flush();
    Auth::logout();

    return redirect('/')->with('message', 'Session cleared. Please login.');
})->name('clear-session');

// Temporary cache clearing route for Render deployment
// ⚠️ REMOVE THIS AFTER FIXING THE DATABASE CONNECTION ISSUE
Route::get('/clear-cache-now', function () {
    if (config('app.env') !== 'production') {
        return response()->json(['error' => 'Only available in production'], 403);
    }

    // First, show current configuration BEFORE trying to clear cache
    $dbConfig = config('database.connections.'.config('database.default'));
    
    $result = [
        'message' => 'Database configuration diagnostic',
        'database' => [
            'default' => config('database.default'),
            'host' => $dbConfig['host'] ?? 'NOT SET',
            'port' => $dbConfig['port'] ?? 'NOT SET',
            'database' => $dbConfig['database'] ?? 'NOT SET',
            'username' => $dbConfig['username'] ?? 'NOT SET',
            'password_set' => !empty($dbConfig['password']),
            'driver' => $dbConfig['driver'] ?? 'NOT SET',
        ],
        'env_vars' => [
            'DB_CONNECTION' => env('DB_CONNECTION', 'NOT SET'),
            'DB_HOST' => env('DB_HOST', 'NOT SET'),
            'DB_PORT' => env('DB_PORT', 'NOT SET'),
            'DB_DATABASE' => env('DB_DATABASE', 'NOT SET'),
            'DB_USERNAME' => env('DB_USERNAME', 'NOT SET'),
            'DB_PASSWORD' => env('DB_PASSWORD') ? 'SET' : 'NOT SET',
        ],
        'warnings' => [
            'host_is_localhost' => ($dbConfig['host'] ?? '') === '127.0.0.1' || ($dbConfig['host'] ?? '') === 'localhost',
            'port_is_mysql' => ($dbConfig['port'] ?? '') === '3306',
            'missing_host' => empty(env('DB_HOST')),
            'missing_port' => empty(env('DB_PORT')),
        ],
        'cache_clearing' => [],
    ];

    // Try to clear config cache first (this doesn't need database)
    try {
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        $result['cache_clearing']['config'] = 'SUCCESS';
    } catch (\Exception $e) {
        $result['cache_clearing']['config'] = 'FAILED: '.$e->getMessage();
    }

    // Try route and view cache (these don't need database)
    try {
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        $result['cache_clearing']['route'] = 'SUCCESS';
    } catch (\Exception $e) {
        $result['cache_clearing']['route'] = 'FAILED: '.$e->getMessage();
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        $result['cache_clearing']['view'] = 'SUCCESS';
    } catch (\Exception $e) {
        $result['cache_clearing']['view'] = 'FAILED: '.$e->getMessage();
    }

    // Try cache:clear (this might fail if using database cache)
    try {
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        $result['cache_clearing']['cache'] = 'SUCCESS';
    } catch (\Exception $e) {
        $result['cache_clearing']['cache'] = 'FAILED (expected if DB not configured): '.$e->getMessage();
    }

    // Rebuild config cache
    try {
        \Illuminate\Support\Facades\Artisan::call('config:cache');
        $result['cache_clearing']['config_rebuild'] = 'SUCCESS';
    } catch (\Exception $e) {
        $result['cache_clearing']['config_rebuild'] = 'FAILED: '.$e->getMessage();
    }

    // Try to test the connection
    try {
        DB::connection()->getPdo();
        $result['connection_test'] = 'SUCCESS - Database connection works!';
    } catch (\Exception $e) {
        $result['connection_test'] = 'FAILED - '.$e->getMessage();
    }

    // Reload config to get fresh values
    $dbConfigAfter = config('database.connections.'.config('database.default'));
    $result['database_after_clear'] = [
        'host' => $dbConfigAfter['host'] ?? 'NOT SET',
        'port' => $dbConfigAfter['port'] ?? 'NOT SET',
    ];

    $result['success'] = true;
    $result['action_required'] = [];

    if ($result['warnings']['host_is_localhost']) {
        $result['action_required'][] = '❌ DB_HOST is set to localhost/127.0.0.1. You need to set it to your Render database internal hostname in Render Dashboard → Environment → DB_HOST';
    }

    if ($result['warnings']['port_is_mysql']) {
        $result['action_required'][] = '❌ DB_PORT is set to 3306 (MySQL). You need to set it to 5432 (PostgreSQL) in Render Dashboard → Environment → DB_PORT';
    }

    if ($result['warnings']['missing_host']) {
        $result['action_required'][] = '❌ DB_HOST environment variable is missing. Add it in Render Dashboard → Environment';
    }

    if ($result['warnings']['missing_port']) {
        $result['action_required'][] = '❌ DB_PORT environment variable is missing. Add it in Render Dashboard → Environment';
    }

    if (empty($result['action_required'])) {
        $result['action_required'][] = '✅ All database environment variables appear to be set correctly. If connection still fails, check that your database service is running.';
    }

    return response()->json($result);
})->name('clear-cache');

// Authentication Routes - accessible to everyone, controller handles auth checks
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

// API route for checking field uniqueness (for inline validation)
Route::get('/api/check-unique', function (Request $request) {
    try {
        $field = $request->query('field');
        $value = $request->query('value');

        if (! in_array($field, ['username', 'email', 'user_id'])) {
            return response()->json(['error' => 'Invalid field'], 400);
        }

        if (empty($value)) {
            return response()->json(['unique' => true, 'message' => null]);
        }

        // Check if users table exists
        try {
            $exists = \App\Models\User::where($field, $value)->exists();
        } catch (\Illuminate\Database\QueryException $e) {
            // If table doesn't exist or connection fails, assume unique (not taken)
            \Log::warning('Database error in check-unique, assuming unique', [
                'error' => $e->getMessage(),
                'field' => $field,
            ]);

            return response()->json(['unique' => true, 'message' => null]);
        }

        $fieldLabel = str_replace('_', ' ', $field);

        return response()->json([
            'unique' => ! $exists,
            'message' => $exists ? "This {$fieldLabel} is already taken." : null,
        ]);
    } catch (\Exception $e) {
        \Log::error('API check-unique error: '.$e->getMessage(), [
            'field' => $request->query('field'),
            'exception' => $e,
        ]);

        // On any error, assume unique (not taken) so users can still try to register
        return response()->json(['unique' => true, 'message' => null]);
    }
})->name('api.check-unique');

// Password Reset Routes (Forgot Password)
Route::get('/forgot-password', [App\Http\Controllers\PasswordResetController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [App\Http\Controllers\PasswordResetController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [App\Http\Controllers\PasswordResetController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [App\Http\Controllers\PasswordResetController::class, 'reset'])->name('password.reset.submit');
// Lesson Module Routes (protected by auth middleware in controller)
Route::middleware('auth')->group(function () {
    Route::get('/lessons', [LessonController::class, 'index'])->name('lessons.index');
    Route::get('/lessons/lessonCreate', [LessonController::class, 'lessonCreate'])->name('lessons.lessonCreate');
    Route::resource('lessons', LessonController::class);
    Route::get('/lessons/file/{id}', [LessonController::class, 'file'])->name('lessons.file');
    Route::delete('/lessons/files/{id}', [LessonController::class, 'deleteFile'])->name('lessons.deleteFile');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');

// Session Keep-Alive Route (for maintaining active sessions during rapid navigation)
Route::get('/session/keep-alive', function () {
    // Check if user is authenticated
    if (! auth()->check()) {
        return response()->json([
            'status' => 'expired',
            'message' => 'Session expired',
            'timestamp' => now()->toIso8601String(),
        ], 200); // Return 200 to avoid showing as error in browser
    }

    // Touch the session to refresh last_activity
    session()->put('last_activity', now()->timestamp);
    session()->save();

    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
    ]);
})->name('session.keep-alive');

// Protected Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile Module Routes
    Route::get('/profiles', [ProfileController::class, 'index'])->name('profiles.index');
    Route::get('/profiles/edit', [ProfileController::class, 'edit'])->name('profiles.edit');
    Route::put('/profiles', [ProfileController::class, 'update'])->name('profiles.update');
    Route::post('/profiles/photo', [ProfileController::class, 'updatePhoto'])->name('profiles.update-photo');
    Route::post('/profiles/photo/delete', [ProfileController::class, 'deletePhoto'])->name('profiles.delete-photo');
    Route::get('/password/change', [ProfileController::class, 'showChangePassword'])->name('password.change');
    Route::put('/password/update', [ProfileController::class, 'updatePassword'])->name('password.update');

    // Lesson Module Routes

    // Assignment Module Routes
    Route::resource('assignments', AssignmentController::class);

    // Subject Selection Routes
    Route::get('/subjects/select', [App\Http\Controllers\SubjectController::class, 'select'])->name('subjects.select');
    Route::post('/subjects/select', [App\Http\Controllers\SubjectController::class, 'store'])->name('subjects.store');
    Route::post('/subjects/clear', [App\Http\Controllers\SubjectController::class, 'clear'])->name('subjects.clear');

    // Discussion Module Routes (requires subject selection)
    Route::get('/discussions', function () {
        if (! session('selected_subject_id')) {
            return redirect()->route('subjects.select');
        }

        return app(DiscussionController::class)->index();
    })->name('discussions.index');

    Route::post('/discussions', [DiscussionController::class, 'store'])
        ->middleware('throttle:20,1') // 20 discussions per minute (increased for testing)
        ->name('discussions.store');

    Route::resource('discussions', DiscussionController::class)->except(['index', 'store']);

    // Comment Routes with rate limiting
    Route::post('comments', [CommentController::class, 'store'])
        ->middleware('throttle:10,1') // 10 comments per minute
        ->name('comments.store');
    Route::get('comments/{comment}/edit', [CommentController::class, 'edit'])->name('comments.edit');
    Route::put('comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
});
