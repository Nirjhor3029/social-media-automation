<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class WhstappSubscriber extends Model
{
    use SoftDeletes, HasFactory;

    protected static function booted()
    {
        static::addGlobalScope('owned_subscribers', function ($builder) {
            if (auth()->check() && !auth()->user()->is_admin) {
                $builder->where('user_id', auth()->id());
            }
        });

        static::creating(function (self $subscriber) {
            if (! $subscriber->api_key) {
                $subscriber->api_key = Str::random(48);
            }

            if (! $subscriber->webhook_secret) {
                $subscriber->webhook_secret = Str::random(40);
            }
        });
    }

    public function regenerateApiKey(): string
    {
        $this->api_key = Str::random(48);
        $this->save();

        return $this->api_key;
    }

    public function regenerateWebhookSecret(): string
    {
        $this->webhook_secret = Str::random(40);
        $this->save();

        return $this->webhook_secret;
    }

    public $table = 'whstapp_subscribers';

    protected $dates = [
        'qr_updated_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'session',
        'api_key',
        'qr',
        'qr_updated_at',
        'status',
        'menu_welcome_message',
        'menu_ending_message',
        'menu_fallback_enabled',
        'webhook_url',
        'webhook_secret',
        'primary',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'menu_fallback_enabled' => 'boolean',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function whstappSubscriberWhatsappGroups()
    {
        return $this->hasMany(WhatsappGroup::class, 'whstapp_subscriber_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getQrUpdatedAtAttribute($value)
    {
        return $value ? Carbon::createFromFormat('Y-m-d H:i:s', $value)->format(config('panel.date_format') . ' ' . config('panel.time_format')) : null;
    }

    public function setQrUpdatedAtAttribute($value)
    {
        $this->attributes['qr_updated_at'] = $value ? Carbon::createFromFormat(config('panel.date_format') . ' ' . config('panel.time_format'), $value)->format('Y-m-d H:i:s') : null;
    }

    public function whatsapp_queries()
    {
        return $this->hasMany(WhatsappQuery::class, 'whstapp_subscriber_id');
    }

    public function messageLogs()
    {
        return $this->hasMany(MessageLog::class, 'whstapp_subscriber_id');
    }
}
