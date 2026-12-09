<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Forum;
use App\Models\Post;
use App\Models\PostVote;
use App\Services\NotificationService;
use App\Services\PostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(
        private PostService $postService,
        private NotificationService $notificationService,
    ) {}

    public function create(int $id): View
    {
        $forum = Forum::findOrFail($id);

        return view('posts.create', compact('forum'));
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'title'   => 'required|string|max:200',
            'content' => 'required|string',
        ]);

        $post = $this->postService->create([
            'forum_id' => $id,
            'user_id'  => (int) session('auth_user.id'),
            'title'    => $request->input('title'),
            'content'  => $request->input('content'),
        ]);

        $post->load(['user', 'forum']);
        $this->notificationService->notifyPost($post);

        return redirect()->route('posts.show', ['forumId' => $id, 'postId' => $post->id]);
    }

    public function show(int $forumId, int $postId): View
    {
        $authId = (int) session('auth_user.id');

        $post = Post::with(['user', 'forum'])->findOrFail($postId);

        $comments = Comment::where('post_id', $postId)
            ->with('user')
            ->orderBy('created_at', 'asc')
            ->paginate(20);

        $userVote = PostVote::where(['post_id' => $postId, 'user_id' => $authId])
            ->value('vote_type');

        return view('posts.show', compact('post', 'comments', 'userVote'));
    }
}
