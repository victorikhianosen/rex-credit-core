<?php

namespace App\Services\Notifications;

use App\Models\Borrower;

/**
 * Central dispatcher for transaction-triggered borrower notifications.
 *
 * Reads the borrower's notification_preferences and fans out to every
 * enabled channel (push, email, SMS, WhatsApp) in a single call.
 * All channels are non-blocking — each dispatches a queued job.
 *
 * Preference keys: 'credit' | 'debit'
 * Defaults        : push=true, email=true, sms=false, whatsapp=false
 */
class TransactionNotificationService
{
    private const DEFAULTS = [
        'credit' => ['enabled' => true, 'push' => true, 'email' => true, 'sms' => false, 'whatsapp' => false],
        'debit'  => ['enabled' => true, 'push' => true, 'email' => true, 'sms' => false, 'whatsapp' => false],
    ];

    /**
     * @param string $prefKey   'credit' | 'debit'
     * @param array  $pushData  Extra key-value pairs forwarded to the FCM payload
     * @param array  $details   Ordered [['label' => ..., 'value' => ...], ...] rows rendered
     *                          as a details box in the email. Omit for a plain-text email.
     */
    public function notify(
        Borrower $borrower,
        string   $prefKey,
        string   $title,
        string   $body,
        array    $pushData = [],
        array    $details = [],
    ): void {
        $prefs = $this->resolvePrefs($borrower, $prefKey);

        if (! ($prefs['enabled'] ?? true)) {
            return;
        }

        if ($prefs['push'] ?? true) {
            $this->sendPush($borrower, $title, $body, $pushData);
        }

        if ($prefs['email'] ?? true) {
            $this->sendEmail($borrower, $title, $body, $details);
        }

        if ($prefs['sms'] ?? false) {
            $this->sendSms($borrower, $body);
        }

        if ($prefs['whatsapp'] ?? false) {
            $this->sendWhatsApp($borrower, $title, $body);
        }
    }

    // ── Private channel senders ───────────────────────────────────────────────

    private function sendPush(Borrower $borrower, string $title, string $body, array $pushData): void
    {
        // SendPushJob::persist() writes the notifications table row before firing FCM.
        // Do not insert here — that would create a duplicate entry.
        NotificationService::push(
            $borrower->id,
            $title,
            $body,
            array_merge(['type' => $pushData['type'] ?? 'transaction', 'uri' => ''], $pushData),
        );
    }

    private function sendEmail(Borrower $borrower, string $title, string $body, array $details = []): void
    {
        if (! filter_var($borrower->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $name = trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? ''));

        // Standard Rex template, shared with rexmobileapp; its footer carries the
        // "Thank you for banking with..." line. The body is plain text (it also goes
        // out as push/SMS) and can hold customer-entered text such as a plan name, so
        // it is escaped rather than trusted as HTML.
        $htmlBody = (string) view('emails.generic', [
            'title'     => $title,
            'msg'       => 'Dear ' . e($name) . ',<br><br>' . e($body),
            'info_rows' => $details,
        ]);

        NotificationService::email($title, $htmlBody, $borrower->email);
    }

    private function sendSms(Borrower $borrower, string $body): void
    {
        if (empty($borrower->phone)) {
            return;
        }

        NotificationService::sms($borrower->phone, $body, $borrower->id, $borrower->company_id);
    }

    private function sendWhatsApp(Borrower $borrower, string $title, string $body): void
    {
        if (empty($borrower->phone)) {
            return;
        }

        $digits  = preg_replace('/\D/', '', $borrower->phone);
        $waPhone = (str_starts_with($digits, '0') && strlen($digits) === 11)
            ? '234' . substr($digits, 1)
            : $digits;

        $name    = trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? ''));
        $appName = config('app.name', 'Rex');

        $message = "*{$title}*\n\nDear {$name},\n\n{$body}\n\n_{$appName}_";

        NotificationService::whatsapp($waPhone, $message, $borrower->id, $borrower->company_id);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function resolvePrefs(Borrower $borrower, string $prefKey): array
    {
        $default = self::DEFAULTS[$prefKey] ?? self::DEFAULTS['debit'];

        $stored = is_array($borrower->notification_preferences)
            ? ($borrower->notification_preferences[$prefKey] ?? [])
            : [];

        return array_merge($default, $stored);
    }
}
