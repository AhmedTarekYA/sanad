<?php

use App\Http\Controllers\CRM\CrmAiAssistantController;
use App\Http\Controllers\CRM\CrmAppScriptController;
use App\Http\Controllers\CRM\CrmAuthController;
use App\Http\Controllers\CRM\CrmDashboardController;
use App\Http\Controllers\CRM\CrmOffersController;
use App\Http\Controllers\CRM\CrmPushTokenController;
use App\Http\Controllers\CRM\CrmSalesController;
use App\Http\Controllers\CRM\CrmSubscriptionController;
use App\Http\Controllers\CRM\CrmTeamMembersController;
use App\Http\Controllers\CRM\CrmUsersController;
use App\Http\Controllers\CRM\WhatsappAnalyticsController;
use App\Http\Controllers\CRM\WhatsappBroadcastController;
use App\Http\Controllers\CRM\WhatsappBusinessHoursController;
use App\Http\Controllers\CRM\WhatsappBusinessSettingController;
use App\Http\Controllers\CRM\WhatsappChatController;
use App\Http\Controllers\CRM\WhatsappContactsController;
use App\Http\Controllers\CRM\WhatsappConversationContactController;
use App\Http\Controllers\CRM\WhatsappConversationTemplateController;
use App\Http\Controllers\CRM\WhatsappLabelsController;
use App\Http\Controllers\CRM\WhatsappQuickRepliesController;
use App\Http\Controllers\CRM\WhatsappTemplatesController;
use App\Http\Controllers\CRM\WhatsappWebhookController;
use App\Http\Middleware\EnsureCrmSubscriptionIsActive;
use App\Http\Middleware\SetCrmLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::domain(config('app.crm_domain'))->name('crm.')->middleware(SetCrmLocale::class)->group(function (): void {
    Route::get('/', function () {
        return response()->file(resource_path('views/crm/landing.html'));
    })->name('landing');

    Route::get('/lang/{locale}', function (Request $request, string $locale) {
        abort_unless(array_key_exists($locale, config('laravellocalization.supportedLocales', [])), 404);

        $request->session()->put('crm_locale', $locale);

        return redirect()->back(302, [], '/');
    })->name('lang');

    Route::middleware('guest:crm')->group(function (): void {
        Route::get('/login', [CrmAuthController::class, 'showLogin'])->name('login');
        Route::get('/loginn', [CrmAuthController::class, 'showLoginn'])->name('loginn');
        Route::post('/login', [CrmAuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware(['auth:crm', EnsureCrmSubscriptionIsActive::class, 'crmPermission'])->group(function (): void {
        Route::get('/subscription-expired', [CrmSubscriptionController::class, 'expired'])->name('subscription.expired');
        Route::get('/subscription-status', [CrmSubscriptionController::class, 'status'])->name('subscription.status');

        Route::get('/dashboard', [CrmDashboardController::class, 'index'])->name('dashboard');

        Route::get('/ai-assistant', [CrmAiAssistantController::class, 'index'])->name('ai_assistant.index');
        Route::post('/ai-assistant', [CrmAiAssistantController::class, 'store'])->name('ai_assistant.store');
        Route::get('/ai-assistant/documents/{document}', [CrmAiAssistantController::class, 'download'])->whereUuid('document')->name('ai_assistant.download');

        Route::get('/offers', [CrmOffersController::class, 'index'])->name('crm_offers.index');
        Route::get('/offers/create', [CrmOffersController::class, 'create'])->name('crm_offers.create');
        Route::post('/offers', [CrmOffersController::class, 'store'])->name('crm_offers.store');
        Route::get('/offers/{id}', [CrmOffersController::class, 'show'])->whereNumber('id')->name('crm_offers.show');
        Route::get('/offers/{id}/edit', [CrmOffersController::class, 'edit'])->whereNumber('id')->name('crm_offers.edit');
        Route::put('/offers/{id}', [CrmOffersController::class, 'update'])->whereNumber('id')->name('crm_offers.update');
        Route::delete('/offers/{id}', [CrmOffersController::class, 'destroy'])->whereNumber('id')->name('crm_offers.destroy');

        Route::middleware('crmPermission:users')->group(function (): void {
            Route::get('/users', [CrmUsersController::class, 'index'])->name('users.index');
            Route::get('/users/create', [CrmUsersController::class, 'create'])->name('users.create');
            Route::post('/users', [CrmUsersController::class, 'store'])->name('users.store');
            Route::get('/users/{id}/edit', [CrmUsersController::class, 'edit'])->name('users.edit');
            Route::put('/users/{id}', [CrmUsersController::class, 'update'])->name('users.update');
            Route::delete('/users/{id}', [CrmUsersController::class, 'destroy'])->name('users.destroy');
        });

        Route::middleware('crmPermission:crm_sales')->group(function (): void {
            Route::get('/sales', [CrmSalesController::class, 'index'])->name('crm_sales.index');
            Route::get('/sales/export', [CrmSalesController::class, 'export'])->name('crm_sales.export');
            Route::get('/sales/create', [CrmSalesController::class, 'create'])->name('crm_sales.create');
            Route::post('/sales', [CrmSalesController::class, 'store'])->name('crm_sales.store');
            Route::get('/sales/{id}/edit', [CrmSalesController::class, 'edit'])->name('crm_sales.edit');
            Route::put('/sales/{id}', [CrmSalesController::class, 'update'])->name('crm_sales.update');
            Route::delete('/sales/{id}', [CrmSalesController::class, 'destroy'])->name('crm_sales.destroy');
        });

        Route::get('/whatsapp-business-settings', [WhatsappBusinessSettingController::class, 'index'])->name('whatsapp_business_settings');
        Route::post('/whatsapp-business-settings', [WhatsappBusinessSettingController::class, 'store'])->name('whatsapp_business_settings.store');
        Route::put('/whatsapp-business-settings/{id}', [WhatsappBusinessSettingController::class, 'update'])->name('whatsapp_business_settings.update');
        Route::delete('/whatsapp-business-settings/{id}', [WhatsappBusinessSettingController::class, 'destroy'])->name('whatsapp_business_settings.destroy');
        Route::get('/whatsapp-setup', [CrmDashboardController::class, 'setup'])->name('whatsapp_setup');
        Route::get('/whatsapp-templates', [WhatsappTemplatesController::class, 'index'])->name('whatsapp_chat.templates.manage');
        Route::get('/whatsapp-templates/catalog', [WhatsappTemplatesController::class, 'catalog'])->name('whatsapp_chat.templates.manage.catalog');
        Route::post('/whatsapp-templates', [WhatsappTemplatesController::class, 'store'])->middleware('throttle:10,1')->name('whatsapp_chat.templates.manage.store');
        Route::post('/whatsapp-chat/{conversationId}/contact', WhatsappConversationContactController::class)->whereNumber('conversationId')->name('whatsapp_chat.contact.store');
        Route::get('/whatsapp-chat', [WhatsappChatController::class, 'index'])->name('whatsapp_chat');
        Route::post('/whatsapp-chat', [WhatsappChatController::class, 'store'])->name('whatsapp_chat.store');
        Route::post('/whatsapp-chat/media', [WhatsappChatController::class, 'storeMedia'])->name('whatsapp_chat.media');
        Route::get('/whatsapp-chat/messages/{messageId}/media', [WhatsappChatController::class, 'messageMedia'])->name('whatsapp_chat.messageMedia');
        Route::delete('/whatsapp-chat/messages/{messageId}', [WhatsappChatController::class, 'destroyMessage'])->name('whatsapp_chat.messages.delete');
        Route::get('/whatsapp-chat/conversations', [WhatsappChatController::class, 'conversations'])->name('whatsapp_chat.conversations');
        Route::get('/whatsapp-chat/conversations/{conversationId}/assignments', [WhatsappChatController::class, 'assignmentEvents'])->whereNumber('conversationId')->name('whatsapp_chat.assignments');
        Route::put('/whatsapp-chat/conversations/{conversationId}/assignment', [WhatsappChatController::class, 'updateAssignment'])->whereNumber('conversationId')->name('whatsapp_chat.assignment.update');
        Route::get('/whatsapp-chat/conversations/{conversationId}/templates', [WhatsappConversationTemplateController::class, 'index'])->name('whatsapp_chat.templates.index');
        Route::post('/whatsapp-chat/conversations/{conversationId}/templates', [WhatsappConversationTemplateController::class, 'store'])->name('whatsapp_chat.templates.store');
        Route::get('/whatsapp-chat/conversations/{conversationId}/messages', [WhatsappChatController::class, 'messages'])->name('whatsapp_chat.messages');
        Route::post('/whatsapp-chat/conversations/{conversationId}/suggest-reply', [WhatsappChatController::class, 'suggestReply'])->name('whatsapp_chat.suggestReply');
        Route::get('/whatsapp-chat/conversations/{conversationId}/search', [WhatsappChatController::class, 'searchMessages'])->name('whatsapp_chat.messages.search');
        Route::get('/whatsapp-chat/conversations/{conversationId}/meta', [WhatsappChatController::class, 'meta'])->name('whatsapp_chat.meta');
        Route::put('/whatsapp-chat/conversations/{conversationId}/tags', [WhatsappChatController::class, 'setTags'])->name('whatsapp_chat.tags.set');
        Route::post('/whatsapp-chat/conversations/{conversationId}/notes', [WhatsappChatController::class, 'addNote'])->name('whatsapp_chat.notes.store');
        Route::put('/whatsapp-chat/conversations/{conversationId}/resolve', [WhatsappChatController::class, 'resolve'])->name('whatsapp_chat.resolve');
        Route::get('/whatsapp-chat/tags', [WhatsappChatController::class, 'tagsIndex'])->name('whatsapp_chat.tags.index');
        Route::post('/whatsapp-chat/tags', [WhatsappChatController::class, 'tagsStore'])->name('whatsapp_chat.tags.store');
        Route::get('/whatsapp-chat/quick-replies', [WhatsappChatController::class, 'quickReplies'])->name('whatsapp_chat.quickReplies');
        Route::get('/whatsapp-broadcasts', [WhatsappBroadcastController::class, 'index'])->name('whatsapp_broadcasts');
        Route::post('/whatsapp-broadcasts', [WhatsappBroadcastController::class, 'store'])->name('whatsapp_broadcasts.store');
        Route::put('/whatsapp-broadcasts/{id}', [WhatsappBroadcastController::class, 'update'])->name('whatsapp_broadcasts.update');
        Route::post('/whatsapp-broadcasts/{id}/send-now', [WhatsappBroadcastController::class, 'sendNow'])->name('whatsapp_broadcasts.send_now');
        Route::post('/whatsapp-broadcasts/{id}/cancel', [WhatsappBroadcastController::class, 'cancel'])->name('whatsapp_broadcasts.cancel');
        Route::get('/whatsapp-broadcasts/{id}/report', [WhatsappBroadcastController::class, 'report'])->name('whatsapp_broadcasts.report');
        Route::get('/whatsapp-contacts', [WhatsappContactsController::class, 'index'])->name('whatsapp_contacts');
        Route::post('/whatsapp-contacts/import', [WhatsappContactsController::class, 'import'])->name('whatsapp_contacts.import');
        Route::post('/whatsapp-contacts', [WhatsappContactsController::class, 'store'])->name('whatsapp_contacts.store');
        Route::get('/whatsapp-contacts/template', [WhatsappContactsController::class, 'downloadTemplate'])->name('whatsapp_contacts.template');
        Route::get('/whatsapp-contacts/export', [WhatsappContactsController::class, 'export'])->name('whatsapp_contacts.export');
        Route::get('/whatsapp-contacts/{id}', [WhatsappContactsController::class, 'show'])->name('whatsapp_contacts.show');
        Route::put('/whatsapp-contacts/{id}', [WhatsappContactsController::class, 'update'])->name('whatsapp_contacts.update');

        Route::get('/whatsapp-contacts/{id}/notes', [WhatsappContactsController::class, 'notesIndex'])->name('whatsapp_contacts.notes.index');
        Route::put('/whatsapp-contacts/{id}/notes/{noteId}', [WhatsappContactsController::class, 'notesUpdate'])->name('whatsapp_contacts.notes.update');
        Route::delete('/whatsapp-contacts/{id}/notes/{noteId}', [WhatsappContactsController::class, 'notesDestroy'])->name('whatsapp_contacts.notes.destroy');
        Route::delete('/whatsapp-contacts/{id}', [WhatsappContactsController::class, 'destroy'])->name('whatsapp_contacts.destroy');

        Route::get('/whatsapp-quick-replies', [WhatsappQuickRepliesController::class, 'index'])->name('whatsapp_quick_replies');
        Route::post('/whatsapp-quick-replies', [WhatsappQuickRepliesController::class, 'store'])->name('whatsapp_quick_replies.store');
        Route::put('/whatsapp-quick-replies/{id}', [WhatsappQuickRepliesController::class, 'update'])->name('whatsapp_quick_replies.update');
        Route::delete('/whatsapp-quick-replies/{id}', [WhatsappQuickRepliesController::class, 'destroy'])->name('whatsapp_quick_replies.destroy');
        Route::get('/whatsapp-business-hours', [WhatsappBusinessHoursController::class, 'index'])->name('whatsapp_business_hours');
        Route::put('/whatsapp-business-hours', [WhatsappBusinessHoursController::class, 'update'])->name('whatsapp_business_hours.update');
        Route::get('/whatsapp-labels', [WhatsappLabelsController::class, 'index'])->name('whatsapp_labels');
        Route::get('/whatsapp-analytics', [WhatsappAnalyticsController::class, 'index'])->name('whatsapp_analytics');

        Route::get('/team', [CrmTeamMembersController::class, 'index'])->name('team.index');
        Route::post('/team', [CrmTeamMembersController::class, 'store'])->name('team.store');
        Route::get('/team/{id}', [CrmTeamMembersController::class, 'show'])->whereNumber('id')->name('team.show');
        Route::put('/team/{id}', [CrmTeamMembersController::class, 'update'])->whereNumber('id')->name('team.update');
        Route::delete('/team/{id}', [CrmTeamMembersController::class, 'destroy'])->whereNumber('id')->name('team.destroy');
        Route::get('/team/{id}/schedule', [CrmTeamMembersController::class, 'schedule'])->whereNumber('id')->name('team.schedule');
        Route::get('/team/{id}/appointment-slots', [CrmTeamMembersController::class, 'appointmentSlots'])->whereNumber('id')->name('team.appointment_slots');
        Route::put('/team/{id}/schedule', [CrmTeamMembersController::class, 'updateSchedule'])->whereNumber('id')->name('team.schedule.update');

        Route::post('/logout', [CrmAuthController::class, 'logout'])->name('logout');
    });

    /* Push notifications (Firebase Cloud Messaging). The service worker imports this
       script to learn the public Firebase web config; it holds no secrets. */
    /* The CRM scripts, served from resources/crm/ with no-store: the host CDN caches
       public files for a week and ignores query strings, so a public copy can go stale. */
    Route::get('/crm-pwa.js', [CrmAppScriptController::class, 'pwa'])->name('app_pwa_script');
    Route::get('/crm-push.js', [CrmAppScriptController::class, 'push'])->name('app_push_script');

    Route::get('/firebase-sw-config.js', [CrmPushTokenController::class, 'serviceWorkerConfig'])->name('firebase_sw_config');

    /* The service worker itself, served by the app so every domain gets the current copy
       (public files are cached by the host for a week). */
    Route::get('/service-worker.js', [CrmPushTokenController::class, 'serviceWorker'])->name('service_worker');

    /* Device registration for the push notifications. Not behind the page permissions:
       every signed-in CRM user may receive notifications for their own conversations. */
    Route::middleware(['auth:crm', EnsureCrmSubscriptionIsActive::class])->group(function (): void {
        Route::post('/push-tokens', [CrmPushTokenController::class, 'store'])->name('push_tokens.store');
        Route::delete('/push-tokens', [CrmPushTokenController::class, 'destroy'])->name('push_tokens.destroy');
        Route::post('/push-tokens/test', [CrmPushTokenController::class, 'test'])->name('push_tokens.test');
        Route::get('/push-tokens/status', [CrmPushTokenController::class, 'status'])->name('push_tokens.status');
    });

    Route::get('/whatsapp/webhook', [WhatsappWebhookController::class, 'verify'])->name('whatsapp.webhook.verify');
    Route::post('/whatsapp/webhook', [WhatsappWebhookController::class, 'receive'])->name('whatsapp.webhook.receive');
});
