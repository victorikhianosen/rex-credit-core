<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Changing the passcode. Forced once for a customer whose account was made by a loan form. */
class PasswordController extends Controller
{
    public function show(): View
    {
        return view('portal.auth.change', ['forced' => (bool) auth()->user()->password_reset_required]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => [
                'required', 'confirmed', 'different:current_password',
                'digits:6',
                function ($attribute, $value, $fail) {
                    if (preg_match('/^(\d)\1{5}$/', $value)) {
                        $fail('Your passcode cannot be all the same digit (e.g. 222222).');
                    }
                    if (preg_match('/^(?:0(?=1)|1(?=2)|2(?=3)|3(?=4)|4(?=5)|5(?=6)|6(?=7)|7(?=8)|8(?=9)){5}\d$/', $value)) {
                        $fail('Your passcode cannot be a sequence of consecutive digits (e.g. 123456).');
                    }
                },
            ],
        ], [
            'password.digits'     => 'Your passcode must be exactly 6 digits.',
            'password.different'  => 'Choose a passcode different from the current one.',
            'password.confirmed'  => 'The passcode confirmation does not match.',
        ]);

        $borrower = auth()->user();
        if (! Hash::check($data['current_password'], (string) $borrower->password)) {
            return back()->withErrors(['current_password' => 'That is not your current passcode.']);
        }

        $borrower->forceFill([
            'password' => Hash::make($data['password']),
            'password_reset_required' => 0,
            'temp_password_expires_at' => null,
        ])->save();

        return redirect()->route('portal.dashboard')->with('status', 'Your passcode has been changed.');
    }
}
