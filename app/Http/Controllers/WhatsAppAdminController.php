<?php

namespace App\Http\Controllers;

use App\Models\BotConversation;
use App\Models\WhatsAppFeedback;
use App\Services\WhatsApp\WhatsAppSender;
use App\Services\WhatsApp\WhatsAppTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class WhatsAppAdminController extends Controller
{
    public function __construct(
        private WhatsAppSender $sender,
        private WhatsAppTemplateService $templateService,
    ) {}

    /**
     * GET /admin/whatsapp
     * List all active bot conversations.
     */
    public function index()
    {
        $conversations = BotConversation::with('borrower')
            ->orderBy('updated_at', 'desc')
            ->paginate(25);

        $feedbackItems = WhatsAppFeedback::with('borrower')
            ->latest()
            ->paginate(25, ['*'], 'feedback_page');

        $templates = $this->templateService->listTemplates();

        return view('admin.whatsapp.index', compact('conversations', 'feedbackItems', 'templates'));
    }

    /**
     * POST /admin/whatsapp/send
     * Send a pre-approved template message to any phone number.
     */
    public function send(Request $request)
    {
        $request->validate([
            'phone'             => ['required', 'string', 'regex:/^\+?[1-9]\d{7,14}$/'],
            'template_name'     => ['required', 'string'],
            'template_language' => ['required', 'string'],
            'template_params'   => ['nullable', 'array'],
            'template_params.*' => ['nullable', 'string', 'max:1024'],
        ], [
            'phone.regex' => 'Phone must be a valid international number (e.g. 2348012345678).',
        ]);

        $phone        = ltrim($request->phone, '+');
        $templateName = $request->template_name;
        $language     = $request->template_language;
        $params       = array_values(array_filter($request->input('template_params', []), fn($v) => $v !== null && $v !== ''));

        try {
            $sent = $this->sender->sendTemplate($phone, $templateName, $language, $params);

            Log::info('WhatsApp admin template message sent', [
                'phone'    => $phone,
                'template' => $templateName,
                'language' => $language,
                'params'   => $params,
                'admin'    => auth()->user()->email ?? 'unknown',
                'sent'     => $sent,
            ]);

            if ($sent) {
                return back()->with('success', "Template \"{$templateName}\" sent to {$phone} successfully.");
            }

            return back()->with('error', 'Message could not be delivered. Check WhatsApp credentials and the phone number.');
        } catch (\Throwable $e) {
            Log::error('WhatsApp admin send failed', ['error' => $e->getMessage(), 'phone' => $phone]);
            return back()->with('error', 'Send failed: ' . $e->getMessage());
        }
    }

    /**
     * POST /admin/whatsapp/send-text
     * Send a free-form text message (only valid within an active 24h conversation window).
     */
    public function sendText(Request $request)
    {
        $request->validate([
            'phone'   => ['required', 'string', 'regex:/^\+?[1-9]\d{7,14}$/'],
            'message' => ['required', 'string', 'min:1', 'max:4096'],
        ], [
            'phone.regex' => 'Phone must be a valid international number (e.g. 2348012345678).',
        ]);

        $phone   = ltrim($request->phone, '+');
        $message = $request->message;

        try {
            $sent = $this->sender->sendText($phone, $message);

            Log::info('WhatsApp admin free-text message sent', [
                'phone'   => $phone,
                'message' => $message,
                'admin'   => auth()->user()->email ?? 'unknown',
                'sent'    => $sent,
            ]);

            if ($sent) {
                return back()->with('success', "Message sent to {$phone} successfully.");
            }

            return back()->with('error', 'Message could not be delivered. Check WhatsApp credentials and the phone number.');
        } catch (\Throwable $e) {
            Log::error('WhatsApp admin send-text failed', ['error' => $e->getMessage(), 'phone' => $phone]);
            return back()->with('error', 'Send failed: ' . $e->getMessage());
        }
    }

    public function createTemplate(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'regex:/^[a-z0-9_]+$/', 'max:512'],
            'category' => ['required', 'string', 'in:UTILITY,MARKETING,AUTHENTICATION'],
            'language' => ['required', 'string', 'max:20'],
            'parameter_format' => ['required', 'string', 'in:POSITIONAL,NAMED'],
            'components' => ['required', 'string'],
        ], [
            'name.regex' => 'Template name must contain only lowercase letters, numbers, and underscores.',
        ]);

        $components = json_decode($validated['components'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($components)) {
            throw ValidationException::withMessages([
                'components' => 'Components must be valid JSON array.',
            ]);
        }

        $payload = [
            'name' => $validated['name'],
            'category' => $validated['category'],
            'language' => $validated['language'],
            'parameter_format' => $validated['parameter_format'],
            'components' => $components,
        ];

        $result = $this->templateService->createTemplate($payload);

        Log::info('WhatsApp template create attempt', [
            'admin' => auth()->user()->email ?? 'unknown',
            'name' => $payload['name'],
            'category' => $payload['category'],
            'result' => $result,
        ]);

        if (!($result['ok'] ?? false)) {
            return back()
                ->withInput()
                ->with('error', $result['message'] ?? 'Template creation failed.');
        }

        return back()->with('success', ($result['message'] ?? 'Template submitted successfully.') . ' Meta will review it before it can be used.');
    }

    /**
     * POST /admin/whatsapp/clear-session
     * Reset a bot conversation session.
     */
    public function clearSession(Request $request)
    {
        $request->validate(['conversation_id' => 'required|exists:bot_conversations,id']);

        $conv = BotConversation::findOrFail($request->conversation_id);
        $conv->update([
            'state'          => 'idle',
            'pending_action' => null,
            'pending_data'   => null,
        ]);

        return back()->with('success', "Session for {$conv->phone} reset to idle.");
    }
}
