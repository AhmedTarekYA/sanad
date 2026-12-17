<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * The two CRM scripts, served by the app instead of from public/.
 *
 * The host CDN caches everything under /crm/ for a week and ignores query strings, so a
 * file in public/ can keep a browser on old code long after a deploy. These routes return
 * the files from resources/crm/ with no-store, so a deploy is live on the next page load.
 */
class CrmAppScriptController extends Controller
{
    public function pwa(): Response
    {
        return $this->script('pwa.js');
    }

    public function push(): Response
    {
        return $this->script('push.js');
    }

    private function script(string $name): Response
    {
        $path = resource_path('crm/'.$name);

        abort_unless(is_file($path), 404);

        return response((string) file_get_contents($path), 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
        ]);
    }
}
