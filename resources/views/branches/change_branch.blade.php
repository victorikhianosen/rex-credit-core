@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')

<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>

@endpush


@section('content')
@php
$activeBranch = activeBranch();
@endphp
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include("partials.admin_search")


    <div class="container-fluid searchBar">
        <section class="content">
            <div class="box box-info">
                <div class="box-body">
                    <p>If you have multiple branches in your account, you can use this page to select another branch. Then, you can operate the below selected branch and perform all functions such as adding/editing loans, repayments, savings, expenses, payroll, view reports...</p>
                    <div class="row margin">
                        <label for="inputBranchId" class="col-sm-3 text-right">
                            <h4><b>Current Branch:</b></h4>
                        </label>
                        <div class="col-sm-9 text-green">
                            <h4><b>{{$activeBranch->branch_name}}</b></h4>
                        </div>
                    </div>
                    <hr>
                    <div class="row margin">
                        <label for="inputBranchId" class="col-sm-3 text-right">
                            <h4><b>Change Branch To:</b></h4>
                        </label>
                        @if($branches->count() > 1)
                        <form action="/change-branch" class="col-sm-9" method="GET">
                            <select name="branch" id="" class="form-select" style="height: 40px; width : 100%">
                                <option value="{{$activeBranch->id}}">{{$activeBranch->branch_name}}</option>
                                @foreach($branches as $bran)
                                @if($bran->id != $activeBranch->id)
                                <option value="{{$bran->id}}">{{$bran->branch_name}}</option>
                                @endif
                                @endforeach
                            </select>
                            <div class="my-3" style="margin-top: 5px;">
                                <button type="submit" class="btn btn-primary">Change branch</button>
                                <b><a href="/admin/view_branches">Click here to add branches.</a></b>
                            </div>
                        </form>
                        @else
                        <div class="col-sm-9">
                            <h4>You have no other branches. <b><a href="/admin/view_branches">Click here to add branches.</a></b></h4>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>


@endsection