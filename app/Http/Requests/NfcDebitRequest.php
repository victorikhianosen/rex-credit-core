<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NfcDebitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'terminal_id' => 'required|string',
            'amount' => 'required|integer|min:1',
            'rrn' => 'required|string',
            'stan' => 'required|string',
            'datetime' => 'required|string',
            'card_payload' => 'required|string',
            'pin' => 'nullable|string',
        ];
    }
}
