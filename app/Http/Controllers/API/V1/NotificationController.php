<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Services\PushNotificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $query = DB::table('notifications')
            ->where('company_id', $borrower->company_id)
            ->where(function ($q) use ($borrower) {
                $q->whereNull('borrower_id')
                  ->orWhere('borrower_id', $borrower->id);
            })
            ->orderBy('created_at', 'desc');
            // dd($query->get());

        $perPage = (int) $request->query('per_page', 20);
        $perPage = $perPage > 0 ? min($perPage, 100) : 20;
        $page = $query->paginate($perPage);

        $data = array_map(function ($row) {
            $payload = json_decode($row->data ?? '{}', true) ?: [];
            return [
                'id'         => $row->id,
                'title'      => $payload['title']   ?? null,
                'message'    => $payload['message'] ?? null,
                'type'       => $payload['type']    ?? null,
                'channel'    => $payload['channel'] ?? null,
                'sent_by'    => $payload['sent_by'] ?? null,
                'data'       => $payload,
                'is_read'    => $row->read_at !== null,
                'read_at'    => $row->read_at,
                'created_at' => $row->created_at,
            ];
        }, $page->items());

        return $this->success([
            'data' => $data,
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ], 'Notifications retrieved successfully');
    }

    public function markRead(Request $request, string $id)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $base = DB::table('notifications')
            ->where('id', $id)
            ->where('company_id', $borrower->company_id)
            ->where(function ($q) use ($borrower) {
                $q->whereNull('borrower_id')
                  ->orWhere('borrower_id', $borrower->id);
            });

        if (!$base->exists()) {
            return $this->error('Notification not found', 404);
        }

        $base->whereNull('read_at')->update(['read_at' => now()]);

        return $this->success(null, 'Notification marked as read');
    }

    public function markAllRead(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $updated = DB::table('notifications')
            ->where('company_id', $borrower->company_id)
            ->where(function ($q) use ($borrower) {
                $q->whereNull('borrower_id')
                  ->orWhere('borrower_id', $borrower->id);
            })
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->success(['marked' => $updated], 'All notifications marked as read');
    }

    public function unreadCount(Request $request)
    {
        $borrower = auth('borrower')->user();
        if (!$borrower) {
            return $this->error('Borrower not authenticated', 401);
        }

        $count = DB::table('notifications')
            ->where('company_id', $borrower->company_id)
            ->where(function ($q) use ($borrower) {
                $q->whereNull('borrower_id')
                  ->orWhere('borrower_id', $borrower->id);
            })
            ->whereNull('read_at')
            ->count();

        return $this->success(['count' => $count], 'Unread count retrieved');
    }

    public function test(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'borrower_id' => 'nullable|integer|exists:borrowers,id',
            'company_id' => 'nullable|integer',
            'channel' => 'nullable|string|max:100',
        ]);

        $service = app(PushNotificationService::class);
        $title = $request->input('title');
        $message = $request->input('message');
        $channel = $request->input('channel');

        if ($request->filled('borrower_id')) {
            $id = $service->sendToBorrower((int) $request->input('borrower_id'), $title, $message, [
                'channel' => $channel,
            ]);
        } else {
            $companyId = (int) ($request->input('company_id') ?? ($request->attributes->get('company_id') ?? 0));
            if (!$companyId) {
                return $this->error('Company ID is required when borrower_id is not provided', 422);
            }
            $id = $service->sendToCompany($companyId, $title, $message, [
                'channel' => $channel,
            ]);
        }

        return $this->success([
            'notification_id' => $id,
        ], 'Notification created successfully');
    }
}
