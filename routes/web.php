<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ExamController as AdminExamController;
use App\Http\Controllers\Admin\FlashcardController as AdminFlashcardController;
use App\Http\Controllers\Admin\FlashcardDeckController;
use App\Http\Controllers\Admin\FlashcardImportController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\LoveController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\SourceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ErrorNotebookController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\ForYouController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\StudyPlanController;
use App\Models\Area;
use App\Models\Question;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Páginas públicas
|--------------------------------------------------------------------------
*/

/*
| Latido: consulta mínima a la base de datos. Un servicio externo de cron puede
| visitarlo a diario para que Supabase (plan gratuito) no pause el proyecto.
*/
Route::get('/latido', function () {
    \Illuminate\Support\Facades\DB::table('settings')->count();

    return response('ok', 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
})->middleware('throttle:30,1')->name('heartbeat');

Route::get('/', function () {
    return view('welcome', [
        'areas' => Area::active()->ordered()->get(),
        'publishedCount' => Question::published()->count(),
        'registrationOpen' => \App\Support\Love::registrationOpen(),
    ]);
})->name('home');

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/ingresar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/ingresar', [AuthController::class, 'login']);

    Route::get('/recuperar-clave', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/recuperar-clave', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer-clave/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/restablecer-clave', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/salir', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Estudiante (cualquier usuario con sesión)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/inicio', DashboardController::class)->name('dashboard');

    Route::get('/preguntas', [PracticeController::class, 'index'])->name('practice.index');
    Route::get('/preguntas/practicar', [PracticeController::class, 'start'])->name('practice.start');
    Route::get('/preguntas/{question:uuid}', [PracticeController::class, 'show'])->whereUuid('question')->name('practice.show');
    Route::post('/preguntas/{question:uuid}/responder', [PracticeController::class, 'answer'])
        ->whereUuid('question')->middleware('throttle:60,1')->name('practice.answer');
    Route::post('/preguntas/{question:uuid}/favorita', [PracticeController::class, 'toggleFavorite'])->whereUuid('question')->name('practice.favorite');
    Route::get('/respuestas/{answer}', [PracticeController::class, 'result'])->name('practice.result');

    Route::get('/historial', HistoryController::class)->name('history');

    // De mí para ti
    Route::get('/para-ti', [ForYouController::class, 'index'])->name('foryou.index');
    Route::get('/para-ti/cartas/{letter}', [ForYouController::class, 'letter'])->name('foryou.letter');
    Route::get('/para-ti/cartas/{letter}/imagen', [ForYouController::class, 'letterImage'])->name('foryou.letter.image');
    Route::post('/para-ti/vales/{reward}/canjear', [ForYouController::class, 'redeem'])->name('foryou.redeem');
    Route::post('/para-ti/animos', [ForYouController::class, 'cheer'])->middleware('throttle:10,60')->name('foryou.cheer');
    Route::post('/para-ti/animos/vistos', [ForYouController::class, 'seen'])->name('foryou.seen');
    Route::get('/para-ti/foto', [ForYouController::class, 'photo'])->name('foryou.photo');

    // Seguimiento y plan de estudio
    Route::get('/progreso', StatsController::class)->name('stats');
    Route::get('/plan', [StudyPlanController::class, 'index'])->name('plan.index');
    Route::post('/plan/meta', [StudyPlanController::class, 'goal'])->name('plan.goal');

    // Simulacros
    Route::get('/simulacros', [SimulationController::class, 'index'])->name('simulations.index');
    Route::get('/simulacros/nuevo', [SimulationController::class, 'create'])->name('simulations.create');
    Route::post('/simulacros', [SimulationController::class, 'store'])->middleware('throttle:10,1')->name('simulations.store');
    Route::get('/simulacros/{attempt}', [SimulationController::class, 'show'])->name('simulations.show');
    Route::post('/simulacros/{attempt}/items/{item}', [SimulationController::class, 'saveItem'])
        ->middleware('throttle:240,1')->name('simulations.item');
    Route::post('/simulacros/{attempt}/entregar', [SimulationController::class, 'submit'])->name('simulations.submit');
    Route::get('/simulacros/{attempt}/resultados', [SimulationController::class, 'results'])->name('simulations.results');

    // Flashcards
    Route::get('/flashcards', [FlashcardController::class, 'index'])->name('flashcards.index');
    Route::get('/flashcards/estudiar', [FlashcardController::class, 'study'])->name('flashcards.study');
    Route::post('/flashcards/{flashcard}/repaso', [FlashcardController::class, 'review'])
        ->middleware('throttle:120,1')->name('flashcards.review');

    // Cuaderno de errores
    Route::get('/cuaderno', [ErrorNotebookController::class, 'index'])->name('notebook.index');
    Route::post('/cuaderno/{question:uuid}/reforzada', [ErrorNotebookController::class, 'toggle'])->whereUuid('question')->name('notebook.toggle');

    // Archivo de exámenes anteriores
    Route::get('/examenes', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/examenes/{exam:slug}', [ExamController::class, 'show'])->name('exams.show');
    Route::get('/examenes/{exam:slug}/documento', [ExamController::class, 'document'])->name('exams.document');

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/perfil/clave', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

/*
|--------------------------------------------------------------------------
| Panel administrativo
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/auditoria', [AdminController::class, 'audit'])->name('audit');

    // Áreas y temas
    Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/areas/crear', [CatalogController::class, 'createArea'])->name('areas.create');
    Route::post('/areas', [CatalogController::class, 'storeArea'])->name('areas.store');
    Route::get('/areas/{area}/editar', [CatalogController::class, 'editArea'])->name('areas.edit');
    Route::put('/areas/{area}', [CatalogController::class, 'updateArea'])->name('areas.update');
    Route::delete('/areas/{area}', [CatalogController::class, 'destroyArea'])->name('areas.destroy');
    Route::get('/temas/crear', [CatalogController::class, 'createTopic'])->name('topics.create');
    Route::post('/temas', [CatalogController::class, 'storeTopic'])->name('topics.store');
    Route::get('/temas/{topic}/editar', [CatalogController::class, 'editTopic'])->name('topics.edit');
    Route::put('/temas/{topic}', [CatalogController::class, 'updateTopic'])->name('topics.update');
    Route::delete('/temas/{topic}', [CatalogController::class, 'destroyTopic'])->name('topics.destroy');

    // Fuentes
    Route::resource('fuentes', SourceController::class)
        ->parameters(['fuentes' => 'source'])
        ->except('show')
        ->names('sources');

    // Preguntas
    Route::get('/preguntas/importar', [ImportController::class, 'index'])->name('import.index');
    Route::get('/preguntas/importar/plantilla', [ImportController::class, 'template'])->name('import.template');
    Route::post('/preguntas/importar/validar', [ImportController::class, 'preview'])->name('import.preview');
    Route::post('/preguntas/importar/confirmar', [ImportController::class, 'confirm'])->name('import.confirm');
    Route::post('/preguntas/importar/cancelar', [ImportController::class, 'cancel'])->name('import.cancel');

    Route::resource('preguntas', QuestionController::class)
        ->parameters(['preguntas' => 'question'])
        ->names('questions');
    Route::post('/preguntas/{question}/publicar', [QuestionController::class, 'publish'])->name('questions.publish');
    Route::post('/preguntas/{question}/despublicar', [QuestionController::class, 'unpublish'])->name('questions.unpublish');
    Route::post('/preguntas/{question}/archivar', [QuestionController::class, 'archive'])->name('questions.archive');

    // Exámenes y convocatorias
    Route::resource('examenes', AdminExamController::class)
        ->parameters(['examenes' => 'exam'])
        ->names('exams');
    Route::post('/examenes/{exam}/publicar', [AdminExamController::class, 'publish'])->name('exams.publish');
    Route::post('/examenes/{exam}/despublicar', [AdminExamController::class, 'unpublish'])->name('exams.unpublish');
    Route::post('/examenes/{exam}/preguntas', [AdminExamController::class, 'attach'])->name('exams.attach');
    Route::delete('/examenes/{exam}/preguntas/{question}', [AdminExamController::class, 'detach'])->name('exams.detach');
    Route::post('/examenes/{exam}/preguntas/{question}/mover', [AdminExamController::class, 'move'])->name('exams.move');

    // Flashcards
    Route::get('/flashcards/importar', [FlashcardImportController::class, 'index'])->name('flashcards.import');
    Route::get('/flashcards/importar/plantilla', [FlashcardImportController::class, 'template'])->name('flashcards.import.template');
    Route::post('/flashcards/importar/validar', [FlashcardImportController::class, 'preview'])->name('flashcards.import.preview');
    Route::post('/flashcards/importar/confirmar', [FlashcardImportController::class, 'confirm'])->name('flashcards.import.confirm');
    Route::post('/flashcards/importar/cancelar', [FlashcardImportController::class, 'cancel'])->name('flashcards.import.cancel');
    Route::resource('mazos', FlashcardDeckController::class)->parameters(['mazos' => 'deck'])->names('decks');
    Route::post('/mazos/{deck}/publicar', [FlashcardDeckController::class, 'publish'])->name('decks.publish');
    Route::post('/mazos/{deck}/despublicar', [FlashcardDeckController::class, 'unpublish'])->name('decks.unpublish');
    Route::post('/mazos/{deck}/publicar-tarjetas', [FlashcardDeckController::class, 'publishCards'])->name('decks.publish-cards');
    Route::get('/mazos/{deck}/tarjetas/crear', [AdminFlashcardController::class, 'create'])->name('decks.cards.create');
    Route::post('/mazos/{deck}/tarjetas', [AdminFlashcardController::class, 'store'])->name('decks.cards.store');
    Route::get('/mazos/{deck}/tarjetas/{card}/editar', [AdminFlashcardController::class, 'edit'])->name('decks.cards.edit');
    Route::put('/mazos/{deck}/tarjetas/{card}', [AdminFlashcardController::class, 'update'])->name('decks.cards.update');
    Route::post('/mazos/{deck}/tarjetas/{card}/estado', [AdminFlashcardController::class, 'status'])->name('decks.cards.status');
    Route::delete('/mazos/{deck}/tarjetas/{card}', [AdminFlashcardController::class, 'destroy'])->name('decks.cards.destroy');

    // Para ella
    Route::prefix('para-ella')->name('love.')->group(function () {
        Route::get('/', [LoveController::class, 'together'])->name('together');
        Route::post('/animos/{cheer}/responder', [LoveController::class, 'reply'])->name('reply');
        Route::post('/vales-canjeados/{redemption}/cumplido', [LoveController::class, 'fulfill'])->name('fulfill');
        Route::get('/personalizar', [LoveController::class, 'settings'])->name('settings');
        Route::post('/personalizar', [LoveController::class, 'saveSettings'])->name('settings.save');
        Route::get('/notas', [LoveController::class, 'notes'])->name('notes');
        Route::post('/notas', [LoveController::class, 'saveNote'])->name('notes.store');
        Route::put('/notas/{note}', [LoveController::class, 'saveNote'])->name('notes.update');
        Route::delete('/notas/{note}', [LoveController::class, 'deleteNote'])->name('notes.destroy');
        Route::get('/cartas', [LoveController::class, 'letters'])->name('letters');
        Route::post('/cartas', [LoveController::class, 'saveLetter'])->name('letters.store');
        Route::put('/cartas/{letter}', [LoveController::class, 'saveLetter'])->name('letters.update');
        Route::delete('/cartas/{letter}', [LoveController::class, 'deleteLetter'])->name('letters.destroy');
        Route::get('/vales', [LoveController::class, 'rewards'])->name('rewards');
        Route::post('/vales', [LoveController::class, 'saveReward'])->name('rewards.store');
        Route::put('/vales/{reward}', [LoveController::class, 'saveReward'])->name('rewards.update');
        Route::delete('/vales/{reward}', [LoveController::class, 'deleteReward'])->name('rewards.destroy');
    });

    // Usuarios
    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    Route::put('/usuarios/{user}/contrasena', [UserController::class, 'password'])->name('users.password');
});
