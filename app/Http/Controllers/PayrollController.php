<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PayrollController extends Controller
{

    function view_payroll_branch()
    {

        return view('payroll.view_payroll_branch');
    }

    function view_staff_payroll()
    {

        return view('payroll.view_staff_payroll');
    }
    

    function select_staff()
    {

        return view('payroll.select_staff');
    }
    

    function add_payroll()
    {

        return view('payroll.add_payroll');
    }

    function payroll_report()
    {

        return view('payroll.payroll_report');
    }
}
