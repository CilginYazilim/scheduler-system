<?php
/**
 * =====================================================================
 *  ROTA TABLOSU
 * ---------------------------------------------------------------------
 *  Üçüncü parametre ARA KATMANLARDIR:
 *      'guest' → yalnızca giriş YAPMAMIŞ ziyaretçi
 *      'auth'  → giriş zorunlu
 *      'csrf'  → sahte istek koruması (veri değiştiren her POST)
 *
 *  GÖREV ÇALIŞTIRMAK, DURDURMAK VE ZAMANLAMASINI DEĞİŞTİRMEK
 *  veri değiştiren işlemlerdir; hepsi POST + CSRF ister. GET ile
 *  açılabilselerdi, bir <img> etiketi veya arama motoru botu
 *  görevlerinizi durdurabilirdi.
 * =====================================================================
 */

declare(strict_types=1);

use App\Core\Request;
use App\Core\Router;
use App\Core\View;
use App\Http\Controllers\Api\PreferenceApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserController;

$router = new Router();

/* ---------------------------------------------------------------------
 *  KİMLİK DOĞRULAMA
 * ------------------------------------------------------------------ */
$router->get('',        AuthController::class, 'showLogin', ['guest']);
$router->get('home',    AuthController::class, 'showLogin', ['guest']);
$router->get('login',   AuthController::class, 'showLogin', ['guest']);
$router->post('login',  AuthController::class, 'login',     ['guest', 'csrf']);
$router->post('logout', AuthController::class, 'logout',    ['auth', 'csrf']);

/* ---------------------------------------------------------------------
 *  PANEL
 * ------------------------------------------------------------------ */
$router->get('dashboard', DashboardController::class, 'index', ['auth']);

// SAYFALAMA ÖRNEĞİ: filtreler ve sayfa numarası adres çubuğunda taşınır.
$router->get('users', UserController::class, 'index', ['auth']);

/* ---------------------------------------------------------------------
 *  ZAMANLANMIŞ GÖREVLER
 * ------------------------------------------------------------------ */
$router->get('schedule',         ScheduleController::class, 'index',   ['auth']);
$router->get('schedule/history', ScheduleController::class, 'history', ['auth']);

$router->post('schedule/toggle', ScheduleController::class, 'toggle', ['auth', 'csrf']);
$router->post('schedule/update', ScheduleController::class, 'update', ['auth', 'csrf']);
$router->post('schedule/run',    ScheduleController::class, 'runNow', ['auth', 'csrf']);

/* ---------------------------------------------------------------------
 *  AJAX
 * ------------------------------------------------------------------ */
$router->post('api/preferences/theme', PreferenceApiController::class, 'theme', ['auth', 'csrf']);

/* ---------------------------------------------------------------------
 *  BULUNAMAYAN ADRESLER
 * ------------------------------------------------------------------ */
$router->fallback(static function (Request $request, string $path): void {
    if ($request->isAjax()) {
        App\Core\Response::error('İstenen uç nokta bulunamadı.', 404);
    }

    http_response_code(404);

    View::render('errors/404', [
        'title' => 'Sayfa Bulunamadı',
        'path'  => $path,
    ], App\Core\Auth::check() ? 'layouts/admin' : 'layouts/plain');
});

return $router;
