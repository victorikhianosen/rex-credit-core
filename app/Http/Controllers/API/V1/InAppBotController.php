<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessInAppBotMessageJob;
use App\Models\BotConversation;
use App\Models\InAppBotMessage;
use App\Services\Bot\Enums\BotChannel;
use App\Services\FileUploadService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Borrower;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class InAppBotController extends Controller
{
    use ApiResponse;

    /**
     * POST /api/bot/message
     *
     * Called by the Node.js socket server (X-Socket-Secret auth + borrower_id in body).
     */
    public function receive(Request $request): JsonResponse
    {
        $secret = config('socket.secret');

        if (!$secret || $request->header('X-Socket-Secret') !== $secret) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $request->validate([
            'borrower_id'  => 'required|integer',
            'message_type' => 'required|string|in:text,image',
            'text'         => 'required_if:message_type,text|nullable|string|max:4000',
            'media_url'    => 'required_if:message_type,image|nullable|url',
        ]);

        $borrower = Borrower::findOrFail($request->integer('borrower_id'));
        $sessionId = 'app:' . $borrower->id;

        $inbound = InAppBotMessage::create([
            'borrower_id'  => $borrower->id,
            'session_id'   => $sessionId,
            'message_type' => $request->input('message_type'),
            'text'         => $request->input('text'),
            'media_url'    => $request->input('media_url'),
            'status'       => 'queued',
        ]);

        ProcessInAppBotMessageJob::dispatch($inbound->id);

        return $this->success([
            'message_id' => $inbound->id,
            'status'     => 'queued',
        ], 'Message received.');
    }

    /**
     * POST /api/v1/bot/media
     *
     * Called directly by the mobile app (JWT borrower auth).
     * Accepts a multipart image upload, stores it temporarily, and returns
     * a publicly accessible URL for use in the subsequent bot message.
     *
     * Mobile flow (mirrors WhatsApp):
     *   1. POST /api/v1/bot/media  { file: <image> }  → { media_url }
     *   2. Emit to Node.js socket: { message_type: "image", media_url }
     *   3. Node.js → POST /bot/message with that media_url
     *   4. Server downloads binary from media_url and runs QR/OCR pipeline
     */
    public function uploadMedia(Request $request): JsonResponse
    {
        $borrower = Auth::guard('borrower')->user();
        if (! $borrower) {
            return $this->error('Unauthenticated', 401);
        }

        $request->validate([
            'file' => 'required|file|image|max:10240', // 10 MB
        ]);

        $uploader = app(FileUploadService::class);
        $path     = $uploader->store($request->file('file'), 'bot_media');
        $url      = $uploader->signedUrl($path, 30);

        return $this->success([
            'media_url' => $url,
        ], 'Media uploaded.');
    }

    /**
     * GET /api/bot/history
     *
     * Returns the last N conversation pairs for the borrower's in-app session.
     * Used by the mobile app on reconnect or screen re-open.
     */
    public function history(Request $request): JsonResponse
    {
        $borrower  = Auth::guard('borrower')->user();
        $sessionId = 'app:' . $borrower->id;
        $cacheKey  = BotChannel::InApp->sessionCacheKey($sessionId);

        // Check file cache first — it is always ahead of the DB
        $cached = Cache::store(config('services.whatsapp.session_store', 'file'))->get($cacheKey);

        if (is_array($cached)) {
            return $this->success([
                'session_id' => $sessionId,
                'history'    => $cached['history'] ?? [],
                'state'      => $cached['state']   ?? 'idle',
            ]);
        }

        // Fall back to DB
        $session = BotConversation::where('phone', $sessionId)->first();

        return $this->success([
            'session_id' => $sessionId,
            'history'    => $session?->history ?? [],
            'state'      => $session?->state   ?? 'idle',
        ]);
    }

    /**
     * POST /internal/bot/reply
     *
     * Called by the Node.js server to confirm a reply was emitted,
     * OR used as a fallback if the mobile app polls instead of using sockets.
     *
     * Protected by X-Socket-Secret header (not borrower auth).
     */
    public function relay(Request $request): JsonResponse
    {
        $secret = config('socket.secret');

        if (!$secret || $request->header('X-Socket-Secret') !== $secret) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $request->validate([
            'session_id' => 'required|string',
            'message'    => 'required|string',
        ]);

        // The Node server calls this after emitting; currently a no-op acknowledgement.
        // Extend here if you need server-side delivery confirmation logging.
        return $this->success([], 'Acknowledged.');
    }
}
