<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request as LaravelRequest;

use App\Controllers\AdminBackupController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\FinanceController;
use App\Controllers\NotificationController;
use App\Controllers\PersonalFinanceController;
use App\Controllers\ProfileController;
use App\Controllers\RealtimeController;
use App\Controllers\ResidentController;
use App\Controllers\SearchController;
use App\Controllers\HouseLocationController;
use App\Controllers\ChatbotController;

/**
 * Universal controller invocation wrapper.
 * Converts Laravel Request to App\Core\Request and invokes the controller method.
 */
if (!function_exists('kAction')) {
    function kAction(string $controllerClass, string $method) {
        return function (LaravelRequest $request, ...$params) use ($controllerClass, $method) {
            foreach ($request->allFiles() as $key => $uploadedFile) {
                if ($uploadedFile instanceof \Illuminate\Http\UploadedFile) {
                    $_FILES[$key] = [
                        'name' => $uploadedFile->getClientOriginalName(),
                        'type' => $uploadedFile->getMimeType() ?: $uploadedFile->getClientMimeType(),
                        'tmp_name' => $uploadedFile->getPathname(),
                        'error' => $uploadedFile->getError(),
                        'size' => $uploadedFile->getSize(),
                    ];
                }
            }
            $coreRequest = new \App\Core\Request($request);
            $controller = new $controllerClass();
            return $controller->$method($coreRequest, $params);
        };
    }
}

// -------------------------------------------------------------
// Authentication Routes (Public)
// -------------------------------------------------------------
Route::get('/login', kAction(AuthController::class, 'showLogin'))->name('login');
Route::post('/login', kAction(AuthController::class, 'login'));
Route::get('/register', kAction(AuthController::class, 'showRegister'));
Route::post('/register', kAction(AuthController::class, 'register'));
Route::get('/logout', kAction(AuthController::class, 'logout'))->name('logout');

// -------------------------------------------------------------
// Protected Member Routes (kontrakan.auth)
// -------------------------------------------------------------
Route::middleware(['kontrakan.auth'])->group(function () {
    Route::get('/', kAction(DashboardController::class, 'index'))->name('dashboard');

    // Modul 1: Finance, Split Bill, Kas Kontrakan & Dynamic QRIS Engine
    Route::get('/finance', kAction(FinanceController::class, 'index'));
    Route::get('/finance/report', kAction(FinanceController::class, 'report'));
    Route::get('/finance/export/cashflow', kAction(FinanceController::class, 'exportCashflow'));
    Route::get('/finance/export/split-bill', kAction(FinanceController::class, 'exportSplitBill'));
    Route::post('/finance/split-bill/store', kAction(FinanceController::class, 'storeSplitBill'));
    Route::post('/finance/split-bill/update', kAction(FinanceController::class, 'updateSplitBill'));
    Route::post('/finance/split-bill/delete', kAction(FinanceController::class, 'deleteSplitBill'));
    Route::post('/finance/split-bill/pay', kAction(FinanceController::class, 'markPaid'));
    Route::post('/finance/settle/create', kAction(FinanceController::class, 'createSettlement'));
    Route::post('/finance/settle/confirm', kAction(FinanceController::class, 'confirmSettlement'));
    Route::post('/finance/wallet/store', kAction(FinanceController::class, 'storeWallet'));
    Route::post('/finance/wallet/delete', kAction(FinanceController::class, 'deleteWallet'));
    Route::get('/api/qris/dynamic', kAction(FinanceController::class, 'dynamicQRIS'));

    // Modul 1: Personal Finance Tracker
    Route::get('/personal-finance', kAction(PersonalFinanceController::class, 'index'));
    Route::post('/personal-finance/store', kAction(PersonalFinanceController::class, 'store'));
    Route::post('/personal-finance/update', kAction(PersonalFinanceController::class, 'update'));
    Route::post('/personal-finance/delete', kAction(PersonalFinanceController::class, 'delete'));
    Route::get('/personal-finance/export', kAction(PersonalFinanceController::class, 'exportCsv'));

    // Universal Global Search
    Route::get('/api/search', kAction(SearchController::class, 'query'));

    // External Maps API: Lokasi Kontrakan (OpenStreetMap & Leaflet)
    Route::get('/api/house/location', kAction(HouseLocationController::class, 'getLocation'));

    // In-App AI Chatbot Assistant (SiPalingKontrakan)
    Route::post('/api/chatbot', kAction(ChatbotController::class, 'ask'));
    Route::get('/api/chatbot/context', kAction(ChatbotController::class, 'context'));
    Route::post('/api/chatbot/clear', kAction(ChatbotController::class, 'clear'));

    // Realtime Notifications & Events
    Route::get('/api/realtime/stream', kAction(RealtimeController::class, 'stream'));
    Route::get('/api/notifications', kAction(NotificationController::class, 'index'));
    Route::post('/api/notifications/read', kAction(NotificationController::class, 'markRead'));

    // Resident Profile & History
    Route::get('/resident/{uid}', kAction(ResidentController::class, 'show'));
    Route::get('/api/residents/{uid}', kAction(ResidentController::class, 'apiStats'));

    // Profile & QRIS Management
    Route::get('/profile', kAction(ProfileController::class, 'index'));
    Route::post('/profile/avatar', kAction(ProfileController::class, 'updateAvatar'));
    Route::post('/profile/avatar/delete', kAction(ProfileController::class, 'deleteAvatar'));
    Route::post('/profile/qris', kAction(ProfileController::class, 'updateQRIS'));
    Route::post('/profile/qris/demo', kAction(ProfileController::class, 'demoQRIS'));
    Route::post('/profile/update', kAction(ProfileController::class, 'updateProfile'));
    Route::post('/profile/password', kAction(ProfileController::class, 'changePassword'));
});

// -------------------------------------------------------------
// Admin Only Routes (kontrakan.admin)
// -------------------------------------------------------------
Route::middleware(['kontrakan.admin'])->group(function () {
    Route::get('/admin/users', kAction(AdminController::class, 'users'));
    Route::post('/admin/users/create', kAction(AdminController::class, 'createUser'));
    Route::post('/admin/users/update', kAction(AdminController::class, 'updateUser'));
    Route::post('/admin/users/delete', kAction(AdminController::class, 'deleteUser'));
    Route::post('/admin/users/activate', kAction(AdminController::class, 'activateUser'));
    Route::post('/admin/house', kAction(AdminController::class, 'updateHouse'));
    Route::post('/admin/reset-password', kAction(AdminController::class, 'resetPassword'));
    Route::post('/admin/role', kAction(AdminController::class, 'updateRole'));
    Route::post('/admin/remove-user', kAction(AdminController::class, 'removeUser'));
    Route::post('/admin/qris/update', kAction(AdminController::class, 'updateQRIS'));

    // Backup & Restore Engine
    Route::get('/admin/backup', kAction(AdminBackupController::class, 'index'));
    Route::get('/admin/backup/download', kAction(AdminBackupController::class, 'download'));
    Route::post('/admin/backup/restore', kAction(AdminBackupController::class, 'restore'));
});
