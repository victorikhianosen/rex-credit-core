<?php

namespace App\Services\Baas;

use App\Services\Baas\Exceptions\BaasException;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;

/**
 * In-memory stand-in for rexbank's BaaS, with its own ledger (integer kobo), so tests
 * can assert that RexCredit's books and the BaaS side agree after any scenario.
 *
 * Behaves like the contract on BaasGateway: a repeated reference that already
 * succeeded returns the original result; the same reference with different details
 * is refused as DUPLICATE_REFERENCE.
 *
 * Failure injection (consumed by the next money call only):
 *   rejectNext('INSUFFICIENT_BALANCE')  BaaS refuses, nothing moves
 *   dropRequestNext()                   request never arrives: nothing moves, caller gets "unknown"
 *   dropResponseNext()                  BaaS performs it, answer is lost: caller gets "unknown"
 */
class FakeBaasGateway implements BaasGateway
{
    /** @var array<string, array{name:string, kobo:int, active:bool}> */
    private array $accounts = [];

    private int $masterKobo = 0;

    /** Everything ever brought into the fake from outside (master funding, opening balances). */
    private int $fundedKobo = 0;

    /** Money that left to other banks. */
    private int $externalKobo = 0;

    /** @var array<string, array{movement:BaasMovement, fingerprint:string}> */
    private array $transactions = [];

    private int $nextAccount = 1000000001;

    private ?string $rejectCode = null;
    private bool $dropRequest = false;
    private bool $dropResponse = false;

    /** @var array<int, array{method:string, args:array}> */
    public array $calls = [];

    // ── test controls ────────────────────────────────────────────────────────

    public function fundMaster(string $amount): self
    {
        $this->masterKobo += $this->kobo($amount);
        $this->fundedKobo += $this->kobo($amount);

        return $this;
    }

    public function rejectNext(string $errorCode): self
    {
        $this->rejectCode = $errorCode;

        return $this;
    }

    public function dropRequestNext(): self
    {
        $this->dropRequest = true;

        return $this;
    }

    public function dropResponseNext(): self
    {
        $this->dropResponse = true;

        return $this;
    }

