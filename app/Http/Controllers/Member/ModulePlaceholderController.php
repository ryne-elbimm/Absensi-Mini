<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    public function show(Request $request, string $title, string $subtitle, string $phase): View
    {
        return view('member.placeholder', [
            'user' => $request->user(),
            'title' => $title,
            'subtitle' => $subtitle,
            'phase' => $phase,
        ]);
    }
}
