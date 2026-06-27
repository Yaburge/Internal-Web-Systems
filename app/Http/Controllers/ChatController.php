<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Groupchat;
use App\Models\Log;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    private const CAN_SEND_ROLES = [
        User::ROLE_SUPER_ADMIN,
        User::ROLE_ADMIN,
        User::ROLE_IT_PERSONNEL,
        User::ROLE_EVENT_MANAGER,
    ];

    private static ?int $allStaffGroupId = null;

    private function allStaffGroupId(): int
    {
        if (self::$allStaffGroupId === null) {
            self::$allStaffGroupId = Groupchat::where('groupname', 'All Staff')->value('id');
            if (!self::$allStaffGroupId) {
                abort(500, 'All Staff group chat is not configured.');
            }
        }
        return self::$allStaffGroupId;
    }

    private function canSend(): bool
    {
        return in_array(Auth::user()->usertype_id, self::CAN_SEND_ROLES);
    }

    private function encryptFile(string $data): string
    {
        $key = config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }
        $iv = random_bytes(16);
        return $iv . openssl_encrypt($data, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    }

    private function decryptFile(string $data): string
    {
        $key = config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }
        $iv        = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    }

    private function storeEncryptedAttachment(\Illuminate\Http\UploadedFile $file): string
    {
        $filename = Str::uuid() . '.' . strtolower($file->getClientOriginalExtension());
        $path     = 'chat-attachments/' . $filename;
        Storage::disk('local')->put($path, $this->encryptFile(file_get_contents($file->getPathname())));
        return $path;
    }

    private function avatarColor(int $userId): string
    {
        $colors = [
            'from-violet-500 to-purple-600',
            'from-blue-500 to-indigo-600',
            'from-emerald-500 to-teal-600',
            'from-pink-500 to-rose-600',
            'from-amber-500 to-orange-600',
            'from-cyan-500 to-sky-600',
            'from-red-500 to-rose-600',
            'from-slate-500 to-gray-600',
        ];
        return $colors[$userId % count($colors)];
    }

    private function avatarInitials(User $user): string
    {
        $name  = $user->profile?->fullname ?? $user->username;
        $parts = explode(' ', trim($name));
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }
        return strtoupper(substr($name, 0, 2));
    }

    private function avatarUrl(int $userId): ?string
    {
        // Avatars are stored in private storage; serve via authenticated route
        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists('avatars/' . $userId . '.jpg')) {
            return null;
        }
        return route('profile.avatar.serve', ['userId' => $userId]);
    }

    private function formatChat(Chat $msg, int $myId): array
    {
        $date = $msg->created_at->isToday()     ? 'Today'
              : ($msg->created_at->isYesterday() ? 'Yesterday'
              : $msg->created_at->format('M j, Y'));

        $fileInfo = null;
        if ($msg->file_path) {
            $filename = basename($msg->file_path);
            $fileInfo = [
                'name' => $filename,
                'url'  => route('chat.attachment', ['filename' => $filename]),
                'ext'  => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
            ];
        }

        return [
            'id'     => $msg->id,
            'body'   => $msg->message ?? '',
            'file'   => $fileInfo,
            'time'   => $msg->created_at->format('g:i A'),
            'date'   => $date,
            'isMe'   => $msg->sender_id === $myId,
            'sender' => [
                'name'        => $msg->sender?->profile?->fullname ?? $msg->sender?->username ?? 'Unknown',
                'avatar'      => $msg->sender ? $this->avatarInitials($msg->sender) : '?',
                'avatarColor' => $msg->sender ? $this->avatarColor($msg->sender_id) : 'from-slate-400 to-slate-600',
                'avatarUrl'   => $msg->sender ? $this->avatarUrl($msg->sender_id) : null,
                'role'        => $msg->sender?->usertype?->name ?? '',
            ],
        ];
    }

    // Base query for DM thread between two users
    private function dmQuery(int $myId, int $userId)
    {
        return Chat::where('group_status', 1)
            ->where(function ($q) use ($myId, $userId) {
                $q->where(function ($s) use ($myId, $userId) {
                    $s->where('sender_id', $myId)->where('receiver_id', $userId);
                })->orWhere(function ($s) use ($myId, $userId) {
                    $s->where('sender_id', $userId)->where('receiver_id', $myId);
                });
            });
    }

    // ─────────────────────────────
    //  Page
    // ─────────────────────────────
    public function index()
    {
        if (!$this->canSend()) abort(403);

        $user = Auth::user()->load(['profile', 'usertype']);
        $myId = $user->id;

        $lastGroup = Chat::where('group_status', 2)
            ->where('groupchat_id', $this->allStaffGroupId())
            ->orderByDesc('id')
            ->first();

        $conversations = [];

        // Group chat (id = 0)
        $conversations[] = [
            'id'          => 0,
            'type'        => 'group',
            'name'        => 'All Staff',
            'description' => 'Company-wide channel',
            'icon'        => '🏢',
            'unread'      => 0,
            'lastSender'  => $lastGroup
                ? ($lastGroup->sender_id === $myId ? 'You' : (User::find($lastGroup->sender_id)?->profile?->fullname ?? User::find($lastGroup->sender_id)?->username ?? ''))
                : '',
            'lastText'    => $lastGroup ? Str::limit($lastGroup->message ?? '', 40) : 'No messages yet',
            'lastTime'    => $lastGroup
                ? ($lastGroup->created_at->isToday() ? $lastGroup->created_at->format('g:i A') : $lastGroup->created_at->format('M j'))
                : '',
            'updatedAt'   => $lastGroup?->created_at?->timestamp ?? 0,
            'avatarColor' => 'gc',
        ];

        // DM threads
        $senderIds   = Chat::where('group_status', 1)->where('receiver_id', $myId)->distinct()->pluck('sender_id');
        $receiverIds = Chat::where('group_status', 1)->where('sender_id', $myId)->distinct()->pluck('receiver_id');
        $otherIds    = $senderIds->merge($receiverIds)->unique()->filter()->values();

        $threads = [];
        foreach ($otherIds as $otherId) {
            $other = User::with(['profile', 'usertype'])->find($otherId);
            if (!$other) continue;
            $last = $this->dmQuery($myId, $otherId)->orderByDesc('id')->first();
            $threads[] = ['user' => $other, 'last' => $last, 'lastAt' => $last?->created_at?->timestamp ?? 0];
        }

        usort($threads, fn($a, $b) => $b['lastAt'] <=> $a['lastAt']);

        foreach ($threads as $t) {
            $other = $t['user'];
            $last  = $t['last'];
            $conversations[] = [
                'id'          => $other->id,
                'type'        => 'direct',
                'name'        => $other->profile?->fullname ?? $other->username,
                'description' => $other->usertype?->name ?? '',
                'icon'        => null,
                'unread'      => 0,
                'lastSender'  => $last ? ($last->sender_id === $myId ? 'You' : ($other->profile?->fullname ?? $other->username)) : '',
                'lastText'    => $last ? Str::limit($last->message ?? '', 40) : 'No messages yet',
                'lastTime'    => $last ? ($last->created_at->isToday() ? $last->created_at->format('g:i A') : $last->created_at->format('M j')) : '',
                'updatedAt'   => $last?->created_at?->timestamp ?? 0,
                'avatarColor' => $this->avatarColor($other->id),
                'avatarUrl'   => $this->avatarUrl($other->id),
                'userId'      => $other->id,
                'online'      => false,
            ];
        }

        $myAvatarColor = $this->avatarColor($myId);
        $canSend       = $this->canSend();

        return view('messages', compact('user', 'conversations', 'myAvatarColor', 'canSend'));
    }

    // ─────────────────────────────
    //  Load messages
    // ─────────────────────────────
    public function groupMessages(Request $request)
    {
        $myId    = Auth::id();
        $afterId = (int) $request->query('after', 0);

        $base = Chat::where('group_status', 2)
            ->where('groupchat_id', $this->allStaffGroupId())
            ->with(['sender.profile', 'sender.usertype']);

        if ($afterId) {
            $messages = $base->where('id', '>', $afterId)->orderBy('id')->get();
        } else {
            $messages = $base->orderByDesc('id')->limit(100)->get()->sortBy('id')->values();
        }

        return response()->json([
            'messages' => $messages->map(fn($m) => $this->formatChat($m, $myId))->values(),
            'last_id'  => $messages->last()?->id ?? 0,
        ]);
    }

    public function directMessages(Request $request, int $userId)
    {
        $myId    = Auth::id();
        $afterId = (int) $request->query('after', 0);

        $base = $this->dmQuery($myId, $userId)->with(['sender.profile', 'sender.usertype']);

        if ($afterId) {
            $messages = $base->where('id', '>', $afterId)->orderBy('id')->get();
        } else {
            $messages = $base->orderByDesc('id')->limit(100)->get()->sortBy('id')->values();
        }

        return response()->json([
            'messages' => $messages->map(fn($m) => $this->formatChat($m, $myId))->values(),
            'last_id'  => $messages->last()?->id ?? 0,
        ]);
    }

    // ─────────────────────────────
    //  Send messages
    // ─────────────────────────────
    public function sendGroup(Request $request)
    {
        if (!$this->canSend()) abort(403);

        $request->validate([
            'body'       => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,ppt,pptx|max:10240',
        ]);

        if (!$request->filled('body') && !$request->hasFile('attachment')) {
            return response()->json(['error' => 'Message or attachment is required.'], 422);
        }

        $filePath = $request->hasFile('attachment')
            ? $this->storeEncryptedAttachment($request->file('attachment'))
            : null;

        $msg = Chat::create([
            'sender_id'    => Auth::id(),
            'message'      => $request->filled('body') ? $request->body : null,
            'file_path'    => $filePath,
            'group_status' => 2,
            'groupchat_id' => $this->allStaffGroupId(),
        ]);

        $msg->load(['sender.profile', 'sender.usertype']);

        $action = $filePath ? '[CHAT] Sent file in All Staff group chat: ' . basename($filePath) : '[CHAT] Sent message in All Staff group chat';
        Log::record($action);

        return response()->json(['message' => $this->formatChat($msg, Auth::id())]);
    }

    public function sendDirect(Request $request, int $userId)
    {
        if (!$this->canSend()) abort(403);

        $request->validate([
            'body'       => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx,ppt,pptx|max:10240',
        ]);

        if (!$request->filled('body') && !$request->hasFile('attachment')) {
            return response()->json(['error' => 'Message or attachment is required.'], 422);
        }

        if (!User::where('id', $userId)->where('status', 1)->exists()) {
            return response()->json(['error' => 'User not found.'], 404);
        }

        $filePath = $request->hasFile('attachment')
            ? $this->storeEncryptedAttachment($request->file('attachment'))
            : null;

        $msg = Chat::create([
            'sender_id'    => Auth::id(),
            'message'      => $request->filled('body') ? $request->body : null,
            'file_path'    => $filePath,
            'receiver_id'  => $userId,
            'group_status' => 1,
        ]);

        $msg->load(['sender.profile', 'sender.usertype']);

        $recipient  = User::with('profile')->find($userId);
        $recipName  = $recipient?->profile?->fullname ?? $recipient?->username ?? 'User #' . $userId;
        $action     = $filePath ? '[CHAT] Sent file to: ' . $recipName . ' — ' . basename($filePath) : '[CHAT] Sent direct message to: ' . $recipName;
        Log::record($action);

        return response()->json(['message' => $this->formatChat($msg, Auth::id())]);
    }

    public function serveAttachment(string $filename)
    {
        $filename = basename($filename);
        $path     = 'chat-attachments/' . $filename;

        if (!Storage::disk('local')->exists($path)) abort(404);

        // Derive MIME from extension — mimeType() on encrypted content is unreliable
        // because the random IV makes magic-byte detection unpredictable.
        $ext     = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt'  => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ];

        if (!isset($mimeMap[$ext])) abort(403);
        $mime = $mimeMap[$ext];

        $decrypted = $this->decryptFile(Storage::disk('local')->get($path));

        if (in_array($mime, ['image/jpeg', 'image/png'])) {
            return response($decrypted, 200, [
                'Content-Type'           => $mime,
                'Cache-Control'          => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response($decrypted, 200, [
            'Content-Type'           => $mime,
            'Content-Disposition'    => 'attachment; filename="' . $filename . '"',
            'Cache-Control'          => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // ─────────────────────────────
    //  Poll
    // ─────────────────────────────
    public function poll(Request $request)
    {
        $myId  = Auth::id();
        $type  = $request->query('type', 'group');
        $after = (int) $request->query('after', 0);

        $result = ['new_messages' => [], 'last_id' => $after];

        if ($type === 'group') {
            $msgs = Chat::where('group_status', 2)
                ->where('groupchat_id', $this->allStaffGroupId())
                ->where('id', '>', $after)
                ->with(['sender.profile', 'sender.usertype'])
                ->orderBy('id')
                ->get();
        } else {
            $userId = (int) $request->query('user_id', 0);
            $msgs   = $userId
                ? $this->dmQuery($myId, $userId)->where('id', '>', $after)->with(['sender.profile', 'sender.usertype'])->orderBy('id')->get()
                : collect();
        }

        if ($msgs->isNotEmpty()) {
            $result['new_messages'] = $msgs->map(fn($m) => $this->formatChat($m, $myId))->values();
            $result['last_id']      = $msgs->last()->id;
        }

        return response()->json($result);
    }

    // ─────────────────────────────
    //  User search
    // ─────────────────────────────
    public function users(Request $request)
    {
        $q  = substr((string) $request->query('q', ''), 0, 100);
        $me = Auth::id();

        $users = User::where('id', '!=', $me)
            ->where('status', 1)
            ->whereNotIn('usertype_id', [3]) // exclude regular users
            ->with(['profile', 'usertype'])
            ->when($q, function ($query) use ($q) {
                $safe = Str::escapeLike($q);
                $query->where(function ($sub) use ($safe) {
                    $sub->whereHas('profile', fn($p) => $p->where('fullname', 'like', "%{$safe}%"))
                        ->orWhere('username', 'like', "%{$safe}%");
                });
            })
            ->orderBy('usertype_id')
            ->get();

        return response()->json($users->map(fn($u) => [
            'id'          => $u->id,
            'name'        => $u->profile?->fullname ?? $u->username,
            'avatar'      => $this->avatarInitials($u),
            'avatarColor' => $this->avatarColor($u->id),
            'avatarUrl'   => $this->avatarUrl($u->id),
            'role'        => $u->usertype?->name ?? '',
        ])->values());
    }

    // ─────────────────────────────
    //  Delete message
    // ─────────────────────────────
    public function deleteMessage(Request $request, string $type, int $id)
    {
        $msg = Chat::findOrFail($id);
        if ($msg->sender_id !== Auth::id()) abort(403);

        $chatType = $msg->group_status === 2 ? 'group' : 'direct';
        $msg->delete();

        Log::record('[CHAT] Deleted ' . $chatType . ' message #' . $id);

        return response()->json(['ok' => true]);
    }
}
