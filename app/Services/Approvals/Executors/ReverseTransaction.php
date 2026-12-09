<?php

namespace App\Services\Approvals\Executors;

use App\Exceptions\TransactionReversalRefused;
use App\Models\FraudReview;
use App\Models\PendingAction;
use App\Models\User;
use App\Scopes\CompanyScope;
use App\Services\Approvals\AbstractApprovalExecutor;
use App\Services\Approvals\ApprovalGate;
use App\Services\TransactionReversalService;
use Illuminate\Support\Facades\DB;

/**
 * Maker–checker executor for staff transaction reversals (Transaction Monitor and
 * Fraud Review). Both screens go through submit(): it captures the request for a
 * second authoriser when dual control applies, and only runs the reversal inline
 * when the gate says to proceed (master switch off / policy disabled).
 *
 * Payload:
 *   mode        pending | completed
 *   tx_id       savings_transactions.id the request was raised against (subject)
 *   reference   that row's reference
 *   reason      staff note, required
 *   override    pending mode only — provider status unconfirmed, staff vouched
 *   origin      transaction_monitor | fraud_review
 *   risk_decision_id, amount, customer, account, category — display / audit
 */
class ReverseTransaction extends AbstractApprovalExecutor
{
    public const KEY = 'transaction.reverse';

    /** Statuses in which a pending_action still holds the transaction. */
    private const OPEN = [
        PendingAction::STATUS_PENDING,
        PendingAction::STATUS_APPROVED,
        PendingAction::STATUS_EXECUTING,
    ];

    public function __construct(private TransactionReversalService $reversals) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function title(array $payload): string
    {
        $what = str_replace('_', ' ', $payload['category'] ?? 'transaction');

        return "Reverse {$what} {$payload['reference']}";
    }

    public function summarize(array $payload): string
    {
        $summary = sprintf(
            'Reverse ₦%s %s %s for %s (%s). Reason: %s',
            number_format((float) ($payload['amount'] ?? 0), 2),
            str_replace('_', ' ', $payload['category'] ?? 'transaction'),
            $payload['reference'],
            $payload['customer'] ?? 'unknown customer',
            $payload['account'] ?? 'no account',
            $payload['reason']
        );

        if (! empty($payload['override'])) {
            $summary .= ' — OVERRIDE: provider could not confirm the transfer failed; the maker vouched the funds did not leave.';
        }

        return $summary;
    }

    public function amount(array $payload): ?float
    {
        return isset($payload['amount']) ? (float) $payload['amount'] : null;
    }

    public function subject(array $payload): ?array
    {
        return ['type' => 'savings_transaction', 'id' => (int) $payload['tx_id']];
    }

    public function execute(array $payload, PendingAction $action): array
    {
        return $this->run($payload, [
            'maker_id' => $action->maker_id,
            'maker_name' => $action->maker_name,
            'pending_action_id' => $action->id,
        ]);
    }

    /**
     * Capture-or-run. Returns ['status' => 'pending_approval', 'pending_action' => …]
     * or ['status' => 'reversed', 'result' => …].
     *
     * @throws TransactionReversalRefused
     */
    public function submit(array $payload): array
    {
        if ($open = self::openActionFor((int) $payload['tx_id'])) {
            throw new TransactionReversalRefused("A reversal of this transaction is already awaiting approval (request #{$open->id}).");
        }

        $gate = app(ApprovalGate::class)->guard(self::KEY, $payload);

        if (! $gate->proceed) {
            return ['status' => 'pending_approval', 'pending_action' => $gate->pendingAction];
        }

        return ['status' => 'reversed', 'result' => DB::transaction(fn () => $this->run($payload))];
    }

    /** Open (not yet executed / rejected / expired) reversal requests, keyed by transaction id. */
    public static function openActionsFor(array $txIds): array
    {
        if (empty($txIds)) {
            return [];
        }

        return PendingAction::withoutGlobalScope(CompanyScope::class)
            ->where('action_key', self::KEY)
            ->where('subject_type', 'savings_transaction')
            ->whereIn('subject_id', $txIds)
            ->whereIn('status', self::OPEN)
            ->pluck('id', 'subject_id')
            ->all();
    }

    private static function openActionFor(int $txId): ?PendingAction
    {
        return PendingAction::withoutGlobalScope(CompanyScope::class)
            ->where('action_key', self::KEY)
            ->where('subject_type', 'savings_transaction')
            ->where('subject_id', $txId)
            ->whereIn('status', self::OPEN)
            ->first();
    }

    private function run(array $payload, array $meta = []): array
    {
        $options = $meta + ['override' => ! empty($payload['override'])];

        $result = ($payload['mode'] ?? null) === 'completed'
            ? $this->reversals->reverseCompleted($payload['reference'], $payload['reason'], $options)
            : $this->reversals->reversePending((int) $payload['tx_id'], $payload['reason'], $options);

        if (($payload['origin'] ?? null) === 'fraud_review') {
            $maker = isset($meta['maker_id']) ? User::find($meta['maker_id']) : auth()->user();

            FraudReview::create([
                'borrower_id' => $result['borrower_id'],
                'risk_decision_id' => $payload['risk_decision_id'] ?? null,
                'action' => 'reverse',
                'reversed_transaction_reference' => $payload['reference'],
                'reviewed_by_name' => $meta['maker_name'] ?? trim(($maker->first_name ?? '').' '.($maker->last_name ?? '')),
                'reviewed_by_email' => $maker->email ?? null,
                'note' => $payload['reason'],
            ]);
        }

        return $result;
    }
}
