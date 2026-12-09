<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminNotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $logs = DB::table('push_notification_logs')
            ->where('company_id', $user->company_id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return view('admin.notifications.index', compact('logs'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'title'              => 'required|string|max:255',
            'body'               => 'required|string|max:2000',
            'type'               => 'nullable|string|max:100',
            'uri'                => 'nullable|string|max:500',
            'data'               => 'nullable|string', // raw JSON string from textarea
            'target_type'        => 'required|in:broadcast,user',
            'target_borrower_id' => 'nullable|integer|exists:borrowers,id',
        ]);

        $user = auth()->user();
        if (!$user || !$user->company_id) {
            return redirect('/admin/notifications')->with('error', 'No company associated with your account.');
        }

        $data = [];
        if ($request->filled('data')) {
            $data = json_decode($request->input('data'), true) ?? [];
        }

        $service = app(PushNotificationService::class);
        $service->sendManual([
            'company_id'         => $user->company_id,
            'sent_by_staff_id'   => $user->id,
            'title'              => $request->input('title'),
            'body'               => $request->input('body'),
            'type'               => $request->input('type', 'general'),
            'uri'                => $request->input('uri'),
            'data'               => $data,
            'target_borrower_id' => $request->input('target_type') === 'user'
                                        ? $request->input('target_borrower_id')
                                        : null,
            // legacy fields still used by storeNotification
            'notifiable_type'    => $request->input('target_type') === 'user'
                                        ? Borrower::class
                                        : \App\Models\Company::class,
            'notifiable_id'      => $request->input('target_type') === 'user'
                                        ? (int) $request->input('target_borrower_id')
                                        : (int) $user->company_id,
            'branch_id'          => $user->branch_id,
            'borrower_id'        => $request->input('target_type') === 'user'
                                        ? (int) $request->input('target_borrower_id')
                                        : null,
            'message'            => $request->input('body'),
        ]);

        return redirect('/admin/notifications')->with('success', 'Push notification sent successfully.');
    }
}
