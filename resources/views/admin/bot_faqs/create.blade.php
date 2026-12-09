@extends('layouts.admin')

@section('page-title')
Create Bot FAQ
@endsection

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h2>Create Bot FAQ <small>Add an approved bot answer</small></h2>
    </section>

    <section class="content">
        @include('admin.bot_faqs.form', [
            'action' => route('admin.bot-faqs.store'),
            'method' => 'POST',
            'buttonText' => 'Save FAQ',
        ])
    </section>
</div>
@endsection
