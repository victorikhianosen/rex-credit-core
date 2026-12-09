@extends('layouts.email')

@section('title', $mailable->subject ?? 'Rex Card Update')

@section('body')
@php
    $borrower = $borrower;
    $event    = $event;
    $data     = $data;
    $request  = $data['request'] ?? null;
    $card     = $data['card'] ?? null;
    $name     = trim($borrower->first_name . ' ' . $borrower->last_name);
@endphp

<p>Dear {{ $name }},</p>

@if ($event === 'requested')
    <p>We have received your request for a new Rex Debit Card. Our team is reviewing it and will process it shortly.</p>
    @include('emails.partials.info_box', ['rows' => [
        ['label' => 'Card Type',   'value' => $request?->card_type ?? 'PHYSICAL'],
        ['label' => 'Request Date', 'value' => now()->format('M jS, Y')],
        ['label' => 'Issuance Fee', 'value' => '₦' . number_format($request?->issuance_fee ?? 1000, 2)],
        ['label' => 'Status',      'value' => 'Pending'],
    ]])
    <p>You will be notified once your card is approved and ready for dispatch.</p>

@elseif ($event === 'approved')
    <p>Great news! Your Rex Debit Card request has been approved. Your card is being prepared and will be dispatched to you soon.</p>
    @include('emails.partials.info_box', ['rows' => [
        ['label' => 'Card Type',    'value' => $request?->card_type ?? 'PHYSICAL'],
        ['label' => 'Name on Card', 'value' => $card?->name_on_card ?? $name],
        ['label' => 'Masked PAN',   'value' => $card?->masked_pan ?? '—'],
        ['label' => 'Status',       'value' => 'Approved'],
    ]])
    <p>Once your card arrives, open the Rex app to activate it by setting your preferred PIN.</p>

@elseif ($event === 'dispatched')
    <p>Your Rex Debit Card is on its way to you! Please ensure someone is available at your delivery address to receive it.</p>
    @include('emails.partials.info_box', ['rows' => [
        ['label' => 'Card Type',      'value' => $request?->card_type ?? 'PHYSICAL'],
        ['label' => 'Delivery Address', 'value' => $request?->address ?? '—'],
        ['label' => 'Status',         'value' => 'Dispatched'],
    ]])
    <p>You can track your card delivery in the Rex app under <strong>Cards → Track Card</strong>.</p>

@elseif ($event === 'delivered')
    <p>Your Rex Debit Card has been delivered. To start using it, you need to activate it in the Rex app.</p>
    <p><strong>How to activate:</strong></p>
    <ol style="padding-left:20px;line-height:1.8;">
        <li>Open the Rex app and go to <strong>Cards</strong>.</li>
        <li>Tap <strong>Activate Card</strong>.</li>
        <li>Enter the OTP sent to this email.</li>
        <li>Set your preferred 4-digit PIN.</li>
    </ol>
    <p>Your card is ready to use at ATMs, POS terminals, and online once activated.</p>

@elseif ($event === 'rejected')
    <p>Unfortunately, your Rex Debit Card request has been declined.</p>
    @include('emails.partials.info_box', ['rows' => [
        ['label' => 'Reason',  'value' => $data['reason'] ?? 'Please contact support for details.'],
        ['label' => 'Refund',  'value' => 'Your issuance fee of ₦' . number_format($request?->issuance_fee ?? 1000, 2) . ' has been refunded to your account.'],
    ]])
    <p>If you believe this is an error, please contact us at <a href="mailto:support@rexafrica.com">support@rexafrica.com</a> or call 0702 502 7000.</p>

@elseif ($event === 'activated')
    <p>Your Rex Debit Card is now <strong>active</strong> and ready to use!</p>
    @include('emails.partials.info_box', ['rows' => [
        ['label' => 'Card',         'value' => $card?->masked_pan ?? '—'],
        ['label' => 'Activated On', 'value' => now()->format('M jS, Y H:i')],
    ]])
    <p>You can use your card at any ATM, POS terminal, or for online payments.</p>
    <p>If you did not activate this card, please contact us immediately.</p>

@elseif ($event === 'frozen')
    <p>Your Rex Debit Card ending in <strong>{{ substr($card?->masked_pan ?? '****', -4) }}</strong> has been <strong>frozen</strong>. No transactions can be processed on this card while it is frozen.</p>
    <p>To unfreeze your card, open the Rex app and go to <strong>Cards → Unfreeze Card</strong>.</p>
    <p>If you did not request this, please contact us immediately.</p>

@elseif ($event === 'unfrozen')
    <p>Your Rex Debit Card ending in <strong>{{ substr($card?->masked_pan ?? '****', -4) }}</strong> has been <strong>unfrozen</strong> and is now active again.</p>
    <p>If you did not request this, please contact us immediately.</p>

@elseif ($event === 'blocked')
    <p>Your Rex Debit Card ending in <strong>{{ substr($card?->masked_pan ?? '****', -4) }}</strong> has been <strong>permanently blocked</strong>.</p>
    <p>To get a replacement card, open the Rex app and go to <strong>Cards → Request Replacement</strong>.</p>
    <p>If you did not request this action, please call us immediately on 0702 502 7000.</p>

@elseif ($event === 'pin_otp')
    <p>You requested a PIN change for your Rex Debit Card. Use the code below to proceed:</p>
    <div class="code-box">{{ $data['otp'] ?? '' }}</div>
    <p>This code expires in <strong>10 minutes</strong>. Do not share it with anyone.</p>
    <p>If you did not request a PIN change, please contact us immediately.</p>

@else
    <p>There has been an update to your Rex Debit Card. Please open the Rex app for details.</p>
@endif

<p>For support, contact us at <a href="mailto:support@rexafrica.com">support@rexafrica.com</a> or call <strong>0702 502 7000</strong>.</p>
@endsection
