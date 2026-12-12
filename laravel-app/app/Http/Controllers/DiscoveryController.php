<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class DiscoveryController extends Controller
{
    public function index(): View
    {
        return view('pages.discover.index');
    }
}
