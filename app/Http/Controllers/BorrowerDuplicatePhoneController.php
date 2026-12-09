<?php

namespace App\Http\Controllers;

use App\Models\BorrowerDuplicatePhoneReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BorrowerDuplicatePhoneController extends Controller
{
    /**
     * Admin tool for working through borrowers.phone duplicates ahead of adding a
     * DB-level unique constraint. Reusable as-is wherever it's deployed (queries
     * whatever borrowers table is live in that environment) — built after a one-off
     * export found 377 duplicate-phone groups / 817 borrower rows on staging.
     */
    public function index(Request $request)
    {
        $show = $request->query('show', 'unreviewed');
        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));

        $dupPhonesQuery = DB::table('borrowers')
            ->select('phone')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->groupBy('phone')
            ->havingRaw('COUNT(*) > 1');

        $reviewedPhones = BorrowerDuplicatePhoneReview::pluck('phone')->all();

        $allDupPhones = DB::query()->fromSub($dupPhonesQuery, 'dup')->pluck('phone');

        $phonesForView = match ($show) {
            'reviewed' => $allDupPhones->intersect($reviewedPhones)->values(),
            'all' => $allDupPhones->values(),
            default => $allDupPhones->diff($reviewedPhones)->values(),
        };

        $totalGroups = $phonesForView->count();
        $pagePhones = $phonesForView->slice(($page - 1) * $perPage, $perPage)->values();

        $borrowers = DB::table('borrowers')
            ->select(
                'id', 'phone', 'first_name', 'middle_name', 'last_name', 'business_name',
                'email', 'unique_number', 'company_id', 'branch_id', 'status', 'kyc_status',
                'customer_type', 'created_at'
            )
            ->whereIn('phone', $pagePhones)
            ->orderBy('phone')
            ->orderBy('id')
            ->get()
            ->groupBy('phone');

        $reviews = BorrowerDuplicatePhoneReview::whereIn('phone', $pagePhones)->get()->keyBy('phone');

        $groups = $pagePhones->map(function ($phone) use ($borrowers, $reviews) {
            $rows = $borrowers->get($phone, collect());
            $names = $rows->map(fn($r) => strtolower(trim($r->first_name . ' ' . $r->last_name)))->unique();
            $companies = $rows->pluck('company_id')->unique();

            if ($names->count() === 1) {
                $hint = 'Same name — likely accidental duplicate registration';
                $hintClass = 'label-danger';
            } elseif ($companies->count() > 1) {
                $hint = 'Different names, different companies — likely coincidental';
                $hintClass = 'label-default';
            } else {
                $hint = 'Different names, same company — verify: shared phone or data-entry error?';
                $hintClass = 'label-warning';
            }

            return [
                'phone' => $phone,
                'borrowers' => $rows,
                'hint' => $hint,
                'hint_class' => $hintClass,
                'review' => $reviews->get($phone),
            ];
        });

        return view('borrowers.duplicate_phones', [
            'groups' => $groups,
            'show' => $show,
            'page' => $page,
            'perPage' => $perPage,
            'totalGroups' => $totalGroups,
            'totalPages' => (int) ceil($totalGroups / $perPage),
            'summary' => [
                'total_groups' => $allDupPhones->count(),
                'reviewed_groups' => $allDupPhones->intersect($reviewedPhones)->count(),
            ],
        ]);
    }

    public function resolve(Request $request, string $phone)
    {
        $request->validate([
            'note' => 'nullable|string|max:2000',
        ]);

        $staff = auth()->user();

        BorrowerDuplicatePhoneReview::updateOrCreate(
            ['phone' => $phone],
            [
                'reviewed_by_staff_id' => $staff?->id,
                'reviewed_by_name' => $staff?->name ?? trim(($staff->first_name ?? '') . ' ' . ($staff->last_name ?? '')),
                'note' => $request->input('note'),
                'reviewed_at' => now(),
            ]
        );

        return redirect()->back()->with('message', "Marked {$phone} as reviewed.");
    }

    public function unresolve(string $phone)
    {
        BorrowerDuplicatePhoneReview::where('phone', $phone)->delete();

        return redirect()->back()->with('message', "Unmarked {$phone} — it will show as unreviewed again.");
    }
}
