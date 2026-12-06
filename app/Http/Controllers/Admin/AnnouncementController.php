<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Http\Requests\Admin\UpdateAnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->with('creator:id,name')
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('admin.announcements.index', [
            'announcements' => $announcements,
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.create');
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $publishNow = $request->boolean('publish_now');

        Announcement::query()->create([
            'title' => trim($request->validated('title')),
            'content' => trim($request->validated('content')),
            'status' => $publishNow ? Announcement::STATUS_PUBLISHED : Announcement::STATUS_DRAFT,
            'published_at' => $publishNow ? now() : null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.pengumuman')
            ->with('success', $publishNow ? 'Pengumuman berhasil diterbitkan.' : 'Pengumuman disimpan sebagai draf.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.edit', [
            'announcement' => $announcement,
        ]);
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update([
            'title' => trim($request->validated('title')),
            'content' => trim($request->validated('content')),
        ]);

        return redirect()
            ->route('admin.pengumuman')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function publish(Announcement $announcement): RedirectResponse
    {
        $announcement->update([
            'status' => Announcement::STATUS_PUBLISHED,
            'published_at' => $announcement->published_at ?? now(),
            'archived_at' => null,
        ]);

        return back()->with('success', 'Pengumuman berhasil diterbitkan.');
    }

    public function archive(Announcement $announcement): RedirectResponse
    {
        $announcement->update([
            'status' => Announcement::STATUS_ARCHIVED,
            'archived_at' => now(),
        ]);

        return back()->with('success', 'Pengumuman berhasil diarsipkan.');
    }
}
