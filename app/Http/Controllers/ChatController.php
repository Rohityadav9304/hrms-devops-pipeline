<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ConversationService;

class ChatController extends Controller
{
    public function __construct(private ConversationService $conversationService) {}

    public function index()
    {
        $authId = (int) session('auth_user.id');
        $conversations = $this->conversationService->listForUser($authId);
        $users = User::where('id', '!=', $authId)->where('is_active', true)->get();
        return view('chat.index', compact('conversations', 'users'));
    }
}
