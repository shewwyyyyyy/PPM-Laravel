<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MessageController extends Controller
{
    public function index(Request $request, Conversation $conversation)
    {
        $messages = $conversation->messages()->with(['sender','reads'])->orderByDesc('sent_at')->limit(50)->get()->reverse()->values();
        return response()->json($messages);
    }

    public function store(Request $request, Conversation $conversation)
    {
        $data = $request->validate([
            'sender_id' => 'required|exists:users,id',
            'content' => 'required_without:file|string|nullable',
            'file' => 'nullable|file|max:10240'
        ]);

        $participant = $conversation->participants()->where('user_id', $data['sender_id'])->first();
        if (!$participant) {
            return response()->json(['message' => 'Sender not participant'], 403);
        }

        $attachmentMeta = [
            'attachment_url' => null,
            'attachment_type' => null,
            'attachment_name' => null,
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('conversation_attachments/'.$conversation->id, 'public');
            $mime = $file->getMimeType();
            $attachmentMeta = [
                'attachment_url' => Storage::disk('public')->url($path),
                'attachment_type' => str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'audio/') ? 'audio' : 'document'),
                'attachment_name' => $file->getClientOriginalName(),
            ];
            if (!$data['content']) {
                $data['content'] = match($attachmentMeta['attachment_type']) {
                    'image' => 'Shared a photo',
                    'audio' => 'Shared an audio message',
                    default => 'Shared a file: '.$attachmentMeta['attachment_name'],
                };
            }
        }

        $senderName = $participant->user->name ?? 'Unknown';

        $message = $conversation->messages()->create(array_merge([
            'sender_id' => $data['sender_id'],
            'content' => $data['content'],
            'sender_name' => $senderName,
            'status' => 'sent',
            'sent_at' => now(),
        ], $attachmentMeta));

        // Update last message + unread for others
        $conversation->update([
            'last_message' => [
                'content' => $message->content,
                'sender_id' => $message->sender_id,
                'sender_name' => $message->sender_name,
                'timestamp' => $message->sent_at?->toIso8601String(),
            ],
            'updated_at' => now(),
        ]);

        $conversation->participants()->where('user_id', '!=', $message->sender_id)
            ->increment('unread_count');

        return response()->json($message, Response::HTTP_CREATED);
    }
}