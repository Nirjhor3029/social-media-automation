<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageLog extends Model
{
    protected static function booted()
    {
        static::addGlobalScope('owned_message_logs', function ($builder) {
            if (auth()->check() && !auth()->user()->is_admin) {
                $builder->whereHas('subscriber', fn ($q) => $q->where('user_id', auth()->id()));
            }
        });
    }

    protected $fillable = [
        'whstapp_subscriber_id',
        'number',
        'message',
        'status',
    ];

    public function subscriber()
    {
        return $this->belongsTo(WhstappSubscriber::class, 'whstapp_subscriber_id');
    }
}
