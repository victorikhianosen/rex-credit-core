<?php

namespace App\Http\Controllers\API\V1;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Traits\ApiResponse;

class AccountTierChecklistController extends Controller
{
    use ApiResponse;

    // GET /api/companies/{companyId}/tiers
    public function show()
    {
        $path = resource_path('data/kyc_checklist.json');

        if (! File::exists($path)) {
            return $this->error('KYC checklist file not found', 404);
        }

        $checklist = json_decode(File::get($path), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $this->error('KYC checklist file is invalid JSON', 500);
        }

        return $this->success($checklist, 'Tier checklist retrieved successfully');
    }

    // POST /api/companies/{companyId}/tiers
    public function store(Request $request)
    {
        $companyId = (int) request()->attributes->get('company_id');
        if (!$companyId)  return $this->error('Company ID is required', 400);

        $validated = $request->validate([
            'tiers' => 'required|array',
        ]);

        $checklist = AccountTierChecklist::updateOrCreate(
            ['company_id' => $companyId],
            ['tiers' => $validated['tiers']]
        );

        return $this->success($checklist,"Checkilist saved successfully", 201);
    }


    // DELETE /api/companies/{companyId}/tiers
    public function destroy()
    {
        $companyId = (int) request()->attributes->get('company_id');
        if (!$companyId)  return $this->error('Company ID is required', 400);


        $checklist = AccountTierChecklist::where('company_id', $companyId)->first();

        if (!$checklist) {
            return $this->error('Checklist not found', 404);
        }

        $checklist->delete();

        return $this->success($checklist,'Checklist deleted successfully');
    }
}
