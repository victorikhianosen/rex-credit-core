<?php

namespace App\Http\Controllers;

use App\Models\State;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    public function getStates($code) {
        $states = State::where("country_code", $code)->get();
        return response()->json($states);
    }
}
