<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Post;
use App\Models\PostVote;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostService
{
    /**
     * Create a new post.
     *
     * @throws ValidationException
     */
    public function create(array $data): Post
    {
        if (empty($data['forum_id'])) {
            throw ValidationException::withMessages(['forum_id' => 'The forum_id field is required.']);
        }

        if (empty($data['title'])) {
            throw ValidationException::withMessages(['title' => 'The title field is required.']);
        }

        if (strlen($data['title']) > 200) {
            throw ValidationException::withMessages(['title' => 'The title may not be greater than 200 characters.']);
        }

        if (empty($data['content'])) {
            throw ValidationException::withMessages(['content' => 'The content field is required.']);
        }

        return Post::create([
            'forum_id' => $data['forum_id'],
            'user_id'  => $data['user_id'] ?? null,
            'title'    => $data['title'],
            'content'  => $data['content'],
        ]);
    }

    /**
     * List posts for a forum with sorting and pagination.
     */
    public function listForForum(int $forumId, string $sort = 'newest', int $page = 1): LengthAwarePaginator
    {
        $query = Post::where('forum_id', $forumId)
            ->withCount('comments')
            ->with('user');

        if ($sort === 'popular') {
            // Subquery-based vote score ordering compatible with SQLite
            $query->orderByRaw('(
                SELECT COUNT(*) FROM post_votes WHERE post_votes.post_id = posts.id AND post_votes.vote_type = \'up\'
            ) - (
                SELECT COUNT(*) FROM post_votes WHERE post_votes.post_id = posts.id AND post_votes.vote_type = \'down\'
            ) DESC');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query->paginate(15, ['*'], 'page', $page);
    }

    /**
     * Cast, change, or toggle a vote on a post.
     *
     * @return array{score: int, user_vote: string|null}
     */
    public function vote(int $postId, int $userId, string $voteType): array
    {
        $existing = PostVote::where(['post_id' => $postId, 'user_id' => $userId])->first();

        if ($existing) {
            if ($existing->vote_type === $voteType) {
                // Same vote — toggle off
                $existing->delete();
                $userVote = null;
            } else {
                // Different vote — update
                $existing->update(['vote_type' => $voteType]);
                $userVote = $voteType;
            }
        } else {
            PostVote::create([
                'post_id'   => $postId,
                'user_id'   => $userId,
                'vote_type' => $voteType,
            ]);
            $userVote = $voteType;
        }

        $score = Post::findOrFail($postId)->voteScore();

        return ['score' => $score, 'user_vote' => $userVote];
    }

    /**
     * Mark a comment as the best answer for its post.
     *
     * @throws AuthorizationException
     */
    public function setBestAnswer(int $commentId, int $authId): Comment
    {
        $comment = Comment::with('post')->findOrFail($commentId);

        if (
            $authId !== (int) $comment->post->user_id &&
            User::find($authId)?->role !== 'admin'
        ) {
            throw new AuthorizationException('You are not authorized to mark the best answer for this post.');
        }

        DB::transaction(function () use ($comment) {
            Comment::where('post_id', $comment->post_id)->update(['is_best_answer' => false]);
            $comment->update(['is_best_answer' => true]);
            Post::where('id', $comment->post_id)->update(['is_answered' => true]);
        });

        return $comment->fresh();
    }
}
