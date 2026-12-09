<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/** Tells the compliance address that a loan form was refused because its details belong to another customer. */
class QuickFormRejected extends Mailable
{
    /** @param array<string,string> $rows */
    public function __construct(public string $reason, public array $rows) {}

    public function build(): static
    {
        return $this->subject('Loan form refused: ' . str_replace('_', ' ', $this->reason))
            ->view('emails.generic', [
                'title' => 'A loan application was refused',
                'msg' => 'A quick loan form was refused because the details would have attached the application to a customer the applicant did not prove they are. Nothing was saved. The audit log has the same entry (action <strong>quick_form_rejected</strong>).',
                'info_rows' => collect($this->rows)->map(fn ($value, $label) => ['label' => $label, 'value' => $value])->values()->all(),
            ]);
    }
}
