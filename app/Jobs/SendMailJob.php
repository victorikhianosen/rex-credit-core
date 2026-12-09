<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int  $tries         = 1;
    public int  $timeout       = 120;
    public bool $failOnTimeout = true;

    public function __construct(
        protected string $subject,
        protected string $htmlContent,
        protected array $toList,
        protected array $bccList,
        protected string $fromAddress,
        protected string $fromName,
        protected array $attachments = [],
    ) {}

    public function handle(): void
    {
        if (!config('mail.enabled', true)) {
            return;
        }

        $provider = strtolower((string) config('mail.provider', 'aws'));

        try {
            if ($provider === 'tribearc') {
                sendMailViaTribearc(
                    $this->subject,
                    $this->htmlContent,
                    $this->toList,
                    $this->fromName,
                    $this->fromAddress,
                    $this->attachments,
                );
                Log::info('SendMailJob(tribearc): sent', ['subject' => $this->subject, 'to_count' => count($this->toList)]);
                return;
            }

            Mail::send([], [], function ($message) {
                $message->from($this->fromAddress, $this->fromName);
                $message->replyTo($this->fromAddress, $this->fromName);
                $message->to($this->toList);

                if (!empty($this->bccList)) {
                    $message->bcc($this->bccList);
                }

                $message->subject($this->subject);
                $message->html($this->htmlContent);

                foreach ($this->attachments as $attachment) {
                    if (is_string($attachment) && file_exists($attachment)) {
                        $message->attach($attachment);
                        continue;
                    }

                    if (is_array($attachment) && !empty($attachment['path']) && file_exists($attachment['path'])) {
                        $name = $attachment['name'] ?? basename($attachment['path']);
                        $mime = $attachment['mime'] ?? (mime_content_type($attachment['path']) ?: 'application/octet-stream');
                        $message->attach($attachment['path'], ['as' => $name, 'mime' => $mime]);
                        continue;
                    }

                    if (is_array($attachment) && array_key_exists('data', $attachment) && !empty($attachment['name'])) {
                        $mime = $attachment['mime'] ?? 'application/octet-stream';
                        $message->attachData((string) $attachment['data'], (string) $attachment['name'], ['mime' => $mime]);
                    }
                }
            });

            Log::info('SendMailJob: sent', ['subject' => $this->subject, 'to_count' => count($this->toList)]);
        } catch (\Throwable $e) {
            Log::error('SendMailJob: delivery failed', [
                'subject' => $this->subject,
                'to'      => $this->toList,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendMailJob: all attempts failed', [
            'subject' => $this->subject,
            'error'   => $e->getMessage(),
        ]);
    }
}
