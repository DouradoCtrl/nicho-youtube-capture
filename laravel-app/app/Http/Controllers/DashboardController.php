<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $qPt = $request->query('qPt');
        $qEn = $request->query('qEn');

        return view('pages.dashboard', [
            'nicheId' => null,
            'initialQueryPt' => is_string($qPt) ? trim($qPt) : '',
            'initialQueryEn' => is_string($qEn) ? trim($qEn) : '',
        ]);
    }
}
