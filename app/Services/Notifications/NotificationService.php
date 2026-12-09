<?php

namespace App\Services\Notifications;

use App\Jobs\SendMailJob;
use App\Jobs\SendOneSignalJob;
use App\Jobs\SendPushJob;
use App\Jobs\SendSmsJob;
use App\Jobs\SendSocketJob;
use App\Jobs\SendWhatsAppJob;

/**
 * Central notification dispatcher. Every method is fire-and-forget —
 * it dispatches a queued job and returns immediately. Failures are
 * logged inside the job; they never propagate to the caller.
 */
class NotificationService
{
    // ─── Email ────────────────────────────────────────────────────────────────

    public static function email(
        string $subject,
        string $body,
        string|array $to,
        ?string $website    = null,
        ?string $fromEmail  = null,
        array  $attachments = [],
    ): void {
        if (!config('mail.enabled', true)) {
            return;
        }

        $toList = is_array($to)
            ? $to
            : array_values(array_filter(array_map('trim', explode(',', $to))));

        if (empty($toList)) {
            return;
        }

        if (is_string($attachments)) {
            $attachments = [$attachments];
        }

        SendMailJob::dispatch(
            $subject,
            $body,
            $toList,
            mailBccRecipients(),
            $fromEmail   ?: config('mail.from.address'),
            $website     ?: config('app.name'),
            $attachments,
        );
    }

    // ─── SMS ──────────────────────────────────────────────────────────────────

    public static function sms(string $phone, string $message, ?int $borrowerId = null, ?int $companyId = null): void
    {
        if (!config('services.sms.enabled', false)) {
            return;
        }

        SendSmsJob::dispatch($phone, $message, $borrowerId, $companyId);
    }

    // ─── Socket (real-time) ───────────────────────────────────────────────────

    public static function socket(
        string  $event,
        array   $payload,
        ?string $channel    = null,
        ?int    $companyId  = null,
        ?int    $borrowerId = null,
    ): void {
        SendSocketJob::dispatch($event, $payload, $channel, $companyId, $borrowerId);
    }

    // ─── FCM push (borrower) ──────────────────────────────────────────────────

    public static function push(
        int    $borrowerId,
        string $title,
        string $message,
        array  $data    = [],
        ?int   $staffId = null,
    ): void {
        SendPushJob::dispatch('user', $borrowerId, null, [
            'title' => $title,
            'body'  => $message,
            'type'  => $data['type'] ?? 'general',
            'uri'   => $data['uri']  ?? '',
        ], $data, $staffId);
    }

    // ─── FCM broadcast (whole company) ────────────────────────────────────────

    public static function pushToCompany(
        int    $companyId,
        string $title,
        string $message,
        array  $data    = [],
        ?int   $staffId = null,
    ): void {
        SendPushJob::dispatch('broadcast', null, $companyId, [
            'title' => $title,
            'body'  => $message,
            'type'  => $data['type'] ?? 'general',
            'uri'   => $data['uri']  ?? '',
        ], $data, $staffId);
    }

    // ─── OneSignal (staff web push) ───────────────────────────────────────────

    public static function oneSignal(array $playerIds, string $message, string $url = ''): void
    {
        $playerIds = array_values(array_filter($playerIds));
        if (empty($playerIds)) {
            return;
        }

        SendOneSignalJob::dispatch($playerIds, $message, $url);
    }

    // ─── WhatsApp ─────────────────────────────────────────────────────────────

    /**
     * Send a plain text WhatsApp message.
     * $to must be in international format without +, e.g. 2348012345678
     */
    public static function whatsapp(string $to, string $message, ?int $borrowerId = null, ?int $companyId = null): void
    {
        if (!config('services.whatsapp.enabled', false)) {
            return;
        }

        SendWhatsAppJob::dispatch('text', $to, $message, '', 'en_US', [], $borrowerId, $companyId);
    }

    /**
     * Send a pre-approved WhatsApp template message.
     * $params is an ordered list of {{N}} substitutions for the template body.
     */
    public static function whatsappTemplate(
        string $to,
        string $templateName,
        array  $params       = [],
        string $languageCode = 'en_US',
        ?int   $borrowerId   = null,
        ?int   $companyId    = null,
    ): void {
        if (!config('services.whatsapp.enabled', false)) {
            return;
        }

        SendWhatsAppJob::dispatch('template', $to, '', $templateName, $languageCode, $params, $borrowerId, $companyId);
    }

    // ─── Convenience: notify a borrower across multiple channels ─────────────

    /**
     * Fire push + socket (and optionally email/sms) to a borrower in one call.
     *
     * $channels: ['push', 'socket', 'email', 'sms']
     * $extra keys used per channel:
     *   email → 'email_subject', 'email_body', 'email_address'
     *   sms   → 'phone', 'sms_message'
     */
    public static function toBorrower(
        int    $borrowerId,
        string $title,
        string $message,
        array  $channels = ['push', 'socket'],
        array  $extra    = [],
    ): void {
        $companyId = $extra['company_id'] ?? null;

        if (in_array('push', $channels, true)) {
            static::push($borrowerId, $title, $message, $extra);
        }

        if (in_array('socket', $channels, true)) {
            static::socket('app-notification', array_merge($extra, [
                'title'       => $title,
                'message'     => $message,
                'borrower_id' => $borrowerId,
            ]), null, $companyId, $borrowerId);
        }

        if (in_array('email', $channels, true) && !empty($extra['email_address'])) {
            static::email(
                $extra['email_subject'] ?? $title,
                $extra['email_body']    ?? $message,
                $extra['email_address'],
            );
        }

        if (in_array('sms', $channels, true) && !empty($extra['phone'])) {
            static::sms($extra['phone'], $extra['sms_message'] ?? $message);
        }

        if (in_array('whatsapp', $channels, true) && !empty($extra['phone'])) {
            static::whatsapp($extra['phone'], $extra['whatsapp_message'] ?? $message);
        }
    }
}
