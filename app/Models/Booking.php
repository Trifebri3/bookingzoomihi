<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'user_id',
        'zoom_account_id',
        'zoom_host_id',
        'agenda',
        'booking_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'unit_name',
        'notes',
        'invited_emails',
        'is_breakout_request',
        'status',
        'zoom_meeting_id',
        'zoom_join_url',
        'zoom_start_url',
        'zoom_passcode',
        'approved_by',
        'approved_at',
        'cancellation_reason',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'duration_minutes' => 'integer',
            'invited_emails' => 'array',
            'is_breakout_request' => 'boolean',
            'approved_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function account()
    {
        return $this->belongsTo(ZoomAccount::class, 'zoom_account_id');
    }

    public function host()
    {
        return $this->belongsTo(ZoomHost::class, 'zoom_host_id');
    }

    public function logs()
    {
        return $this->hasMany(BookingLog::class)->latest('created_at');
    }

    public function notifications()
    {
        return $this->hasMany(BookingNotification::class)->latest();
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'confirmed' => '#059669',
            'pending' => '#d97706',
            'cancelled' => '#64748b',
            'completed' => '#0284c7',
            'rejected' => '#dc2626',
            default => '#475569',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'confirmed' => 'Confirmed',
            'pending' => 'Pending Approval',
            'cancelled' => 'Cancelled',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            default => ucfirst($this->status),
        };
    }
}
