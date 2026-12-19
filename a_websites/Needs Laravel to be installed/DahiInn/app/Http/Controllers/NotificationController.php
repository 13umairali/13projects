<?php
// Dahiinn P1.S4 ID-0019 LOCKED R2

namespace App\Http\Controllers;

use App\Models\DahiinnNotification;
use App\Services\FormatService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;

/** The bell: everybody who is signed in sees his own notifications and nobody else's. */
class NotificationController extends Controller
{
    public function index(NotificationService $svc, FormatService $fmt)
    {
        return view('notifications.index', ['rows' => $svc->listFor(Auth::user()), 'fmt' => $fmt]);
    }

    /** Opens the message's page and marks it read. Only addresses inside this site are followed. */
    public function read(NotificationService $svc, string $id)
    {
        $n = DahiinnNotification::query()->where('user_id', (string) Auth::id())->where('id', $id)->firstOrFail();
        $svc->markRead(Auth::user(), $id);
        if ($n->url && str_starts_with((string) $n->url, url('/'))) {
            return redirect($n->url);
        }
        return redirect()->route('notifications.index');
    }

    public function readAll(NotificationService $svc)
    {
        $svc->markAllRead(Auth::user());
        return redirect()->route('notifications.index')->with('ok', 'All messages are marked as read.');
    }

    public function count(NotificationService $svc)
    {
        return response()->json(['unread' => $svc->unread(Auth::user())]);
    }
}
