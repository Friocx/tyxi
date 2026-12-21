<?php

use App\Http\Controllers\QuestionGeneratorController;
use App\Models\Question;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $dataDir = database_path('data');
    $sourceCount = File::isDirectory($dataDir)
        ? collect(File::files($dataDir))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['pdf', 'docx'], true))
            ->count()
        : 0;

    $questionCount = Schema::hasTable('questions') ? Question::count() : 0;

    return view('landing', [
        'sourceCount' => $sourceCount,
        'questionCount' => $questionCount,
    ]);
});

Route::get('/generator', [QuestionGeneratorController::class, 'index'])->name('generator');

Route::post('/api/questions/generate', [QuestionGeneratorController::class, 'generate'])
    ->withoutMiddleware([PreventRequestForgery::class, ValidateCsrfToken::class])
    ->name('questions.generate');

Route::post('/api/questions/{question}/answer', [QuestionGeneratorController::class, 'recordAnswer'])
    ->withoutMiddleware([PreventRequestForgery::class, ValidateCsrfToken::class])
    ->name('questions.answer');

// Vercel's PHP runtime strips the /api/ prefix when routing to /api/index.php.
Route::post('/questions/generate', [QuestionGeneratorController::class, 'generate'])
    ->withoutMiddleware([PreventRequestForgery::class, ValidateCsrfToken::class]);

Route::post('/questions/{question}/answer', [QuestionGeneratorController::class, 'recordAnswer'])
    ->withoutMiddleware([PreventRequestForgery::class, ValidateCsrfToken::class]);
