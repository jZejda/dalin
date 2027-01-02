<?php

declare(strict_types=1);

use App\Enums\AppRoles;
use App\Filament\Resources\SportEvents\Pages\Actions\ExportsData;
use App\Http\Controllers\Cron\CommonCron;
use App\Http\Controllers\Demo\DemoResetController;
use App\Http\Controllers\Demo\DemoScreenshotModeController;
use App\Http\Controllers\Frontend\BimiLogoController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\PostController;
use App\Http\Controllers\Frontend\ResultListController;
use App\Http\Controllers\Frontend\RobotsTxtController;
use App\Http\Controllers\Frontend\SitemapController;
use App\Http\Controllers\Frontend\StartListController;
use App\Http\Controllers\UserEntryController;
use App\Services\Seo\SiteSeo;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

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

Route::post('/register', function () {
    return redirect(url('/'));
});

// Sites without a public frontend (per-site `features.public_site.use_public_site`) send `/` straight to the admin login.
Route::get('/', function (SiteSeo $siteSeo) {
    if (! config('site-config.features.public_site.use_public_site', true)) {
        return redirect()->route('filament.admin.auth.login');
    }

    return view('welcome', ['sponsorSectionId' => 0, 'seo' => $siteSeo->homepage()]);
});

Route::get('/robots.txt', RobotsTxtController::class);
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/bimi/logo.svg', BimiLogoController::class)->name('bimi.logo');

Route::view('/design-system', 'design-system.showcase')->name('design-system');

Route::get('/cron-scheduler/'.config('site-config.cron_url_key'), function () {
    Artisan::call('schedule:run');
});

Route::get('/demo-reset/'.config('demo.reset_url_key'), [DemoResetController::class, 'reset']);

Route::get('/demo-screenshot-mode/'.config('demo.screenshot_mode_key'), [DemoScreenshotModeController::class, 'enable']);
Route::get('/demo-screenshot-mode-off/'.config('demo.screenshot_mode_key'), [DemoScreenshotModeController::class, 'disable']);

Route::get('/cron-hourly/'.config('site-config.cron_hourly.url_key'), [CommonCron::class, 'runHourly']);

Route::get('/novinky', [PostController::class, 'index'])->name('posts.index');
// "{id}-{title-slug}"; a bare id or an outdated slug is 301-redirected to the current URL
Route::get('/novinka/{post}', [PostController::class, 'post'])
    ->where('post', '[0-9]+(-[a-z0-9-]*)?')
    ->name('posts.show');
Route::get('/stranka/{slug}', [PageController::class, 'page']);
Route::get('/startovka/{slug}', [StartListController::class, 'singleStartList']);
Route::get('/startovka/{slug}/bez-vakantu', [StartListController::class, 'downloadWithoutVakant']);
Route::get('/vysledky/{slug}', [ResultListController::class, 'singleResultList']);

Route::get('/akce/{id}', [\App\Http\Controllers\Frontend\SportEvent::class, 'singleEvent'])
    ->name('sport-event.show');

// The e-mailed link only asks; mail scanners and link previews open it too. The signature covers both methods.
Route::get('/doprava/zadost/{transportRequest}/{decision}', [\App\Http\Controllers\TransportRequestDecisionController::class, 'confirm'])
    ->whereIn('decision', ['approve', 'reject'])
    ->middleware('signed')
    ->name('transport-request.decision');
Route::post('/doprava/zadost/{transportRequest}/{decision}', \App\Http\Controllers\TransportRequestDecisionController::class)
    ->whereIn('decision', ['approve', 'reject'])
    ->middleware('signed');


Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Middleware must be set before group(): group() registers its routes immediately, so a trailing
// ->middleware() would never apply. Roles match the panel export action (ExportsData::EXPORT_ROLES).
Route::prefix('admin')
    ->middleware([
        'auth',
        'verified',
        'role:' . implode('|', array_map(fn (AppRoles $role): string => $role->value, ExportsData::EXPORT_ROLES)),
    ])
    ->group(function () {
        Route::get('/export/event-entry-iof/{eventId}', [UserEntryController::class, 'exportEntryListIofV3'])->name('admin.export.event-entry-iof');
        Route::get('/export/event-entry-csos/{eventId}', [UserEntryController::class, 'exportEntryListCsos'])->name('admin.export.event-entry-csos');
    });

//Route::get('/admin/webhook', [DiscordRaceEventNotification::class, 'notification']);

require __DIR__.'/auth.php';
