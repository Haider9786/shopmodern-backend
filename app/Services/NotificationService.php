<?php

namespace App\Services;

use App\Models\Notification;

class NotificationService
{
    public static function send(array $data)
    {
        return Notification::create([
            'customer_email' => $data['customer_email'] ?? null,
            'title' => $data['title'],
            'message' => $data['message'],
            'category' => $data['category'],
            'type' => $data['type'] ?? 'info',
            'audience' => $data['audience'] ?? 'customer',
            'related_id' => $data['related_id'] ?? null,
            'related_type' => $data['related_type'] ?? null,
            'action_url' => $data['action_url'] ?? null,
        ]);
    }
}