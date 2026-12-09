<?php

namespace App\Http\Controllers;

use App\Models\Forum;
use App\Services\ForumService;
use App\Services\PostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumController extends Controller
{
    public function __construct(
        private ForumService $forumService,
        private PostService $postService,
    ) {}

    public function index(): View
    {
        $forums = $this->forumService->list();

        return view('forums.index', compact('forums'));
    }

    public function show(int $id): View
    {
        $forum = Forum::findOrFail($id);
        $sort  = request()->query('sort', 'newest');
        $posts = $this->postService->listForForum($id, $sort, request()->get('page', 1));

        return view('forums.show', compact('forum', 'posts', 'sort'));
    }

    /** Admin only — enforced via route middleware */
    public function create(): View
    {
        return view('forums.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'title'       => 'required|string|max:150',
            'description' => 'nullable|string',
        ]);

        $this->forumService->create($request->only('title', 'description'));

        session()->flash('success', 'Forum created successfully.');

        return redirect()->route('forums.index');
    }

    /** Admin only — enforced via route middleware */
    public function edit(int $id): View
    {
        $forum = Forum::findOrFail($id);

        return view('forums.edit', compact('forum'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'title'       => 'required|string|max:150',
            'description' => 'nullable|string',
        ]);

        $this->forumService->update($id, $request->only('title', 'description'));

        session()->flash('success', 'Forum updated successfully.');

        return redirect()->route('forums.index');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->forumService->delete($id);

        session()->flash('success', 'Forum deleted successfully.');

        return redirect()->route('forums.index');
    }
}
