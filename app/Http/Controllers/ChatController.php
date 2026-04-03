<?php

namespace App\Http\Controllers;

use App\Models\ChatAttachment;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    /**
     * Render chat full page (Inertia).
     */
    public function index()
    {
        return Inertia::render('Chat/Index');
    }

    /**
     * List conversations for the authenticated user.
     */
    public function conversations(Request $request): JsonResponse
    {
        $userId = Auth::id();

        $conversations = ChatConversation::forUser($userId)
            ->withUnreadCount($userId) // Optimized subquery
            ->with(['participants' => function ($q) {
                $q->select('users.id', 'users.name', 'users.role', 'users.photo_path', 'users.department');
            }, 'latestMessage.sender'])
            ->get()
            ->map(function ($conv) use ($userId) {
                $others = $conv->getOtherParticipants($userId)->values();

                if ($conv->type === 'channel') {
                    $name = $conv->name;
                    $avatarInitial = '📢';
                } elseif ($conv->type === 'group') {
                    $name = $conv->name;
                    $avatarInitial = $name[0] ?? 'G';
                } else {
                    $name = $others->first()->name ?? 'Unknown';
                    $avatarInitial = $name[0] ?? '?';
                }

                $hasAdminObserver = $conv->participants
                    ->where('pivot.is_admin_observer', true)
                    ->isNotEmpty();

                return [
                    'id' => $conv->id,
                    'type' => $conv->type,
                    'name' => $name,
                    'avatar_initial' => $avatarInitial,
                    'role' => $others->first()->role ?? '',
                    'department' => $conv->department ?? ($others->first()->department ?? ''),
                    'participants' => $others,
                    'has_admin_observer' => $hasAdminObserver,
                    'participant_count' => $conv->participants->count(),
                    'latest_message' => $conv->latestMessage ? [
                        'body' => $conv->latestMessage->body,
                        'sender_name' => $conv->latestMessage->sender->name ?? '',
                        'created_at' => $conv->latestMessage->created_at->diffForHumans(),
                        'type' => $conv->latestMessage->type,
                    ] : null,
                    'unread_count' => (int) ($conv->unread_count_sub ?? 0),
                    'updated_at' => $conv->latestMessage?->created_at ?? $conv->created_at,
                ];
            })
            ->sortByDesc('updated_at')
            ->values();

        return response()->json($conversations);
    }

    /**
     * Create a new conversation (direct or group).
     */
    public function createConversation(Request $request): JsonResponse
    {
        $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'name' => 'nullable|string|max:100',
        ]);

        $userId = Auth::id();
        $userIds = collect($request->user_ids)->reject(fn($id) => $id == $userId)->values()->all();

        // For direct chat (1-on-1), check if conversation already exists
        if (count($userIds) === 1) {
            $existing = ChatConversation::where('type', 'direct')
                ->forUser($userId)
                ->whereHas('participants', fn($q) => $q->where('user_id', $userIds[0]))
                ->first();

            if ($existing) {
                return response()->json(['id' => $existing->id, 'exists' => true]);
            }
        }

        $type = count($userIds) > 1 ? 'group' : 'direct';

        $conversation = DB::transaction(function () use ($userId, $userIds, $type, $request) {
            $conv = ChatConversation::create([
                'type' => $type,
                'name' => $type === 'group' ? ($request->name ?? 'Group Chat') : null,
                'created_by' => $userId,
            ]);

            // Add all participants including creator
            $allParticipants = array_merge([$userId], $userIds);
            foreach ($allParticipants as $pid) {
                $conv->participants()->attach($pid);
            }

            return $conv;
        });

        return response()->json(['id' => $conversation->id, 'exists' => false], 201);
    }

    /**
     * Paginated messages for a conversation.
     */
    public function messages(Request $request, ChatConversation $conversation): JsonResponse
    {
        // Verify user is participant
        if (!$conversation->participants()->where('user_id', Auth::id())->exists()) {
            abort(403);
        }

        $messages = $conversation->messages()
            ->with(['sender:id,name,role,photo_path', 'attachments'])
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return response()->json($messages);
    }

    /**
     * Send a message (text, file, or mention).
     */
    public function sendMessage(Request $request, ChatConversation $conversation): JsonResponse
    {
        // Verify user is participant
        if (!$conversation->participants()->where('user_id', Auth::id())->exists()) {
            abort(403);
        }

        $request->validate([
            'body' => 'nullable|string|max:5000',
            'type' => 'in:text,file,mention_link',
            'metadata' => 'nullable|array',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:5120|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx',
        ]);

        $hasAttachments = $request->hasFile('attachments');
        $hasBody = !empty($request->body);

        if (!$hasAttachments && !$hasBody) {
            return response()->json(['error' => 'Message body or attachment required.'], 422);
        }

        $message = DB::transaction(function () use ($request, $conversation, $hasAttachments) {
            $msg = ChatMessage::create([
                'chat_conversation_id' => $conversation->id,
                'sender_id' => Auth::id(),
                'body' => $request->body,
                'type' => $request->type ?? 'text',
                'metadata' => $request->metadata,
            ]);

            if ($hasAttachments) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store("chat-attachments/{$conversation->id}", 'public');
                    ChatAttachment::create([
                        'chat_message_id' => $msg->id,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }
                if (!$msg->body) {
                    $msg->update(['type' => 'file']);
                }
            }

            return $msg;
        });

        // Update sender's last_read_at
        $conversation->participants()
            ->updateExistingPivot(Auth::id(), ['last_read_at' => now()]);

        // Send notification to other participants
        $otherParticipants = $conversation->participants()
            ->where('user_id', '!=', Auth::id())
            ->get();

        $senderName = Auth::user()->name;
        $preview = $message->body ? \Illuminate\Support\Str::limit($message->body, 50) : '📎 Sent a file';

        foreach ($otherParticipants as $participant) {
            NotificationService::notifyUser(
                $participant,
                "Message from {$senderName}",
                $preview,
                route('chat.index') . "?conversation={$conversation->id}",
                'info'
            );
        }

        $message->load(['sender:id,name,role,photo_path', 'attachments']);

        return response()->json($message, 201);
    }

    /**
     * Mark conversation as read.
     */
    public function markRead(ChatConversation $conversation): JsonResponse
    {
        if (!$conversation->participants()->where('user_id', Auth::id())->exists()) {
            abort(403);
        }

        $conversation->participants()
            ->updateExistingPivot(Auth::id(), ['last_read_at' => now()]);

        return response()->json(['status' => 'ok']);
    }

    /**
     * Search users for starting new conversation.
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $q = $request->get('q', '');
        $users = User::where('id', '!=', Auth::id())
            ->whereNotIn('role', ['patient', 'Patient', 'external_lab'])
            ->when($q, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('role', 'like', "%{$q}%")
                        ->orWhere('department', 'like', "%{$q}%");
                });
            })
            ->select('id', 'name', 'role', 'department', 'photo_path')
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'department' => $u->department,
                'avatar_initial' => strtoupper(substr($u->name, 0, 1)),
                'photo_url' => $u->photo_url,
            ]);

        return response()->json($users);
    }

    /**
     * SSE Stream endpoint — sends new messages and notifications in real-time.
     */
    public function stream(Request $request): StreamedResponse
    {
        $userId = Auth::id();

        return new StreamedResponse(function () use ($userId, $request) {
            // Disable output buffering
            if (ob_get_level()) ob_end_clean();

            $lastCheck = now();
            $maxDuration = 30; // seconds
            $startTime = time();

            // Send initial connection event
            echo "event: connected\n";
            echo "data: " . json_encode(['status' => 'connected', 'user_id' => $userId]) . "\n\n";
            if (ob_get_level()) ob_end_flush();
            flush();

            // Prefetch user's conversation IDs once to speed up the loop
            $conversationIds = DB::table('chat_participants')
                ->where('user_id', $userId)
                ->pluck('chat_conversation_id')
                ->all();

            while ((time() - $startTime) < $maxDuration) {
                // LIGHT POLLING: Direct ID check
                $newMessages = ChatMessage::whereIn('chat_conversation_id', $conversationIds)
                    ->where('sender_id', '!=', $userId)
                    ->where('created_at', '>', $lastCheck)
                    ->with(['sender:id,name,role,photo_path', 'attachments'])
                    ->get();

                foreach ($newMessages as $msg) {
                    echo "event: message\n";
                    echo "data: " . json_encode([
                        'id' => $msg->id,
                        'conversation_id' => $msg->chat_conversation_id,
                        'sender' => [
                            'id' => $msg->sender->id,
                            'name' => $msg->sender->name,
                            'role' => $msg->sender->role,
                        ],
                        'body' => $msg->body,
                        'type' => $msg->type,
                        'metadata' => $msg->metadata,
                        'attachments' => $msg->attachments,
                        'created_at' => $msg->created_at->toISOString(),
                    ]) . "\n\n";
                }

                // Check for new notifications
                $user = User::find($userId);
                if ($user) {
                    $newNotifications = $user->unreadNotifications()
                        ->where('created_at', '>', $lastCheck)
                        ->take(5)
                        ->get();

                    foreach ($newNotifications as $notification) {
                        echo "event: notification\n";
                        echo "data: " . json_encode([
                            'id' => $notification->id,
                            'data' => $notification->data,
                            'created_at' => $notification->created_at->toISOString(),
                        ]) . "\n\n";
                    }
                }

                $lastCheck = now();
                if (ob_get_level()) ob_end_flush();
                flush();

                if (connection_aborted()) break;

                sleep(3); // Slightly longer sleep to reduce DB hits
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no', // For Nginx
        ]);
    }
}
