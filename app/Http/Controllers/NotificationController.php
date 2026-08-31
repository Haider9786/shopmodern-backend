<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        if ($request->query('isAdmin') === 'true') {
            return Notification::whereIn('audience', ['admin', 'all'])
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get();
        }

        $email = $request->query('customerEmail');

        if (!$email) {
            return response()->json(['message' => 'customerEmail or isAdmin parameter is required'], 400);
        }

        return Notification::where('customer_email', $email)
            ->orWhere('audience', 'all')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
    }

    public function unreadCount(Request $request)
    {
        if ($request->boolean('isAdmin')) {
            $count = Notification::whereIn('audience', ['admin', 'all'])->where('read', false)->count();
            return response()->json(['count' => $count]);
        }

        $email = $request->query('customerEmail');

        if (!$email) {
            return response()->json(['message' => 'customerEmail is required'], 400);
        }

        $count = Notification::where('customer_email', $email)->where('read', false)->count();

        return response()->json(['count' => $count]);
    }

    public function markAllRead(Request $request)
    {
        if ($request->boolean('is_admin')) {
            $modified = Notification::whereIn('audience', ['admin', 'all'])->where('read', false)->update(['read' => true]);
            return response()->json(['modifiedCount' => $modified]);
        }

        $email = $request->input('customerEmail');

        if (!$email) {
            return response()->json(['message' => 'customerEmail is required'], 400);
        }

        $modified = Notification::where('customer_email', $email)->where('read', false)->update(['read' => true]);

        return response()->json(['modifiedCount' => $modified]);
    }
    public function show($id)
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return response()->json(['message' => 'Notification not found'], 404);
        }

        return $notification;
    }

    public function store(Request $request)
    {
        $notification = Notification::create($request->all());

        return response()->json($notification, 201);
    }

    public function update(Request $request, $id)
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return response()->json(['message' => 'Notification not found'], 404);
        }

        $notification->update(['read' => $request->input('read')]);

        return $notification;
    }

    public function destroy($id)
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return response()->json(['message' => 'Notification not found'], 404);
        }

        $notification->delete();

        return response()->json(['message' => 'Notification deleted']);
    }
}