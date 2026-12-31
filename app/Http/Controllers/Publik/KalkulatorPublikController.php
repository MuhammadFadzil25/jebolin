<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class KalkulatorPublikController extends Controller
{
    public function index(): View
    {
        return view('publik.kalkulator-skd-skb', [
            'riset2024' => config('jebolin.riset_bkn_2024', []),
            'passingGradeCpns' => config('jebolin.passing_grade.cpns', []),
        ]);
    }
}
