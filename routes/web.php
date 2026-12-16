<?php

use App\Http\Controllers\AiCenterController;
use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FamilyAppController;
use App\Http\Controllers\FamilyBudgetController;
use App\Http\Controllers\FamilyDashboardController;
use App\Http\Controllers\FamilyDebtsController;
use App\Http\Controllers\FamilyGoalsController;
use App\Http\Controllers\FamilyReportController;
use App\Http\Controllers\FamilySettingsController;
use App\Http\Controllers\FamilyTransactionsController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Controllers\SetupController;
use App\Models\Item;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', fn () => view('welcome'));

Route::middleware('throttle:20,1')->get('/apk/download/latest', [AppReleaseController::class, 'downloadLatest'])
    ->name('app-release.latest');
Route::middleware('throttle:20,1')->get('/apk/download/{release}', [AppReleaseController::class, 'download'])
    ->name('app-release.download');
Route::get('/payments/duitku/return', fn () => redirect('/keuangan/langganan'))
    ->name('payments.duitku.return');

Route::middleware(['auth', 'family.scope'])->group(function (): void {
    Route::get('/private/website-tracking/{entry}', function (int $entry) {
        $record = \App\Models\WebsiteTrackingEntry::query()
            ->whereHas('tracker', fn ($query) => $query->where('user_id', auth()->id()))
            ->findOrFail($entry);

        abort_unless($record->image_path, 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($record->image_path), 404);

        return response()->file($disk->path($record->image_path), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive, nosnippet',
        ]);
    })->name('website-tracking.image');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/files/download/{id}', function ($id) {
        $item = Item::where('user_id', auth()->id())->where('type', 'file')->findOrFail($id);
        $path = $item->metadata['path'] ?? null;
        if ($path && Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->download($path, $item->metadata['original_name'] ?? 'download');
        }
        abort(404);
    })->name('files.download');
    Route::view('/bookmarks', 'bookmarks')->name('bookmarks');
    Route::view('/notes', 'pages.notes')->name('notes');
    Route::view('/website-tracking', 'pages.website-tracking')->name('website-tracking');
    Route::view('/quick-notepad', 'pages.quick-notepad')->name('quick-notepad');
    Route::view('/collections', 'pages.collections')->name('collections');
    Route::view('/tags', 'pages.tags')->name('tags');
    Route::view('/prompts', 'pages.prompts')->name('prompts');
    Route::view('/snippets', 'pages.snippets')->name('snippets');
    Route::view('/worksheets', 'pages.worksheets')->name('worksheets');
    Route::view('/todos', 'pages.todos')->name('todos');
    Route::view('/files', 'pages.files')->name('files');
    Route::view('/secrets', 'pages.secrets')->name('secrets');
    Route::get('/ai', AiCenterController::class)->name('ai');
    Route::view('/notulensi', 'pages.notulensi')->name('notulensi');
    Route::view('/search', 'pages.search')->name('search');
    Route::view('/activity', 'pages.activity')->name('activity');
    Route::view('/backup', 'pages.backup')->name('backup');
    Route::view('/dead-links', 'pages.dead-links')->name('dead-links');
    Route::view('/ip-blocker', 'pages.ip-blocker')->name('ip-blocker');
    Route::view('/invoices', 'pages.invoices')->name('invoices');
    Route::view('/invoices/create', 'pages.invoice-create')->name('invoices.create');
    Route::get('/invoices/{id}/edit', fn ($id) => view('pages.invoice-edit', ['id' => $id]))->name('invoices.edit');
    Route::get('/invoices/{id}/print', fn ($id) => view('pages.invoice-print', ['id' => $id]))->name('invoices.print');
    Route::view('/bills', 'pages.bills')->name('bills');
    Route::get('/financial', FinancialReportController::class)->name('financial');
    Route::get('/keluarga', FamilyDashboardController::class)->name('keluarga');
    Route::get('/keluarga/transaksi', FamilyTransactionsController::class)->name('keluarga.transaksi');
    Route::get('/keluarga/anggaran', FamilyBudgetController::class)->name('keluarga.anggaran');
    Route::get('/keluarga/tabungan', FamilyGoalsController::class)->name('keluarga.tabungan');
    Route::get('/keluarga/hutang', FamilyDebtsController::class)->name('keluarga.hutang');
    Route::get('/keluarga/laporan', FamilyReportController::class)->name('keluarga.laporan');
    Route::get('/keluarga/pengaturan', FamilySettingsController::class)->name('keluarga.pengaturan');
    Route::get('/keluarga-app', [FamilyAppController::class, '__invoke'])->name('keluarga.app');
    Route::get('/keluarga-app/tambah', [FamilyAppController::class, 'add'])->name('keluarga.app.add');
    Route::get('/keluarga-app/alokasi', [FamilyAppController::class, 'allocation'])->name('keluarga.app.allocation');
    Route::get('/keluarga-app/tabungan', [FamilyAppController::class, 'goals'])->name('keluarga.app.goals');
    Route::get('/keluarga-app/hutang', [FamilyAppController::class, 'debts'])->name('keluarga.app.debts');
    Route::get('/keluarga-app/anggaran', [FamilyAppController::class, 'budget'])->name('keluarga.app.budget');

    // KEUANGAN (Laravel admin): user management, paid plans, subscriptions
    // and Midtrans, per-user finance monitoring, and access logs.
    Route::middleware('admin')->prefix('keuangan')->name('keuangan.')->group(function (): void {
        Route::get('/', [KeuanganController::class, 'dashboard'])->name('dashboard');
        Route::get('/pengguna', [KeuanganController::class, 'users'])->name('pengguna');
        Route::get('/paket', [KeuanganController::class, 'plans'])->name('paket');
        Route::get('/langganan', [KeuanganController::class, 'subscriptions'])->name('langganan');
        Route::get('/finansial', [KeuanganController::class, 'userFinances'])->name('finansial');
Route::get('/keluarga', [KeuanganController::class, 'userFinances'])->name('keluarga');
Route::get('/keluarga/{family}', [KeuanganController::class, 'familyDetail'])->name('keluarga.detail');
        Route::get('/log', [KeuanganController::class, 'logs'])->name('log');
        Route::get('/aplikasi-manajemen', [KeuanganController::class, 'appManager'])->name('aplikasi-manajemen');
        Route::get('/penyemangat', [KeuanganController::class, 'affirmations'])->name('penyemangat');
        Route::get('/aplikasi', [AppReleaseController::class, 'index'])->name('aplikasi');
        Route::post('/aplikasi', [AppReleaseController::class, 'store'])->name('aplikasi.store');
        Route::post('/aplikasi/chunk', [AppReleaseController::class, 'uploadChunk'])->name('aplikasi.chunk');
        Route::post('/aplikasi/finalize', [AppReleaseController::class, 'finalizeChunked'])->name('aplikasi.finalize');
        Route::patch('/aplikasi/{release}', [AppReleaseController::class, 'update'])->name('aplikasi.update');
        Route::delete('/aplikasi/{release}', [AppReleaseController::class, 'destroy'])->name('aplikasi.destroy');
    });
    Route::view('/companies', 'pages.companies')->name('companies');
    Route::view('/extension', 'pages.extension')->name('extension');
    Route::get('/extension/download', function () {
        $zipFile = storage_path('app/clips-extension.zip');

        if (! file_exists($zipFile) || (time() - filemtime($zipFile)) > 3600) {
            $zip = new ZipArchive;
            if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $extensionPath = base_path('extension');
                $files = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($extensionPath, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($files as $file) {
                    if (! $file->isDir()) {
                        $filePath = $file->getRealPath();
                        $relativePath = str_replace('\\', '/', substr($filePath, strlen($extensionPath) + 1));
                        $zip->addFile($filePath, $relativePath);
                    }
                }

                $zip->close();
            }
        }

        if (file_exists($zipFile)) {
            return response()->download($zipFile, 'clips-extension.zip')->deleteFileAfterSend(true);
        }

        abort(500, 'Failed to create extension package.');
    })->name('extension.download');
    Route::get('/ai-debug', function () {
        $userId = auth()->id();
        $path = storage_path('app/user-settings-'.$userId.'.json');
        $exists = file_exists($path);
        $raw = $exists ? file_get_contents($path) : 'FILE NOT FOUND';
        $data = $exists ? json_decode($raw, true) : null;
        $ai = $data['ai'] ?? null;
        $configured = ! empty($ai['api_key']);

        $testResult = null;
        $testError = null;
        $testStatus = null;
        $testBody = null;
        if ($configured) {
            try {
                $url = rtrim($ai['api_url'] ?? '', '/').'/chat/completions';
                $response = Http::timeout(30)
                    ->withToken($ai['api_key'])
                    ->post($url, [
                        'model' => $ai['model'],
                        'messages' => [
                            ['role' => 'system', 'content' => 'Reply with exactly: OK'],
                            ['role' => 'user', 'content' => 'ping'],
                        ],
                        'max_tokens' => 10,
                        'temperature' => 0.3,
                        'stream' => false,
                    ]);
                $testStatus = $response->status();
                $testBody = mb_substr($response->body(), 0, 500);
                if ($response->successful()) {
                    $testResult = $response->json('choices.0.message.content');
                } else {
                    $testError = 'HTTP '.$testStatus;
                }
            } catch (Exception $e) {
                $testError = get_class($e).': '.$e->getMessage();
            }
        }

        return response()->json([
            'user_id' => $userId,
            'file_exists' => $exists,
            'file_path' => $path,
            'ai_config' => $ai ? [
                'api_url' => $ai['api_url'] ?? null,
                'api_key_set' => ! empty($ai['api_key']),
                'model' => $ai['model'] ?? null,
            ] : null,
            'is_configured' => $configured,
            'ai_test_result' => $testResult,
            'ai_test_error' => $testError,
            'ai_test_http_status' => $testStatus,
            'ai_test_response_body' => $testBody,
        ]);
    })->middleware('auth')->name('ai.debug');
    Route::view('/settings', 'pages.settings')->name('settings');
    Route::get('/export', ExportController::class)->name('export');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->middleware('guest')->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('guest');

Route::get('/setup', [SetupController::class, 'show'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');

Route::get('/password-change/approve/{token}', [PasswordChangeController::class, 'approve'])->name('password-change.approve');
Route::get('/password-change/reject/{token}', [PasswordChangeController::class, 'reject'])->name('password-change.reject');
