<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'customer_email', 'title', 'message', 'category', 'type',
        'audience', 'related_id', 'related_type', 'read', 'action_url',
    ];

    protected $casts = [
        'read' => 'boolean',
    ];
}