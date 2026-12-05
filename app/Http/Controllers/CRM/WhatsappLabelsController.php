<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\CRM\WhatsappChatTag;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WhatsappLabelsController extends Controller
{
    public function index(): View
    {
        $user = Auth::guard('crm')->user();

        $tags = WhatsappChatTag::query()
            ->where('crm_user_id', $user->tenantId())
            ->withCount('conversations')
            ->orderByDesc('conversations_count')
            ->get();

        return view('crm.whatsapp.labels', [
            'pageTitle' => __('whatsapp_labels'),
            'tags' => $tags,
        ]);
    }
}
