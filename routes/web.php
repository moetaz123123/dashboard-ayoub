<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Suppression du DashboardSubscriptionMiddleware des routes principales
Route::middleware(['detect.tenant', 'dashboard.auth'])->group(function () {
    // Route racine redirige vers dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    
    // Routes pour les projets
    Route::post('/add-project', [DashboardController::class, 'addProject'])->name('dashboard.add_project.submit');
    
    // Route de logout
    Route::post('/logout', [DashboardController::class, 'logout'])->name('dashboard.logout');
});

// Suppression complète des routes de vérification d'abonnement

// Route de test pour vérifier le middleware (également mise à jour)
Route::get('/test-middleware', function () {
    return 'Middleware test - Si vous voyez ce message, le middleware ne s\'exécute pas';
})->middleware(['detect.tenant', 'dashboard.auth']);
