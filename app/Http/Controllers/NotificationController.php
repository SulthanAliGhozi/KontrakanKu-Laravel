<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\Notification;

class NotificationController
{
    private function sanitizeRedirect(string $redirect): string
    {
        $redirect = trim($redirect);
        // Disallow CRLF injection
        $redirect = str_replace(["\r", "\n"], '', $redirect);
        // Only allow internal relative paths starting with single slash, not protocol-relative // or http(s)://
        if (str_starts_with($redirect, '/') && !str_starts_with($redirect, '//') && !str_starts_with($redirect, '/\\')) {
            return $redirect;
        }
        return '/';
    }

    public function poll(Request $request): Response
    {
        $uid = Auth::uid();
        if (!$uid) {
            return Response::json(['unreadCount' => 0, 'notifications' => []]);
        }

        $unreadCount = Notification::countUnread($uid);
        $recent = Notification::getAllByUser($uid, 8);

        return Response::json([
            'unreadCount' => $unreadCount,
            'notifications' => $recent,
        ]);
    }

    public function markRead(Request $request): Response
    {
        $uid = Auth::uid();
        $id = (string)$request->get('id', '');
        if ($uid && !empty($id)) {
            Notification::markAsRead($id, $uid);
        }

        $redirect = (string)$request->get('redirect', '');
        if (!empty($redirect)) {
            return Response::redirect($this->sanitizeRedirect($redirect));
        }

        return Response::json(['success' => true]);
    }

    public function markAllRead(Request $request): Response
    {
        $uid = Auth::uid();
        if ($uid) {
            Notification::markAllAsRead($uid);
        }

        $redirect = (string)$request->get('redirect', '');
        if (!empty($redirect)) {
            return Response::redirect($this->sanitizeRedirect($redirect));
        }

        return Response::json(['success' => true]);
    }
}
