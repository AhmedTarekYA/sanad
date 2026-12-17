<?php

namespace App\Services\CRM;

/**
 * The copy of the dashboard notification card, kept in PHP so the Blade partial stays
 * plain markup.
 */
class CrmPushPromptCopy
{
    /** @return array<string, string> */
    public static function all(): array
    {
        if (app()->getLocale() === 'ar') {
            return [
                'title' => 'فعّل الإشعارات حتى لا تفوتك رسالة',
                'body' => 'عند وصول رسالة واتساب جديدة سيصلك إشعار على هذا الجهاز، حتى لو كان التطبيق مغلقًا أو في الخلفية.',
                'enable' => 'تفعيل الإشعارات',
                'later' => 'لاحقًا',
                'blocked_title' => 'الإشعارات محظورة في المتصفح',
                'blocked_body' => 'المتصفح يمنع إشعارات هذا الموقع، لذا لن يصلك إشعار عند وصول رسالة جديدة حتى تفتح المحادثة.',
                'steps_title' => 'كيف تسمح بها',
                'blocked_steps' => 'اضغط أيقونة القفل أو الإعدادات بجوار عنوان الموقع، ثم اختر «الإشعارات» واضغط «السماح»، ثم أعد تحميل الصفحة.',
                'blocked_hint' => 'على الآيفون: الإعدادات ← الإشعارات ← Chat Business ← السماح.',
                'ios_title' => 'أضف التطبيق إلى الشاشة الرئيسية أولًا',
                'ios_body' => 'الإشعارات على الآيفون تعمل من التطبيق المثبَّت فقط. من سفاري: زر المشاركة ← «إضافة إلى الشاشة الرئيسية»، ثم افتح التطبيق وفعّل الإشعارات من هنا.',
                'unsupported_title' => 'هذا المتصفح لا يدعم الإشعارات',
                'unsupported_body' => 'افتح الـ CRM من كروم أو سفاري على جهاز آخر، أو من التطبيق المثبَّت على الهاتف.',
                'failed' => 'حدثت مشكلة ولم يتم تفعيل الإشعارات. حاول مرة أخرى.',
                'refresh_hint' => 'بعد التفعيل ستُحدَّث الصفحة تلقائيًا مرة واحدة حتى يعمل الإشعار. وإن لم يظهر الإشعار، أعد تحميل الصفحة يدويًا.',
                'art_alt' => 'إشعار واتساب جديد في Chat Business',
            ];
        }

        return [
            'title' => 'Turn on notifications so you do not miss a message',
            'body' => 'When a new WhatsApp message arrives you get a notification on this device, even with the chat closed or the app in the background.',
            'enable' => 'Turn on notifications',
            'later' => 'Later',
            'blocked_title' => 'Notifications are blocked in this browser',
            'blocked_body' => 'This browser is blocking notifications for this site, so new WhatsApp messages will not reach you until you open the chat.',
            'steps_title' => 'How to allow them',
            'blocked_steps' => 'Click the lock or settings icon next to the site address above, set Notifications to "Allow", then reload this page.',
            'blocked_hint' => 'On iPhone: Settings, Notifications, Chat Business, Allow.',
            'ios_title' => 'Add the app to your home screen first',
            'ios_body' => 'On iPhone notifications only work from the installed app. In Safari: Share, "Add to Home Screen", then open the app and turn notifications on here.',
            'unsupported_title' => 'This browser does not support notifications',
            'unsupported_body' => 'Open the CRM in Chrome or Safari on another device, or from the installed app on your phone.',
            'failed' => 'Something went wrong and notifications stayed off. Try again.',
            'refresh_hint' => 'After you enable it the page reloads once so notifications start working. If nothing arrives, reload the page yourself.',
            'art_alt' => 'A new WhatsApp notification in Chat Business',
        ];
    }
}
