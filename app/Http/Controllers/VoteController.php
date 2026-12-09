<?php

namespace App\Http\Controllers;

use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function __construct(private PostService $postService) {}

    public function store(Request $request, int $forumId, int $postId): JsonResponse
    {
        $authId = (int) session('auth_user.id');

        if (!$authId) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $voteType = $request->input('vote_type');
        if (!in_array($voteType, ['up', 'down'])) {
            return response()->json(['error' => 'Invalid vote type. Must be up or down.'], 422);
        }

        try {
            $result = $this->postService->vote($postId, $authId, $voteType);
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Vote failed: ' . $e->getMessage()], 500);
        }
    }
}
