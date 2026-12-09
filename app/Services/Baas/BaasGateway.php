<?php

namespace App\Services\Baas;

use App\Services\Baas\Exceptions\BaasException;
use App\Services\Baas\Exceptions\BaasRejectedException;
use App\Services\Baas\Exceptions\BaasUnknownOutcomeException;

/**
 * The only way RexCredit touches real money or creates an account.
 *
 * Amounts are decimal strings ("1500.00"), never floats. Every money method takes
 * a caller-chosen unique reference; BaaS refuses a repeat, which is what makes a
 * retry safe. A repeat of a reference that already succeeded returns that result
 * rather than failing.
 *
 * Money methods throw BaasRejectedException when BaaS definitely did not move
 * money, and BaasUnknownOutcomeException when it may have.
 */
interface BaasGateway
{
    /** @throws BaasRejectedException DUPLICATE_EMAIL | DUPLICATE_PHONE | VIRTUAL_ACCOUNT_LIMIT_REACHED | ... */
    public function createAccount(string $firstName, string $lastName, ?string $email = null, ?string $phone = null): BaasAccount;

    /** Wallet balance of one customer account, as a decimal string. */
    public function balance(string $accountNumber): string;

    /**
     * Looks up a RexCredit-hosted virtual account before an internal transfer —
     * GET /services/virtual-account/{accountNo}/info. Not for other banks' accounts;
     * use nameEnquiry() for those.
     *
     * @return array{account_number:string, account_name:string, status:?string}
     */
    public function accountInfo(string $accountNumber): array;

    /**
     * RexCredit's own master account balance at rexbank.
     *
     * @throws BaasException when the BaaS API does not expose it to API keys yet
     */
    public function masterBalance(): string;

    /** Master -> customer account (loan disbursement, interest paid). */
    public function credit(string $accountNumber, string $amount, string $reference, ?string $narration = null): BaasMovement;

    /** Customer account -> master (loan repayment, fees). */
    public function debit(string $accountNumber, string $amount, string $reference, ?string $narration = null): BaasMovement;

    /** Customer account -> customer account, both under RexCredit. */
    public function internalTransfer(string $from, string $to, string $amount, string $reference, string $narration): BaasMovement;

    /** Customer account -> an account at another bank. */
    public function interbankTransfer(
        string $from,
        string $beneficiaryAccount,
        string $beneficiaryBankCode,
        string $beneficiaryName,
        string $amount,
        string $reference,
        string $narration,
    ): BaasMovement;

    /** What BaaS recorded for a reference, or null if it has no such transaction. */
    public function transactionStatus(string $reference): ?BaasMovement;

    /** @return array{account_number:string, account_name:string, bank_name:?string} */
    public function nameEnquiry(string $accountNumber, ?string $bankCode = null): array;

    /** @return array<int, array{code:string, name:string}> */
    public function banks(): array;
}
