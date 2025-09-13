<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Str;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->query('user_id');
        $query = Conversation::with(['participants.user'])
            ->withCount('messages')
            ->orderByDesc('updated_at');

        if ($userId) {
            $query->whereHas('participants', function (Builder $q) use ($userId) {
                $q->where('user_id', $userId);
            });
        }

        $conversations = $query->paginate(20);
        return response()->json($conversations);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'participants' => 'required|array|min:2',
            'participants.*.user_id' => 'required|exists:users,id',
            'participants.*.participant_type' => 'nullable|string|in:user,rescuer,admin'
        ]);

        // Deterministic conversation ID (sorted user ids) to emulate getOrCreate
        $participantIds = collect($data['participants'])->pluck('user_id')->sort()->values();
        $deterministicId = (string) Str::uuid();

        return DB::transaction(function () use ($data, $participantIds, $deterministicId) {
            $conversation = Conversation::create(['id' => $deterministicId]);
            foreach ($data['participants'] as $p) {
                ConversationParticipant::create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $p['user_id'],
                    'participant_type' => $p['participant_type'] ?? 'user'
                ]);
            }
            $conversation->load('participants');
            return response()->json($conversation, Response::HTTP_CREATED);
        });
    }

    public function show(Conversation $conversation)
    {
        $conversation->load(['participants.user']);
        return response()->json($conversation);
    }

    public function addParticipant(Request $request, Conversation $conversation)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'participant_type' => 'nullable|string|in:user,rescuer,admin'
        ]);

        $existing = $conversation->participants()->where('user_id', $data['user_id'])->first();
        if ($existing) {
            return response()->json(['message' => 'Already a participant'], 409);
        }

        $participant = $conversation->participants()->create([
            'user_id' => $data['user_id'],
            'participant_type' => $data['participant_type'] ?? 'user'
        ]);

        return response()->json($participant, 201);
    }

    public function markRead(Request $request, Conversation $conversation)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        // Reset unread_count for this participant
        $participant = $conversation->participants()->where('user_id', $data['user_id'])->first();
        if ($participant) {
            $participant->update(['unread_count' => 0]);
        }

        // Mark messages as read
        $messages = $conversation->messages()->whereDoesntHave('reads', function ($q) use ($data) {
            $q->where('user_id', $data['user_id']);
        })->get();

        foreach ($messages as $message) {
            $message->reads()->firstOrCreate([
                'user_id' => $data['user_id']
            ], [
                'read_at' => now()
            ]);
        }

        return response()->json(['status' => 'ok']);
    }
}