<?php

namespace App\Http\Controllers;

use App\Models\Niche;
use Illuminate\Contracts\View\View;

class NicheController extends Controller
{
    public function index(): View
    {
        return view('pages.niches.index');
    }

    public function show(Niche $niche): View
    {
        return view('pages.dashboard', [
            'nicheId' => $niche->id,
        ]);
    }
}
