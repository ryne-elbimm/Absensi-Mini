<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    public function show(string $title, string $subtitle, string $phase): View
    {
        return view('admin.placeholder', [
            'title' => $title,
            'subtitle' => $subtitle,
            'phase' => $phase,
        ]);
    }
}