    /** Money arrives from outside; returns the webhook body BaaS would send. */
    public function inboundCredit(string $accountNumber, string $amount, string $reference, string $originator = 'External Sender'): array
    {
        $this->requireAccount($accountNumber);
        $this->accounts[$accountNumber]['kobo'] += $this->kobo($amount);
        $this->externalKobo -= $this->kobo($amount);
        $movement = new BaasMovement($reference, BaasMovement::SUCCEEDED, $this->money($this->accounts[$accountNumber]['kobo']));
        $this->transactions[$reference] = ['movement' => $movement, 'fingerprint' => "inbound|$accountNumber|$amount"];

        return [
            'event' => 'inbound-credit',
            'reference' => $reference,
            'account_number' => $accountNumber,
            'amount' => (float) $amount,
            'originator_name' => $originator,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /** Create an account directly (optionally under a given number) with an opening balance taken from thin air. */
    public function openAccount(string $name = 'Test Customer', string $opening = '0.00', ?string $number = null): string
    {
        $account = $this->createAccount($name, '')->accountNumber;
        if ($number !== null) {
            $this->accounts[$number] = $this->accounts[$account];
            unset($this->accounts[$account]);
            $account = $number;
        }
        if ($this->kobo($opening) > 0) {
            $this->masterKobo += $this->kobo($opening);
            $this->fundedKobo += $this->kobo($opening);
            $this->credit($account, $opening, 'OPEN-' . $account);
        }

        return $account;
    }

    public function masterKobo(): int
    {
        return $this->masterKobo;
    }

    public function externalKobo(): int
    {
        return $this->externalKobo;
    }

    public function totalAccountsKobo(): int
    {
        return array_sum(array_column($this->accounts, 'kobo'));
    }

    /** Master + accounts + money that left to other banks must always equal what was brought in. */
    public function assertConserved(): void
    {
        $sum = $this->masterKobo + $this->totalAccountsKobo() + $this->externalKobo;
        if ($sum !== $this->fundedKobo) {
            throw new \LogicException("Fake BaaS ledger does not balance: {$sum} != {$this->fundedKobo}");
        }
    }

    public function hasReference(string $reference): bool
    {
        return isset($this->transactions[$reference]);
    }

    public function callsTo(string $method): int
    {
        return count(array_filter($this->calls, fn ($c) => $c['method'] === $method));
    }

    // ── contract ─────────────────────────────────────────────────────────────

    public function createAccount(string $firstName, string $lastName, ?string $email = null, ?string $phone = null): BaasAccount
    {
        $this->calls[] = ['method' => __FUNCTION__, 'args' => func_get_args()];

        $number = (string) $this->nextAccount++;
        $name = trim("$firstName $lastName");
        $this->accounts[$number] = ['name' => $name, 'kobo' => 0, 'active' => true];

        return new BaasAccount($number, $name, config('baas.rex_bank_name'));
    }

    public function balance(string $accountNumber): string
    {
        $this->calls[] = ['method' => __FUNCTION__, 'args' => func_get_args()];
        $this->requireAccount($accountNumber);

        return $this->money($this->accounts[$accountNumber]['kobo']);
    }

    public function masterBalance(): string
    {
        return $this->money($this->masterKobo);
    }

    public function accountInfo(string $accountNumber): array
    {
        $this->calls[] = ['method' => __FUNCTION__, 'args' => func_get_args()];

        if (! isset($this->accounts[$accountNumber])) {
            throw new BaasRejectedException('Account not found.', 'ACCOUNT_NOT_FOUND');
        }

        return [
            'account_number' => $accountNumber,
            'account_name' => $this->accounts[$accountNumber]['name'],
            'status' => $this->accounts[$accountNumber]['active'] ? 'active' : 'inactive',
        ];
    }

    public function credit(string $accountNumber, string $amount, string $reference, ?string $narration = null): BaasMovement
    {
        return $this->money_call(__FUNCTION__, "credit|$accountNumber|$amount", $reference, function () use ($accountNumber, $amount) {
            $this->requireAccount($accountNumber);
            $k = $this->kobo($amount);
            if ($this->masterKobo < $k) {
                throw new BaasRejectedException('Insufficient master account balance.', 'INSUFFICIENT_MASTER_BALANCE');
            }
            $this->masterKobo -= $k;
            $this->accounts[$accountNumber]['kobo'] += $k;

            return $this->accounts[$accountNumber]['kobo'];
        }, $accountNumber);
    }

    public function debit(string $accountNumber, string $amount, string $reference, ?string $narration = null): BaasMovement
    {
        return $this->money_call(__FUNCTION__, "debit|$accountNumber|$amount", $reference, function () use ($accountNumber, $amount) {
            $this->requireAccount($accountNumber);
            $k = $this->kobo($amount);
            if ($this->accounts[$accountNumber]['kobo'] < $k) {
                throw new BaasRejectedException('Insufficient virtual account balance.', 'INSUFFICIENT_BALANCE');
            }
            $this->accounts[$accountNumber]['kobo'] -= $k;
            $this->masterKobo += $k;

            return $this->accounts[$accountNumber]['kobo'];
        }, $accountNumber);
    }

    public function internalTransfer(string $from, string $to, string $amount, string $reference, string $narration): BaasMovement
    {
        return $this->money_call(__FUNCTION__, "internal|$from|$to|$amount", $reference, function () use ($from, $to, $amount) {
            if ($from === $to) {
                throw new BaasRejectedException('Source and beneficiary account cannot be the same.', 'INVALID_TRANSFER');
            }
            $this->requireAccount($from, 'SOURCE_ACCOUNT_NOT_FOUND');
            $this->requireAccount($to, 'BENEFICIARY_ACCOUNT_NOT_FOUND');
            $k = $this->kobo($amount);
            if ($this->accounts[$from]['kobo'] < $k) {
                throw new BaasRejectedException('Insufficient source account balance.', 'INSUFFICIENT_BALANCE');
            }
            $this->accounts[$from]['kobo'] -= $k;
            $this->accounts[$to]['kobo'] += $k;

            return $this->accounts[$from]['kobo'];
        }, $from);
    }

    public function interbankTransfer(
        string $from,
        string $beneficiaryAccount,
        string $beneficiaryBankCode,
        string $beneficiaryName,
        string $amount,
        string $reference,
        string $narration,
    ): BaasMovement {
        return $this->money_call(__FUNCTION__, "interbank|$from|$beneficiaryBankCode|$beneficiaryAccount|$amount", $reference, function () use ($from, $amount) {
            $this->requireAccount($from, 'SOURCE_ACCOUNT_NOT_FOUND');
            $k = $this->kobo($amount);
            if ($this->accounts[$from]['kobo'] < $k) {
                throw new BaasRejectedException('Insufficient source account balance.', 'INSUFFICIENT_BALANCE');
            }
            $this->accounts[$from]['kobo'] -= $k;
            $this->externalKobo += $k;

            return $this->accounts[$from]['kobo'];
        }, $from);
    }

    public function transactionStatus(string $reference): ?BaasMovement
    {
        $this->calls[] = ['method' => __FUNCTION__, 'args' => func_get_args()];

        return $this->transactions[$reference]['movement'] ?? null;
    }

    public function nameEnquiry(string $accountNumber, ?string $bankCode = null): array
    {
        $this->calls[] = ['method' => __FUNCTION__, 'args' => func_get_args()];

        if (isset($this->accounts[$accountNumber])) {
            return ['account_number' => $accountNumber, 'account_name' => $this->accounts[$accountNumber]['name'], 'bank_name' => config('baas.rex_bank_name')];
        }

        return ['account_number' => $accountNumber, 'account_name' => 'EXTERNAL ' . $accountNumber, 'bank_name' => 'Other Bank'];
    }

    public function banks(): array
    {
        return [['code' => '058', 'name' => 'GTBank'], ['code' => '044', 'name' => 'Access Bank']];
    }

    // ── internals ────────────────────────────────────────────────────────────

    private function money_call(string $method, string $fingerprint, string $reference, \Closure $apply, string $balanceOf): BaasMovement
    {
        $this->calls[] = ['method' => $method, 'args' => [$fingerprint, $reference]];

        if ($this->dropRequest) {
            $this->dropRequest = false;
            throw new BaasUnknownOutcomeException('Could not reach BaaS.', 'NO_ANSWER');
        }

        if ($this->rejectCode !== null) {
            $code = $this->rejectCode;
            $this->rejectCode = null;
            throw new BaasRejectedException("BaaS refused: {$code}", $code);
        }

        if (isset($this->transactions[$reference])) {
            $prior = $this->transactions[$reference];
            if ($prior['fingerprint'] !== $fingerprint) {
                throw new BaasRejectedException('A transaction with this reference already exists.', 'DUPLICATE_REFERENCE');
            }

            return $prior['movement'];
        }

        $after = $apply();
        $movement = new BaasMovement($reference, BaasMovement::SUCCEEDED, $this->money($after), 'FAKE-' . $reference);
        $this->transactions[$reference] = ['movement' => $movement, 'fingerprint' => $fingerprint];

        if ($this->dropResponse) {
            $this->dropResponse = false;
            throw new BaasUnknownOutcomeException('Lost the answer from BaaS.', 'NO_ANSWER');
        }

        return $movement;
    }

    private function requireAccount(string $number, string $code = 'ACCOUNT_NOT_FOUND'): void
    {
        if (! isset($this->accounts[$number])) {
            throw new BaasRejectedException('Virtual account not found.', $code);
        }
    }

    private function kobo(string $amount): int
    {
        if (! is_numeric($amount) || (float) $amount < 0) {
            throw new BaasException("Bad amount {$amount}", 'BAD_AMOUNT');
        }

        return (int) round(((float) $amount) * 100);
    }

    private function money(int $kobo): string
    {
        return number_format($kobo / 100, 2, '.', '');
    }
}
