<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicSite\CampaignController;
use App\Http\Controllers\PublicSite\PaymentStatusController;
use App\Http\Controllers\PublicSite\PublicAccountController;
use App\Http\Controllers\PublicSite\PublicWalletController;
use App\Http\Controllers\PublicSite\PublicAuthController;
use App\Http\Controllers\PublicSite\PublicSeoController;
use App\Http\Controllers\PublicSite\OrganizationController;
use App\Http\Controllers\PublicSite\OrganizationWorkspaceController;
use App\Http\Controllers\PublicSite\PartnerController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [CampaignController::class, 'home'])->name('public.home');

Route::get('/program', [CampaignController::class, 'program'])->name('public.program');
Route::get('/fitur/{slug}', [\App\Http\Controllers\PublicSite\HomeFeatureController::class, 'show'])->name('public.feature');
Route::get('/lembaga', [OrganizationController::class, 'index'])->name('public.organizations.index');
Route::get('/mitra', [PartnerController::class, 'index'])->name('public.partner');
Route::get('/mitra/register', [PartnerController::class, 'register'])->name('public.partner.register');
Route::get('/mitra/locations/{province}/cities', [PartnerController::class, 'cities'])->name('public.partner.locations.cities');
Route::post('/mitra/register', [PartnerController::class, 'store'])->name('public.partner.register.store');
Route::get('/mitra/status', [PartnerController::class, 'status'])->name('public.partner.status');
Route::post('/mitra/status', [PartnerController::class, 'lookup'])->name('public.partner.status.lookup');
Route::post('/mitra/status/clear', [PartnerController::class, 'clearStatus'])->name('public.partner.status.clear');
Route::get('/user', [PublicAccountController::class, 'user'])->name('public.user');
Route::get('/about', [PublicAccountController::class, 'about'])->name('public.about');
Route::get('/contact', [PublicAccountController::class, 'contact'])->name('public.contact');
Route::get('/terms', fn () => view('public.terms'))->name('public.terms');
Route::get('/help', [PublicAccountController::class, 'help'])->name('public.help');
Route::get('/privacy', [PublicAccountController::class, 'privacy'])->name('public.privacy');
Route::get('/campaigns/{slug}', [CampaignController::class, 'show'])->name('public.campaigns.show');
Route::get('/campaigns/{slug}/transparency', [CampaignController::class, 'transparency'])->name('public.campaigns.transparency');
Route::get('/campaigns/{slug}/donate', [CampaignController::class, 'donate'])->name('public.campaigns.donate');
Route::post('/campaigns/{slug}/donate', [CampaignController::class, 'storeDonation'])->name('public.campaigns.donate.store');
Route::get('/payments/status/{donation}', [PaymentStatusController::class, 'show'])->name('public.payments.status');
Route::post('/payments/status/{donation}/refresh', [PaymentStatusController::class, 'refresh'])->name('public.payments.status.refresh');
Route::get('/sitemap.xml', [PublicSeoController::class, 'sitemap'])->name('public.sitemap');
Route::get('/robots.txt', [PublicSeoController::class, 'robots'])->name('public.robots');
Route::view('/offline', 'public.offline')->name('public.offline');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [PublicAuthController::class, 'create'])->name('public.login');
    Route::post('/login', [PublicAuthController::class, 'store'])
        ->middleware('throttle:login')
        ->name('public.login.store');
    Route::get('/register', [PublicAuthController::class, 'register'])->name('public.register');
    Route::post('/register', [PublicAuthController::class, 'createAccount'])
        ->middleware('throttle:auth-form')
        ->name('public.register.store');
    Route::get('/forgot-password', [PublicAuthController::class, 'forgotPassword'])->name('public.password.request');
    Route::post('/forgot-password', [PublicAuthController::class, 'sendResetLink'])
        ->middleware('throttle:auth-form')
        ->name('public.password.email');
    Route::get('/reset-password/{token}', [PublicAuthController::class, 'resetForm'])->name('public.password.reset');
    Route::post('/reset-password', [PublicAuthController::class, 'resetPassword'])
        ->middleware('throttle:auth-form')
        ->name('public.password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [PublicAuthController::class, 'destroy'])->name('public.logout');
    Route::get('/inbox', [PublicAccountController::class, 'inbox'])->name('public.inbox');
    Route::post('/inbox/read-all', [PublicAccountController::class, 'markAllRead'])->name('public.inbox.read-all');
    Route::get('/inbox/{notification}', [PublicAccountController::class, 'showNotification'])->name('public.inbox.show');
    Route::post('/inbox/{notification}/read', [PublicAccountController::class, 'markRead'])->name('public.inbox.read');
    Route::get('/account', [PublicAccountController::class, 'account'])->name('public.account');
    Route::get('/account/saku', [PublicWalletController::class, 'show'])->name('public.wallet');
    Route::post('/account/saku/isi', [PublicWalletController::class, 'topup'])->name('public.wallet.topup');
    Route::post('/account/saku/rekening', [PublicWalletController::class, 'storeBankAccount'])->name('public.wallet.bank-accounts.store');
    Route::post('/account/saku/tarik', [PublicWalletController::class, 'requestWithdrawal'])->name('public.wallet.withdrawals.store');
    Route::put('/account/profile', [PublicAccountController::class, 'updateProfile'])->name('public.account.profile.update');
    Route::post('/account/devices/token', [PublicAccountController::class, 'storeDeviceToken'])->name('public.account.devices.store');
    Route::delete('/account/devices/token', [PublicAccountController::class, 'destroyDeviceToken'])->name('public.account.devices.destroy');
    Route::delete('/account', [PublicAccountController::class, 'destroyAccount'])->name('public.account.destroy');
    Route::get('/account/help', [PublicAccountController::class, 'help'])->name('public.account.help');
    Route::get('/account/privacy', [PublicAccountController::class, 'privacy'])->name('public.account.privacy');
    Route::get('/account/donations', [PublicAccountController::class, 'donations'])->name('public.donations');
    Route::get('/account/donations/{donation}/receipt', [PublicAccountController::class, 'receipt'])->name('public.receipt');
    Route::get('/account/donations/{donation}/receipt/download', [PublicAccountController::class, 'downloadReceipt'])->name('public.receipt.download');
    Route::post('/account/donations/{donation}/regenerate-payment', [PublicAccountController::class, 'regeneratePayment'])->name('public.receipt.regenerate-payment');
    Route::get('/lembaga/galang-dana', [OrganizationWorkspaceController::class, 'campaigns'])->name('public.org.campaigns.index');
    Route::get('/lembaga/galang-baru', [OrganizationWorkspaceController::class, 'createCampaign'])->name('public.org.campaigns.create');
    Route::post('/lembaga/galang-baru', [OrganizationWorkspaceController::class, 'storeCampaign'])->name('public.org.campaigns.store');
    Route::post('/lembaga/galang-baru/upload-gambar', [OrganizationWorkspaceController::class, 'uploadDescriptionImage'])->name('public.org.campaigns.description-image');
    Route::get('/lembaga/galang-baru/{campaign}/pratinjau', [OrganizationWorkspaceController::class, 'previewCampaign'])->name('public.org.campaigns.preview');
    Route::post('/lembaga/galang-baru/{campaign}/ajukan', [OrganizationWorkspaceController::class, 'submitCampaign'])->name('public.org.campaigns.submit');
    Route::get('/lembaga/galang-baru/{campaign}/moderasi', [OrganizationWorkspaceController::class, 'moderationStatus'])->name('public.org.campaigns.moderation');
    Route::get('/lembaga/pencairan', [OrganizationWorkspaceController::class, 'payouts'])->name('public.org.payouts');
    Route::post('/lembaga/pencairan', [OrganizationWorkspaceController::class, 'storePayout'])->name('public.org.payouts.store');
});

Route::get('/{slug}', [OrganizationController::class, 'show'])
    ->where('slug', '^(?!(?:admin|login|register|program|lembaga|user|campaigns|payments|sitemap\\.xml|robots\\.txt|inbox|account)$)[a-z0-9]+(?:-[a-z0-9]+)*$')
    ->name('public.organizations.show');
