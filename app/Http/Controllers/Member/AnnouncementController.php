<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->published()
            ->with('creator:id,name')
            ->orderByDesc('published_at')
            ->paginate(10);

        return view('member.pengumuman.index', [
            'announcements' => $announcements,
        ]);
    }

    public function show(Announcement $announcement): View
    {
        abort_if($announcement->status !== Announcement::STATUS_PUBLISHED, 404);

        $announcement->load('creator:id,name');

        return view('member.pengumuman.show', [
            'announcement' => $announcement,
        ]);
    }
}
