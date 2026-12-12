<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use Illuminate\Contracts\View\View;

class CompetitorController extends Controller
{
    public function index(): View
    {
        return view('pages.competitors.index');
    }

    public function show(Channel $channel): View
    {
        return view('pages.competitors.show', [
            'channel' => $channel,
        ]);
    }
}
