<?php
// Dahiinn P1.S2 ID-0024 LOCKED R1

namespace App\Http\Controllers;

use App\Services\LoginHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Sign-in history of the people a manager may see: time (UTC), event, network address, browser and device. */
class LoginHistoryController extends Controller
{
    private function filters(Request $request): array
    {
        return [
            'q' => (string) $request->query('q', ''),
            'event' => (string) $request->query('event', ''),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];
    }

    public function index(Request $request, LoginHistoryService $history)
    {
        $f = $this->filters($request);
        $rows = $history->listFor(Auth::user(), $f)->paginate(30)->withQueryString();

        return view('access.history.index', ['rows' => $rows, 'f' => $f, 'events' => LoginHistoryService::EVENTS]);
    }

    /** CSV download (the newest 5000 rows that match the filters). */
    public function export(Request $request, LoginHistoryService $history)
    {
        $f = $this->filters($request);
        $rows = $history->listFor(Auth::user(), $f)->limit(5000)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Time (UTC)', 'User ID', 'Name', 'Event', 'Reason', 'IP address', 'Browser', 'System', 'Device']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->created_at, $r->user_code, $r->user_name, $r->event, $r->reason, $r->ip, $r->browser, $r->os, $r->device]);
            }
            fclose($out);
        }, 'sign-in-history-' . gmdate('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
