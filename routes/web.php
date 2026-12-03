<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionTransferController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamResultController;
use App\Http\Controllers\ExamTakeController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');
Route::get('/bahasa/{locale}', \App\Http\Controllers\LocaleController::class)->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/lupa-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verifikasi', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/email/verifikasi/{id}/{hash}', [AuthController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verifikasi/kirim', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('/avatar/{user}', [FileController::class, 'avatar'])->name('avatar');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/kelas', [ClassroomController::class, 'index'])->name('classrooms.index');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profil/foto', [ProfileController::class, 'avatar'])->name('profile.avatar');
    Route::delete('/profil/foto', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');
    Route::put('/profil/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Kelas
    Route::get('/kelas/{classroom}', [ClassroomController::class, 'show'])->name('classrooms.show');
    Route::get('/kelas/{classroom}/anggota', [ClassroomController::class, 'members'])->name('classrooms.members');
    Route::get('/kelas/{classroom}/post/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::post('/kelas/{classroom}/post/{post}/komentar', [CommentController::class, 'store'])->middleware('throttle:30,1')->name('comments.store');
    Route::delete('/komentar/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::get('/notifikasi/jumlah', [NotificationController::class, 'count'])->name('notifications.count');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::get('/file/post/{post}', [FileController::class, 'post'])->name('files.post');
    Route::get('/file/submission/{submission}', [FileController::class, 'submission'])->name('files.submission');

    // Guru
    Route::middleware('role:guru')->group(function () {
        Route::post('/kelas', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('/kelas/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
        Route::delete('/kelas/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');
        Route::delete('/kelas/{classroom}/anggota/{student}', [ClassroomController::class, 'removeStudent'])->name('classrooms.removeStudent');

        Route::post('/kelas/{classroom}/post', [PostController::class, 'store'])->name('posts.store');
        Route::delete('/kelas/{classroom}/post/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
        Route::put('/submission/{submission}/nilai', [SubmissionController::class, 'grade'])->name('submissions.grade');

        Route::get('/kelas/{classroom}/ujian/baru', [ExamController::class, 'create'])->name('exams.create');
        Route::post('/kelas/{classroom}/ujian', [ExamController::class, 'store'])->name('exams.store');
        Route::get('/ujian/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
        Route::put('/ujian/{exam}', [ExamController::class, 'update'])->name('exams.update');
        Route::delete('/ujian/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
        Route::post('/ujian/{exam}/publish', [ExamController::class, 'togglePublish'])->name('exams.publish');

        Route::post('/ujian/{exam}/soal', [QuestionController::class, 'store'])->name('questions.store');
        Route::get('/soal/template', [QuestionTransferController::class, 'template'])->name('questions.template');
        Route::get('/ujian/{exam}/soal/export', [QuestionTransferController::class, 'export'])->name('questions.export');
        Route::post('/ujian/{exam}/soal/import', [QuestionTransferController::class, 'import'])->name('questions.import');
        Route::put('/soal/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::delete('/soal/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

        Route::get('/ujian/{exam}/hasil-kelas', [ExamResultController::class, 'index'])->name('results.index');
        Route::get('/percobaan/{attempt}', [ExamResultController::class, 'show'])->name('results.show');
        Route::put('/percobaan/{attempt}/nilai', [ExamResultController::class, 'grade'])->name('results.grade');
        Route::delete('/percobaan/{attempt}', [ExamResultController::class, 'reset'])->name('results.reset');
        Route::delete('/percobaan/{attempt}/foto', [ExamResultController::class, 'deleteAttemptPhotos'])->name('results.photos.attempt');
        Route::delete('/ujian/{exam}/foto', [ExamResultController::class, 'deleteExamPhotos'])->name('results.photos.exam');
        Route::get('/snapshot/{event}', [FileController::class, 'snapshot'])->name('files.snapshot');
    });

    // Siswa
    Route::middleware('role:siswa')->group(function () {
        Route::post('/gabung', [ClassroomController::class, 'join'])->name('classrooms.join');
        Route::post('/kelas/{classroom}/keluar', [ClassroomController::class, 'leave'])->name('classrooms.leave');
        Route::post('/post/{post}/kumpul', [SubmissionController::class, 'submit'])->name('submissions.submit');
        Route::delete('/post/{post}/kumpul', [SubmissionController::class, 'unsubmit'])->name('submissions.unsubmit');

        Route::get('/ujian/{exam}', [ExamTakeController::class, 'show'])->name('take.show');
        Route::post('/ujian/{exam}/mulai', [ExamTakeController::class, 'start'])->name('take.start');
        Route::post('/ujian/{exam}/jawab', [ExamTakeController::class, 'answer'])->name('take.answer');
        Route::post('/ujian/{exam}/event', [ExamTakeController::class, 'event'])->middleware('throttle:60,1')->name('take.event');
        Route::post('/ujian/{exam}/kumpul', [ExamTakeController::class, 'submit'])->name('take.submit');
        Route::get('/ujian/{exam}/hasil', [ExamTakeController::class, 'result'])->name('take.result');
    });
});

// ============ Super admin ============
Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/pengguna', [Admin\UserController::class, 'store'])->name('users.store');
    Route::put('/pengguna/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::post('/pengguna/{user}/status', [Admin\UserController::class, 'toggleSuspend'])->name('users.suspend');
    Route::post('/pengguna/{user}/verifikasi', [Admin\UserController::class, 'verify'])->name('users.verify');
    Route::post('/pengguna/{user}/reset-password', [Admin\UserController::class, 'sendReset'])->middleware('throttle:10,1')->name('users.reset');
    Route::post('/pengguna/{user}/masuk', [Admin\UserController::class, 'impersonate'])->name('users.impersonate');
    Route::delete('/pengguna/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/kelas', [Admin\ClassroomController::class, 'index'])->name('classrooms.index');
    Route::put('/kelas/{classroom}', [Admin\ClassroomController::class, 'update'])->name('classrooms.update');
    Route::delete('/kelas/{classroom}', [Admin\ClassroomController::class, 'destroy'])->name('classrooms.destroy');
    Route::get('/ujian', [Admin\ExamController::class, 'index'])->name('exams.index');
    Route::delete('/ujian/{exam}/foto', [Admin\ExamController::class, 'clearPhotos'])->name('exams.photos');
    Route::delete('/ujian/{exam}', [Admin\ExamController::class, 'destroy'])->name('exams.destroy');
    Route::get('/penyimpanan', [Admin\StorageController::class, 'index'])->name('storage');
    Route::post('/penyimpanan/bersihkan', [Admin\StorageController::class, 'cleanup'])->name('storage.cleanup');
    Route::post('/penyimpanan/jalankan-jadwal', [Admin\StorageController::class, 'runSchedule'])->name('storage.run');
    Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('settings');
    Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
});
Route::post('/kembali-ke-admin', [Admin\ImpersonateController::class, 'leave'])->middleware('auth')->name('impersonate.leave');
