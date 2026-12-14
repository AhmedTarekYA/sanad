<?php

namespace App\Http\Controllers\Sanad\Command;

use App\Http\Controllers\Controller;
use App\Models\CRM\WhatsappMessage;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class WhatsappAiHealthController extends Controller
{
    public function index(): JsonResponse
    {
        $queueConnection = config('queue.default');
        $pendingQuery = DB::table('jobs')->where('queue', 'whatsapp-ai');
        $pendingJobs = $pendingQuery->count();
        $oldestPendingAt = $pendingQuery->min('created_at');
        $oldestPendingSeconds = $oldestPendingAt ? now()->diffInSeconds(Carbon::createFromTimestamp($oldestPendingAt)) : null;

        $failedJobs = DB::table('failed_jobs')->where('queue', 'whatsapp-ai')
            ->orderByDesc('failed_at')->limit(5)
            ->get(['uuid', 'failed_at', 'exception']);

        $stuckProcessing = WhatsappMessage::query()->where('ai_reply_status', 'processing')
            ->where('updated_at', '<', now()->subMinutes(5))->count();

        $lastActivity = WhatsappMessage::query()->whereNotNull('ai_reply_status')
            ->latest('updated_at')->first(['id', 'ai_reply_status', 'updated_at']);

        $workerLikelyRunning = $pendingJobs === 0 || ($oldestPendingSeconds !== null && $oldestPendingSeconds < 60);

        return response()->json([
            'queue_connection' => $queueConnection,
            'pending_jobs' => $pendingJobs,
            'oldest_pending_seconds' => $oldestPendingSeconds,
            'stuck_processing_messages' => $stuckProcessing,
            'recent_failed_jobs' => $failedJobs->map(fn ($job) => [
                'uuid' => $job->uuid,
                'failed_at' => $job->failed_at,
                'exception_excerpt' => mb_substr((string) $job->exception, 0, 300),
            ]),
            'last_ai_reply_activity' => $lastActivity ? [
                'message_id' => $lastActivity->id,
                'status' => $lastActivity->ai_reply_status,
                'updated_at' => $lastActivity->updated_at,
                'seconds_ago' => now()->diffInSeconds($lastActivity->updated_at),
            ] : null,
            'verdict' => $workerLikelyRunning
                ? 'queue worker looks fine (no stuck pending jobs)'
                : 'queue worker is probably NOT running: jobs are piling up on the whatsapp-ai queue without being processed',
        ]);
    }
}
