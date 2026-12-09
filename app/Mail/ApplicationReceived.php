<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/** "We have your application and it is pending", with the reference and what was applied for. */
class ApplicationReceived extends Mailable
{
    /** @param array<string,string> $rows label => value */
    public function __construct(
        public string $reference,
        public string $loanLabel,
        public string $name,
        public array $rows,
        public ?string $temporaryPassword = null,
        public ?string $loginName = null,
    ) {}

    public function build(): static
    {
        $track = '<a href="' . e(url('/loans/track')) . '">tracking page</a>';
        $portal = '<a href="' . e(route('portal.login')) . '">customer portal</a>';

        $intro = 'Dear ' . e($this->name ?: 'customer') . ',<br><br>Thank you for applying for a ' . e($this->loanLabel) . ' with Rex Credit. '
            . 'Your application has been received and is <strong>pending review</strong>. Our credit team will contact you within 24 to 48 business hours.';

        if ($this->temporaryPassword) {
            $body = $intro
                . "<br><br><strong>Follow your loan in the {$portal}.</strong> We have created your account:"
                . '<br>Login: <strong>' . e((string) $this->loginName) . '</strong>'
                . '<br>Temporary password: <strong style="font-size:16px;letter-spacing:1px;">' . e($this->temporaryPassword) . '</strong>'
                . '<br>You will be asked to choose your own password when you first log in, and this one stops working in ' . (int) config('rexcredit.temp_password_days', 7) . ' days. Do not share it.'
                . "<br><br>You can also check the status without logging in on the {$track} with your reference and this email address.";
        } else {
            $body = $intro
                . "<br><br>You can check where it stands any time on the {$track} with your reference and this email address, "
                . "or log in to the {$portal} with your existing password to follow approval and repayments. Forgotten it? Use <em>Forgot password</em> on the login page.";
        }

        return $this->subject("Your Rex Credit application {$this->reference} is pending")
            ->view('emails.generic', [
                'title' => 'We have received your application',
                'msg' => $body,
                'info_rows' => collect($this->rows)->map(fn ($value, $label) => ['label' => $label, 'value' => $value])->values()->all(),
            ]);
    }
}
