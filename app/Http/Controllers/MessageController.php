<?php

namespace App\Http\Controllers;

use App\Services\MessageService;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(private MessageService $messageService) {}

    public function store(Request $request)
    {
        $authId   = (int) session('auth_user.id');
        $authName = session('auth_user.name');

        if (!$authId) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'conversation_id' => 'required|integer|exists:conversations,id',
            'message' => 'required|string|max:2000',
        ]);

        try {
            $message = $this->messageService->send(
                (int) $request->input('conversation_id'),
                $authId,
                $request->input('message')
            );
            return response()->json([
                'id'         => $message->id,
                'sender_id'  => $message->sender_id,
                'sender_name'=> $authName,
                'message'    => $message->message,
                'created_at' => $message->created_at?->format('H:i'),
            ]);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json(['error' => 'Forbidden'], 403);
        }
    }

    public function poll(Request $request, int $conversationId)
    {
        $authId = (int) session('auth_user.id');

        if (!$authId) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $lastId = (int) $request->query('last_id', 0);

        try {
            $data = $this->messageService->getNewMessages($conversationId, $lastId, $authId);
            $this->messageService->markRead($conversationId, $authId);
            return response()->json($data);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json(['error' => 'Forbidden'], 403);
        }
    }
}
