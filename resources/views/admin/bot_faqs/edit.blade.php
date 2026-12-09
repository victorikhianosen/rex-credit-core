@extends('layouts.admin')

@section('page-title')
Edit Bot FAQ
@endsection

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h2>Edit Bot FAQ <small>Update an approved bot answer</small></h2>
    </section>

    <section class="content">
        @include('admin.bot_faqs.form', [
            'action' => route('admin.bot-faqs.update', $faq),
            'method' => 'PUT',
            'buttonText' => 'Update FAQ',
        ])
    </section>
</div>
@endsection
