<?php

namespace App\Http\Controllers;

use App\Services\MessageService;

class TypingController extends Controller
{
    public function __construct(private MessageService $messageService) {}

    public function store(int $id)
    {
        $authId = (int) session('auth_user.id');
        if ($authId) {
            $this->messageService->recordTyping($id, $authId);
        }
        return response()->noContent();
    }
}
