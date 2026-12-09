<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\BusinessApplication;
use App\Scopes\CompanyScope;
use App\Services\FileUploadService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ProfileMediaController extends Controller
{
    use ApiResponse;

    public function uploadBusinessLogo(Request $request, string $businessId, FileUploadService $uploads)
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $businessId = $this->numericId($businessId);
        if (!$businessId) {
            return $this->error('Invalid business ID.', 422);
        }

        $business = BusinessApplication::withoutGlobalScope(CompanyScope::class)
            ->where('id', $businessId)
            ->where('borrower_id', $borrower->id)
            ->where('company_id', $borrower->company_id)
            ->first();

        if (!$business) {
            return $this->error('Business application not found.', 404);
        }

        $oldPath = $business->logo;
        $newPath = $uploads->store($request->file('logo'), 'business_logos');

        try {
            $business->logo = $newPath;
            $business->save();
        } catch (\Throwable $e) {
            $uploads->delete($newPath);
            throw $e;
        }

        $this->deletePreviousFile($uploads, $oldPath, $newPath);

        return $this->success([
            'business_id' => $business->id,
            'logo' => $uploads->displayUrl($business->logo),
            'logo_path' => $business->logo,
            'logo_url' => $uploads->displayUrl($business->logo),
        ], 'Business logo updated successfully.');
    }

    public function uploadBorrowerPhoto(Request $request, FileUploadService $uploads)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $oldPath = $borrower->photo;
        $newPath = $uploads->store($request->file('photo'), 'borrower_photos');

        try {
            $borrower->photo = $newPath;
            $borrower->save();
        } catch (\Throwable $e) {
            $uploads->delete($newPath);
            throw $e;
        }

        $this->deletePreviousFile($uploads, $oldPath, $newPath);

        return $this->success([
            'borrower_id' => $borrower->id,
            'photo' => $uploads->displayUrl($borrower->photo),
        ], 'Profile photo updated successfully.');
    }

    private function deletePreviousFile(FileUploadService $uploads, ?string $oldValue, string $newPath): void
    {
        $oldPath = $uploads->storedPath($oldValue);
        if (!$oldPath || $oldPath === $newPath) {
            return;
        }

        if ($uploads->exists($oldPath)) {
            $uploads->delete($oldPath);
        }
    }

    private function numericId(string $value): ?int
    {
        if (ctype_digit($value)) {
            return (int) $value;
        }

        $decoded = base64_decode($value, true);
        if ($decoded !== false && ctype_digit($decoded)) {
            return (int) $decoded;
        }

        return null;
    }
}
