<?php

namespace App\Http\Controllers;

use App\Models\ConversationParticipant;
use App\Services\ConversationService;
use App\Services\MessageService;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function __construct(
        private ConversationService $conversationService,
        private MessageService $messageService,
    ) {}

    public function store(Request $request)
    {
        $authId = (int) session('auth_user.id');

        if (!$authId) {
            return redirect()->route('login')->with('error', 'Session expired. Please log in again.');
        }

        $type = $request->input('type', 'private');

        if ($type === 'group') {
            $conversation = $this->conversationService->createGroup($request->all(), $authId);
        } else {
            $otherId = (int) $request->input('other_id'); // matches form field name="other_id"
            if (!$otherId) {
                return back()->withErrors(['other_id' => 'Please select a user.'])->withInput();
            }
            $conversation = $this->conversationService->findOrCreatePrivate($authId, $otherId);
        }

        return redirect()->route('chat.index')->with('active_conversation', $conversation->id);
    }

    public function addParticipant(Request $request, int $id)
    {
        // Admin only (enforced by route middleware)
        $request->validate(['user_id' => 'required|integer|exists:users,id']);
        ConversationParticipant::firstOrCreate([
            'conversation_id' => $id,
            'user_id' => $request->input('user_id'),
        ]);
        return back()->with('success', 'Participant added.');
    }

    public function removeParticipant(int $id, int $userId)
    {
        // Admin only (enforced by route middleware)
        ConversationParticipant::where(['conversation_id' => $id, 'user_id' => $userId])->delete();
        return back()->with('success', 'Participant removed.');
    }

    public function show(int $id)
    {
        $authId = (int) session('auth_user.id');

        if (!$authId) {
            return redirect()->route('login')->with('error', 'Session expired. Please log in again.');
        }

        // Check if user is a participant
        $isParticipant = ConversationParticipant::where([
            'conversation_id' => $id,
            'user_id'         => $authId,
        ])->exists();

        if (!$isParticipant) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        // Mark messages as read
        $this->messageService->markRead($id, $authId);

        // Return conversation data as JSON (for AJAX)
        return response()->json(['success' => true, 'conversation_id' => $id]);
    }
}
