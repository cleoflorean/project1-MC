<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    /**
     * Halaman daftar semua notifikasi pengguna yang sedang login.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(20);
        $unreadCount = $user->unreadNotifications()->count();

        $layout = match (strtolower((string) $user->role)) {
            'petani' => 'layouts.app',
            'kurir'  => 'layouts.kurir',
            'admin'  => 'layouts.admin',
            default  => 'layouts.app22',
        };

        return view('notifikasi.index', compact('notifications', 'unreadCount', 'layout'));
    }

    /**
     * JSON feed untuk polling badge & dropdown notifikasi.
     */
    public function feed(Request $request)
    {
        $user = $request->user();
        $unreadCount = $user->unreadNotifications()->count();
        $items = $user->notifications()->latest()->limit(8)->get()->map(function ($notif) {
            $data = $notif->data ?? [];

            return [
                'id'         => $notif->id,
                'title'      => $data['title'] ?? 'Notifikasi',
                'message'    => $data['message'] ?? '',
                'event_type' => $data['event_type'] ?? 'info',
                'icon'       => $data['icon'] ?? 'fa-bell',
                'color'      => $data['color'] ?? 'success',
                'url'        => route('notifikasi.open', $notif->id),
                'read'       => $notif->read_at !== null,
                'time_ago'   => $notif->created_at?->diffForHumans() ?? '',
            ];
        });

        return response()->json([
            'unread_count'  => $unreadCount,
            'notifications' => $items,
        ]);
    }

    /**
     * Tandai notifikasi sebagai dibaca dan arahkan ke URL tujuan.
     */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $targetUrl = $notification->data['url'] ?? route('notifikasi.index');

        return redirect($targetUrl);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'status'       => 'ok',
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ]);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Tandai semua notifikasi sebagai sudah dibaca.
     */
    public function markAllAsRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'status'       => 'ok',
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
