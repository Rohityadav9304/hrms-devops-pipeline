<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    private function scopedQuery(): Builder
    {
        $role = session('auth_user.role');
        $query = Announcement::query();

        if ($role === 'employee') {
            $query->where('is_active', true)
                  ->whereIn('visibility', ['All', 'Employee Only']);
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $typeFilter = $request->type;

        $announcements = $this->scopedQuery()
            ->when($typeFilter, fn($q) => $q->where('type', $typeFilter))
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get();

        return view('announcements.index', compact('announcements', 'typeFilter'));
    }

    public function create(): View
    {
        return view('announcements.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'content'     => 'required|string',
            'type'        => 'required|in:Announcement,Event,Notice',
            'visibility'  => 'required|in:All,Admin Only,Employee Only',
            'is_active'   => 'boolean',
            'is_pinned'   => 'boolean',
            'expiry_date' => 'nullable|date',
        ]);

        Announcement::create([
            'title'       => $request->title,
            'content'     => $request->content,
            'type'        => $request->type,
            'visibility'  => $request->visibility,
            'created_by'  => session('auth_user.id'),
            'is_active'   => $request->boolean('is_active'),
            'is_pinned'   => $request->boolean('is_pinned'),
            'expiry_date' => $request->input('expiry_date'),
        ]);

        session()->flash('success', 'Announcement created successfully.');

        return redirect()->route('announcements.index');
    }

    public function show(int $id): View
    {
        $announcement = Announcement::findOrFail($id);

        if (session('auth_user.role') === 'employee' && $announcement->visibility === 'Admin Only') {
            abort(403);
        }

        return view('announcements.show', compact('announcement'));
    }

    public function edit(int $id): View
    {
        $announcement = Announcement::findOrFail($id);

        return view('announcements.edit', compact('announcement'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'content'     => 'required|string',
            'type'        => 'required|in:Announcement,Event,Notice',
            'visibility'  => 'required|in:All,Admin Only,Employee Only',
            'is_active'   => 'boolean',
            'is_pinned'   => 'boolean',
            'expiry_date' => 'nullable|date',
        ]);

        $announcement = Announcement::findOrFail($id);

        $announcement->update([
            'title'       => $request->title,
            'content'     => $request->content,
            'type'        => $request->type,
            'visibility'  => $request->visibility,
            'is_active'   => $request->boolean('is_active'),
            'is_pinned'   => $request->boolean('is_pinned'),
            'expiry_date' => $request->input('expiry_date'),
        ]);

        session()->flash('success', 'Announcement updated successfully.');

        return redirect()->route('announcements.index');
    }

    public function destroy(int $id): RedirectResponse
    {
        $announcement = Announcement::findOrFail($id);
        $announcement->delete();

        session()->flash('success', 'Announcement deleted successfully.');

        return redirect()->route('announcements.index');
    }

    public function toggleActive(int $id): RedirectResponse
    {
        $announcement = Announcement::findOrFail($id);
        $announcement->is_active = !$announcement->is_active;
        $announcement->save();

        session()->flash('success', 'Announcement status updated.');

        return redirect()->back();
    }

    public function togglePin(int $id): RedirectResponse
    {
        $announcement = Announcement::findOrFail($id);
        $announcement->is_pinned = !$announcement->is_pinned;
        $announcement->save();

        session()->flash('success', 'Announcement pin status updated.');

        return redirect()->back();
    }
}
