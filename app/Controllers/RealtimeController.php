<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\Notification;
use App\Models\RealtimeEvent;
use App\Models\User;

class RealtimeController
{
    /**
     * Fast, lightweight Realtime Pulse Endpoint (Adaptive Polling / Fallback)
     * Responds in ~2-5ms with zero heavy processing.
     */
    public function pulse(Request $request): Response
    {
        $uid = Auth::uid();
        $houseId = Auth::houseId();

        if (!$uid || !$houseId) {
            return Response::json(['success' => false, 'error' => 'Unauthenticated'], 401);
        }

        $lastEventId = max(0, (int)$request->get('last_event_id', 0));
        
        // If client connects with last_event_id=0, this is the initial page load.
        // Return latest event ID without replaying past events to avoid toast barrage.
        if ($lastEventId === 0) {
            $latestId = RealtimeEvent::getLatestEventId($houseId);
            $events = [];
        } else {
            $events = RealtimeEvent::getEventsAfter($houseId, $lastEventId, 25);
            $latestId = !empty($events) ? end($events)['id'] : $lastEventId;
        }

        // Fresh user info
        $currentUser = Auth::user();

        // Unread notifications count
        $unreadCount = Notification::countUnread($uid);

        return Response::json([
            'success' => true,
            'house_id' => $houseId,
            'latest_event_id' => $latestId,
            'events' => $events,
            'user' => [
                'uid' => $uid,
                'name' => $currentUser['name'] ?? '',
                'avatar_url' => $currentUser['avatar_url'] ?? null,
                'unread_notifications' => $unreadCount,
            ],
            'timestamp' => time(),
        ]);
    }

    /**
     * Server-Sent Events (SSE) Live Stream Endpoint
     * Pushes real-time events directly to client with ~1 second latency.
     */
    public function stream(Request $request): Response
    {
        $uid = Auth::uid();
        $houseId = Auth::houseId();

        if (!$uid || !$houseId) {
            http_response_code(401);
            echo "data: " . json_encode(['error' => 'Unauthenticated']) . "\n\n";
            exit;
        }

        // Disable output buffering
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-transform');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no'); // For Nginx proxy buffering disable

        $lastEventId = max(0, (int)$request->get('last_event_id', 0));
        if ($lastEventId === 0 && isset($_SERVER['HTTP_LAST_EVENT_ID'])) {
            $lastEventId = max(0, (int)$_SERVER['HTTP_LAST_EVENT_ID']);
        }
        if ($lastEventId === 0) {
            $lastEventId = RealtimeEvent::getLatestEventId($houseId);
        }

        // Initial handshake
        echo "retry: 2500\n";
        echo "event: connected\n";
        echo "data: " . json_encode([
            'status' => 'connected',
            'house_id' => $houseId,
            'initial_last_id' => $lastEventId,
            'timestamp' => time()
        ]) . "\n\n";
        flush();

        $startTime = time();
        $maxExecutionSeconds = 25; // Clean cycle every 25s to avoid shared hosting gateway 504 timeouts

        while (time() - $startTime < $maxExecutionSeconds) {
            if (connection_aborted()) {
                break;
            }

            $events = RealtimeEvent::getEventsAfter($houseId, $lastEventId, 20);

            if (!empty($events)) {
                foreach ($events as $evt) {
                    $lastEventId = $evt['id'];
                    echo "id: {$evt['id']}\n";
                    echo "event: {$evt['event_type']}\n";
                    echo "data: " . json_encode($evt, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n\n";
                }
                flush();
            } else {
                // Heartbeat comment ping to keep connection alive
                echo ": ping\n\n";
                flush();
            }

            usleep(1500000); // 1.5 seconds interval
        }

        // Clean close cycle so browser auto-reconnects seamlessly
        echo "event: cycle\n";
        echo "data: " . json_encode(['last_event_id' => $lastEventId]) . "\n\n";
        flush();
        exit;
    }
}
