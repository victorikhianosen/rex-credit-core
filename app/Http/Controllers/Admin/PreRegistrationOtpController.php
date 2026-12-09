<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\BorrowerOtpLookupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin list of onboarding (pre_registration_otps) OTPs with the customer's name, latest first.
 * Codes are shown in the list; each page view is audit-logged. Gated by borrowers_view_otp
 * (see routes/web.php).
 */
class PreRegistrationOtpController extends Controller
{
    public function index(Request $request, BorrowerOtpLookupService $otps)
    {
        $companyId = auth()->user()->company_id;
        $q = trim((string) $request->query('q', ''));

        $rows = DB::table('pre_registration_otps as p')
            ->leftJoin('borrowers as b', 'b.id', '=', 'p.borrower_id')
            ->where('p.company_id', $companyId)
            ->where('p.otp', '!=', '')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . $q . '%';
                $query->where(function ($w) use ($like) {
                    $w->where('p.email', 'like', $like)
                        ->orWhere('p.phone', 'like', $like)
                        ->orWhere('p.first_name', 'like', $like)
                        ->orWhere('p.last_name', 'like', $like)
                        ->orWhere('b.first_name', 'like', $like)
                        ->orWhere('b.last_name', 'like', $like);
                });
            })
            ->orderByDesc('p.updated_at')
            ->orderByDesc('p.id')
            ->select([
                'p.id', 'p.email', 'p.phone', 'p.channel', 'p.step', 'p.expires_at', 'p.verified_at',
                'p.completed_at', 'p.borrower_id', 'p.updated_at', 'p.otp',
                DB::raw("TRIM(CONCAT(COALESCE(b.first_name, p.first_name, ''), ' ', COALESCE(b.last_name, p.last_name, ''))) as customer_name"),
            ])
            ->paginate(50)
            ->withQueryString();

        $rows->getCollection()->transform(function ($row) use ($otps) {
            $row->code = $otps->decode($row->otp);
            unset($row->otp);

            return $row;
        });

        app(AuditLogService::class)->log([
            'category' => 'borrowers',
            'action' => 'view_otp_list',
            'severity' => 'high',
            'message' => 'Viewed onboarding OTP list (page ' . $rows->currentPage() . ($q !== '' ? ", search \"{$q}\"" : '') . ')',
            'meta' => ['page' => $rows->currentPage(), 'q' => $q],
        ]);

        return view('admin.pre-registration-otps.index', ['rows' => $rows, 'q' => $q]);
    }
}
