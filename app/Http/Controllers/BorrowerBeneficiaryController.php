<?php

namespace App\Http\Controllers;

use App\Models\BorrowerBeneficiary;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class BorrowerBeneficiaryController extends Controller
{
    use ApiResponse;

    private array $typeRules = [
        'airtime'     => ['phone_number' => 'required|string|max:15', 'network_provider' => 'required|string|max:20'],
        'data'        => ['phone_number' => 'required|string|max:15', 'network_provider' => 'required|string|max:20'],
        'cable'       => ['smartcard_number' => 'required|string|max:30', 'cable_provider' => 'required|string|max:30', 'account_name' => 'required|string|max:100'],
        'electricity' => ['meter_number' => 'required|string|max:30', 'meter_type' => 'default:prepaid|in:prepaid,postpaid', 'disco_code' => 'required|string|max:20', 'account_name' => 'required|string|max:100'],
        'transfer'    => ['account_number' => 'required|string|max:10', 'bank_code' => 'required|string|max:10', 'bank_name' => 'required|string|max:100', 'account_name' => 'required|string|max:100', 'recipient_code' => 'nullable|string|max:100'],
    ];

    public function index(Request $request)
    {
        $borrowerId = auth()->guard('borrower')->user()->id;

        $query = BorrowerBeneficiary::where('borrower_id', $borrowerId)
            ->orderBy('created_at', 'desc');

        if ($request->filled('type')) {
            $type = $request->input('type');
            if (!array_key_exists($type, $this->typeRules)) {
                return $this->error('Invalid type. Must be one of: ' . implode(', ', array_keys($this->typeRules)), 422);
            }
            $query->where('type', $type);
        }

        return $this->success($query->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'type'     => 'required|in:airtime,data,cable,electricity,transfer',
            'nickname' => 'nullable|string|max:50',
        ]);

        $type = $request->input('type');
        $request->validate($this->typeRules[$type]);

        $borrowerId = auth()->guard('borrower')->user()->id;

        // Duplicate check — same key identifier for this borrower + type
        $duplicate = $this->findDuplicate($borrowerId, $type, $request);
        if ($duplicate) {
            return $this->success($duplicate, 'Beneficiary already exists');
        }

        $beneficiary = BorrowerBeneficiary::create([
            'borrower_id'      => $borrowerId,
            'type'             => $type,
            'nickname'         => $request->input('nickname'),
            'phone_number'     => $request->input('phone_number'),
            'network_provider' => $request->input('network_provider'),
            'smartcard_number' => $request->input('smartcard_number'),
            'cable_provider'   => $request->input('cable_provider'),
            'meter_number'     => $request->input('meter_number'),
            'meter_type'       => $request->input('meter_type'),
            'disco_code'       => $request->input('disco_code'),
            'account_number'   => $request->input('account_number'),
            'bank_code'        => $request->input('bank_code'),
            'bank_name'        => $request->input('bank_name'),
            'account_name'     => $request->input('account_name'),
            'recipient_code'   => $request->input('recipient_code'),
        ]);

        return $this->success($beneficiary, 'Beneficiary saved', 201);
    }

    public function destroy(int $id)
    {
        $borrowerId = auth()->guard('borrower')->user()->id;

        $beneficiary = BorrowerBeneficiary::where('borrower_id', $borrowerId)->find($id);

        if (!$beneficiary) {
            return $this->error('Beneficiary not found', 404);
        }

        $beneficiary->delete();

        return $this->success(null, 'Beneficiary removed');
    }

    private function findDuplicate(int $borrowerId, string $type, Request $request): ?BorrowerBeneficiary
    {
        $query = BorrowerBeneficiary::where('borrower_id', $borrowerId)->where('type', $type);

        match ($type) {
            'airtime', 'data' => $query->where('phone_number', $request->input('phone_number'))
                                       ->where('network_provider', $request->input('network_provider')),
            'cable'           => $query->where('smartcard_number', $request->input('smartcard_number'))
                                       ->where('cable_provider', $request->input('cable_provider')),
            'electricity'     => $query->where('meter_number', $request->input('meter_number'))
                                       ->where('disco_code', $request->input('disco_code')),
            'transfer'        => $query->where('account_number', $request->input('account_number'))
                                       ->where('bank_code', $request->input('bank_code')),
        };

        return $query->first();
    }
}
