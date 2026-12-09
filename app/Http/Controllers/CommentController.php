<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Services\NotificationService;
use App\Services\PostService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(
        private PostService $postService,
        private NotificationService $notificationService,
    ) {}

    public function store(Request $request, int $forumId, int $postId): RedirectResponse
    {
        $request->validate([
            'content' => 'required|string|max:5000',
        ]);

        $comment = Comment::create([
            'post_id' => $postId,
            'user_id' => (int) session('auth_user.id'),
            'content' => $request->input('content'),
        ]);

        $comment->load(['user', 'post']);
        $this->notificationService->notifyComment($comment);

        return redirect()->route('posts.show', ['forumId' => $forumId, 'postId' => $postId]);
    }

    public function markBestAnswer(Request $request, int $forumId, int $postId, int $commentId): RedirectResponse
    {
        try {
            $this->postService->setBestAnswer($commentId, (int) session('auth_user.id'));
        } catch (AuthorizationException) {
            abort(403);
        }

        session()->flash('success', 'Best answer marked successfully.');

        return redirect()->route('posts.show', ['forumId' => $forumId, 'postId' => $postId]);
    }
}
