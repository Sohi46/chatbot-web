<?php

use App\Http\Controllers\Admin\AiPromptController;
use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ContactAdminController;
use App\Http\Controllers\Admin\ConversationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\KnowledgeController;
use App\Http\Controllers\Admin\LiveChatController;
use App\Http\Controllers\Admin\OrderAdminController;
use App\Http\Controllers\Admin\OutageController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PromoController;
use App\Http\Controllers\Admin\ServiceFeatureController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::middleware('website.enabled')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');

    Route::get('/paket', [SiteController::class, 'packages'])->name('packages');
    Route::get('/faq', [SiteController::class, 'faq'])->name('faq');
    Route::get('/promo', [SiteController::class, 'promo'])->name('promo');
    Route::get('/lokasi', [SiteController::class, 'lokasi'])->name('lokasi');
    Route::get('/kontak', [SiteController::class, 'kontak'])->name('kontak');
    Route::post('/kontak', [SiteController::class, 'kontakSubmit'])->name('kontak.submit');
    Route::get('/profil', [SiteController::class, 'profil'])->name('profil');

    Route::get('/order', [OrderController::class, 'create'])->name('order.create');
    Route::post('/order', [OrderController::class, 'store'])->name('order.store');
    Route::get('/order/sukses', [OrderController::class, 'success'])->name('order.success');

    // Legacy .php URLs (chatbot / bookmark lama)
    Route::get('/order.php', function () {
        return redirect()->route('order.create', request()->query(), 301);
    });
    Route::redirect('/lokasi.php', '/lokasi', 301);
    Route::redirect('/paket.php', '/paket', 301);
    Route::redirect('/faq.php', '/faq', 301);
    Route::redirect('/promo.php', '/promo', 301);
    Route::redirect('/kontak.php', '/kontak', 301);
    Route::redirect('/profil.php', '/profil', 301);
    Route::redirect('/index.php', '/', 301);

    Route::match(['GET', 'POST'], '/api/telebot', [ChatController::class, 'dispatch'])->middleware('throttle:chat-api')->name('api.telebot');
    Route::match(['GET', 'POST'], '/api.php', [ChatController::class, 'dispatch'])->middleware('throttle:chat-api')->name('api.php');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.submit');

    Route::middleware(['admin.auth', 'admin.page'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('packages', [PackageController::class, 'index'])->name('packages.index');
        Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
        Route::post('packages/premium', [PackageController::class, 'storePremium'])->name('packages.premium.store');
        Route::put('packages/premium/{id}', [PackageController::class, 'updatePremium'])->name('packages.premium.update');
        Route::delete('packages/premium/{id}', [PackageController::class, 'destroyPremium'])->name('packages.premium.destroy');
        Route::put('packages/{id}', [PackageController::class, 'update'])->name('packages.update');
        Route::delete('packages/{id}', [PackageController::class, 'destroy'])->name('packages.destroy');

        Route::get('knowledge', [KnowledgeController::class, 'index'])->name('knowledge.index');
        Route::post('knowledge', [KnowledgeController::class, 'store'])->name('knowledge.store');
        Route::put('knowledge/{id}', [KnowledgeController::class, 'update'])->name('knowledge.update');
        Route::delete('knowledge/{id}', [KnowledgeController::class, 'destroy'])->name('knowledge.destroy');

        Route::get('faqs', [FaqController::class, 'index'])->name('faqs.index');
        Route::post('faqs', [FaqController::class, 'store'])->name('faqs.store');
        Route::put('faqs/{id}', [FaqController::class, 'update'])->name('faqs.update');
        Route::delete('faqs/{id}', [FaqController::class, 'destroy'])->name('faqs.destroy');

        Route::get('promos', [PromoController::class, 'index'])->name('promos.index');
        Route::post('promos', [PromoController::class, 'store'])->name('promos.store');
        Route::put('promos/{id}', [PromoController::class, 'update'])->name('promos.update');
        Route::delete('promos/{id}', [PromoController::class, 'destroy'])->name('promos.destroy');

        Route::get('areas', [AreaController::class, 'index'])->name('areas.index');
        Route::post('areas', [AreaController::class, 'store'])->name('areas.store');
        Route::put('areas/{id}', [AreaController::class, 'update'])->name('areas.update');
        Route::delete('areas/{id}', [AreaController::class, 'destroy'])->name('areas.destroy');

        Route::get('features', [ServiceFeatureController::class, 'index'])->name('features.index');
        Route::post('features', [ServiceFeatureController::class, 'store'])->name('features.store');
        Route::post('features/section', [ServiceFeatureController::class, 'saveSection'])->name('features.section');
        Route::post('features/langganan', [ServiceFeatureController::class, 'saveLangganan'])->name('features.langganan');
        Route::put('features/{id}', [ServiceFeatureController::class, 'update'])->name('features.update');
        Route::delete('features/{id}', [ServiceFeatureController::class, 'destroy'])->name('features.destroy');

        Route::get('orders', [OrderAdminController::class, 'index'])->name('orders.index');
        Route::get('orders/export', [OrderAdminController::class, 'export'])->name('orders.export');
        Route::get('orders/{id}', [OrderAdminController::class, 'show'])->name('orders.show');
        Route::put('orders/{id}', [OrderAdminController::class, 'update'])->name('orders.update');
        Route::put('orders/{id}/quick', [OrderAdminController::class, 'updateQuick'])->name('orders.quick');
        Route::delete('orders/{id}', [OrderAdminController::class, 'destroy'])->name('orders.destroy');
        Route::get('orders/{id}/ktp', [OrderAdminController::class, 'ktp'])->name('orders.ktp');

        Route::get('contacts', [ContactAdminController::class, 'index'])->name('contacts.index');
        Route::get('contacts/{id}', [ContactAdminController::class, 'show'])->name('contacts.show');
        Route::put('contacts/{id}/status', [ContactAdminController::class, 'updateStatus'])->name('contacts.status');
        Route::delete('contacts/{id}', [ContactAdminController::class, 'destroy'])->name('contacts.destroy');

        Route::get('outages', [OutageController::class, 'index'])->name('outages.index');
        Route::post('outages', [OutageController::class, 'store'])->name('outages.store');
        Route::put('outages/{id}', [OutageController::class, 'update'])->name('outages.update');
        Route::put('outages/{id}/status', [OutageController::class, 'updateStatus'])->name('outages.status');
        Route::delete('outages/{id}', [OutageController::class, 'destroy'])->name('outages.destroy');

        Route::get('live-chat', [LiveChatController::class, 'index'])->name('livechat.index');
        Route::get('live-chat/api/sessions', [LiveChatController::class, 'activeSessions'])->name('livechat.sessions');
        Route::get('live-chat/api/messages/{kodeSesi}', [LiveChatController::class, 'getMessages'])->name('livechat.messages');
        Route::post('live-chat/api/takeover/{kodeSesi}', [LiveChatController::class, 'takeover'])->name('livechat.takeover');
        Route::post('live-chat/api/send/{kodeSesi}', [LiveChatController::class, 'sendMessage'])->name('livechat.send');
        Route::post('live-chat/api/close/{kodeSesi}', [LiveChatController::class, 'closeSession'])->name('livechat.close');

        Route::get('conversations', [ConversationController::class, 'index'])->name('conversations.index');
        Route::get('conversations/{kodeSesi}', [ConversationController::class, 'show'])->name('conversations.show');
        Route::delete('conversations/{id}', [ConversationController::class, 'destroy'])->name('conversations.destroy');

        Route::get('users', [UserAdminController::class, 'index'])->name('users.index');
        Route::post('users', [UserAdminController::class, 'store'])->name('users.store');
        Route::put('users/{id}', [UserAdminController::class, 'update'])->name('users.update');
        Route::delete('users/{id}', [UserAdminController::class, 'destroy'])->name('users.destroy');

        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingsController::class, 'save'])->name('settings.save');
        Route::post('settings/apikey', [SettingsController::class, 'saveApiKey'])->name('settings.apikey');
        Route::post('settings/apikey/toggle', [SettingsController::class, 'toggleApiKey'])->name('settings.apikey.toggle');
        Route::post('settings/apikey/delete', [SettingsController::class, 'deleteApiKey'])->name('settings.apikey.delete');
        Route::post('settings/website', [SettingsController::class, 'toggleWebsite'])->name('settings.website');
        Route::post('settings/upload-images', [SettingsController::class, 'uploadImages'])->name('settings.uploadImages');

        Route::get('prompts', [AiPromptController::class, 'index'])->name('prompts.index');
        Route::post('prompts', [AiPromptController::class, 'store'])->name('prompts.store');
        Route::put('prompts/{id}', [AiPromptController::class, 'update'])->name('prompts.update');
        Route::delete('prompts/{id}', [AiPromptController::class, 'destroy'])->name('prompts.destroy');
    });
});
