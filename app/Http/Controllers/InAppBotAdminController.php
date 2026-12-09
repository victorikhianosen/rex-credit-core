<?php

namespace App\Http\Controllers;

use App\Models\BotConversation;
use App\Models\Borrower;
use App\Services\WhatsApp\ConversationSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InAppBotAdminController extends Controller
{
    public function __construct(
        private ConversationSessionService $sessions,
    ) {}
    public function index()
    {
        $conversations = BotConversation::with('borrower')
            ->where('phone', 'like', 'app:%')
            ->orderBy('updated_at', 'desc')
            ->paginate(25);

        return view('admin.bot.index', compact('conversations'));
    }

    public function chat(Request $request, int $borrowerId)
    {
        $sessionId = 'app:' . $borrowerId;

        $session = BotConversation::with('borrower')
            ->where('phone', $sessionId)
            ->first();

        $nodeUrl     = config('socket.node_url', 'http://localhost:3001');
        $socketToken = $this->mintSocketToken($borrowerId, auth()->user()->company_id ?? 1);

        return view('admin.bot.chat', compact('session', 'borrowerId', 'sessionId', 'nodeUrl', 'socketToken'));
    }

    private function mintSocketToken(int $borrowerId, int $companyId): string
    {
        $secret = config('socket.jwt_secret');
        $now    = time();

        $b64url = fn(string $data) => rtrim(strtr(base64_encode($data), '+/', '-_'), '=');

        $header  = $b64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $b64url(json_encode([
            'sub'        => (string) $borrowerId,
            'company_id' => (string) $companyId,
            'iat'        => $now,
            'exp'        => $now + 1800,
        ]));
        $sig = $b64url(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));

        return "{$header}.{$payload}.{$sig}";
    }

    public function clearSession(Request $request)
    {
        $request->validate(['conversation_id' => 'required|exists:bot_conversations,id']);

        $conv = BotConversation::findOrFail($request->conversation_id);
        $this->sessions->clear($conv);

        return back()->with('success', 'Session cleared for ' . $conv->phone);
    }

    public function aiChat(int $borrowerId)
    {
        $borrower  = Borrower::findOrFail($borrowerId);
        $sessionId = 'app:' . $borrowerId;
        $mcpUrl    = config('services.rex_ai.url');

        return view('admin.bot.ai-chat', compact('borrower', 'borrowerId', 'sessionId', 'mcpUrl'));
    }

    public function aiStream(Request $request)
    {
        $request->validate([
            'message'     => 'required|string|max:2000',
            'borrower_id' => 'required|integer|exists:borrowers,id',
        ]);

        $borrower  = Borrower::findOrFail($request->integer('borrower_id'));
        $sessionId = 'app:' . $borrower->id;
        $token     = Auth::guard('borrower')->login($borrower);
        $mcpBase   = rtrim(config('services.rex_ai.url'), '/');
        $timeout   = config('services.rex_ai.timeout', 120);

        try {
            $response = Http::timeout($timeout)
                ->post("{$mcpBase}/api/chat", [
                    'message'     => $request->input('message'),
                    'session_id'  => $sessionId,
                    'token'       => $token,
                    'borrower_id' => $borrower->id,
                    'company_id'  => $borrower->company_id,
                ]);

            if ($response->failed()) {
                return response()->json(['error' => 'MCP server returned an error.']);
            }

            return response()->json($response->json());
        } catch (\Throwable $e) {
            Log::error('Admin Rex AI chat failed', [
                'borrower_id' => $borrower->id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json(['error' => 'MCP server unreachable. Check REX_AI_URL in .env.']);
        }
    }

    public function aiClear(Request $request)
    {
        $request->validate(['borrower_id' => 'required|integer']);

        $sessionId = 'app:' . $request->integer('borrower_id');
        $mcpBase   = rtrim(config('services.rex_ai.url'), '/');

        try {
            Http::timeout(10)->delete("{$mcpBase}/api/chat/session/{$sessionId}");
        } catch (\Throwable) {
            // Silently continue
        }

        return back()->with('success', 'Rex AI session cleared.');
    }
}
