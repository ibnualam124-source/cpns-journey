<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\FormationController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudyTaskController;
use Illuminate\Support\Facades\Route;

// Feed kalender publik (token rahasia)
Route::get('/kalender/{token}.ics', [SettingsController::class, 'feed'])->name('calendar.feed');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:8,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Study Planner
    Route::get('/study-planner', [StudyTaskController::class, 'index'])->name('planner.index');
    Route::get('/study-planner/events', [StudyTaskController::class, 'events'])->name('planner.events');
    Route::get('/study-planner/summary', [StudyTaskController::class, 'summary'])->name('planner.summary');
    Route::post('/study-planner', [StudyTaskController::class, 'store'])->name('planner.store');
    Route::put('/study-planner/{studyTask}', [StudyTaskController::class, 'update'])->name('planner.update');
    Route::patch('/study-planner/{studyTask}/move', [StudyTaskController::class, 'move'])->name('planner.move');
    Route::patch('/study-planner/{studyTask}/toggle', [StudyTaskController::class, 'toggle'])->name('planner.toggle');
    Route::delete('/study-planner/{studyTask}', [StudyTaskController::class, 'destroy'])->name('planner.destroy');

    // Bank Soal
    Route::get('/bank-soal', [QuestionController::class, 'index'])->name('bank.index');
    Route::get('/bank-soal/tambah', [QuestionController::class, 'create'])->name('bank.create');
    Route::post('/bank-soal', [QuestionController::class, 'store'])->name('bank.store');
    Route::get('/bank-soal/latihan', [QuestionController::class, 'practice'])->name('bank.practice');
    Route::post('/bank-soal/latihan/jawab', [QuestionController::class, 'practiceAnswer'])->name('bank.practice.answer');
    Route::post('/bank-soal/impor', [QuestionController::class, 'import'])->name('bank.import');
    Route::get('/bank-soal/template.csv', [QuestionController::class, 'template'])->name('bank.template');
    Route::get('/bank-soal/{question}/edit', [QuestionController::class, 'edit'])->name('bank.edit');
    Route::put('/bank-soal/{question}', [QuestionController::class, 'update'])->name('bank.update');
    Route::delete('/bank-soal/{question}', [QuestionController::class, 'destroy'])->name('bank.destroy');

    // Simulasi CAT
    Route::get('/simulasi', [ExamController::class, 'index'])->name('cat.index');
    Route::post('/simulasi/mulai', [ExamController::class, 'start'])->name('cat.start');
    Route::get('/simulasi/{exam}', [ExamController::class, 'show'])->name('cat.show');
    Route::post('/simulasi/{exam}/jawab', [ExamController::class, 'answer'])->name('cat.answer');
    Route::post('/simulasi/{exam}/selesai', [ExamController::class, 'finish'])->name('cat.finish');

    // Hasil Ujian
    Route::get('/hasil', [ResultController::class, 'index'])->name('results.index');
    Route::get('/hasil/{exam}', [ResultController::class, 'show'])->name('results.show');

    Route::get('/progress', [ProgressController::class, 'index'])->name('progress.index');

    // Target Formasi
    Route::get('/formasi', [FormationController::class, 'index'])->name('formations.index');
    Route::get('/formasi/tambah', [FormationController::class, 'create'])->name('formations.create');
    Route::post('/formasi', [FormationController::class, 'store'])->name('formations.store');
    Route::get('/formasi/{formation}/edit', [FormationController::class, 'edit'])->name('formations.edit');
    Route::put('/formasi/{formation}', [FormationController::class, 'update'])->name('formations.update');
    Route::delete('/formasi/{formation}', [FormationController::class, 'destroy'])->name('formations.destroy');

    // Dokumen
    Route::get('/dokumen', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/dokumen', [DocumentController::class, 'store'])->name('documents.store');
    Route::put('/dokumen/{document}', [DocumentController::class, 'update'])->name('documents.update');
    Route::patch('/dokumen/{document}/toggle', [DocumentController::class, 'toggle'])->name('documents.toggle');
    Route::get('/dokumen/{document}/unduh', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/dokumen/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // Pengaturan
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan/profil', [SettingsController::class, 'profile'])->name('settings.profile');
    Route::put('/pengaturan/belajar', [SettingsController::class, 'study'])->name('settings.study');
    Route::put('/pengaturan/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::put('/pengaturan/google', [SettingsController::class, 'google'])->name('settings.google');
    Route::post('/pengaturan/kalender-token', [SettingsController::class, 'regenerateToken'])->name('settings.token');
    Route::get('/pengaturan/kalender.ics', [SettingsController::class, 'exportIcs'])->name('settings.ics');
});
